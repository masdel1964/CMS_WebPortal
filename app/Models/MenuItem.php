<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class MenuItem extends Model
{
    protected $fillable = [
        "menu_section_id",
        "label",
        "route_name",
        "url",
        "sort_order",
        "is_active",
    ];

    protected $casts = [
        "menu_section_id" => "integer",
        "sort_order" => "integer",
        "is_active" => "boolean",
    ];

    // Collega la voce alla sua area di menu.
    public function section(): BelongsTo
    {
        return $this->belongsTo(MenuSection::class, "menu_section_id");
    }

    // Limita la ricerca ai record abilitati.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where("is_active", true);
    }

    // Ordina i record secondo i criteri di visualizzazione.
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy("sort_order")->orderBy("label");
    }

    // Sposta la voce e aggiorna l’ordine degli elementi nella destinazione.
    public function moveToPosition(int $menuSectionId, int $position): void
    {
        DB::transaction(function () use ($menuSectionId, $position) {
            $this->forceFill(["menu_section_id" => $menuSectionId])->save();
            $items = self::query()
                ->where("menu_section_id", $menuSectionId)
                ->ordered()
                ->get()
                ->reject(fn (self $item) => $item->is($this))
                ->values();
            $position = max(1, min($position, $items->count() + 1));
            $items->splice($position - 1, 0, [$this]);

            foreach ($items as $index => $item) {
                $order = $index + 1;
                if ($item->sort_order !== $order) {
                    $item->forceFill(["sort_order" => $order])->save();
                }
            }
        });
    }

    // Ricompone la numerazione delle voci di un’area.
    public static function normalizeSection(int $menuSectionId): void
    {
        self::query()->where("menu_section_id", $menuSectionId)->ordered()->get()
            ->each(function (self $item, int $index) {
                $order = $index + 1;
                if ($item->sort_order !== $order) {
                    $item->forceFill(["sort_order" => $order])->save();
                }
            });
    }

    // Genera un identificativo che non collide con rotte o voci esistenti.
    public static function uniqueGeneratedRouteName(string $label, ?int $ignoreId = null): string
    {
        $base = Str::slug($label) ?: "pagina";
        $candidate = $base.".index";
        $suffix = 1;

        while (Route::has($candidate) || self::query()->where("route_name", $candidate)->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))->exists()) {
            $candidate = $base."-".$suffix.".index";
            $suffix++;
        }

        return $candidate;
    }

    // Riconosce le voci che aprono una pagina contestuale generata.
    public function usesGeneratedPage(): bool
    {
        return filled($this->route_name) && ! Route::has($this->route_name) && ($this->url === null || $this->url === "#");
    }

    // Determina il collegamento della voce, inclusi URL personalizzati e pagine contestuali.
    public function href(): string
    {
        if ($this->usesGeneratedPage()) {
            return route("menu.contextual.show", $this);
        }
        if ($this->route_name && Route::has($this->route_name)) {
            $namedRoute = Route::getRoutes()->getByName($this->route_name);
            if ($namedRoute && $namedRoute->parameterNames() === []) {
                return route($this->route_name);
            }
        }

        return $this->url ?: "#";
    }

    // Verifica se la richiesta corrente corrisponde alla voce.
    public function isCurrent(): bool
    {
        if ($this->usesGeneratedPage()) {
            return request()->routeIs("menu.contextual.show") && request()->route("menuItem")?->is($this);
        }
        if ($this->route_name) {
            return request()->routeIs($this->route_name) || request()->routeIs($this->route_name.".*");
        }

        return $this->url !== "#" && request()->fullUrlIs($this->url);
    }
}
