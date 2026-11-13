<?php

namespace PortalModules\Produzione\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Calcoli di sola lettura: durate locali, disponibilità pianificata e copertura delle osservazioni. */
class ProductionStatistics
{
    /** Restituisce macchina → anno → mesi/giorni e settimane ISO per le tendine dipendenti. */
    public function availableDates(array $machineIds, string $dataSource = 'all'): array
    {
        if (! $machineIds) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($machineIds), '?'));
        $timezone = config('app.timezone');
        $sourceFilter = match ($dataSource) {
            'simulated' => ' AND h.is_simulated = TRUE',
            'real' => ' AND h.is_simulated = FALSE',
            default => '',
        };
        // Unisce le date degli intervalli prima di espanderle: evita una serie per ogni record.
        // La fine è esclusa: un intervallo terminato a mezzanotte non copre il giorno successivo.
        $rows = DB::select("WITH date_ranges AS (
            SELECT h.work_unit_id, range_agg(daterange(
                (h.started_at AT TIME ZONE ?)::date,
                ((LEAST(COALESCE(h.ended_at, h.last_observed_at), CURRENT_TIMESTAMP) - interval '1 microsecond') AT TIME ZONE ?)::date + 1,
                '[)'
            )) AS spans
            FROM \"PRD_work_unit_state\" h
            WHERE h.quality <> 'MISSING' AND h.work_unit_id IN ($placeholders)$sourceFilter
              AND h.started_at < LEAST(COALESCE(h.ended_at, h.last_observed_at), CURRENT_TIMESTAMP)
            GROUP BY h.work_unit_id
        ) SELECT r.work_unit_id, d.day::date AS day
          FROM date_ranges r CROSS JOIN LATERAL unnest(r.spans) AS s(span)
          CROSS JOIN LATERAL generate_series(lower(s.span)::timestamp, (upper(s.span) - 1)::timestamp, interval '1 day') AS d(day)
          UNION
          SELECT h.work_unit_id, (h.last_observed_at AT TIME ZONE ?)::date AS day
          FROM \"PRD_work_unit_state\" h
          WHERE h.quality = 'MISSING' AND h.work_unit_id IN ($placeholders)$sourceFilter
            AND h.last_observed_at <= CURRENT_TIMESTAMP
          ORDER BY work_unit_id, day", [$timezone, $timezone, ...$machineIds, $timezone, ...$machineIds]);
        $available = [];
        foreach ($rows as $row) {
            $day = new \DateTimeImmutable($row->day);
            $calendarYear = (int) $day->format('Y');
            $isoYear = (int) $day->format('o');
            $isoWeek = (int) $day->format('W');
            $available[$row->work_unit_id][$calendarYear]['months'][(int) $day->format('n')][] = (int) $day->format('j');
            $available[$row->work_unit_id][$isoYear]['weeks'][$isoWeek] = $isoWeek;
        }
        foreach ($available as &$years) {
            krsort($years);
            foreach ($years as &$year) {
                $year['months'] ??= [];
                $year['weeks'] = array_values($year['weeks'] ?? []);
                sort($year['weeks']);
                ksort($year['months']);
            }
            unset($year);
        }
        unset($years);

        return $available;
    }

    /** Analizza [from, until): il calendario attivo è scelto dal flag corrente della macchina. */
    public function calculate(object $machine, CarbonImmutable $from, CarbonImmutable $until, string $dataSource = 'all'): array
    {
        // Modifica temporanea: include lo storico SQL reale e simulato.
        $rows = DB::table('PRD_work_unit_state as h')->join('PRD_state as s', 's.id', '=', 'h.state_id')
            ->where('h.work_unit_id', $machine->id)
            ->when($dataSource !== 'all', fn ($query) => $query->where('h.is_simulated', $dataSource === 'simulated'))
            ->where(function ($query) use ($from, $until) {
                $query->where(function ($interval) use ($from, $until) {
                    $interval->where('h.quality', '<>', 'MISSING')->where('h.started_at', '<', $until)
                        ->whereRaw('COALESCE(h.ended_at, h.last_observed_at) > ?', [$from]);
                })->orWhere(function ($point) use ($from, $until) {
                    $point->where('h.quality', 'MISSING')->where('h.last_observed_at', '>=', $from)
                        ->where('h.last_observed_at', '<', $until)->where('h.last_observed_at', '<=', CarbonImmutable::now());
                });
            })
            ->orderBy('h.started_at')->get(['h.*', 's.code', 's.name', 's.color']);
        $calendar = DB::table('PRD_work_unit_schedule')->where('use_standard_schedule', (bool) $machine->use_standard_schedule)
            ->when(! $machine->use_standard_schedule, fn ($q) => $q->where('work_unit_id', $machine->id))
            ->whereNull('valid_to')
            ->orderBy('valid_from')->get();
        // Le giornate locali possono durare 23 o 25 ore al cambio dell’ora.
        $days = [];
        for ($day = $from; $day < $until; $day = $day->addDay()) {
            $end = $day->addDay();
            $seconds = $end->getTimestamp() - $day->getTimestamp();
            $available = 0.0;
            $configured = 0.0;
            foreach ($calendar as $slot) {
                if ((int) $slot->weekday !== $day->isoWeekday()) {
                    continue;
                }
                $available = (float) $slot->available_hours;
                $configured = $seconds;
                break;
            }
            $days[$day->toDateString()] = ['date' => $day->toDateString(), 'label' => $day->format('d/m'), 'available' => $configured >= $seconds ? $available : null, 'running' => 0.0, 'observed' => 0.0, 'unknown' => 0.0, 'states' => [], 'segments' => [], 'duration' => $seconds];
        }
        $states = [];
        $episodes = [];
        foreach ($rows as $row) {
            $start = max($from->getTimestamp(), CarbonImmutable::parse($row->started_at)->getTimestamp());
            // Un intervallo aperto non dimostra continuità oltre l'ultima osservazione.
            $stop = min($until->getTimestamp(), CarbonImmutable::now()->getTimestamp(), CarbonImmutable::parse($row->ended_at ?? $row->last_observed_at)->getTimestamp());
            // MISSING attesta soltanto lo stato all'istante della lettura: nessuna durata dedotta.
            $pointObservation = $row->quality === 'MISSING';
            if ($pointObservation) {
                $start = $stop = CarbonImmutable::parse($row->last_observed_at)->getTimestamp();
            }
            if (! $pointObservation && $stop <= $start) {
                continue;
            }
            $duration = $stop - $start;
            $color = preg_match('/^#[0-9a-fA-F]{6}$/', $row->color ?? '') ? $row->color : '#64748b';
            $states[$row->code] ??= ['code' => $row->code, 'name' => $row->name, 'color' => $color, 'seconds' => 0, 'count' => 0, 'max' => 0];
            $states[$row->code]['seconds'] += $duration;
            if ($pointObservation) {
                $instant = CarbonImmutable::createFromTimestamp($start, $from->timezone);
                $key = $instant->toDateString();
                $days[$key]['segments'][] = ['name' => $row->name, 'color' => $color,
                    'left' => 100 * ($start - $instant->startOfDay()->getTimestamp()) / $days[$key]['duration'],
                    'width' => 0, 'point' => true,
                    'label' => $instant->format('H:i:s').' · '.$row->name.' · lettura puntuale'];
                continue;
            }
            $states[$row->code]['count']++;
            $states[$row->code]['max'] = max($states[$row->code]['max'], $duration);
            $episodes[] = ['name' => $row->name, 'code' => $row->code, 'color' => $color, 'start' => CarbonImmutable::createFromTimestamp($start, $from->timezone), 'end' => CarbonImmutable::createFromTimestamp($stop, $from->timezone), 'hours' => $duration / 3600];
            $cursor = CarbonImmutable::createFromTimestamp($start, $from->timezone);
            while ($cursor->getTimestamp() < $stop) {
                $key = $cursor->toDateString();
                $dayStart = $cursor->startOfDay()->getTimestamp();
                $segmentEnd = min($stop, $cursor->startOfDay()->addDay()->getTimestamp());
                $piece = $segmentEnd - $cursor->getTimestamp();
                $days[$key]['observed'] += $piece / 3600;
                $days[$key]['states'][$row->code] = ($days[$key]['states'][$row->code] ?? 0) + $piece / 3600;
                if ($row->code === 'RUNNING') {
                    $days[$key]['running'] += $piece / 3600;
                }
                if ($row->code === 'UNKNOWN') {
                    $days[$key]['unknown'] += $piece / 3600;
                }
                $days[$key]['segments'][] = ['name' => $row->name, 'color' => $color, 'left' => 100 * ($cursor->getTimestamp() - $dayStart) / $days[$key]['duration'], 'width' => 100 * $piece / $days[$key]['duration'], 'label' => $cursor->format('H:i').'–'.CarbonImmutable::createFromTimestamp($segmentEnd, $from->timezone)->format('H:i').' · '.$row->name];
                $cursor = CarbonImmutable::createFromTimestamp($segmentEnd, $from->timezone);
            }
        }
        $observed = array_sum(array_column($days, 'observed'));
        $running = array_sum(array_column($days, 'running'));
        $unknown = array_sum(array_column($days, 'unknown'));
        $duration = max(0, min($until->getTimestamp(), CarbonImmutable::now()->getTimestamp()) - $from->getTimestamp()) / 3600;
        // Una giornata non configurata non vale zero: rende indisponibile il denominatore totale.
        $calendarComplete = count(array_filter($days, fn ($d) => $d['available'] === null)) === 0;
        $available = $calendarComplete ? array_sum(array_column($days, 'available')) : null;
        $utilization = $available !== null && $available > 0 ? 100 * $running / $available : null;
        usort($states, fn ($a, $b) => $b['seconds'] <=> $a['seconds']);
        $interruptions = array_values(array_filter($episodes, fn ($e) => $e['code'] !== 'RUNNING'));
        usort($interruptions, fn ($a, $b) => $b['hours'] <=> $a['hours']);
        $runningCount = count(array_filter($episodes, fn ($e) => $e['code'] === 'RUNNING'));

        return compact('days', 'states', 'observed', 'running', 'unknown', 'duration', 'available', 'utilization', 'calendarComplete', 'runningCount') + [
            'coverage' => $duration > 0 ? 100 * $observed / $duration : 0,
            'missing' => max(0, $duration - $observed),
            'interruptions' => array_slice($interruptions, 0, 10),
            'meanRun' => $runningCount ? $running / $runningCount : null,
            'recordCount' => $rows->count(),
        ];
    }
}
