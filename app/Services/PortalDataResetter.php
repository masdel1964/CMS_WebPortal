<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\MenuItem;
use App\Models\MenuSection;
use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PortalDataResetter
{
    // Coordina ripristino, transazione e file; segnala eventuali residui da eliminare.
    public function reset(User $supervisor, bool $purgeCustomStructure = false): bool
    {
        if (! $supervisor->isSupervisor()) {
            throw new RuntimeException('Operazione riservata al supervisor.');
        }
        foreach (['local', 'public'] as $disk) {
            if (config("filesystems.disks.$disk.driver") !== 'local') {
                throw new RuntimeException('Il ripristino richiede archivi locali per stampe e logo.');
            }
        }
        $lock = fopen(Storage::disk('local')->path('.reset-defaults.lock'), 'c');
        if (! $lock) {
            throw new RuntimeException('Impossibile proteggere il ripristino.');
        }
        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            throw new RuntimeException('Un ripristino è già in corso.');
        }
        $staged = [];
        $staging = Storage::disk('local')->path('.reset-staging/'.Str::uuid());
        try {
            try {
                $this->stageFiles($staging, $staged);
                DB::transaction(function () use ($supervisor, $purgeCustomStructure): void {
                    $this->clearOperationalTables();
                    if (Schema::hasTable('user_group_user')) {
                        DB::table('user_group_user')->where('user_id', '!=', $supervisor->id)->delete();
                    }
                    User::query()->whereKeyNot($supervisor->id)->delete();
                    if ($purgeCustomStructure) {
                        $this->restoreDefaultStructure();
                    }
                    $this->restoreDefaultSettings();
                    if (Schema::hasTable('menu_items')) {
                        MenuItem::query()->where('route_name', 'stampe.index')->update(['is_active' => false]);
                    }
                    UserGroup::syncSystemGroups();
                });
            } catch (Throwable $exception) {
                foreach (array_reverse($staged) as [$original, $temporary]) {
                    if (! rename($temporary, $original)) {
                        throw new RuntimeException('Impossibile ripristinare un file: recuperarlo dalla cartella privata '.$staging, 0, $exception);
                    }
                }
                if (is_dir($staging)) { rmdir($staging); }
                throw $exception;
            }
            // I file sono già esclusi dal portale. Un errore di rimozione non annulla il database.
            $clean = true;
            foreach ($staged as [, $temporary]) {
                if (! @unlink($temporary)) { $clean = false; }
            }
            if (is_dir($staging) && ! @rmdir($staging)) { $clean = false; }
            if (! $clean) {
                report(new RuntimeException('Ripristino completato; residui da eliminare nella cartella privata '.$staging));
            }
            return $clean;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    // Sposta stampe e logo in un’area privata, così da recuperarli se il database fallisce.
    private function stageFiles(string $staging, array &$staged): void
    {
        $files = [];
        foreach (Storage::disk('local')->allFiles('prints') as $file) {
            $files[] = Storage::disk('local')->path($file);
        }
        $logo = AppSetting::organizationLogoPath();
        if ($logo && Storage::disk('public')->exists($logo)) {
            $files[] = Storage::disk('public')->path($logo);
        }
        if ($files === []) { return; }
        if (! mkdir($staging, 0700, true)) {
            throw new RuntimeException('Impossibile preparare i file per il ripristino.');
        }
        foreach (array_unique($files) as $index => $original) {
            if (is_link($original) || ! is_file($original) || stat($original)['dev'] !== stat($staging)['dev']) {
                throw new RuntimeException('File non compatibile con lo spostamento sicuro del ripristino.');
            }
            $temporary = $staging.'/'.$index;
            if (! rename($original, $temporary)) {
                throw new RuntimeException('Impossibile preparare un file: nessun dato è stato cancellato.');
            }
            $staged[] = [$original, $temporary];
        }
    }

    // Ricrea aree e menu standard ed elimina gruppi e abilitazioni personalizzati.
    private function restoreDefaultStructure(): void
    {
        $menus = [
            'dashboard' => ['Dashboard', false, [
                'dashboard' => 'Panoramica', 'stampe.index' => 'Stampe',
                'dashboard-machines.index' => 'Dashboard macchine',
                'machine-configuration.index' => 'Configurazione macchine', 'info.index' => 'Info',
            ]],
            'amministrazione' => ['Amministrazione', true, [
                'configurazione.index' => 'Configurazione', 'aree.index' => 'Aree',
                'menu.index' => 'Menu', 'layout.index' => 'Layout', 'gruppi.index' => 'Gruppi',
                'stabilimenti.index' => 'Stabilimenti', 'utenti.index' => 'Utenti',
                'abilitazioni.index' => 'Abilitazioni', 'sessioni.index' => 'Sessioni',
                'jobs.index' => 'Job di sistema', 'info-system.index' => 'Info system',
            ]],
            'manutenzione' => ['Manutenzione', true, [
                'attivita-pianificate.index' => 'Attività pianificate',
                'log-sistema.index' => 'Log di sistema', 'stato-servizi.index' => 'Stato servizi',
                'tabelle-sistema.index' => 'Tabelle di sistema',
            ]],
        ];
        DB::table('menu_sections')->whereNotIn('key', array_keys($menus))->delete();
        // Ricreare le voci elimina anche duplicati e personalizzazioni nelle aree di sistema.
        DB::table('menu_items')->delete();
        foreach ($menus as $key => [$label, $adminOnly, $items]) {
            DB::table('menu_sections')->updateOrInsert(['key' => $key], [
                'label' => $label, 'sort_order' => (array_search($key, array_keys($menus)) + 1) * 10,
                'is_admin_only' => $adminOnly, 'is_active' => true, 'is_system' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $id = DB::table('menu_sections')->where('key', $key)->value('id');
            foreach ($items as $route => $name) {
                DB::table('menu_items')->insert([
                    'menu_section_id' => $id, 'label' => $name, 'route_name' => $route,
                    'url' => '#', 'sort_order' => (array_search($route, array_keys($items)) + 1) * 10,
                    'is_active' => $route !== 'stampe.index', 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        DB::table('user_groups')->whereNotIn('key', [UserGroup::SUPERVISOR_KEY, UserGroup::GENERIC_KEY])->delete();
        DB::table('menu_section_user_group')->delete();
    }

    // Svuota le tabelle operative coinvolte nel ripristino.
    private function clearOperationalTables(): void
    {
        foreach ([
            "system_logs",
            "print_jobs",
            "jobs",
            "job_batches",
            "failed_jobs",
            "sessions",
            "password_reset_tokens",
            "cache",
            "cache_locks",
        ] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->delete();
            }
        }
    }

    // Ripristina le impostazioni preservando versione e parametri di scansione delle macchine.
    private function restoreDefaultSettings(): void
    {
        if (! Schema::hasTable("app_settings")) {
            return;
        }

        $defaults = [
            AppSetting::LAYOUT_NAVIGATION_KEY => AppSetting::DEFAULT_LAYOUT_NAVIGATION,
            AppSetting::LAYOUT_PALETTE_KEY => AppSetting::DEFAULT_LAYOUT_PALETTE,
            AppSetting::MACHINES_POLLING_INTERVAL_MINUTES_KEY => (string) AppSetting::machinesPollingIntervalMinutes(),
            AppSetting::MACHINES_POLLING_LAST_RUN_AT_KEY => (string) AppSetting::machinesPollingLastRunAt(),
            AppSetting::AUTH_MODE_KEY => AppSetting::AUTH_MODE_LOCAL,
            AppSetting::SESSION_TIMEOUT_MINUTES_KEY => (string) AppSetting::DEFAULT_SESSION_TIMEOUT_MINUTES,
            AppSetting::SESSION_MULTIPLE_ALLOWED_KEY => "1",
            AppSetting::SESSION_PRUNE_INTERVAL_MINUTES_KEY => (string) AppSetting::DEFAULT_SESSION_PRUNE_INTERVAL_MINUTES,
            AppSetting::PORTAL_VERSION_KEY => AppSetting::portalVersion(),
            AppSetting::PORTAL_VERSION_DATE_KEY => AppSetting::portalVersionDate(),
            AppSetting::ORGANIZATION_NAME_KEY => AppSetting::DEFAULT_ORGANIZATION_NAME,
            AppSetting::ORGANIZATION_WELCOME_TEXT_KEY => "",
            AppSetting::ORGANIZATION_MAIL_FROM_KEY => null,
            AppSetting::SMTP_ENABLED_KEY => "0",
            AppSetting::SMTP_HOST_KEY => "",
            AppSetting::SMTP_PORT_KEY => "587",
            AppSetting::SMTP_SCHEME_KEY => "tls",
            AppSetting::SMTP_USERNAME_KEY => "",
            AppSetting::SMTP_PASSWORD_KEY => "",
            AppSetting::ORGANIZATION_LOGO_PATH_KEY => null,
            AppSetting::PRINTS_ENABLED_KEY => "0",
            AppSetting::DASHBOARD_WIDGET_DATE_KEY => "1",
            AppSetting::DASHBOARD_WIDGET_WEATHER_KEY => "1",
            AppSetting::DASHBOARD_WIDGET_SUMMARY_KEY => "1",
            AppSetting::DASHBOARD_WIDGET_QUICK_ACTIONS_KEY => "1",
            AppSetting::DASHBOARD_WIDGET_PROFILE_KEY => "1",
            AppSetting::EXCHANGE_DATABASE_ENABLED_KEY => "0",
            AppSetting::EXCHANGE_DATABASE_DRIVER_KEY => "pgsql",
            AppSetting::EXCHANGE_DATABASE_HOST_KEY => "",
            AppSetting::EXCHANGE_DATABASE_PORT_KEY => "",
            AppSetting::EXCHANGE_DATABASE_NAME_KEY => "",
            AppSetting::EXCHANGE_DATABASE_USERNAME_KEY => "",
            AppSetting::EXCHANGE_DATABASE_PASSWORD_KEY => "",
            AppSetting::EXCHANGE_DATABASE_SQLSRV_ENCRYPT_KEY => "1",
            AppSetting::EXCHANGE_DATABASE_SQLSRV_TRUST_CERTIFICATE_KEY => "1",
        ];

        $now = now();

        DB::table("app_settings")->delete();
        DB::table("app_settings")->insert(
            collect($defaults)
                ->map(fn ($value, $key) => [
                    "key" => $key,
                    "value" => $value,
                    "created_at" => $now,
                    "updated_at" => $now,
                ])
                ->values()
                ->all()
        );
    }
}
