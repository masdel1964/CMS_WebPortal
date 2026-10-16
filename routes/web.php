<?php

use App\Jobs\ScanMachines;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MachineDashboardController;
use App\Http\Controllers\MachineConfigurationController;
use App\Http\Controllers\SiteController;
use App\Models\MenuItem;
use App\Models\MenuSection;
use App\Models\SystemLog;
use App\Models\AppSetting;
use App\Models\User;
use App\Models\UserGroup;
use App\Models\Site;
use App\Services\ExpiredGenericSessionPruner;
use App\Services\SystemLogWriter;
use App\Services\PortalDataResetter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Mostra la pagina iniziale pubblica.
Route::get("/", function () {
    return view("welcome");
});

// Monitoraggio pubblico delle macchine, senza autenticazione.
Route::get("/stato-macchine", [MachineDashboardController::class, "publicIndex"])
    ->name("stato-macchine.index");
Route::get("/stato-macchine/status", [MachineDashboardController::class, "publicStatus"])
    ->name("stato-macchine.status");

// Mostra la dashboard con meteo della sede e widget abilitati.
Route::get("/dashboard", function () {
    $dashboardWidgets = AppSetting::dashboardWidgets();
    $site = request()->user()?->site ?: Site::headquarters();
    $location = $site?->weatherLabel() ?? config("services.weather.location", "Roma");
    $latitude = $site?->latitude ?? config("services.weather.latitude", 41.9028);
    $longitude = $site?->longitude ?? config("services.weather.longitude", 12.4964);
    $weather = ["available" => false, "location" => $location, "message" => "Meteo non disponibile"];

    if ($dashboardWidgets["weather"] ?? true) {
        $cacheKey = $site ? "dashboard.weather.site.".$site->id : "dashboard.weather";
        $weather = Cache::remember($cacheKey, now()->addMinutes(20), function () use ($location, $latitude, $longitude) {

        try {
            $response = Http::timeout(4)->get("https://api.open-meteo.com/v1/forecast", [
                "latitude" => $latitude,
                "longitude" => $longitude,
                "current_weather" => true,
                "timezone" => config("app.timezone", "Europe/Rome"),
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException("Servizio meteo non disponibile.");
            }

            $current = $response->json("current_weather");

            if (! is_array($current)) {
                throw new \RuntimeException("Risposta meteo non valida.");
            }

            $weatherLabels = [
                0 => "Sereno", 1 => "Prevalentemente sereno", 2 => "Parzialmente nuvoloso", 3 => "Coperto",
                45 => "Nebbia", 48 => "Nebbia con brina", 51 => "Pioviggine leggera", 53 => "Pioviggine",
                55 => "Pioviggine intensa", 61 => "Pioggia leggera", 63 => "Pioggia", 65 => "Pioggia intensa",
                71 => "Neve leggera", 73 => "Neve", 75 => "Neve intensa", 80 => "Rovesci leggeri",
                81 => "Rovesci", 82 => "Rovesci intensi", 95 => "Temporale", 96 => "Temporale con grandine",
                99 => "Temporale con grandine intensa",
            ];

            $code = (int) ($current["weathercode"] ?? -1);

            return [
                "available" => true,
                "location" => $location,
                "temperature" => round((float) ($current["temperature"] ?? 0)),
                "condition" => $weatherLabels[$code] ?? "Dato meteo disponibile",
                "wind" => round((float) ($current["windspeed"] ?? 0)),
                "updated_at" => $current["time"] ?? null,
            ];
        } catch (\Throwable $exception) {
            return [
                "available" => false,
                "location" => $location,
                "message" => "Meteo non disponibile",
            ];
        }
        });
    }

    $user = request()->user();
    $supervisorUsesDefaultPassword = $user?->isSupervisor()
        && Hash::check("12345678", $user->password);

    return view("dashboard", compact("weather", "dashboardWidgets", "supervisorUsesDefaultPassword"));
})->middleware(["auth", "verified"])->name("dashboard");

// Richiede una sessione autenticata per le funzioni del portale.
Route::middleware("auth")->group(function () {
    require __DIR__."/prints.php";

    // Mostra il monitoraggio delle macchine.
    Route::get("/dashboard-machines", [MachineDashboardController::class, "index"])
        ->name("dashboard-machines.index");
    // Mostra lo stato aggiornato delle macchine.
    Route::get("/dashboard-machines/status", [MachineDashboardController::class, "status"])
        ->name("dashboard-machines.status");
    // Aggiorna la frequenza di scansione delle macchine.
    Route::patch("/configurazione-macchine/polling", [MachineConfigurationController::class, "updatePolling"])
        ->name("machine-configuration.polling");
    // Espone le operazioni previste per la configurazione delle macchine OPC UA.
    Route::resource("/configurazione-macchine", MachineConfigurationController::class)
        ->only(["index", "store", "update", "destroy"])
        ->parameters(["configurazione-macchine" => "machine"])
        ->names("machine-configuration");

    // Mostra la pagina contestuale verificando le abilitazioni del gruppo.
    Route::get("/aree/voci/{menuItem}", function (MenuItem $menuItem) {
        $menuItem->load("section.groups");
        abort_unless($menuItem->is_active && $menuItem->section?->is_active && ! $menuItem->section?->isSystem(), 404);

        $userGroupIds = request()->user()->groups()->where("user_groups.is_active", true)->pluck("user_groups.id");
        abort_unless($menuItem->section->groups->pluck("id")->intersect($userGroupIds)->isNotEmpty(), 403);

        return view("menu.contextual-page", compact("menuItem"));
    })->name("menu.contextual.show");

    // Mostra le informazioni generali del portale.
    Route::get("/info", function () {
        return view("info.index");
    })->name("info.index");

    // Mostra le tabelle del database di scambio configurato.
    Route::get("/prova/database-secondario/tabelle", function () {
        $exchangeDatabase = AppSetting::exchangeDatabaseConfig();
        $tables = collect();
        $connectionError = null;

        if (! ($exchangeDatabase["enabled"] ?? false)) {
            return view("prova.database-secondario-tabelle", compact("exchangeDatabase", "tables", "connectionError"));
        }

        $driver = $exchangeDatabase["driver"] ?? "pgsql";
        $connection = [
            "driver" => $driver,
            "host" => trim($exchangeDatabase["host"] ?? ""),
            "port" => $exchangeDatabase["port"] ?: null,
            "database" => trim($exchangeDatabase["database"] ?? ""),
            "username" => trim($exchangeDatabase["username"] ?? ""),
            "password" => $exchangeDatabase["password"] ?? "",
            "charset" => "utf8",
            "prefix" => "",
            "prefix_indexes" => true,
        ];

        if ($driver === "sqlite") {
            $connection["database"] = $connection["host"] ?: $connection["database"];
            unset($connection["host"], $connection["port"], $connection["username"], $connection["password"], $connection["charset"], $connection["prefix_indexes"]);
        } elseif ($driver === "mysql") {
            $connection["port"] = $connection["port"] ?: "3306";
            $connection["charset"] = "utf8mb4";
            $connection["collation"] = "utf8mb4_unicode_ci";
            $connection["strict"] = true;
            $connection["engine"] = null;
        } elseif ($driver === "pgsql") {
            $connection["port"] = $connection["port"] ?: "5432";
            $connection["search_path"] = "public";
            $connection["sslmode"] = "prefer";
        } elseif ($driver === "sqlsrv") {
            $connection["port"] = $connection["port"] ?: "1433";
            $connection["encrypt"] = ($exchangeDatabase["sqlsrv_encrypt"] ?? true) ? "yes" : "no";
            $connection["trust_server_certificate"] = ($exchangeDatabase["sqlsrv_trust_certificate"] ?? true) ? "true" : "false";
        }

        try {
            DB::purge("exchange_tables");
            config(["database.connections.exchange_tables" => $connection]);
            $database = DB::connection("exchange_tables");

            $tables = match ($driver) {
                "pgsql" => collect($database->select(
                    "select table_schema as schema_name, table_name, table_type from information_schema.tables where table_schema not in ('pg_catalog', 'information_schema') order by table_schema, table_name"
                )),
                "mysql" => collect($database->select(
                    "select table_schema as schema_name, table_name, table_type from information_schema.tables where table_schema = database() order by table_name"
                )),
                "sqlsrv" => collect($database->select(
                    "select table_schema as schema_name, table_name, table_type from information_schema.tables where table_type in ('BASE TABLE', 'VIEW') order by table_schema, table_name"
                )),
                "sqlite" => collect($database->select(
                    "select '' as schema_name, name as table_name, upper(type) as table_type from sqlite_master where type in ('table', 'view') and name not like 'sqlite_%' order by type, name"
                )),
                default => collect(),
            };

            DB::disconnect("exchange_tables");
        } catch (\Throwable $exception) {
            DB::purge("exchange_tables");
            $connectionError = $exception->getMessage();
        }

        return view("prova.database-secondario-tabelle", compact("exchangeDatabase", "tables", "connectionError"));
    })->middleware("admin")->name("prova.database-secondario.tabelle");
    // Protegge le funzioni riservate all’amministrazione.
    Route::middleware("admin")->group(function () {
        // Espone le operazioni previste per gli stabilimenti e la sede principale.
        Route::resource("/stabilimenti", SiteController::class)
            ->only(["index", "store", "update", "destroy"])
            ->parameters(["stabilimenti" => "site"])
            ->names("stabilimenti");

        // Mostra le opzioni di navigazione e palette.
        Route::get("/layout", function () {
            return view("layout.index", [
                "layout" => AppSetting::layoutSettings(),
                "navigations" => AppSetting::layoutNavigations(),
                "palettes" => AppSetting::layoutPalettes(),
            ]);
        })->name("layout.index");

        // Aggiorna le opzioni di navigazione e palette.
        Route::patch("/layout", function (Request $request) {
            $validated = $request->validate([
                "navigation" => ["required", "string", "in:".implode(",", array_keys(AppSetting::layoutNavigations()))],
                "palette" => ["required", "string", "in:".implode(",", array_keys(AppSetting::layoutPalettes()))],
            ]);

            DB::transaction(function () use ($validated) {
                AppSetting::setValue(AppSetting::LAYOUT_NAVIGATION_KEY, $validated["navigation"]);
                AppSetting::setValue(AppSetting::LAYOUT_PALETTE_KEY, $validated["palette"]);
            });

            return back()->with("status", "Layout aggiornato.");
        })->name("layout.update");

        // Ripristina navigazione e palette predefinite.
        Route::delete("/layout", function () {
            DB::transaction(function () {
                AppSetting::setValue(AppSetting::LAYOUT_NAVIGATION_KEY, AppSetting::DEFAULT_LAYOUT_NAVIGATION);
                AppSetting::setValue(AppSetting::LAYOUT_PALETTE_KEY, AppSetting::DEFAULT_LAYOUT_PALETTE);
            });

            return back()->with("status", "Layout predefinito ripristinato.");
        })->name("layout.reset");

        // Mostra le versioni dei componenti e delle librerie.
        Route::get("/info-system", function () {
            $composerPackages = collect(\Composer\InstalledVersions::getInstalledPackages())
                ->map(fn (string $name) => [
                    "name" => $name,
                    "version" => \Composer\InstalledVersions::getPrettyVersion($name)
                        ?? \Composer\InstalledVersions::getVersion($name)
                        ?? "-",
                ])
                ->sortBy("name", SORT_NATURAL | SORT_FLAG_CASE)
                ->values();

            $npmPackages = collect();
            $packageLockPath = base_path("package-lock.json");

            if (is_file($packageLockPath)) {
                $packageLock = json_decode((string) file_get_contents($packageLockPath), true);

                $npmPackages = collect($packageLock["packages"] ?? [])
                    ->reject(fn (array $package, string $path) => $path === "" || ! isset($package["version"]))
                    ->map(function (array $package, string $path) {
                        $name = preg_replace("#^.*node_modules/#", "", $path);

                        return [
                            "name" => $package["name"] ?? $name,
                            "version" => $package["version"],
                            "development" => (bool) ($package["dev"] ?? false),
                        ];
                    })
                    ->unique(fn (array $package) => $package["name"]."@".$package["version"])
                    ->sortBy([["name", "asc"], ["version", "asc"]])
                    ->values();
            }

            return view("info-system.index", [
                "laravelVersion" => app()->version(),
                "phpVersion" => PHP_VERSION,
                "composerPackages" => $composerPackages,
                "npmPackages" => $npmPackages,
            ]);
        })->name("info-system.index");

        // Applica i filtri comuni alla consultazione e all’esportazione degli utenti.
        $filteredUsers = function (Request $request) {
            $query = User::query()
                ->orderByRaw("CASE WHEN name = ? THEN 0 ELSE 1 END", [User::SUPERVISOR_NAME])
                ->orderBy("name")
                ->orderBy("email");

            if (filled($request->string("q")->toString())) {
                $search = $request->string("q")->toString();
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where("name", "like", "%".$search."%")
                        ->orWhere("email", "like", "%".$search."%");
                });
            }

            if (in_array($request->string("auth_source")->toString(), [User::AUTH_SOURCE_LOCAL, User::AUTH_SOURCE_LDAP], true)) {
                $query->where("auth_source", $request->string("auth_source")->toString());
            }

            if (in_array($request->string("status")->toString(), ["active", "inactive"], true)) {
                $query->where("is_active", $request->string("status")->toString() === "active");
            }

            if (in_array($request->string("privilege")->toString(), ["admin", "user"], true)) {
                $query->where("privilege_level", $request->string("privilege")->toString() === "admin" ? User::PRIVILEGE_ADMIN : User::PRIVILEGE_USER);
            }

            return $query;
        };

        // Mostra gli account e la loro configurazione.
        Route::get("/utenti", function (Request $request) use ($filteredUsers) {
            $perPage = (int) $request->query("per_page", 30);
            if (! in_array($perPage, [15, 30, 50, 100], true)) {
                $perPage = 30;
            }

            $users = $filteredUsers($request)->with("site")
                ->paginate($perPage)
                ->withQueryString();
            $totalUsers = User::count();
            $authMode = AppSetting::authMode();
            $sites = Site::query()->orderByDesc("is_headquarters")->orderBy("name")->get();

            return view("utenti.index", compact("users", "totalUsers", "authMode", "perPage", "sites"));
        })->name("utenti.index");

        // Esporta l’elenco degli utenti con i filtri applicati.
        Route::get("/utenti/export", function (Request $request) use ($filteredUsers) {
            $filename = "utenti-".now()->format("Ymd-His").".csv";

            return response()->streamDownload(function () use ($request, $filteredUsers) {
                $output = fopen("php://output", "w");
                fwrite($output, chr(239).chr(187).chr(191));
                fputcsv($output, ["Nome", "Email", "Stabilimento", "Privilegio", "Origine", "Stato", "Creato", "Aggiornato"], ";");

                $filteredUsers($request)->chunk(500, function ($users) use ($output) {
                    foreach ($users as $user) {
                        fputcsv($output, [
                            $user->name,
                            $user->email,
                            $user->site?->name ?? "-",
                            $user->privilege_level === User::PRIVILEGE_ADMIN ? "Amministratore" : "Utente generico",
                            $user->auth_source === User::AUTH_SOURCE_LDAP ? "LDAP" : "Locale",
                            $user->is_active ? "Abilitato" : "Disabilitato",
                            $user->created_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s"),
                            $user->updated_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s"),
                        ], ";");
                    }
                });

                fclose($output);
            }, $filename, ["Content-Type" => "text/csv; charset=UTF-8"]);
        })->name("utenti.export");

        // Gestisce gli account e la loro configurazione.
        Route::post("/utenti", function (Request $request) {
            if (AppSetting::authMode() === AppSetting::AUTH_MODE_LDAP) {
                return back()->withErrors(["auth_mode" => "La creazione di utenti locali e disabilitata quando l autenticazione e solo LDAP."]);
            }

            $validated = $request->validate([
                "name" => ["required", "string", "max:255"],
                "email" => ["required", "email", "max:255", "unique:users,email"],
                "password" => ["required", "string", "min:8"],
                "privilege_level" => ["required", "integer", "in:0,1"],
                "site_id" => ["nullable", "integer", "exists:sites,id"],
            ]);

            if (strtolower($validated["name"]) === User::SUPERVISOR_NAME) {
                return back()->withErrors(["name" => "Il nome supervisor e riservato all utente predefinito."])->withInput();
            }

            User::create([
                "name" => $validated["name"],
                "email" => $validated["email"],
                "email_verified_at" => now(),
                "password" => Hash::make($validated["password"]),
                "privilege_level" => (int) $validated["privilege_level"],
                "auth_source" => User::AUTH_SOURCE_LOCAL,
                "is_active" => true,
                "site_id" => $validated["site_id"] ?? Site::headquarters()?->id,
            ]);
            UserGroup::syncSystemGroups();

            return back()->with("status", "Utente creato.");
        })->name("utenti.store");

        // Aggiorna i dati dell’utente selezionato.
        Route::patch("/utenti/{user}", function (Request $request, User $user) {
            if ($user->isSupervisor()) {
                return back()->withErrors(["user" => "L utente supervisor predefinito non puo essere modificato."]);
            }

            $validated = $request->validate([
                "name" => ["required", "string", "max:255"],
                "email" => ["required", "email", "max:255", "unique:users,email,".$user->id],
                "password" => ["nullable", "string", "min:8"],
                "privilege_level" => ["required", "integer", "in:0,1"],
                "site_id" => ["required", "integer", "exists:sites,id"],
            ]);

            if (strtolower($validated["name"]) === User::SUPERVISOR_NAME) {
                return back()->withErrors(["name" => "Il nome supervisor e riservato all utente predefinito."])->withInput();
            }

            $newLevel = (int) $validated["privilege_level"];
            if ($user->privilege_level === User::PRIVILEGE_ADMIN && $newLevel !== User::PRIVILEGE_ADMIN && User::where("privilege_level", User::PRIVILEGE_ADMIN)->count() <= 1) {
                return back()->withErrors(["privilege_level" => "Deve restare almeno un amministratore."]);
            }

            $data = [
                "name" => $validated["name"],
                "email" => $validated["email"],
                "privilege_level" => $newLevel,
                "site_id" => $validated["site_id"],
            ];

            if (filled($validated["password"] ?? null)) {
                $data["password"] = Hash::make($validated["password"]);
            }

            $user->forceFill($data)->save();
            UserGroup::syncSystemGroups();

            return back()->with("status", "Utente aggiornato.");
        })->name("utenti.update");

        // Aggiorna la password dell’account supervisor.
        Route::patch("/utenti/{user}/supervisor-password", function (Request $request, User $user) {
            if (! $user->isSupervisor()) {
                abort(404);
            }

            $validated = $request->validate([
                "password" => ["required", "string", "min:8"],
            ]);

            $user->forceFill([
                "password" => Hash::make($validated["password"]),
                "auth_source" => User::AUTH_SOURCE_LOCAL,
                "privilege_level" => User::PRIVILEGE_ADMIN,
            ])->save();
            UserGroup::syncSystemGroups();

            return back()->with("status", "Password supervisor aggiornata.");
        })->name("utenti.supervisor-password");

        // Aggiorna la sede assegnata al supervisor.
        Route::patch("/utenti/{user}/supervisor-stabilimento", function (Request $request, User $user) {
            if (! $user->isSupervisor()) {
                abort(404);
            }

            $validated = $request->validate([
                "site_id" => ["required", "integer", "exists:sites,id"],
            ]);

            $user->forceFill(["site_id" => $validated["site_id"]])->save();

            return back()->with("status", "Stabilimento del supervisor aggiornato.");
        })->name("utenti.supervisor-site");

        // Aggiorna l’abilitazione dell’account.
        Route::patch("/utenti/{user}/stato", function (Request $request, User $user) {
            if ($user->isSupervisor()) {
                return back()->withErrors(["user" => "L utente supervisor predefinito non puo essere disabilitato."]);
            }

            if ($user->id === $request->user()?->id) {
                return back()->withErrors(["user" => "Non puoi disabilitare l utente con cui sei attualmente loggato."]);
            }

            $validated = $request->validate([
                "is_active" => ["required", "boolean"],
            ]);

            $isActive = (bool) $validated["is_active"];

            if (! $isActive && $user->privilege_level === User::PRIVILEGE_ADMIN && User::where("privilege_level", User::PRIVILEGE_ADMIN)->where("is_active", true)->whereKeyNot($user->id)->count() < 1) {
                return back()->withErrors(["user" => "Deve restare almeno un amministratore attivo."]);
            }

            $user->forceFill(["is_active" => $isActive])->save();

            if (! $isActive) {
                DB::table("sessions")->where("user_id", $user->id)->delete();
            }

            UserGroup::syncSystemGroups();

            return back()->with("status", $isActive ? "Utente abilitato." : "Utente disabilitato.");
        })->name("utenti.stato");
        // Elimina i dati dell’utente selezionato.
        Route::delete("/utenti/{user}", function (User $user) {
            if ($user->isSupervisor()) {
                return back()->withErrors(["user" => "L utente supervisor predefinito non puo essere cancellato."]);
            }

            if ($user->privilege_level === User::PRIVILEGE_ADMIN && User::where("privilege_level", User::PRIVILEGE_ADMIN)->count() <= 1) {
                return back()->withErrors(["user" => "Deve restare almeno un amministratore."]);
            }

            DB::table("sessions")->where("user_id", $user->id)->delete();
            $user->delete();
            UserGroup::syncSystemGroups();

            return back()->with("status", "Utente cancellato.");
        })->name("utenti.destroy");

        // Aggiorna il livello di privilegio dell’account.
        Route::patch("/utenti/{user}/privilegio", function (Request $request, User $user) {
            $validated = $request->validate([
                "privilege_level" => ["required", "integer", "in:0,1"],
            ]);

            $newLevel = (int) $validated["privilege_level"];

            if ($user->isSupervisor()) {
                $user->forceFill(["privilege_level" => User::PRIVILEGE_ADMIN])->save();

                return back()->withErrors([
                    "privilege_level" => "Il privilegio dell utente supervisor non puo essere modificato.",
                ]);
            }

            if ($user->privilege_level === User::PRIVILEGE_ADMIN && $newLevel !== User::PRIVILEGE_ADMIN && User::where("privilege_level", User::PRIVILEGE_ADMIN)->count() <= 1) {
                return back()->withErrors([
                    "privilege_level" => "Deve restare almeno un amministratore.",
                ]);
            }

            $user->forceFill(["privilege_level" => $newLevel])->save();
            UserGroup::syncSystemGroups();

            return back()->with("status", "Livello privilegi aggiornato.");
        })->name("utenti.privilegio");

        // Reindirizza il vecchio collegamento alla configurazione generale.
        Route::get("/autenticazione", function () {
            return redirect()->route("configurazione.index");
        })->name("autenticazione.index");

        // Reindirizza il precedente modulo di autenticazione alla configurazione generale.
        Route::patch("/autenticazione", function () {
            return redirect()->route("configurazione.index");
        })->name("autenticazione.update");

        // Mostra le impostazioni generali del portale.
        Route::get("/configurazione", function () {
            $authMode = AppSetting::authMode();
            $modes = AppSetting::authModes();
            $sessionTimeoutMinutes = AppSetting::sessionTimeoutMinutes();
            $multipleSessionsAllowed = AppSetting::allowsMultipleSessions();
            $organizationName = AppSetting::organizationName();
            $organizationMailFrom = AppSetting::organizationMailFrom();
            $smtp = AppSetting::smtpConfig();
            $organizationLogoPath = AppSetting::organizationLogoPath();
            $printsEnabled = AppSetting::printsEnabled();
            $dashboardWidgets = AppSetting::dashboardWidgets();
            $publicDashboard = AppSetting::publicDashboardSettings();
            $exchangeDatabase = AppSetting::exchangeDatabaseConfig();
            $exchangeDatabaseDrivers = AppSetting::exchangeDatabaseDrivers();
            $exchangeDatabaseDefaultPorts = AppSetting::exchangeDatabaseDefaultPorts();

            return view("configurazione.index", compact("authMode", "modes", "sessionTimeoutMinutes", "multipleSessionsAllowed", "organizationName", "organizationMailFrom", "smtp", "organizationLogoPath", "printsEnabled", "dashboardWidgets", "publicDashboard", "exchangeDatabase", "exchangeDatabaseDrivers", "exchangeDatabaseDefaultPorts"));
        })->name("configurazione.index");

        // Aggiorna le impostazioni generali del portale.
        Route::patch("/configurazione", function (Request $request) {
            $validated = $request->validate([
                "auth_mode" => ["required", "string", "in:".implode(",", array_keys(AppSetting::authModes()))],
                "session_timeout_minutes" => [
                    "required",
                    "integer",
                    "min:".AppSetting::MIN_SESSION_TIMEOUT_MINUTES,
                    "max:".AppSetting::MAX_SESSION_TIMEOUT_MINUTES,
                ],
                "session_multiple_allowed" => ["required", "boolean"],
                "prints_enabled" => ["required", "boolean"],
                "exchange_database_enabled" => ["required", "boolean"],
                "exchange_database_driver" => ["required", "string", "in:".implode(",", array_keys(AppSetting::exchangeDatabaseDrivers()))],
                "exchange_database_host" => ["nullable", "string", "max:255"],
                "exchange_database_port" => ["nullable", "integer", "min:1", "max:65535"],
                "exchange_database_database" => ["nullable", "string", "max:255"],
                "exchange_database_username" => ["nullable", "string", "max:255"],
                "exchange_database_password" => ["nullable", "string", "max:255"],
                "exchange_database_sqlsrv_encrypt" => ["required", "boolean"],
                "exchange_database_sqlsrv_trust_certificate" => ["required", "boolean"],
                "check_exchange_database" => ["nullable", "boolean"],
                "public_pagination_enabled" => ["sometimes", "boolean"],
                "public_pagination_seconds" => ["sometimes", "integer", "min:5", "max:300"],
                "public_pagination_indicator" => ["sometimes", "boolean"],
                "dashboard_widget_date" => ["required", "boolean"],
                "dashboard_widget_weather" => ["required", "boolean"],
                "dashboard_widget_summary" => ["required", "boolean"],
                "dashboard_widget_quick_actions" => ["required", "boolean"],
                "dashboard_widget_profile" => ["required", "boolean"],
                "organization_name" => ["required", "string", "max:255"],
                "organization_mail_from" => ["nullable", "required_if:smtp_enabled,1", "email", "max:255"],
                "smtp_enabled" => ["required", "boolean"],
                "smtp_host" => ["nullable", "required_if:smtp_enabled,1", "string", "max:255"],
                "smtp_port" => ["nullable", "required_if:smtp_enabled,1", "integer", "min:1", "max:65535"],
                "smtp_scheme" => ["required", "string", "in:tls,ssl"],
                "smtp_username" => ["nullable", "string", "max:255"],
                "smtp_password" => ["nullable", "string", "max:255"],
                "send_smtp_test" => ["nullable", "boolean"],
                "smtp_test_recipient" => ["nullable", "required_if:send_smtp_test,1", "email", "max:255"],
                "organization_welcome_text" => ["nullable", "string", "max:2000"],
                "organization_logo" => ["nullable", "file", "mimes:png,jpg,jpeg,webp,svg", "mimetypes:image/png,image/jpeg,image/pjpeg,image/webp,image/svg+xml,text/xml,application/xml", "max:2048"],
            ]);

            AppSetting::setValue(AppSetting::AUTH_MODE_KEY, $validated["auth_mode"]);
            AppSetting::setValue(AppSetting::SESSION_TIMEOUT_MINUTES_KEY, (string) $validated["session_timeout_minutes"]);
            AppSetting::setValue(AppSetting::SESSION_MULTIPLE_ALLOWED_KEY, $validated["session_multiple_allowed"] ? "1" : "0");
            AppSetting::setValue(AppSetting::PRINTS_ENABLED_KEY, $validated["prints_enabled"] ? "1" : "0");
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_ENABLED_KEY, $validated["exchange_database_enabled"] ? "1" : "0");
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_DRIVER_KEY, $validated["exchange_database_driver"]);
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_HOST_KEY, trim($validated["exchange_database_host"] ?? ""));
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_PORT_KEY, isset($validated["exchange_database_port"]) ? (string) $validated["exchange_database_port"] : "");
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_NAME_KEY, trim($validated["exchange_database_database"] ?? ""));
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_USERNAME_KEY, trim($validated["exchange_database_username"] ?? ""));
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_PASSWORD_KEY, $validated["exchange_database_password"] ?? "");
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_SQLSRV_ENCRYPT_KEY, $validated["exchange_database_sqlsrv_encrypt"] ? "1" : "0");
            AppSetting::setValue(AppSetting::EXCHANGE_DATABASE_SQLSRV_TRUST_CERTIFICATE_KEY, $validated["exchange_database_sqlsrv_trust_certificate"] ? "1" : "0");
            foreach (["enabled", "seconds", "indicator"] as $option) {
                if (array_key_exists("public_pagination_".$option, $validated)) {
                    AppSetting::setValue("machines.public.pagination.".$option, (string) (int) $validated["public_pagination_".$option]);
                }
            }
            AppSetting::setValue(AppSetting::DASHBOARD_WIDGET_DATE_KEY, $validated["dashboard_widget_date"] ? "1" : "0");
            AppSetting::setValue(AppSetting::DASHBOARD_WIDGET_WEATHER_KEY, $validated["dashboard_widget_weather"] ? "1" : "0");
            AppSetting::setValue(AppSetting::DASHBOARD_WIDGET_SUMMARY_KEY, $validated["dashboard_widget_summary"] ? "1" : "0");
            AppSetting::setValue(AppSetting::DASHBOARD_WIDGET_QUICK_ACTIONS_KEY, $validated["dashboard_widget_quick_actions"] ? "1" : "0");
            AppSetting::setValue(AppSetting::DASHBOARD_WIDGET_PROFILE_KEY, $validated["dashboard_widget_profile"] ? "1" : "0");
            if (Schema::hasTable("menu_items")) {
                MenuItem::query()->where("route_name", "stampe.index")->update(["is_active" => (bool) $validated["prints_enabled"]]);
            }
            AppSetting::setValue(AppSetting::ORGANIZATION_NAME_KEY, $validated["organization_name"]);
            AppSetting::setValue(AppSetting::ORGANIZATION_MAIL_FROM_KEY, $validated["organization_mail_from"] ?? null);
            AppSetting::setValue(AppSetting::SMTP_ENABLED_KEY, $validated["smtp_enabled"] ? "1" : "0");
            AppSetting::setValue(AppSetting::SMTP_HOST_KEY, trim($validated["smtp_host"] ?? ""));
            AppSetting::setValue(AppSetting::SMTP_PORT_KEY, isset($validated["smtp_port"]) ? (string) $validated["smtp_port"] : "587");
            AppSetting::setValue(AppSetting::SMTP_SCHEME_KEY, $validated["smtp_scheme"]);
            AppSetting::setValue(AppSetting::SMTP_USERNAME_KEY, trim($validated["smtp_username"] ?? ""));
            if (filled($validated["smtp_password"] ?? null)) {
                AppSetting::setValue(AppSetting::SMTP_PASSWORD_KEY, $validated["smtp_password"]);
            }
            AppSetting::setValue(AppSetting::ORGANIZATION_WELCOME_TEXT_KEY, trim($validated["organization_welcome_text"] ?? ""));

            if ($request->boolean("send_smtp_test")) {
                if (! $validated["smtp_enabled"]) {
                    return back()->withErrors(["smtp" => "Abilitare il servizio SMTP prima di inviare l email di prova."])->withInput($request->except("smtp_password"));
                }

                $savedSmtp = AppSetting::smtpConfig();
                config([
                    "mail.default" => "smtp",
                    "mail.mailers.smtp.scheme" => $savedSmtp["scheme"] === "ssl" ? "smtps" : null,
                    "mail.mailers.smtp.host" => $savedSmtp["host"],
                    "mail.mailers.smtp.port" => $savedSmtp["port"],
                    "mail.mailers.smtp.username" => $savedSmtp["username"] ?: null,
                    "mail.mailers.smtp.password" => $savedSmtp["password"] ?: null,
                    "mail.from.address" => $validated["organization_mail_from"],
                    "mail.from.name" => $validated["organization_name"],
                ]);
                Mail::purge("smtp");

                try {
                    Mail::raw("Email di prova del portale ".$validated["organization_name"].". Versione ".AppSetting::portalVersion().".", function ($message) use ($validated) {
                        $message->to($validated["smtp_test_recipient"])->subject("Verifica configurazione SMTP");
                    });

                    return back()->with("status", "Configurazione aggiornata. Email di prova inviata a ".$validated["smtp_test_recipient"].".");
                } catch (Throwable $exception) {
                    return back()->withErrors(["smtp" => "Configurazione aggiornata, ma invio email non riuscito: ".$exception->getMessage()])->withInput($request->except("smtp_password"));
                }
            }

            if ($request->boolean("check_exchange_database")) {
                if (! $validated["exchange_database_enabled"]) {
                    return back()->with("status", "Configurazione aggiornata. Database di scambio non abilitato: verifica collegamento non eseguita.");
                }

                $driver = $validated["exchange_database_driver"];
                $connection = [
                    "driver" => $driver,
                    "host" => trim($validated["exchange_database_host"] ?? ""),
                    "port" => isset($validated["exchange_database_port"]) ? (string) $validated["exchange_database_port"] : null,
                    "database" => trim($validated["exchange_database_database"] ?? ""),
                    "username" => trim($validated["exchange_database_username"] ?? ""),
                    "password" => $validated["exchange_database_password"] ?? "",
                    "charset" => "utf8",
                    "prefix" => "",
                    "prefix_indexes" => true,
                ];

                if ($driver === "sqlite") {
                    $connection["database"] = $connection["host"] ?: $connection["database"];
                    unset($connection["host"], $connection["port"], $connection["username"], $connection["password"], $connection["charset"], $connection["prefix_indexes"]);
                } elseif ($driver === "mysql") {
                    $connection["port"] = $connection["port"] ?: "3306";
                    $connection["charset"] = "utf8mb4";
                    $connection["collation"] = "utf8mb4_unicode_ci";
                    $connection["strict"] = true;
                    $connection["engine"] = null;
                } elseif ($driver === "pgsql") {
                    $connection["port"] = $connection["port"] ?: "5432";
                    $connection["search_path"] = "public";
                    $connection["sslmode"] = "prefer";
                } elseif ($driver === "sqlsrv") {
                    $connection["port"] = $connection["port"] ?: "1433";
                    $connection["encrypt"] = $validated["exchange_database_sqlsrv_encrypt"] ? "yes" : "no";
                    $connection["trust_server_certificate"] = $validated["exchange_database_sqlsrv_trust_certificate"] ? "true" : "false";
                }

                try {
                    DB::purge("exchange_check");
                    config(["database.connections.exchange_check" => $connection]);
                    DB::connection("exchange_check")->getPdo();
                    DB::disconnect("exchange_check");

                    return back()->with("status", "Configurazione aggiornata. Collegamento al database di scambio riuscito.");
                } catch (Throwable $exception) {
                    DB::purge("exchange_check");

                    return back()->withErrors(["exchange_database" => "Configurazione aggiornata, ma collegamento al database di scambio non riuscito: ".$exception->getMessage()]);
                }
            }
            if ($request->hasFile("organization_logo")) {
                $oldLogoPath = AppSetting::organizationLogoPath();
                $newLogoPath = $request->file("organization_logo")->store("organization", "public");
                AppSetting::setValue(AppSetting::ORGANIZATION_LOGO_PATH_KEY, $newLogoPath);

                if ($oldLogoPath && $oldLogoPath !== $newLogoPath) {
                    Storage::disk("public")->delete($oldLogoPath);
                }
            }

            return back()->with("status", "Configurazione aggiornata.");
        })->name("configurazione.update");

        // Gestisce il ripristino protetto da password e conferma esplicita.
        Route::post("/configurazione/ripristino-default", function (Request $request, PortalDataResetter $resetter) {
            $user = $request->user();

            if (! $user?->isSupervisor()) {
                abort(403, "Operazione riservata al supervisor.");
            }

            $validated = $request->validate([
                "supervisor_password" => ["required", "string"],
                "reset_confirmation" => ["accepted"],
                "purge_custom_structure" => ["nullable", "boolean"],
            ]);

            if (! Hash::check($validated["supervisor_password"], $user->password)) {
                return back()->withErrors([
                    "supervisor_password" => "Password supervisor non corretta.",
                ])->withInput($request->except("supervisor_password"));
            }

            $purgeCustomStructure = $request->boolean("purge_custom_structure");
            try {
                $filesCleaned = $resetter->reset($user, $purgeCustomStructure);
            } catch (\Throwable $exception) {
                report($exception);
                return back()->withErrors(['reset' => 'Ripristino non completato. Controllare i log prima di riprovare.']);
            }

            \Illuminate\Support\Facades\Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $status = $purgeCustomStructure
                ? "Dati cancellati. Aree, menu, gruppi e abilitazioni predefiniti ripristinati. Accedi nuovamente."
                : "Dati ripristinati ai valori predefiniti. Accedi nuovamente.";

            if (! $filesCleaned) {
                $status .= " Alcuni file disattivati restano nella cartella privata di pulizia: contattare l’amministratore.";
            }
            return redirect()->route("login")->with("status", $status);
        })->middleware("throttle:3,1")->name("configurazione.reset-defaults");

        // Condivide i filtri tra visualizzazione ed esportazione del registro eventi.
        $filteredSystemLogs = function (Request $request) {
            $query = SystemLog::query()->latest("created_at");

            if (filled($request->string("event")->toString())) {
                $query->where("event", $request->string("event")->toString());
            }

            if (filled($request->string("table_name")->toString())) {
                $query->where("table_name", $request->string("table_name")->toString());
            }

            if (filled($request->string("menu")->toString())) {
                $menu = $request->string("menu")->toString();
                $query->where(function ($subQuery) use ($menu) {
                    $subQuery->where("menu_area", "like", "%".$menu."%")
                        ->orWhere("menu_item", "like", "%".$menu."%");
                });
            }

            if (filled($request->string("user")->toString())) {
                $user = $request->string("user")->toString();
                $query->where(function ($subQuery) use ($user) {
                    $subQuery->where("user_name", "like", "%".$user."%")
                        ->orWhere("user_email", "like", "%".$user."%");
                });
            }

            if (filled($request->string("q")->toString())) {
                $search = $request->string("q")->toString();
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where("description", "like", "%".$search."%")
                        ->orWhere("action", "like", "%".$search."%")
                        ->orWhere("record_id", "like", "%".$search."%");
                });
            }

            return $query;
        };

        // Mostra la struttura e la consistenza delle tabelle applicative.
        Route::get("/tabelle-sistema", function () {
            $schemaBuilder = DB::connection()->getSchemaBuilder();
            $descriptions = [
                "app_settings" => "Parametri di configurazione del portale.",
                "cache" => "Cache applicativa Laravel.",
                "cache_locks" => "Lock temporanei della cache e dello scheduler.",
                "failed_jobs" => "Job terminati con errore.",
                "job_batches" => "Batch di job accodati.",
                "jobs" => "Job in attesa di elaborazione.",
                "menu_items" => "Voci visualizzate nel menu del portale.",
                "menu_section_user_group" => "Abilitazioni dei gruppi alle sezioni menu.",
                "menu_sections" => "Sezioni principali del menu.",
                "migrations" => "Storico delle migrazioni applicate.",
                "password_reset_tokens" => "Token temporanei per il recupero password.",
                "print_jobs" => "Richieste e stato delle stampe PDF.",
                "sessions" => "Sessioni di autenticazione attive.",
                "system_logs" => "Registro delle attivita applicative.",
                "user_group_user" => "Associazione tra utenti e gruppi.",
                "user_groups" => "Gruppi e profili di abilitazione.",
                "users" => "Utenti locali e LDAP registrati nel portale.",
            ];

            $systemTables = collect($schemaBuilder->getTables())
                ->map(function (array $table) use ($schemaBuilder, $descriptions) {
                    $name = $table["name"];
                    $schema = $table["schema"] ?? "";
                    $qualifiedName = $schema ? $schema.".".$name : $name;

                    return [
                        "name" => $name,
                        "schema" => $schema ?: "-",
                        "columns" => count($schemaBuilder->getColumns($qualifiedName)),
                        "records" => DB::table($qualifiedName)->count(),
                        "description" => $descriptions[$name] ?? "Tabella tecnica utilizzata dal portale.",
                    ];
                })
                ->sortBy(["schema", "name"])
                ->values();

            $databaseName = (string) config("database.connections.".config("database.default").".database", config("database.default"));

            return view("tabelle-sistema.index", compact("systemTables", "databaseName"));
        })->name("tabelle-sistema.index");

        // Mostra il registro degli eventi con i filtri richiesti.
        Route::get("/log-sistema", function (Request $request) use ($filteredSystemLogs) {
            $perPage = in_array((int) $request->integer("per_page", 10), [10, 25, 50, 100], true) ? (int) $request->integer("per_page", 10) : 10;
            $logs = $filteredSystemLogs($request)->paginate($perPage)->withQueryString();
            $events = SystemLog::query()->select("event")->distinct()->orderBy("event")->pluck("event");
            $tables = SystemLog::query()->whereNotNull("table_name")->select("table_name")->distinct()->orderBy("table_name")->pluck("table_name");

            return view("log-sistema.index", compact("logs", "events", "tables"));
        })->name("log-sistema.index");

        // Esporta gli eventi selezionati dai filtri del registro.
        Route::get("/log-sistema/export", function (Request $request) use ($filteredSystemLogs) {
            $filename = "log-sistema-".now()->format("Ymd-His").".csv";
            $headers = [
                "Content-Type" => "text/csv; charset=UTF-8",
            ];

            return response()->streamDownload(function () use ($request, $filteredSystemLogs) {
                $output = fopen("php://output", "w");
                fwrite($output, chr(239).chr(187).chr(191));
                fputcsv($output, ["Data", "Evento", "Azione", "Utente", "Email", "Area", "Voce menu", "Tabella", "Record", "Descrizione", "IP", "User agent"], ";");

                $filteredSystemLogs($request)->chunk(500, function ($logs) use ($output) {
                    foreach ($logs as $log) {
                        fputcsv($output, [
                            $log->created_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s"),
                            $log->event,
                            $log->action,
                            $log->user_name,
                            $log->user_email,
                            $log->menu_area,
                            $log->menu_item,
                            $log->table_name,
                            $log->record_id,
                            $log->description,
                            $log->ip_address,
                            $log->user_agent,
                        ], ";");
                    }
                });

                fclose($output);
            }, $filename, $headers);
        })->name("log-sistema.export");

        // Elimina il registro degli eventi con i filtri richiesti.
        Route::delete("/log-sistema", function () {
            $deleted = SystemLog::query()->delete();
            SystemLogWriter::log("deleted", "system_logs_cleared", "Pulizia log di sistema: eliminati ".$deleted." eventi.", null, [
                "table_name" => "system_logs",
                "deleted_count" => $deleted,
                "menu_area" => "Amministrazione",
                "menu_item" => "Log di sistema",
            ]);

            return back()->with("status", "Log di sistema puliti. Eventi eliminati: ".$deleted.".");
        })->name("log-sistema.clear");
        // Pulisce le sessioni generiche scadute e mostra quelle disponibili.
        Route::get("/sessioni", function (Request $request, ExpiredGenericSessionPruner $sessionPruner) {
            $sessionPruner->prune();

            $perPage = (int) $request->query("per_page", 30);
            if (! in_array($perPage, [15, 30, 50, 100], true)) {
                $perPage = 30;
            }

            $columns = Schema::getColumnListing("sessions");
            // Mostra solo sessioni associate a utenti esistenti, escludendo ospiti e riferimenti orfani.
            $sessions = DB::table("sessions")
                ->join("users", "sessions.user_id", "=", "users.id")
                ->select("sessions.*", "users.name as user_name", "users.email as user_email")
                ->orderByDesc("sessions.last_activity")
                ->paginate($perPage)
                ->withQueryString();
            $currentSessionId = $request->session()->getId();

            return view("sessioni.index", compact("sessions", "columns", "currentSessionId", "perPage"));
        })->name("sessioni.index");

        // Elimina la sessione selezionata.
        Route::delete("/sessioni/{sessionId}", function (string $sessionId) {
            if ($sessionId === request()->session()->getId()) {
                return back()->withErrors(["session" => "Non puoi chiudere la sessione con cui sei attualmente loggato."]);
            }

            DB::table("sessions")->where("id", $sessionId)->delete();
            SystemLogWriter::log("deleted", "session_deleted", "Sessione utente chiusa manualmente.", null, ["table_name" => "sessions", "record_id" => $sessionId]);

            return back()->with("status", "Sessione chiusa.");
        })->name("sessioni.destroy");

        // Mostra le attività periodiche di Laravel.
        Route::get("/attivita-pianificate", function () {
            $sessionPruneSetting = DB::table("app_settings")
                ->where("key", AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY)
                ->first();
            $sessionPruneLastRunAt = AppSetting::sessionPruneLastRunAt();
            $scheduledJobs = collect([
                (object) [
                    "name" => "Pulizia sessioni utenti generici",
                    "command" => "sessions:prune-generic-expired",
                    "interval_minutes" => AppSetting::sessionPruneIntervalMinutes(),
                    "created_at" => $sessionPruneSetting?->created_at,
                    "last_run_at" => $sessionPruneLastRunAt > 0 ? $sessionPruneLastRunAt : null,
                    "description" => "Elimina automaticamente le sessioni scadute degli utenti generici.",
                    "route" => "jobs.scheduled.prune-sessions",
                    "frequency_route" => "jobs.scheduled.prune-sessions.frequency",
                    "interval_field" => "interval_minutes",
                    "interval_value" => AppSetting::sessionPruneIntervalMinutes(),
                    "interval_label" => "Minuti",
                    "interval_min" => AppSetting::MIN_SESSION_PRUNE_INTERVAL_MINUTES,
                    "interval_max" => AppSetting::MAX_SESSION_PRUNE_INTERVAL_MINUTES,
                ],
                (object) [
                    "name" => "Scansione macchine OPC UA",
                    "command" => "App\\Jobs\\ScanMachines",
                    "created_at" => DB::table("app_settings")->where("key", AppSetting::MACHINES_POLLING_INTERVAL_MINUTES_KEY)->value("created_at"),
                    "last_run_at" => AppSetting::machinesPollingLastRunAt() ?: null,
                    "description" => "Legge la configurazione macchine e aggiorna lo snapshot della dashboard.",
                    "route" => "jobs.scheduled.scan-machines",
                    "frequency_route" => "machine-configuration.polling",
                    "interval_field" => "polling_minutes",
                    "interval_value" => AppSetting::machinesPollingIntervalMinutes(),
                    "interval_label" => "Minuti",
                    "interval_min" => AppSetting::MIN_MACHINES_POLLING_INTERVAL_MINUTES,
                    "interval_max" => AppSetting::MAX_MACHINES_POLLING_INTERVAL_MINUTES,
                ],
            ]);

            return view("attivita-pianificate.index", compact("scheduledJobs"));
        })->name("attivita-pianificate.index");

        // Mostra lo stato dei servizi necessari al portale.
        Route::get("/stato-servizi", function () {
            $services = collect();

            try {
                DB::select("select 1");
                $services->push([
                    "name" => "Database principale",
                    "status" => "Operativo",
                    "level" => "ok",
                    "detail" => config("database.default")." - connessione disponibile",
                ]);
            } catch (Throwable $exception) {
                $services->push([
                    "name" => "Database principale",
                    "status" => "Errore",
                    "level" => "error",
                    "detail" => "Connessione non disponibile.",
                ]);
            }

            $cacheAvailable = config("cache.default") !== "database" || Schema::hasTable(config("cache.stores.database.table", "cache"));
            $services->push([
                "name" => "Cache",
                "status" => $cacheAvailable ? "Operativa" : "Non disponibile",
                "level" => $cacheAvailable ? "ok" : "error",
                "detail" => "Driver: ".config("cache.default"),
            ]);

            $storageWritable = is_writable(storage_path("app")) && is_writable(storage_path("framework"));
            $services->push([
                "name" => "Storage",
                "status" => $storageWritable ? "Scrivibile" : "Non scrivibile",
                "level" => $storageWritable ? "ok" : "error",
                "detail" => storage_path(),
            ]);

            $queueAvailable = config("queue.default") !== "database" || Schema::hasTable(config("queue.connections.database.table", "jobs"));
            $pendingJobs = Schema::hasTable("jobs") ? DB::table("jobs")->count() : 0;
            $failedJobs = Schema::hasTable("failed_jobs") ? DB::table("failed_jobs")->count() : 0;
            $services->push([
                "name" => "Coda job",
                "status" => $queueAvailable ? "Operativa" : "Non disponibile",
                "level" => $queueAvailable ? ($failedJobs > 0 ? "warning" : "ok") : "error",
                "detail" => "Driver: ".config("queue.default")." - ".$pendingJobs." in coda, ".$failedJobs." falliti",
            ]);

            $lastRunAt = AppSetting::sessionPruneLastRunAt();
            $schedulerRecent = $lastRunAt > 0 && $lastRunAt >= time() - 300;
            $services->push([
                "name" => "Scheduler",
                "status" => $schedulerRecent ? "Operativo" : "Da verificare",
                "level" => $schedulerRecent ? "ok" : "warning",
                "detail" => $lastRunAt > 0
                    ? "Ultima esecuzione: ".date("d/m/Y H:i:s", $lastRunAt)
                    : "Nessuna esecuzione registrata.",
            ]);

            $services->push([
                "name" => "Applicazione Laravel",
                "status" => "Operativa",
                "level" => "ok",
                "detail" => "Laravel ".app()->version()." - PHP ".PHP_VERSION,
            ]);

            return view("stato-servizi.index", compact("services"));
        })->name("stato-servizi.index");

        // Mostra le code, i job falliti e le attività pianificate.
        Route::get("/jobs", function () {
            $pendingJobs = Schema::hasTable("jobs")
                ? DB::table("jobs")->orderBy("available_at")->orderBy("id")->get()->map(function ($job) {
                    $payload = json_decode($job->payload, true) ?: [];
                    $job->display_name = $payload["displayName"] ?? $payload["job"] ?? "Job";
                    return $job;
                })
                : collect();

            $failedJobs = Schema::hasTable("failed_jobs")
                ? DB::table("failed_jobs")->orderByDesc("failed_at")->get()->map(function ($job) {
                    $payload = json_decode($job->payload, true) ?: [];
                    $job->display_name = $payload["displayName"] ?? $payload["job"] ?? "Job";
                    return $job;
                })
                : collect();

            $batches = Schema::hasTable("job_batches")
                ? DB::table("job_batches")->orderByDesc("created_at")->get()
                : collect();

            $sessionPruneSetting = DB::table("app_settings")
                ->where("key", AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY)
                ->first();
            $sessionPruneLastRunAt = AppSetting::sessionPruneLastRunAt();

            $scheduledJobs = collect([
                (object) [
                    "name" => "Pulizia sessioni utenti generici",
                    "command" => "sessions:prune-generic-expired",
                    "interval_minutes" => AppSetting::sessionPruneIntervalMinutes(),
                    "created_at" => $sessionPruneSetting?->created_at,
                    "last_run_at" => $sessionPruneLastRunAt > 0 ? $sessionPruneLastRunAt : null,
                    "description" => "Elimina automaticamente le sessioni scadute degli utenti generici.",
                    "route" => "jobs.scheduled.prune-sessions",
                    "frequency_route" => "jobs.scheduled.prune-sessions.frequency",
                    "interval_field" => "interval_minutes",
                    "interval_value" => AppSetting::sessionPruneIntervalMinutes(),
                    "interval_label" => "Minuti",
                    "interval_min" => AppSetting::MIN_SESSION_PRUNE_INTERVAL_MINUTES,
                    "interval_max" => AppSetting::MAX_SESSION_PRUNE_INTERVAL_MINUTES,
                ],
                (object) [
                    "name" => "Scansione macchine OPC UA",
                    "command" => "App\\Jobs\\ScanMachines",
                    "created_at" => DB::table("app_settings")->where("key", AppSetting::MACHINES_POLLING_INTERVAL_MINUTES_KEY)->value("created_at"),
                    "last_run_at" => AppSetting::machinesPollingLastRunAt() ?: null,
                    "description" => "Legge la configurazione macchine e aggiorna lo snapshot della dashboard.",
                    "route" => "jobs.scheduled.scan-machines",
                    "frequency_route" => "machine-configuration.polling",
                    "interval_field" => "polling_minutes",
                    "interval_value" => AppSetting::machinesPollingIntervalMinutes(),
                    "interval_label" => "Minuti",
                    "interval_min" => AppSetting::MIN_MACHINES_POLLING_INTERVAL_MINUTES,
                    "interval_max" => AppSetting::MAX_MACHINES_POLLING_INTERVAL_MINUTES,
                ],
            ]);

            return view("jobs.index", compact("pendingJobs", "failedJobs", "batches", "scheduledJobs"));
        })->name("jobs.index");

        // Aggiorna la frequenza di eliminazione delle sessioni scadute.
        Route::patch("/jobs/schedulati/pulizia-sessioni/frequenza", function (Request $request) {
            $validated = $request->validate([
                "interval_minutes" => [
                    "required",
                    "integer",
                    "min:".AppSetting::MIN_SESSION_PRUNE_INTERVAL_MINUTES,
                    "max:".AppSetting::MAX_SESSION_PRUNE_INTERVAL_MINUTES,
                ],
            ]);

            AppSetting::setValue(AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY, (string) $validated["interval_minutes"]);
            SystemLogWriter::log("updated", "scheduled_job_interval_updated", "Intervallo pulizia sessioni aggiornato a ".$validated["interval_minutes"]." minuti.", null, ["table_name" => "app_settings", "record_id" => AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY]);

            return back()->with("status", "Frequenza job aggiornata.");
        })->name("jobs.scheduled.prune-sessions.frequency");

        // Gestisce la pulizia manuale delle sessioni scadute.
        Route::post("/jobs/schedulati/pulizia-sessioni", function (ExpiredGenericSessionPruner $sessionPruner) {
            $deleted = $sessionPruner->prune();
            AppSetting::setValue(AppSetting::SESSION_PRUNE_LAST_RUN_AT_KEY, (string) time());
            SystemLogWriter::log("deleted", "generic_sessions_pruned", "Pulizia manuale sessioni generiche scadute: eliminate ".$deleted." sessioni.", null, ["table_name" => "sessions", "deleted_count" => $deleted]);

            return back()->with("status", "Pulizia sessioni eseguita. Sessioni eliminate: ".$deleted.".");
        })->name("jobs.scheduled.prune-sessions");

        // Gestisce la scansione forzata delle macchine.
        Route::post("/jobs/schedulati/scansione-macchine", function () {
            ScanMachines::dispatch(true);
            SystemLogWriter::log("created", "machine_scan_dispatched", "Scansione macchine OPC UA richiesta manualmente.", null, ["queue" => "default"]);
            return back()->with("status", "Scansione macchine accodata.");
        })->name("jobs.scheduled.scan-machines");

        // Elimina il job in attesa selezionato.
        Route::delete("/jobs/{jobId}", function (int $jobId) {
            $deleted = DB::table("jobs")->where("id", $jobId)->delete();

            if ($deleted > 0) {
                SystemLogWriter::log("deleted", "job_deleted", "Job in coda eliminato.", null, ["table_name" => "jobs", "record_id" => $jobId]);
            }

            return back()->with("status", $deleted > 0 ? "Job eliminato." : "Job non trovato.");
        })->name("jobs.destroy");

        // Gestisce il nuovo tentativo di un job fallito.
        Route::post("/jobs/falliti/{failedJobUuid}/retry", function (string $failedJobUuid) {
            if (! DB::table("failed_jobs")->where("uuid", $failedJobUuid)->exists()) {
                return back()->withErrors(["job" => "Job fallito non trovato."]);
            }

            Artisan::call("queue:retry", ["id" => [$failedJobUuid]]);
            SystemLogWriter::log("updated", "failed_job_retried", "Job fallito rimesso in coda.", null, ["table_name" => "failed_jobs", "record_id" => $failedJobUuid]);

            return back()->with("status", "Job rimesso in coda.");
        })->name("jobs.failed.retry");

        // Elimina il job fallito selezionato.
        Route::delete("/jobs/falliti/{failedJobUuid}", function (string $failedJobUuid) {
            if (! DB::table("failed_jobs")->where("uuid", $failedJobUuid)->exists()) {
                return back()->withErrors(["job" => "Job fallito non trovato."]);
            }

            Artisan::call("queue:forget", ["id" => $failedJobUuid]);
            SystemLogWriter::log("deleted", "failed_job_deleted", "Job fallito eliminato.", null, ["table_name" => "failed_jobs", "record_id" => $failedJobUuid]);

            return back()->with("status", "Job fallito eliminato.");
        })->name("jobs.failed.destroy");

        // Elimina lo storico dei job falliti.
        Route::delete("/jobs/falliti", function () {
            $deleted = Schema::hasTable("failed_jobs") ? DB::table("failed_jobs")->count() : 0;
            Artisan::call("queue:flush");
            SystemLogWriter::log("deleted", "failed_jobs_flushed", "Pulizia job falliti: eliminati ".$deleted." job.", null, ["table_name" => "failed_jobs", "deleted_count" => $deleted]);

            return back()->with("status", "Job falliti eliminati: ".$deleted.".");
        })->name("jobs.failed.flush");
        // Mostra le aree di navigazione e i gruppi associati.
        Route::get("/aree", function () {
            $sections = MenuSection::query()
                ->where("is_system", false)
                ->whereNotIn("key", MenuSection::SYSTEM_KEYS)
                ->with([
                    "groups" => fn ($query) => $query->ordered(),
                ])
                ->ordered()
                ->get();
            $groups = UserGroup::query()->ordered()->get();
            $nextSortOrder = MenuSection::count() + 1;

            return view("aree.index", compact("sections", "groups", "nextSortOrder"));
        })->name("aree.index");

        // Mostra le voci e l’ordinamento dei menu.
        Route::get("/menu", function () {
            $sections = MenuSection::query()
                ->where("is_system", false)
                ->whereNotIn("key", MenuSection::SYSTEM_KEYS)
                ->with([
                    "groups" => fn ($query) => $query->ordered(),
                    "items" => fn ($query) => $query->ordered(),
                ])
                ->ordered()
                ->get();
            $groups = UserGroup::query()->ordered()->get();

            return view("menu.index", compact("sections", "groups"));
        })->name("menu.index");

        // Mostra le assegnazioni degli utenti ai gruppi.
        Route::get("/abilitazioni", function (Request $request) {
            UserGroup::syncSystemGroups();

            $groupsPerPage = (int) $request->query("groups_per_page", 18);
            if (! in_array($groupsPerPage, [10, 18, 30, 50], true)) {
                $groupsPerPage = 18;
            }
            $usersPerPage = (int) $request->query("users_per_page", 30);
            if (! in_array($usersPerPage, [15, 30, 50, 100], true)) {
                $usersPerPage = 30;
            }

            $groups = UserGroup::query()
                ->withCount("users")
                ->ordered()
                ->paginate($groupsPerPage, ["*"], "group_page")
                ->appends($request->except(["group", "users_page"]));
            $requestedGroupId = (int) $request->query("group");
            $selectedGroup = $requestedGroupId > 0
                ? UserGroup::query()->withCount("users")->find($requestedGroupId)
                : null;
            if (! $selectedGroup) {
                $selectedGroup = $groups->first();
            }
            $search = trim($request->string("q")->toString());
            $membership = $request->string("membership")->toString();

            if (! in_array($membership, ["assigned", "unassigned"], true)) {
                $membership = "all";
            }

            $users = User::query()
                ->select(["id", "name", "email", "privilege_level", "is_active"])
                ->when($search !== "", function ($query) use ($search) {
                    $query->where(function ($subQuery) use ($search) {
                        $subQuery->where("name", "like", "%".$search."%")
                            ->orWhere("email", "like", "%".$search."%");
                    });
                })
                ->when($selectedGroup && $membership === "assigned", function ($query) use ($selectedGroup) {
                    $query->whereHas("groups", fn ($subQuery) => $subQuery->whereKey($selectedGroup->id));
                })
                ->when($selectedGroup && $membership === "unassigned", function ($query) use ($selectedGroup) {
                    $query->whereDoesntHave("groups", fn ($subQuery) => $subQuery->whereKey($selectedGroup->id));
                })
                ->when($selectedGroup && ! in_array($selectedGroup->key, [UserGroup::SUPERVISOR_KEY, UserGroup::GENERIC_KEY], true), function ($query) {
                    $query->where("name", "!=", User::SUPERVISOR_NAME);
                })
                ->orderBy("name")
                ->orderBy("email")
                ->paginate($usersPerPage, ["*"], "users_page")
                ->withQueryString();

            $assignedUserIds = $selectedGroup
                ? $selectedGroup->users()->whereIn("users.id", $users->getCollection()->pluck("id"))->pluck("users.id")
                : collect();

            return view("abilitazioni.index", compact("groups", "selectedGroup", "users", "assignedUserIds", "search", "membership", "groupsPerPage", "usersPerPage"));
        })->name("abilitazioni.index");

        // Gestisce gli utenti assegnati al gruppo.
        Route::post("/abilitazioni/{userGroup}/utenti", function (Request $request, UserGroup $userGroup) {
            UserGroup::syncSystemGroups();

            if ($userGroup->key === UserGroup::GENERIC_KEY) {
                return back()->withErrors(["group" => "Il gruppo generico e obbligatorio e viene gestito automaticamente."]);
            }

            $validated = $request->validate([
                "bulk_action" => ["required", "in:attach_selected,detach_selected,attach_filtered,detach_filtered"],
                "user_ids" => ["nullable", "array"],
                "user_ids.*" => ["integer", "exists:users,id"],
                "q" => ["nullable", "string", "max:255"],
                "membership" => ["nullable", "in:all,assigned,unassigned"],
            ]);

            $action = $validated["bulk_action"];
            $userIds = collect($validated["user_ids"] ?? [])->map(fn ($userId) => (int) $userId)->unique()->values();
            $userIds = User::query()
                ->whereIn("id", $userIds)
                ->where("name", "!=", User::SUPERVISOR_NAME)
                ->pluck("id");

            if (in_array($action, ["attach_filtered", "detach_filtered"], true)) {
                $search = trim($validated["q"] ?? "");

                if (strlen($search) < 2) {
                    return back()->withErrors(["users" => "Per le azioni sui risultati filtrati devi indicare almeno 2 caratteri di ricerca."]);
                }

                $membership = $validated["membership"] ?? "all";
                $userIds = User::query()
                    ->where(function ($query) use ($search) {
                        $query->where("name", "like", "%".$search."%")
                            ->orWhere("email", "like", "%".$search."%");
                    })
                    ->when($membership === "assigned", function ($query) use ($userGroup) {
                        $query->whereHas("groups", fn ($subQuery) => $subQuery->whereKey($userGroup->id));
                    })
                    ->when($membership === "unassigned", function ($query) use ($userGroup) {
                        $query->whereDoesntHave("groups", fn ($subQuery) => $subQuery->whereKey($userGroup->id));
                    })
                    ->where("name", "!=", User::SUPERVISOR_NAME)
                    ->pluck("id");
            }

            if ($userIds->isEmpty()) {
                return back()->withErrors(["users" => "Seleziona almeno un utente."]);
            }

            if (in_array($action, ["attach_selected", "attach_filtered"], true)) {
                $userGroup->users()->syncWithoutDetaching($userIds->all());
                return back()->with("status", $userIds->count()." utenti associati al gruppo.");
            }

            $userGroup->users()->detach($userIds->all());

            return back()->with("status", $userIds->count()." utenti rimossi dal gruppo.");
        })->name("abilitazioni.users.bulk");

        // Mostra i gruppi di autorizzazione.
        Route::get("/gruppi", function () {
            UserGroup::syncSystemGroups();
            $groups = UserGroup::query()
                ->where("is_system", false)
                ->whereNotIn("key", [UserGroup::SUPERVISOR_KEY, UserGroup::GENERIC_KEY])
                ->ordered()
                ->get();

            return view("gruppi.index", compact("groups"));
        })->name("gruppi.index");

        // Gestisce i gruppi di autorizzazione.
        Route::post("/gruppi", function (Request $request) {
            $validated = $request->validate([
                "name" => ["required", "string", "max:255"],
                "key" => ["nullable", "string", "max:255", "unique:user_groups,key"],
                "description" => ["nullable", "string"],
                "is_active" => ["nullable", "boolean"],
            ]);

            $key = ($validated["key"] ?? null) ?: Str::slug($validated["name"], "_");
            $baseKey = $key ?: "gruppo";
            $suffix = 1;

            while (UserGroup::where("key", $key)->exists()) {
                $key = $baseKey."_".$suffix;
                $suffix++;
            }

            $group = UserGroup::create([
                "key" => $key,
                "name" => $validated["name"],
                "description" => $validated["description"] ?? null,
                "is_active" => $request->boolean("is_active", true),
            ]);

            return back()->with("status", "Gruppo utenti creato.");
        })->name("gruppi.store");

        // Aggiorna il gruppo selezionato.
        Route::patch("/gruppi/{userGroup}", function (Request $request, UserGroup $userGroup) {
            if ($userGroup->isSystem()) {
                UserGroup::syncSystemGroups();

                return back()->withErrors(["group" => "I gruppi di sistema non possono essere modificati."]);
            }

            $validated = $request->validate([
                "name" => ["required", "string", "max:255"],
                "key" => ["required", "string", "max:255", "unique:user_groups,key,".$userGroup->id],
                "description" => ["nullable", "string"],
                "is_active" => ["nullable", "boolean"],
            ]);

            $userGroup->update([
                "key" => $validated["key"],
                "name" => $validated["name"],
                "description" => $validated["description"] ?? null,
                "is_active" => $request->boolean("is_active"),
            ]);

            return back()->with("status", "Gruppo utenti aggiornato.");
        })->name("gruppi.update");

        // Elimina il gruppo selezionato.
        Route::delete("/gruppi/{userGroup}", function (UserGroup $userGroup) {
            if ($userGroup->isSystem()) {
                UserGroup::syncSystemGroups();

                return back()->withErrors(["group" => "I gruppi di sistema non possono essere eliminati."]);
            }

            $linkedAreas = $userGroup->menuSections()->pluck("label");
            if ($linkedAreas->isNotEmpty()) {
                return back()->withErrors([
                    "group" => "Il gruppo non puo essere eliminato perche associato alle aree: ".$linkedAreas->implode(", ").".",
                ]);
            }

            $userGroup->delete();

            return back()->with("status", "Gruppo utenti eliminato.");
        })->name("gruppi.destroy");

        // Gestisce una nuova area di navigazione.
        Route::post("/menu/sezioni", function (Request $request) {
            $validated = $request->validate([
                "label" => ["required", "string", "max:255"],
                "key" => ["nullable", "string", "max:255", "unique:menu_sections,key"],
                "sort_order" => ["nullable", "integer", "min:1"],
                "is_active" => ["nullable", "boolean"],
                "group_ids" => ["nullable", "array"],
                "group_ids.*" => ["integer", "exists:user_groups,id"],
            ]);

            $key = ($validated["key"] ?? null) ?: Str::slug($validated["label"], "_");
            $baseKey = $key ?: "menu";
            $suffix = 1;

            while (MenuSection::where("key", $key)->exists()) {
                $key = $baseKey."_".$suffix;
                $suffix++;
            }

            DB::transaction(function () use ($validated, $request, $key) {
                $section = MenuSection::create([
                    "key" => $key,
                    "label" => $validated["label"],
                    "sort_order" => MenuSection::max("sort_order") + 1,
                    "is_admin_only" => false,
                    "is_active" => $request->boolean("is_active", true),
                ]);

                $baseGroupKey = "area_".$key;
                $groupKey = $baseGroupKey;
                $suffix = 1;

                while (UserGroup::where("key", $groupKey)->exists()) {
                    $groupKey = $baseGroupKey."_".$suffix;
                    $suffix++;
                }

                $contextGroup = UserGroup::create([
                    "key" => $groupKey,
                    "name" => "Area: ".$validated["label"],
                    "description" => "Gruppo contestuale generato per l area ".$validated["label"].".",
                    "is_active" => true,
                ]);

                $groupIds = $validated["group_ids"] ?? [];
                $groupIds[] = $contextGroup->id;
                if ($supervisorGroupId = UserGroup::where("key", UserGroup::SUPERVISOR_KEY)->value("id")) {
                    $groupIds[] = $supervisorGroupId;
                }
                $section->groups()->sync(array_unique($groupIds));
                $section->moveToPosition((int) ($validated["sort_order"] ?? MenuSection::count()));
            });

            return back()->with("status", "Area creata e gruppo contestuale generato.");
        })->name("menu.sections.store");

        // Aggiorna l’area di navigazione selezionata.
        Route::patch("/menu/sezioni/{menuSection}", function (Request $request, MenuSection $menuSection) {
            if ($menuSection->isSystem()) {
                return back()->withErrors(["menu" => "Le aree di sistema non possono essere modificate."]);
            }

            $validated = $request->validate([
                "label" => ["required", "string", "max:255"],
                "key" => ["required", "string", "max:255", "unique:menu_sections,key,".$menuSection->id],
                "sort_order" => ["nullable", "integer", "min:1"],
                "is_active" => ["nullable", "boolean"],
                "group_ids" => ["nullable", "array"],
                "group_ids.*" => ["integer", "exists:user_groups,id"],
            ]);

            $menuSection->update([
                "key" => $validated["key"],
                "label" => $validated["label"],
                "sort_order" => $validated["sort_order"] ?? 0,
                "is_admin_only" => false,
                "is_active" => $request->boolean("is_active"),
            ]);
            $groupIds = $validated["group_ids"] ?? [];
            if ($supervisorGroupId = UserGroup::where("key", UserGroup::SUPERVISOR_KEY)->value("id")) {
                $groupIds[] = $supervisorGroupId;
            }
            $menuSection->groups()->sync(array_unique($groupIds));
            $menuSection->moveToPosition((int) ($validated["sort_order"] ?? MenuSection::count()));

            return back()->with("status", "Area aggiornata.");
        })->name("menu.sections.update");

        // Elimina l’area di navigazione selezionata.
        Route::delete("/menu/sezioni/{menuSection}", function (MenuSection $menuSection) {
            if ($menuSection->isSystem()) {
                return back()->withErrors(["menu" => "Le aree di sistema non possono essere eliminate."]);
            }

            $contextualGroupIds = $menuSection->groups()
                ->where("is_system", false)
                ->where(function ($query) use ($menuSection) {
                    $areaPrefix = "area_".$menuSection->key;
                    $legacyPrefix = "menu_".$menuSection->key;

                    $query->where("key", $areaPrefix)
                        ->orWhere("key", "like", $areaPrefix."_%")
                        ->orWhere("key", $legacyPrefix)
                        ->orWhere("key", "like", $legacyPrefix."_%")
                        ->orWhere("name", "Area: ".$menuSection->label)
                        ->orWhere("name", "Menu: ".$menuSection->label);
                })
                ->pluck("user_groups.id")
                ->all();

            DB::transaction(function () use ($menuSection, $contextualGroupIds) {
                $menuSection->delete();

                if (! empty($contextualGroupIds)) {
                    UserGroup::whereIn("id", $contextualGroupIds)->delete();
                }
            });

            return back()->with("status", "Area, menu contestuale e gruppo associato eliminati.");
        })->name("menu.sections.destroy");

        // Gestisce una nuova voce nell’area selezionata.
        Route::post("/menu/sezioni/{menuSection}/voci", function (Request $request, MenuSection $menuSection) {
            if ($menuSection->isSystem()) {
                return back()->withErrors(["menu" => "Le voci delle aree di sistema non possono essere modificate."]);
            }

            $request->merge([
                "url" => $request->filled("url") && $request->string("url")->toString() !== "#" ? trim($request->string("url")->toString()) : null,
            ]);

            $validated = $request->validate([
                "label" => ["required", "string", "max:255"],
                "url" => ["nullable", "string", "max:255"],
                "sort_order" => ["nullable", "integer", "min:1"],
                "is_active" => ["nullable", "boolean"],
            ]);

            if (! empty($validated["url"]) && ! Str::startsWith($validated["url"], ["/", "http://", "https://"])) {
                return back()->withErrors(["url" => "Inserire un percorso interno che inizi con / oppure un URL http o https."])->withInput();
            }

            $menuItem = $menuSection->items()->create([
                "label" => $validated["label"],
                "route_name" => empty($validated["url"]) ? MenuItem::uniqueGeneratedRouteName($validated["label"]) : null,
                "url" => ($validated["url"] ?? null) ?: "#",
                "sort_order" => ($menuSection->items()->max("sort_order") ?? 0) + 1,
                "is_active" => $request->boolean("is_active", true),
            ]);
            $menuItem->moveToPosition($menuSection->id, (int) ($validated["sort_order"] ?? $menuSection->items()->count()));

            return back()->with("status", "Voce verticale creata.");
        })->name("menu.items.store");

        // Aggiorna la voce di menu selezionata.
        Route::patch("/menu/voci/{menuItem}", function (Request $request, MenuItem $menuItem) {
            if ($menuItem->section?->isSystem()) {
                return back()->withErrors(["menu" => "Le voci delle aree di sistema non possono essere modificate."]);
            }

            $request->merge([
                "url" => $request->filled("url") && $request->string("url")->toString() !== "#" ? trim($request->string("url")->toString()) : null,
            ]);

            $validated = $request->validate([
                "menu_section_id" => ["required", "exists:menu_sections,id"],
                "label" => ["required", "string", "max:255"],
                "url" => ["nullable", "string", "max:255"],
                "sort_order" => ["nullable", "integer", "min:1"],
                "is_active" => ["nullable", "boolean"],
            ]);

            if (! empty($validated["url"]) && ! Str::startsWith($validated["url"], ["/", "http://", "https://"])) {
                return back()->withErrors(["url" => "Inserire un percorso interno che inizi con / oppure un URL http o https."])->withInput();
            }

            $targetSection = MenuSection::find($validated["menu_section_id"]);
            if ($targetSection?->isSystem()) {
                return back()->withErrors(["menu" => "Le voci non possono essere spostate nelle aree di sistema."])->withInput();
            }

            $oldSectionId = $menuItem->menu_section_id;
            DB::transaction(function () use ($menuItem, $validated, $request, $oldSectionId) {
                $menuItem->update([
                    "label" => $validated["label"],
                    "route_name" => empty($validated["url"]) ? MenuItem::uniqueGeneratedRouteName($validated["label"], $menuItem->id) : null,
                    "url" => ($validated["url"] ?? null) ?: "#",
                    "is_active" => $request->boolean("is_active"),
                ]);
                $targetSectionId = (int) $validated["menu_section_id"];
                $menuItem->moveToPosition($targetSectionId, (int) ($validated["sort_order"] ?? MenuItem::where("menu_section_id", $targetSectionId)->count()));
                if ($oldSectionId !== $targetSectionId) {
                    MenuItem::normalizeSection($oldSectionId);
                }
            });

            return back()->with("status", "Voce verticale aggiornata.");
        })->name("menu.items.update");

        // Elimina la voce di menu selezionata.
        Route::delete("/menu/voci/{menuItem}", function (MenuItem $menuItem) {
            if ($menuItem->section?->isSystem()) {
                return back()->withErrors(["menu" => "Le voci dei menu principali di sistema non possono essere eliminate."]);
            }

            $sectionId = $menuItem->menu_section_id;
            $menuItem->delete();
            MenuItem::normalizeSection($sectionId);

            return back()->with("status", "Voce verticale eliminata.");
        })->name("menu.items.destroy");
    });

    // Mostra il profilo personale dell’utente connesso.
    Route::get("/profile", [ProfileController::class, "edit"])->name("profile.edit");
    // Aggiorna il profilo personale dell’utente connesso.
    Route::patch("/profile", [ProfileController::class, "update"])->name("profile.update");
    // Elimina il profilo personale dell’utente connesso.
    Route::delete("/profile", [ProfileController::class, "destroy"])->name("profile.destroy");
});

require __DIR__."/auth.php";
