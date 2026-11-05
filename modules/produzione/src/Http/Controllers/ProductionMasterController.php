<?php

namespace PortalModules\Produzione\Http\Controllers;

use App\Http\Controllers\Controller;

use App\Models\MenuItem;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Gestisce le quattro anagrafiche PRD tramite definizioni comuni e permessi dell’area. */
class ProductionMasterController extends Controller
{
    // Questa mappa genera anche le rotte: le chiavi non dipendono dalle etichette del menu.
    public static function definitions(): array
    {
        return [
            'reparti' => ['table' => 'PRD_area', 'title' => 'Reparti', 'parent' => 'site_id', 'parent_table' => 'sites', 'parent_label' => 'Stabilimento'],
            'centri-di-lavoro' => ['table' => 'PRD_work_center', 'title' => 'Centri di lavoro', 'parent' => 'area_id', 'parent_table' => 'PRD_area', 'parent_label' => 'Reparto'],
            'macchine' => ['table' => 'PRD_work_unit', 'title' => 'Macchine', 'parent' => 'area_id', 'parent_table' => 'PRD_area', 'parent_label' => 'Reparto'],
            'stati' => ['table' => 'PRD_state', 'title' => 'Stati macchina'],
        ];
    }

    // Non basta essere autenticati: voce, area e almeno un gruppo devono essere abilitati.
    private function definition(Request $request): array
    {
        $entity = $request->route('entity');
        $definition = self::definitions()[$entity] ?? null;
        abort_unless($definition, 404);
        $item = MenuItem::with('section.groups')->where('route_name', "produzione.$entity.index")->first();
        abort_unless($item?->is_active && $item->section?->is_active, 403);
        $groups = $request->user()->groups()->where('user_groups.is_active', true)->pluck('user_groups.id');
        abort_unless($item->section->groups->pluck('id')->intersect($groups)->isNotEmpty(), 403);

        return $definition + ['entity' => $entity];
    }

