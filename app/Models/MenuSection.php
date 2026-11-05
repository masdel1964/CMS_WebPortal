<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class MenuSection extends Model
{
    // "amministrazione" resta la chiave tecnica dell’area visualizzata come Supervisor.
    public const SYSTEM_KEYS = [
        "dashboard",
        "amministrazione",
    ];

    protected $fillable = [
        "key",
        "label",
        "sort_order",
        "is_admin_only",
        "is_active",
        "is_system",
        "module_id",
    ];

    protected $casts = [
        "sort_order" => "integer",
        "is_admin_only" => "boolean",
        "is_active" => "boolean",
        "is_system" => "boolean",
    ];

    public function module(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PortalModule::class, 'module_id');
    }

    // Carica le voci dell’area nell’ordine di visualizzazione.
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy("sort_order")->orderBy("label");
    }

    // Restituisce i gruppi associati al record.
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, "menu_section_user_group")->withTimestamps();
    }

    // Limita la ricerca ai record abilitati.
    public function scopeActive(Builder $query): Builder
    {
        $query->where('is_active', true);
        if (\Illuminate\Support\Facades\Schema::hasTable('portal_modules')) {
            $query->where(fn ($q) => $q->whereNull('module_id')->orWhereHas('module', fn ($m) => $m->where('is_active', true)->where('status', 'installed')->whereIn('code', array_keys(app(\App\Services\Modules\ModuleCatalog::class)->all()))));
        }
        return $query;
    }

    // Ordina i record secondo i criteri di visualizzazione.
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy("sort_order")->orderBy("label");
    }

    // Riordina le aree conservando la precedenza di quelle di sistema.
    public function moveToPosition(int $position): void
    {
        DB::transaction(function () use ($position) {
            $systemPriority = ["dashboard" => 1, "amministrazione" => 2];
            $sections = self::query()->ordered()->get();
            $systemSections = $sections
                ->filter(fn (self $section) => $section->isSystem())
                ->sortBy(fn (self $section) => $systemPriority[$section->key] ?? 100)
                ->values();
            $customSections = $sections
                ->reject(fn (self $section) => $section->isSystem() || $section->is($this))
                ->values();

            $customPosition = max(1, min($position - $systemSections->count(), $customSections->count() + 1));
            $customSections->splice($customPosition - 1, 0, [$this]);
            $orderedSections = $systemSections->concat($customSections)->values();

            foreach ($orderedSections as $index => $section) {
                $order = $index + 1;
                if ($section->sort_order !== $order) {
                    $section->forceFill(["sort_order" => $order])->save();
                }
            }
        });
    }

    // Riconosce gli elementi riservati alla struttura di sistema.
    public function isSystem(): bool
    {
        return $this->is_system || in_array($this->key, self::SYSTEM_KEYS, true);
    }
}
