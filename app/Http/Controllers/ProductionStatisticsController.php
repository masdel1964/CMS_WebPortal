<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Services\ProductionStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductionStatisticsController extends Controller
{
    public function index(Request $request, ProductionStatistics $statistics)
    {
        $item = MenuItem::with('section.groups')->where('route_name', 'produzione.statistiche.index')->first();
        abort_unless($item?->is_active && $item->section?->is_active, 403);
        $groups = $request->user()->groups()->where('user_groups.is_active', true)->pluck('user_groups.id');
        abort_unless($item->section->groups->pluck('id')->intersect($groups)->isNotEmpty(), 403);
        $data = $request->validate([
            'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')],
            'area_id' => ['nullable', 'integer', Rule::exists('PRD_area', 'id')->when($request->filled('site_id'), fn ($r) => $r->where('site_id', $request->input('site_id')))],
            'work_unit_id' => ['nullable', 'integer', Rule::exists('PRD_work_unit', 'id')],
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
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
        $simulatedIds = DB::table('PRD_work_unit_state')->where('is_simulated', true)->distinct()->pluck('work_unit_id');
        $machine ??= $machines->first(fn ($m) => $simulatedIds->contains($m->id)) ?? $machines->first();
        $timezone = config('app.timezone');
        $range = $machine ? DB::table('PRD_work_unit_state')->where('work_unit_id', $machine->id)->where('is_simulated', true)->selectRaw('min(started_at) AS first, max(COALESCE(ended_at, last_observed_at)) AS last')->first() : null;
        $last = $range?->last ? CarbonImmutable::parse($range->last)->setTimezone($timezone)->min(CarbonImmutable::now($timezone)) : CarbonImmutable::now($timezone);
        $first = $range?->first ? CarbonImmutable::parse($range->first)->setTimezone($timezone)->max($last->subDays(30)) : $last->subDays(6);
        $from = CarbonImmutable::parse($data['from'] ?? $first->toDateString(), $timezone)->startOfDay();
        $to = CarbonImmutable::parse($data['to'] ?? $last->toDateString(), $timezone)->startOfDay();
        if ($to < $from || $from->diffInDays($to) > 92) {
            throw ValidationException::withMessages(['to' => 'Selezionare un periodo ordinato di massimo 93 giorni.']);
        }
        $result = $machine ? $statistics->calculate($machine, $from, $to->addDay()) : null;

        return view('produzione.statistics-index', compact('sites', 'areas', 'machines', 'machine', 'data', 'from', 'to', 'result'));
    }
}
