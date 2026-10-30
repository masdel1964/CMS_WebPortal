<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\SystemLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemLogWriter
{
    private const SENSITIVE_KEYS = [
        "password",
        "remember_token",
        "credentials",
        "link_username",
        "link_password",
    ];

    // Registra l’evento con utente e contesto di navigazione, senza bloccare l’operazione principale.
    public static function log(string $event, string $action, string $description, ?Model $model = null, array $properties = [], ?User $user = null): void
    {
        try {
            if (! Schema::hasTable("system_logs")) {
                return;
            }

            $user ??= Auth::user();
            $isConsole = app()->runningInConsole();
            $request = request();
            $systemUserName = $isConsole && ! $user ? "Utente di sistema" : null;
            $systemUserEmail = $isConsole && ! $user ? "sistema@local" : null;

            $menuContext = self::menuContext();

            SystemLog::create([
                "user_id" => $user?->id,
                "user_name" => $user?->name ?? $systemUserName,
                "user_email" => $user?->email ?? $systemUserEmail,
                "event" => $event,
                "action" => $action,
                "menu_area" => $properties["menu_area"] ?? $menuContext["area"],
                "menu_item" => $properties["menu_item"] ?? $menuContext["item"],
                "model_type" => $model ? $model::class : null,
                "table_name" => $model?->getTable() ?? ($properties["table_name"] ?? null),
                "record_id" => $model?->getKey() !== null ? (string) $model->getKey() : ($properties["record_id"] ?? null),
                "description" => $description,
                "properties" => self::cleanProperties($properties),
                "ip_address" => $request?->ip(),
                "user_agent" => $request?->userAgent(),
                "created_at" => now(),
            ]);
        } catch (Throwable) {
            // Il logging non deve bloccare l operazione applicativa principale.
        }
    }

    // Trasforma la modifica di un modello in una voce di audit.
    public static function recordModelEvent(string $event, Model $model): void
    {
        if ($model instanceof SystemLog) {
            return;
        }

        $label = self::modelLabel($model);
        $action = match ($event) {
            "created" => "record_created",
            "updated" => "record_updated",
            "deleted" => "record_deleted",
            default => "record_".$event,
        };
        $description = match ($event) {
            "created" => "Creato record in tabella ".$model->getTable()." (".$label.").",
            "updated" => "Aggiornato record in tabella ".$model->getTable()." (".$label.").",
            "deleted" => "Eliminato record da tabella ".$model->getTable()." (".$label.").",
            default => "Attivita su record in tabella ".$model->getTable()." (".$label.").",
        };

        self::log($event, $action, $description, $model, [
            "changes" => $event === "updated" ? $model->getChanges() : null,
            "original" => $event === "deleted" ? $model->getOriginal() : null,
            "attributes" => $event === "created" ? $model->getAttributes() : null,
        ]);
    }

    // Registra l’accesso dell’utente.
    public static function login(User $user): void
    {
        self::log("login", "user_login", "Login utente: ".$user->name.".", null, ["menu_area" => "Autenticazione", "menu_item" => "Login"], $user);
    }

    // Registra la chiusura della sessione.
    public static function logout(?User $user): void
    {
        self::log("logout", "user_logout", "Logout utente: ".($user?->name ?? "utente non identificato").".", null, ["menu_area" => "Autenticazione", "menu_item" => "Logout"], $user);
    }

    // Ricava area e voce di menu dalla rotta corrente.
    private static function menuContext(): array
    {
        $routeName = request()?->route()?->getName();

        if (! $routeName || ! Schema::hasTable("menu_items") || ! Schema::hasTable("menu_sections")) {
            return ["area" => null, "item" => null];
        }

        if ($routeName === "menu.contextual.show" && request()->route("menuItem") instanceof MenuItem) {
            $menuItem = request()->route("menuItem");

            return ["area" => $menuItem->section?->label, "item" => $menuItem->label];
        }

        $routeName = self::menuRouteAlias($routeName);
        $menuItems = MenuItem::query()
            ->with("section")
            ->whereNotNull("route_name")
            ->get();

        $menuItem = $menuItems->firstWhere("route_name", $routeName)
            ?? $menuItems->first(fn (MenuItem $item) => self::routeBelongsToMenuItem($routeName, $item->route_name));

        return [
            "area" => $menuItem?->section?->label,
            "item" => $menuItem?->label,
        ];
    }

    // Associa le rotte operative alla rispettiva pagina di gestione.
    private static function menuRouteAlias(string $routeName): string
    {
        foreach ([
            "menu.sections." => "aree.index",
            "menu.items." => "menu.index",
        ] as $prefix => $targetRoute) {
            if (str_starts_with($routeName, $prefix)) {
                return $targetRoute;
            }
        }

        return $routeName;
    }

    // Verifica se la rotta appartiene alla voce di menu.
    private static function routeBelongsToMenuItem(string $routeName, ?string $menuRouteName): bool
    {
        if (! $menuRouteName) {
            return false;
        }

        $menuPrefix = explode(".", $menuRouteName)[0] ?? $menuRouteName;

        return $routeName === $menuRouteName
            || str_starts_with($routeName, $menuRouteName.".")
            || str_starts_with($routeName, $menuPrefix.".");
    }

    // Sceglie un identificativo leggibile per il record registrato.
    private static function modelLabel(Model $model): string
    {
        foreach (["name", "label", "email", "key"] as $field) {
            if (filled($model->getAttribute($field))) {
                return (string) $model->getAttribute($field);
            }
        }

        return "ID ".($model->getKey() ?? "n/d");
    }

    // Prepara le proprietà dell’evento escludendo i valori nulli.
    private static function cleanProperties(array $properties): array
    {
        return collect($properties)
            ->filter(fn ($value) => $value !== null)
            ->map(fn ($value) => is_array($value) ? self::cleanArray($value) : $value)
            ->all();
    }

    // Rimuove ricorsivamente i campi sensibili dai dati di audit.
    private static function cleanArray(array $values): array
    {
        return collect($values)
            ->reject(fn ($value, $key) => in_array((string) $key, self::SENSITIVE_KEYS, true))
            ->map(fn ($value) => is_array($value) ? self::cleanArray($value) : $value)
            ->all();
    }
}