    public function index(Request $request)
    {
        $definition = $this->definition($request);
        $parents = collect();
        if (isset($definition['parent'])) {
            // Mostra il percorso completo per distinguere codici uguali in stabilimenti diversi.
            $parents = match ($definition['entity']) {
                'reparti' => DB::table('sites')->orderBy('name')->get(['id', 'name as label']),
                'centri-di-lavoro', 'macchine' => DB::table('PRD_area as a')->join('sites as s', 's.id', '=', 'a.site_id')
                    ->orderBy('s.name')->orderBy('a.code')->selectRaw("a.id, s.name || ' / ' || a.code || ' - ' || a.name AS label")->get(),

            };
        }
        $workCenters = collect();
        if ($definition['entity'] === 'macchine') {
            $workCenters = DB::table('PRD_work_center')->orderBy('code')->get(['id', 'area_id', 'code', 'name']);
        }
        $query = DB::table($definition['table']);
        $filterSites = collect();
        $filterAreas = collect();
        $filters = [];
        if ($definition['entity'] === 'reparti') {
            $filters = $request->validate(['site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')]]);
            $filterSites = DB::table('sites')->orderBy('name')->get(['id', 'name']);
            if (! empty($filters['site_id'])) {
                $query->where('site_id', $filters['site_id']);
            }
        }
        if (in_array($definition['entity'], ['macchine', 'centri-di-lavoro'], true)) {
            $areaExists = Rule::exists('PRD_area', 'id');
            if ($request->filled('site_id')) {
                $areaExists->where('site_id', $request->input('site_id'));
            }
            $filters = $request->validate([
                'site_id' => ['nullable', 'integer', Rule::exists('sites', 'id')],
                'area_id' => ['nullable', 'integer', $areaExists],
                'is_connected' => ['nullable', Rule::in(['0', '1'])],
            ]);
            $filterSites = DB::table('sites')->orderBy('name')->get(['id', 'name']);
            $filterAreas = DB::table('PRD_area as a')->join('sites as s', 's.id', '=', 'a.site_id')
                ->orderBy('s.name')->orderBy('a.name')
                ->selectRaw("a.id, a.site_id, s.name || ' / ' || a.name || ' (' || a.code || ')' as label")->get();
            if (! empty($filters['site_id'])) {
                $query->whereIn('area_id', DB::table('PRD_area')->select('id')->where('site_id', $filters['site_id']));
            }
            if (! empty($filters['area_id'])) {
                $query->where('area_id', $filters['area_id']);
            }
        }
        if ($definition['entity'] === 'macchine' && isset($filters['is_connected']) && $filters['is_connected'] !== '') {
            $query->where('is_connected', $filters['is_connected'] === '1');
        }
        $records = $query->orderBy('code')->paginate(25)->withQueryString();

        return view($definition['entity'] === 'stati' ? 'produzione::states-index' : 'produzione::index', compact('definition', 'parents', 'records', 'workCenters', 'filterSites', 'filterAreas', 'filters'));
    }

    // La validazione web anticipa gli stessi vincoli applicati dal database.
    private function validated(Request $request, array $definition, ?int $id = null): array
    {
        $unique = Rule::unique($definition['table'], 'code')->ignore($id);
        $rules = [
            'code' => ['required', 'string', 'max:50', $unique],
            'name' => ['required', 'string', 'max:'.($definition['entity'] === 'stati' ? '100' : '150')],
            'description' => ['nullable', 'string'],
            'is_active' => ['required', 'boolean'],
        ];
        if (isset($definition['parent'])) {
            $parent = $definition['parent'];
            $unique->where($parent, $request->input($parent));
            $rules[$parent] = ['required', 'integer', Rule::exists($definition['parent_table'], 'id')];
        }
        if ($definition['entity'] === 'macchine') {
            $rules['is_connected'] = ['required', 'boolean'];
            $rules['use_standard_schedule'] = ['required', 'boolean'];
            $rules['work_center_id'] = ['nullable', 'integer', Rule::exists('PRD_work_center', 'id')->where('area_id', $request->input('area_id'))];
            foreach (['manufacturer' => 150, 'model' => 150, 'serial_number' => 100] as $field => $length) {
                $rules[$field] = ['nullable', 'string', "max:$length"];
            }
            $rules['commissioned_on'] = ['nullable', 'date_format:Y-m-d'];
            $rules['decommissioned_on'] = ['nullable', 'date_format:Y-m-d'];
            if ($request->filled('commissioned_on')) {
                $rules['decommissioned_on'][] = 'after_or_equal:commissioned_on';
            }
            // Il codice macchina è univoco globalmente, non soltanto nel CdL.
            $rules['code'] = ['required', 'string', 'max:50', Rule::unique($definition['table'], 'code')->ignore($id)];
        }
        if ($definition['entity'] === 'stati') {
            $rules['color'] = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }

        return $request->validate($rules);
    }

    public function store(Request $request)
    {
        $definition = $this->definition($request);
        $data = $this->validated($request, $definition);

        return $this->save($definition, $data);
    }

    public function update(Request $request, int $record)
    {
        $definition = $this->definition($request);
        abort_unless(DB::table($definition['table'])->where('id', $record)->exists(), 404);
        $data = $this->validated($request, $definition, $record);

        return $this->save($definition, $data, $record);
    }

    // Converte gli errori referenziali/univoci in messaggi senza nascondere gli altri errori SQL.
    private function save(array $definition, array $data, ?int $id = null)
    {
        try {
            $data['updated_at'] = now();
            if ($id === null) {
                DB::table($definition['table'])->insert($data + ['created_at' => now()]);
            } else {
                DB::table($definition['table'])->where('id', $id)->update($data);
            }
        } catch (QueryException $exception) {
            if (! in_array($exception->getCode(), ['23503', '23505'], true)) {
                throw $exception;
            }
            return back()->withErrors(['production' => 'Codice già utilizzato o collegamento non valido. Verificare anche che il CdL appartenga al reparto e che non abbia macchine assegnate prima di spostarlo.'])->withInput();
        }

        return back()->with('status', $id === null ? 'Record creato.' : 'Record aggiornato.');
    }

    public function destroy(Request $request, int $record)
    {
        $definition = $this->definition($request);
        abort_unless(DB::table($definition['table'])->where('id', $record)->exists(), 404);
        try {
            DB::table($definition['table'])->where('id', $record)->delete();
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23503') {
                throw $exception;
            }
            return back()->withErrors(['production' => 'Impossibile eliminare il record: è utilizzato da altri dati. È possibile disabilitarlo.']);
        }

        return back()->with('status', 'Record eliminato.');
    }
}
