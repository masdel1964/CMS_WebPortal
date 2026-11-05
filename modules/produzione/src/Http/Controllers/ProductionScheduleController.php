<?php

namespace PortalModules\Produzione\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Models\MenuItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Calendari settimanali: sette righe per versione, una sola versione attiva per destinatario. */
class ProductionScheduleController extends Controller
{
    private function authorizeAccess(Request $request): void
    {
        $item = MenuItem::with('section.groups')->where('route_name', 'produzione.calendari.index')->first();
        abort_unless($item?->is_active && $item->section?->is_active, 403);
        $groups = $request->user()->groups()->where('user_groups.is_active', true)->pluck('user_groups.id');
        abort_unless($item->section->groups->pluck('id')->intersect($groups)->isNotEmpty(), 403);
    }

    // Standard e calendario specifico sono separati; nessun fallback implicito fra i due.
    public function index(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'scope' => ['nullable', Rule::in(['standard', 'machine'])],
            'work_unit_id' => ['nullable', 'integer', Rule::exists('PRD_work_unit', 'id')],
        ]);
        $scope = $data['scope'] ?? (! empty($data['work_unit_id']) ? 'machine' : 'standard');
        $machineId = $scope === 'machine' ? ($data['work_unit_id'] ?? null) : null;
        $machines = DB::table('PRD_work_unit')->orderBy('code')->get(['id', 'code', 'name', 'use_standard_schedule']);
        $selectedMachine = $machineId ? $machines->firstWhere('id', $machineId) : null;
        $versions = collect();
        if ($scope === 'standard' || $machineId) {
            $rows = DB::table('PRD_work_unit_schedule')->where('use_standard_schedule', $scope === 'standard')
                ->when($machineId, fn ($q) => $q->where('work_unit_id', $machineId))
                ->orderByDesc('valid_from')->orderBy('weekday')->get();
            $versions = $rows->groupBy('valid_from');
        }
        $current = $versions->first() ?? collect();
        $hours = $current->pluck('available_hours', 'weekday');
        $activeVersion = $current->first()?->valid_from ?? '';
        $description = $current->first()?->description ?? '';

        return view('produzione::schedules-index', compact('scope', 'machines', 'machineId', 'selectedMachine', 'hours', 'versions', 'activeVersion', 'description'));
    }

    // Salva sempre una nuova settimana completa, senza riscrivere le ore delle versioni archiviate.
    public function update(Request $request)
    {
        $this->authorizeAccess($request);
        $data = $request->validate([
            'use_standard_schedule' => ['required', 'boolean'],
            'work_unit_id' => ['exclude_if:use_standard_schedule,1', 'required_if:use_standard_schedule,0', 'integer', Rule::exists('PRD_work_unit', 'id')],
            'active_version' => ['present', 'nullable', 'string', 'max:100'],
            'hours' => ['required', 'array', 'size:7'],
            'hours.*' => ['required', 'numeric', 'min:0', 'max:24', 'decimal:0,2'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        if (array_diff(range(1, 7), array_keys($data['hours']))) {
            throw ValidationException::withMessages(['hours' => 'Specificare tutti i giorni da lunedì a domenica.']);
        }
        $standard = $request->boolean('use_standard_schedule');
        $machineId = $standard ? null : $data['work_unit_id'];
        DB::transaction(function () use ($data, $standard, $machineId) {
            // Serializza creazione e archiviazione della settimana completa.
            DB::select('SELECT pg_advisory_xact_lock(628224, 1)');
            $target = DB::table('PRD_work_unit_schedule')->where('use_standard_schedule', $standard)->when($machineId !== null, fn ($q) => $q->where('work_unit_id', $machineId));
            $latest = (clone $target)->orderByDesc('valid_from')->value('valid_from');
            // Il token evita che una scheda rimasta aperta sovrascriva una modifica più recente.
            if (($latest ?? '') !== ($data['active_version'] ?? '')) {
                throw ValidationException::withMessages(['calendar' => 'Il calendario è stato aggiornato da un’altra sessione. Ricaricare la pagina prima di salvare.']);
            }
            $from = CarbonImmutable::now();
            if ($latest !== null && $from->lessThanOrEqualTo(CarbonImmutable::parse($latest))) {
                $from = CarbonImmutable::parse($latest)->addMicrosecond();
            }
            $from = $from->format('Y-m-d H:i:s.uP');
            (clone $target)->whereNull('valid_to')->update(['valid_to' => $from, 'updated_at' => now()]);
            foreach (range(1, 7) as $day) {
                DB::table('PRD_work_unit_schedule')->insert([
                    'use_standard_schedule' => $standard,
                    'work_unit_id' => $machineId,
                    'weekday' => $day,
                    'available_hours' => $data['hours'][$day],
                    'valid_from' => $from,
                    'description' => $data['description'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('produzione.calendari.index', array_filter(['scope' => $standard ? 'standard' : 'machine', 'work_unit_id' => $machineId]))->with('status', 'Nuova versione attiva. La versione precedente è conservata nello storico.');
    }
}
