<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;

class UserGroup extends Model
{
    public const SUPERVISOR_KEY = "supervisor";
    public const GENERIC_KEY = "generico";

    protected $fillable = [
        "key",
        "name",
        "description",
        "is_active",
        "is_system",
    ];

    protected $casts = [
        "is_active" => "boolean",
        "is_system" => "boolean",
    ];

    // Collega il record agli utenti associati.
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, "user_group_user")->withTimestamps();
    }

    // Collega il gruppo alle aree di menu consentite.
    public function menuSections(): BelongsToMany
    {
        return $this->belongsToMany(MenuSection::class, "menu_section_user_group")->withTimestamps();
    }

    // Limita la ricerca ai record abilitati.
    public function scopeActive(Builder $query): Builder
    {
        return $query->where("is_active", true);
    }

    // Ordina i record secondo i criteri di visualizzazione.
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderByDesc("is_system")->orderBy("name")->orderBy("key");
    }

    // Riconosce gli elementi riservati alla struttura di sistema.
    public function isSystem(): bool
    {
        return $this->is_system || in_array($this->key, [self::SUPERVISOR_KEY, self::GENERIC_KEY], true);
    }

    // Mantiene i gruppi di sistema e sincronizza utenti e accessi standard.
    public static function syncSystemGroups(): void
    {
        $supervisorGroup = self::firstOrCreate(
            ["key" => self::SUPERVISOR_KEY],
            ["name" => "Supervisor"]
        );
        $genericGroup = self::firstOrCreate(
            ["key" => self::GENERIC_KEY],
            ["name" => "Generico"]
        );

        $supervisorGroup->forceFill([
            "name" => "Supervisor",
            "description" => "Gruppo di sistema per gli utenti amministratori.",
            "is_active" => true,
            "is_system" => true,
        ])->save();
        $genericGroup->forceFill([
            "name" => "Generico",
            "description" => "Gruppo di sistema per gli utenti generici.",
            "is_active" => true,
            "is_system" => true,
        ])->save();

        $supervisorUserIds = User::query()
            ->where(function (Builder $query) {
                $query->where("privilege_level", User::PRIVILEGE_ADMIN)
                    ->orWhere("name", User::SUPERVISOR_NAME);
            })
            ->pluck("id")
            ->all();
        $genericUserIds = User::query()
            ->where("privilege_level", User::PRIVILEGE_USER)
            ->where("name", "!=", User::SUPERVISOR_NAME)
            ->pluck("id")
            ->all();

        $supervisorGroup->users()->sync($supervisorUserIds);
        $genericGroup->users()->sync($genericUserIds);

        if (Schema::hasTable("menu_sections") && Schema::hasTable("menu_section_user_group")) {
            $supervisorGroup->menuSections()->sync(MenuSection::query()->pluck("id")->all());

            if ($dashboardId = MenuSection::query()->where("key", "dashboard")->value("id")) {
                $genericGroup->menuSections()->syncWithoutDetaching([$dashboardId]);
            }
        }
    }
}
