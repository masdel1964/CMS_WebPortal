<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SiteController extends Controller
{
    // Elenca gli stabilimenti con il numero di utenti associati.
    public function index(): View
    {
        $sites = Site::query()->withCount("users")
            ->orderByDesc("is_headquarters")
            ->orderBy("name")
            ->get();

        return view("stabilimenti.index", compact("sites"));
    }

    // Crea uno stabilimento e gestisce l’unicità della sede principale.
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSite($request);

        DB::transaction(function () use ($validated) {
            $isHeadquarters = (bool) ($validated["is_headquarters"] ?? false) || ! Site::query()->exists();
            if ($isHeadquarters) {
                Site::query()->update(["is_headquarters" => false]);
            }
            Site::create($validated + ["is_headquarters" => $isHeadquarters]);
        });

        Cache::forget("dashboard.weather");

        return back()->with("status", "Stabilimento creato.");
    }

    // Aggiorna i dati della sede e invalida la relativa cache meteo.
    public function update(Request $request, Site $site): RedirectResponse
    {
        $validated = $this->validateSite($request);

        DB::transaction(function () use ($site, $validated) {
            $isHeadquarters = (bool) ($validated["is_headquarters"] ?? false);
            if ($isHeadquarters) {
                Site::query()->whereKeyNot($site->id)->update(["is_headquarters" => false]);
            }
            $site->update($validated + ["is_headquarters" => $isHeadquarters]);

            if (! Site::query()->where("is_headquarters", true)->exists()) {
                $site->forceFill(["is_headquarters" => true])->save();
            }
        });

        Cache::forget("dashboard.weather.site.".$site->id);

        return back()->with("status", "Stabilimento aggiornato.");
    }

    // Elimina una sede solo se non è principale e non ha utenti associati.
    public function destroy(Site $site): RedirectResponse
    {
        if ($site->is_headquarters) {
            return back()->withErrors(["site" => "Lo stabilimento head quarter non puo essere eliminato."]);
        }
        if ($site->users()->exists()) {
            return back()->withErrors(["site" => "Assegna prima gli utenti dello stabilimento a un'altra sede."]);
        }

        $site->delete();

        return back()->with("status", "Stabilimento eliminato.");
    }

    // Controlla indirizzo, coordinate e opzioni della sede.
    private function validateSite(Request $request): array
    {
        return $request->validate([
            "name" => ["required", "string", "max:255"],
            "street" => ["required", "string", "max:255"],
            "city" => ["required", "string", "max:120"],
            "postal_code" => ["required", "string", "max:10"],
            "province" => ["required", "string", "max:100"],
            "latitude" => ["required", "numeric", "between:-90,90"],
            "longitude" => ["required", "numeric", "between:-180,180"],
            "is_headquarters" => ["sometimes", "boolean"],
        ]);
    }
}
