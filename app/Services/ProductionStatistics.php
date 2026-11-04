<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ProductionStatistics
{
    public function calculate(object $machine, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $rows = DB::table('PRD_work_unit_state as h')->join('PRD_state as s', 's.id', '=', 'h.state_id')
            ->where('h.work_unit_id', $machine->id)->where('h.is_simulated', true)
            ->where('h.started_at', '<', $until)->whereRaw('COALESCE(h.ended_at, h.last_observed_at) > ?', [$from])
            ->orderBy('h.started_at')->get(['h.*', 's.code', 's.name', 's.color']);
        $calendar = DB::table('PRD_work_unit_schedule')->where('use_standard_schedule', (bool) $machine->use_standard_schedule)
            ->when(! $machine->use_standard_schedule, fn ($q) => $q->where('work_unit_id', $machine->id))
            ->whereNull('valid_to')
            ->orderBy('valid_from')->get();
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
            if ($stop <= $start) {
                continue;
            }
            $duration = $stop - $start;
            $color = preg_match('/^#[0-9a-fA-F]{6}$/', $row->color ?? '') ? $row->color : '#64748b';
            $states[$row->code] ??= ['code' => $row->code, 'name' => $row->name, 'color' => $color, 'seconds' => 0, 'count' => 0, 'max' => 0];
            $states[$row->code]['seconds'] += $duration;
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
