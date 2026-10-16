<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class AppSetting extends Model
{
    public const AUTH_MODE_KEY = "auth.mode";
    public const AUTH_MODE_LOCAL = "local";
    public const AUTH_MODE_LDAP = "ldap";
    public const AUTH_MODE_MIXED = "mixed";
    public const SESSION_TIMEOUT_MINUTES_KEY = "session.timeout_minutes";
    public const SESSION_MULTIPLE_ALLOWED_KEY = "session.multiple_allowed";
    public const DEFAULT_SESSION_TIMEOUT_MINUTES = 15;
    public const MIN_SESSION_TIMEOUT_MINUTES = 1;
    public const MAX_SESSION_TIMEOUT_MINUTES = 1440;
    public const SESSION_PRUNE_INTERVAL_MINUTES_KEY = "jobs.session_prune.interval_minutes";
    public const SESSION_PRUNE_LAST_RUN_AT_KEY = "jobs.session_prune.last_run_at";
    public const DEFAULT_SESSION_PRUNE_INTERVAL_MINUTES = 1;
    public const MIN_SESSION_PRUNE_INTERVAL_MINUTES = 1;
    public const MAX_SESSION_PRUNE_INTERVAL_MINUTES = 1440;
    public const MACHINES_POLLING_INTERVAL_MINUTES_KEY = "machines.polling.interval_minutes";
    public const MACHINES_POLLING_LAST_RUN_AT_KEY = "machines.polling.last_run_at";
    public const DEFAULT_MACHINES_POLLING_INTERVAL_MINUTES = 30;
    public const MIN_MACHINES_POLLING_INTERVAL_MINUTES = 1;
    public const MAX_MACHINES_POLLING_INTERVAL_MINUTES = 1440;
    public const PORTAL_VERSION_KEY = "portal.version";
    public const PORTAL_VERSION_DATE_KEY = "portal.version_date";
    public const DEFAULT_PORTAL_VERSION = "v1.0.0";
    public const DEFAULT_PORTAL_VERSION_DATE = "2026-10-15";
    public const ORGANIZATION_NAME_KEY = "organization.name";
    public const ORGANIZATION_MAIL_FROM_KEY = "organization.mail_from";
    public const SMTP_ENABLED_KEY = "mail.smtp.enabled";
    public const SMTP_HOST_KEY = "mail.smtp.host";
    public const SMTP_PORT_KEY = "mail.smtp.port";
    public const SMTP_SCHEME_KEY = "mail.smtp.scheme";
    public const SMTP_USERNAME_KEY = "mail.smtp.username";
    public const SMTP_PASSWORD_KEY = "mail.smtp.password";
    public const ORGANIZATION_WELCOME_TEXT_KEY = "organization.welcome_text";
    public const ORGANIZATION_LOGO_PATH_KEY = "organization.logo_path";
    public const PRINTS_ENABLED_KEY = "prints.enabled";
    public const DASHBOARD_WIDGET_DATE_KEY = "dashboard.widgets.date";
    public const DASHBOARD_WIDGET_WEATHER_KEY = "dashboard.widgets.weather";
    public const DASHBOARD_WIDGET_SUMMARY_KEY = "dashboard.widgets.summary";
    public const DASHBOARD_WIDGET_QUICK_ACTIONS_KEY = "dashboard.widgets.quick_actions";
    public const DASHBOARD_WIDGET_PROFILE_KEY = "dashboard.widgets.profile";
    public const EXCHANGE_DATABASE_ENABLED_KEY = "exchange_database.enabled";
    public const EXCHANGE_DATABASE_DRIVER_KEY = "exchange_database.driver";
    public const EXCHANGE_DATABASE_HOST_KEY = "exchange_database.host";
    public const EXCHANGE_DATABASE_PORT_KEY = "exchange_database.port";
    public const EXCHANGE_DATABASE_NAME_KEY = "exchange_database.database";
    public const EXCHANGE_DATABASE_USERNAME_KEY = "exchange_database.username";
    public const EXCHANGE_DATABASE_PASSWORD_KEY = "exchange_database.password";
    public const EXCHANGE_DATABASE_SQLSRV_ENCRYPT_KEY = "exchange_database.sqlsrv_encrypt";
    public const EXCHANGE_DATABASE_SQLSRV_TRUST_CERTIFICATE_KEY = "exchange_database.sqlsrv_trust_certificate";
    public const DEFAULT_ORGANIZATION_NAME = "Portale Aziendale";
    public const LAYOUT_NAVIGATION_KEY = "layout.navigation";
    public const LAYOUT_COLOR_HEADER_KEY = "layout.color.header";
    public const LAYOUT_COLOR_NAVIGATION_KEY = "layout.color.navigation";
    public const LAYOUT_COLOR_ACCENT_KEY = "layout.color.accent";
    public const LAYOUT_COLOR_BACKGROUND_KEY = "layout.color.background";
    public const LAYOUT_COLOR_SURFACE_KEY = "layout.color.surface";
    public const LAYOUT_COLOR_TEXT_KEY = "layout.color.text";
    public const LAYOUT_PALETTE_KEY = "layout.palette";
    public const DEFAULT_LAYOUT_NAVIGATION = "classic";
    public const DEFAULT_LAYOUT_PALETTE = "istituzionale";

    public const DEFAULT_LAYOUT_COLORS = [
        "header" => "#003366",
        "navigation" => "#0055aa",
        "accent" => "#dbeafe",
        "background" => "#f0f0f0",
        "surface" => "#ffffff",
        "text" => "#333333",
    ];

    protected $fillable = [
        "key",
        "value",
    ];

    // Elenca le modalità di autenticazione disponibili.
    public static function authModes(): array
    {
        return [
            self::AUTH_MODE_LOCAL => "Locale",
            self::AUTH_MODE_LDAP => "LDAP",
            self::AUTH_MODE_MIXED => "Misto",
        ];
    }

    // Elenca le disposizioni della navigazione.
    public static function layoutNavigations(): array
    {
        return [
            "classic" => "Classico",
            "sidebar" => "Laterale",
            "compact" => "Compatto",
        ];
    }

    // Definisce palette e colori dei temi disponibili.
    public static function layoutPalettes(): array
    {
        return [
            "istituzionale" => [
                "label" => "Istituzionale",
                "description" => "Blu classico, chiaro e professionale.",
                "colors" => self::DEFAULT_LAYOUT_COLORS,
            ],
            "ardesia" => [
                "label" => "Ardesia",
                "description" => "Toni neutri e sobri ad alto contrasto.",
                "colors" => [
                    "header" => "#1e293b", "navigation" => "#334155", "accent" => "#e2e8f0",
                    "background" => "#f1f5f9", "surface" => "#ffffff", "text" => "#1e293b",
                ],
            ],
            "bosco" => [
                "label" => "Bosco",
                "description" => "Verdi naturali con superfici luminose.",
                "colors" => [
                    "header" => "#14532d", "navigation" => "#166534", "accent" => "#dcfce7",
                    "background" => "#f0fdf4", "surface" => "#ffffff", "text" => "#1f2937",
                ],
            ],
            "borgogna" => [
                "label" => "Borgogna",
                "description" => "Rosso profondo con tonalita calde.",
                "colors" => [
                    "header" => "#701a36", "navigation" => "#9f1239", "accent" => "#ffe4e6",
                    "background" => "#fff1f2", "surface" => "#ffffff", "text" => "#292524",
                ],
            ],
            "indaco" => [
                "label" => "Indaco",
                "description" => "Viola-blu moderno e ben leggibile.",
                "colors" => [
                    "header" => "#312e81", "navigation" => "#4338ca", "accent" => "#e0e7ff",
                    "background" => "#eef2ff", "surface" => "#ffffff", "text" => "#1f2937",
                ],
            ],
            "notte" => [
                "label" => "Notte",
                "description" => "Blu notte con testo chiaro e contrasto elevato.",
                "dark" => true,
                "colors" => [
                    "header" => "#020617", "navigation" => "#0f172a", "accent" => "#334155",
                    "background" => "#0f172a", "surface" => "#1e293b", "text" => "#f8fafc",
                ],
            ],
            "grafite" => [
                "label" => "Grafite",
                "description" => "Grigi antracite minimali e riposanti.",
                "dark" => true,
                "colors" => [
                    "header" => "#18181b", "navigation" => "#27272a", "accent" => "#3f3f46",
                    "background" => "#18181b", "surface" => "#27272a", "text" => "#fafafa",
                ],
            ],
            "oceano-notturno" => [
                "label" => "Oceano notturno",
                "description" => "Tonalita petrolio scure con testo ghiaccio.",
                "dark" => true,
                "colors" => [
                    "header" => "#082f49", "navigation" => "#0c4a6e", "accent" => "#155e75",
                    "background" => "#082f49", "surface" => "#164e63", "text" => "#ecfeff",
                ],
            ],
            "melanzana" => [
                "label" => "Melanzana",
                "description" => "Viola profondo con superfici morbide e leggibili.",
                "dark" => true,
                "colors" => [
                    "header" => "#2e1065", "navigation" => "#4c1d95", "accent" => "#6b21a8",
                    "background" => "#2e1065", "surface" => "#3b0764", "text" => "#faf5ff",
                ],
            ],
        ];
    }

    // Compone il layout applicando valori validi e predefiniti.
    public static function layoutSettings(): array
    {
        $navigation = self::getValue(self::LAYOUT_NAVIGATION_KEY, self::DEFAULT_LAYOUT_NAVIGATION);
        $palette = self::getValue(self::LAYOUT_PALETTE_KEY, self::DEFAULT_LAYOUT_PALETTE);

        if (! array_key_exists($navigation, self::layoutNavigations())) {
            $navigation = self::DEFAULT_LAYOUT_NAVIGATION;
        }

        if (! array_key_exists($palette, self::layoutPalettes())) {
            $palette = self::DEFAULT_LAYOUT_PALETTE;
        }

        return [
            "navigation" => $navigation,
            "palette" => $palette,
            "dark" => self::layoutPalettes()[$palette]["dark"] ?? false,
            "colors" => self::layoutPalettes()[$palette]["colors"],
        ];
    }

    // Espone le chiavi storiche dei colori usate dalle migrazioni.
    public static function layoutColorKeys(): array
    {
        return [
            "header" => self::LAYOUT_COLOR_HEADER_KEY,
            "navigation" => self::LAYOUT_COLOR_NAVIGATION_KEY,
            "accent" => self::LAYOUT_COLOR_ACCENT_KEY,
            "background" => self::LAYOUT_COLOR_BACKGROUND_KEY,
            "surface" => self::LAYOUT_COLOR_SURFACE_KEY,
            "text" => self::LAYOUT_COLOR_TEXT_KEY,
        ];
    }

    // Elenca i motori supportati per il database di scambio.
    public static function exchangeDatabaseDrivers(): array
    {
        return [
            "pgsql" => "PostgreSQL",
            "mysql" => "MySQL / MariaDB",
            "sqlsrv" => "SQL Server",
            "sqlite" => "SQLite",
        ];
    }

    // Associa le porte predefinite ai motori del database di scambio.
    public static function exchangeDatabaseDefaultPorts(): array
    {
        return [
            "pgsql" => "5432",
            "mysql" => "3306",
            "sqlsrv" => "1433",
            "sqlite" => "",
        ];
    }

    // Legge un’impostazione, usando il valore di riserva quando assente.
    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (! Schema::hasTable("app_settings")) {
            return $default;
        }

        return self::query()->where("key", $key)->value("value") ?? $default;
    }

    // Crea o aggiorna un’impostazione persistente.
    public static function setValue(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(
            ["key" => $key],
            ["value" => $value]
        );
    }

    // Recupera una modalità di autenticazione riconosciuta.
    public static function authMode(): string
    {
        $mode = self::getValue(self::AUTH_MODE_KEY, self::AUTH_MODE_LOCAL);

        return array_key_exists($mode, self::authModes()) ? $mode : self::AUTH_MODE_LOCAL;
    }

    // Legge il limite di inattività e lo mantiene nei valori ammessi.
    public static function sessionTimeoutMinutes(): int
    {
        $minutes = (int) self::getValue(self::SESSION_TIMEOUT_MINUTES_KEY, (string) self::DEFAULT_SESSION_TIMEOUT_MINUTES);

        return max(self::MIN_SESSION_TIMEOUT_MINUTES, min(self::MAX_SESSION_TIMEOUT_MINUTES, $minutes));
    }

    // Indica se sono consentite sessioni simultanee.
    public static function allowsMultipleSessions(): bool
    {
        return self::getValue(self::SESSION_MULTIPLE_ALLOWED_KEY, "1") === "1";
    }

    // Legge la frequenza della pulizia delle sessioni.
    public static function sessionPruneIntervalMinutes(): int
    {
        $minutes = (int) self::getValue(self::SESSION_PRUNE_INTERVAL_MINUTES_KEY, (string) self::DEFAULT_SESSION_PRUNE_INTERVAL_MINUTES);

        return max(self::MIN_SESSION_PRUNE_INTERVAL_MINUTES, min(self::MAX_SESSION_PRUNE_INTERVAL_MINUTES, $minutes));
    }

    // Recupera l’istante dell’ultima pulizia delle sessioni.
    public static function sessionPruneLastRunAt(): int
    {
        return (int) self::getValue(self::SESSION_PRUNE_LAST_RUN_AT_KEY, "0");
    }

    // Legge la frequenza di scansione delle macchine nei limiti ammessi.
    public static function machinesPollingIntervalMinutes(): int
    {
        $minutes = (int) self::getValue(self::MACHINES_POLLING_INTERVAL_MINUTES_KEY, (string) self::DEFAULT_MACHINES_POLLING_INTERVAL_MINUTES);
        return max(self::MIN_MACHINES_POLLING_INTERVAL_MINUTES, min(self::MAX_MACHINES_POLLING_INTERVAL_MINUTES, $minutes));
    }

    // Recupera l’istante dell’ultima scansione macchine.
    public static function machinesPollingLastRunAt(): int
    {
        return (int) self::getValue(self::MACHINES_POLLING_LAST_RUN_AT_KEY, "0");
    }

    // Legge la versione del portale salvata nelle impostazioni.
    public static function portalVersion(): string
    {
        return self::getValue(self::PORTAL_VERSION_KEY, self::DEFAULT_PORTAL_VERSION) ?: self::DEFAULT_PORTAL_VERSION;
    }

    // Legge la data associata alla versione del portale.
    public static function portalVersionDate(): string
    {
        return self::getValue(self::PORTAL_VERSION_DATE_KEY, self::DEFAULT_PORTAL_VERSION_DATE) ?: self::DEFAULT_PORTAL_VERSION_DATE;
    }

    // Recupera il nome dell’organizzazione visualizzato nel portale.
    public static function organizationName(): string
    {
        return self::getValue(self::ORGANIZATION_NAME_KEY, self::DEFAULT_ORGANIZATION_NAME) ?: self::DEFAULT_ORGANIZATION_NAME;
    }

    // Compone i parametri del servizio di invio email.
    public static function smtpConfig(): array
    {
        return [
            "enabled" => self::getValue(self::SMTP_ENABLED_KEY, "0") === "1",
            "host" => self::getValue(self::SMTP_HOST_KEY, ""),
            "port" => (int) self::getValue(self::SMTP_PORT_KEY, "587"),
            "scheme" => self::getValue(self::SMTP_SCHEME_KEY, "tls"),
            "username" => self::getValue(self::SMTP_USERNAME_KEY, ""),
            "password" => self::getValue(self::SMTP_PASSWORD_KEY, ""),
        ];
    }

    // Recupera l’indirizzo mittente dell’organizzazione.
    public static function organizationMailFrom(): ?string
    {
        return self::getValue(self::ORGANIZATION_MAIL_FROM_KEY);
    }

    // Legge il messaggio di benvenuto personalizzato.
    public static function organizationWelcomeText(): string
    {
        return self::getValue(self::ORGANIZATION_WELCOME_TEXT_KEY, "") ?? "";
    }

    // Recupera il percorso del logo personalizzato.
    public static function organizationLogoPath(): ?string
    {
        return self::getValue(self::ORGANIZATION_LOGO_PATH_KEY);
    }

    public static function publicDashboardSettings(): array
    {
        return [
            "enabled" => self::getValue("machines.public.pagination.enabled", "0") === "1",
            "seconds" => max(5, min(300, (int) self::getValue("machines.public.pagination.seconds", "15"))),
            "indicator" => self::getValue("machines.public.pagination.indicator", "1") === "1",
        ];
    }

    // Indica quali riquadri della dashboard sono abilitati.
    public static function dashboardWidgets(): array
    {
        return [
            "date" => self::getValue(self::DASHBOARD_WIDGET_DATE_KEY, "1") === "1",
            "weather" => self::getValue(self::DASHBOARD_WIDGET_WEATHER_KEY, "1") === "1",
            "summary" => self::getValue(self::DASHBOARD_WIDGET_SUMMARY_KEY, "1") === "1",
            "quick_actions" => self::getValue(self::DASHBOARD_WIDGET_QUICK_ACTIONS_KEY, "1") === "1",
            "profile" => self::getValue(self::DASHBOARD_WIDGET_PROFILE_KEY, "1") === "1",
        ];
    }

    // Indica se la gestione delle stampe è disponibile.
    public static function printsEnabled(): bool
    {
        return self::getValue(self::PRINTS_ENABLED_KEY, "0") === "1";
    }

    // Compone i parametri di collegamento al database di scambio.
    public static function exchangeDatabaseConfig(): array
    {
        $driver = self::getValue(self::EXCHANGE_DATABASE_DRIVER_KEY, "pgsql") ?: "pgsql";

        if (! array_key_exists($driver, self::exchangeDatabaseDrivers())) {
            $driver = "pgsql";
        }

        return [
            "enabled" => self::getValue(self::EXCHANGE_DATABASE_ENABLED_KEY, "0") === "1",
            "driver" => $driver,
            "host" => self::getValue(self::EXCHANGE_DATABASE_HOST_KEY, ""),
            "port" => self::getValue(self::EXCHANGE_DATABASE_PORT_KEY, self::exchangeDatabaseDefaultPorts()[$driver] ?? ""),
            "database" => self::getValue(self::EXCHANGE_DATABASE_NAME_KEY, ""),
            "username" => self::getValue(self::EXCHANGE_DATABASE_USERNAME_KEY, ""),
            "password" => self::getValue(self::EXCHANGE_DATABASE_PASSWORD_KEY, ""),
            "sqlsrv_encrypt" => self::getValue(self::EXCHANGE_DATABASE_SQLSRV_ENCRYPT_KEY, "1") === "1",
            "sqlsrv_trust_certificate" => self::getValue(self::EXCHANGE_DATABASE_SQLSRV_TRUST_CERTIFICATE_KEY, "1") === "1",
        ];
    }
}
