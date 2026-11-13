<?php

namespace PortalModules\Produzione\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Models\MenuItem;
use PortalModules\Produzione\Services\ProductionStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Statistiche dello storico SQL, indipendenti dallo snapshot e dall’acquisizione esterna. */
class ProductionStatisticsController extends Controller
{
    public function index(Request $request, ProductionStatistics $statistics)
    {
        $item = MenuItem::with('section.groups')->where('route_name', 'produzione.statistiche.index')->first();
        abort_unless($item?->is_active && $item->section?->is_active, 403);
        $groups = $request->user()->groups()->where('user_groups.is_active', true)->pluck('user_groups.id');
        abort_unless($item->section->groups->pluck('id')->intersect($groups)->isNotEmpty(), 403);
        $data = $request->validate([
            'data_source' => ['nullable', Rule::in(['all', 'simulated', 'real'])],
            'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')],
            'area_id' => ['nullable', 'integer', Rule::exists('PRD_area', 'id')->when($request->filled('site_id'), fn ($r) => $r->where('site_id', $request->input('site_id')))],
            'work_unit_id' => ['nullable', 'integer', Rule::exists('PRD_work_unit', 'id')],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
            'month' => ['nullable', 'integer', 'between:1,12'],
            'week' => ['nullable', 'integer', 'between:1,53'],
            'day' => ['nullable', 'integer', 'between:1,31'],
        ]);
        $sites = DB::table('sites')->orderBy('name')->get(['id', 'name']);
        $areas = DB::table('PRD_area')->when(! empty($data['site_id']), fn ($q) => $q->where('site_id', $data['site_id']))->orderBy('name')->get(['id', 'name']);
        $machines = DB::table('PRD_work_unit as m')->join('PRD_area as a', 'a.id', '=', 'm.area_id')
            ->when(! empty($data['site_id']), fn ($q) => $q->where('a.site_id', $data['site_id']))
            ->when(! empty($data['area_id']), fn ($q) => $q->where('m.area_id', $data['area_id']))
            ->select('m.*')->orderBy('m.code')->get();
        $machine = ! empty($data['work_unit_id']) ? $machines->firstWhere('id', $data['work_unit_id']) : null;
        if (! empty($data['work_unit_id']) && ! $machine) {
            throw ValidationException::withMessages(['work_unit_id' => 'La macchina non appartiene allo stabilimento/reparto selezionato.']);
        }
        // Le opzioni provengono dai giorni realmente coperti, non da intervalli di date inventati.
        $dataSource = $data['data_source'] ?? 'all';
        $availableDates = $statistics->availableDates($machines->pluck('id')->all(), $dataSource);
        $machineDates = $machine ? ($availableDates[$machine->id] ?? []) : [];
        $years = array_keys($machineDates);
        $today = CarbonImmutable::today(config('app.timezone'));
        $hasYear = $request->filled('year');
        $hasMonth = $request->filled('month');
        $hasWeek = $request->filled('week');
        $hasDay = $request->filled('day');
        // Senza macchina non parte alcuna analisi; la prima apertura mantiene gli indicatori a zero.
        $initial = ! $request->hasAny(['year', 'month', 'week', 'day']) && (! $request->filled('work_unit_id') || ! $machineDates);
        // Sono ammessi soltanto anno; anno+mese; anno+settimana; anno+mese+giorno.
        if ((! $hasYear && ! $initial) || ($hasWeek && ($hasMonth || $hasDay)) || ($hasDay && ! $hasMonth)) {
            throw ValidationException::withMessages(['period' => 'Combinazione non valida. Selezionare solo anno; anno e mese; anno e settimana; oppure anno, mese e giorno.']);
        }
        $selectedYear = $hasYear ? (int) $data['year'] : ($years[0] ?? $today->year);
        $selectedMonth = $hasMonth ? (int) $data['month'] : null;
        $selectedWeek = $hasWeek ? (int) $data['week'] : null;
        $selectedDay = $hasDay ? (int) $data['day'] : null;
        $period = $hasWeek ? 'week' : ($hasDay ? 'day' : ($hasMonth ? 'month' : 'year'));
        $months = [1 => 'Gennaio', 'Febbraio', 'Marzo', 'Aprile', 'Maggio', 'Giugno', 'Luglio', 'Agosto', 'Settembre', 'Ottobre', 'Novembre', 'Dicembre'];
        if ($period === 'year') {
            $from = $today->setDate($selectedYear, 1, 1);
            $until = $from->addYear();
        } elseif ($period === 'month') {
            $from = $today->setDate($selectedYear, $selectedMonth, 1);
            $until = $from->addMonth();
        } elseif ($period === 'week') {
            $from = $today->setISODate($selectedYear, $selectedWeek, 1);
            if ((int) $from->isoWeekYear() !== $selectedYear || (int) $from->isoWeek() !== $selectedWeek) {
                throw ValidationException::withMessages(['week' => 'La settimana selezionata non esiste nell’anno ISO indicato.']);
            }
            $until = $from->addWeek();
        } else {
            if (! checkdate($selectedMonth, $selectedDay, $selectedYear)) {
                throw ValidationException::withMessages(['day' => 'Il giorno selezionato non esiste nel mese e anno indicati.']);
            }
            $from = $today->setDate($selectedYear, $selectedMonth, $selectedDay);
            $until = $from->addDay();
        }
        if ($from > $today) {
            throw ValidationException::withMessages(['period' => 'Il periodo selezionato è nel futuro.']);
        }
        $until = $until->min($today->addDay());
        $to = $until->subDay();
        if ($machine && $machineDates) {
            $yearDates = $machineDates[$selectedYear] ?? null;
            if (! $yearDates
                || ($period === 'month' && empty($yearDates['months'][$selectedMonth]))
                || ($period === 'week' && ! in_array($selectedWeek, $yearDates['weeks'], true))
                || ($period === 'day' && ! in_array($selectedDay, $yearDates['months'][$selectedMonth] ?? [], true))
                || ($period === 'year' && empty($yearDates['months']))) {
                throw ValidationException::withMessages(['period' => 'Non sono presenti dati per la macchina nel periodo selezionato. Scegliere uno dei valori disponibili nelle tendine.']);
            }
        }
        $monthOptions = array_keys($machineDates[$selectedYear]['months'] ?? []);
        $weekOptions = $selectedMonth === null ? ($machineDates[$selectedYear]['weeks'] ?? []) : [];
        $dayOptions = $selectedMonth !== null ? ($machineDates[$selectedYear]['months'][$selectedMonth] ?? []) : [];
        $result = $machine && $machineDates ? $statistics->calculate($machine, $from, $until, $dataSource) : null;
        $chartDays = $result ? array_values($result['days']) : [];
        // Riepiloga l’anno per mese, conservando dati giornalieri e timeline nel risultato completo.
        if ($result && $period === 'year') {
            $chartMonthLabels = [1 => 'Gen', 'Feb', 'Mar', 'Apr', 'Mag', 'Giu', 'Lug', 'Ago', 'Set', 'Ott', 'Nov', 'Dic'];
            $chartDays = collect($result['days'])->groupBy(fn ($d) => substr($d['date'], 0, 7))->map(function ($days, $key) use ($chartMonthLabels) {
                return ['date' => $key, 'label' => $chartMonthLabels[(int) substr($key, 5, 2)],
                    'available' => $days->contains(fn ($d) => $d['available'] === null) ? null : $days->sum('available'),
                    'running' => $days->sum('running')];
            })->values()->all();
        }

        return view('produzione::statistics-index', compact('dataSource', 'sites', 'areas', 'machines', 'machine', 'data', 'from', 'to', 'result', 'period', 'selectedYear', 'selectedMonth', 'selectedWeek', 'selectedDay', 'years', 'months', 'chartDays', 'availableDates', 'monthOptions', 'weekOptions', 'dayOptions'));
    }
}
