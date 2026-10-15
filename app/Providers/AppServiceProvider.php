<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Models\MenuItem;
use App\Models\MenuSection;
use App\Models\User;
use App\Models\UserGroup;
use App\Services\SystemLogWriter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Punto di registrazione dei servizi applicativi.
     */
    public function register(): void
    {
        //
    }

    /**
     * Applica le impostazioni email e collega gli eventi dei modelli al registro di audit.
     */
    public function boot(): void
    {
        $smtp = AppSetting::smtpConfig();
        $mailFrom = AppSetting::organizationMailFrom();

        config([
            "mail.default" => $smtp["enabled"] ? "smtp" : config("mail.default"),
            "mail.mailers.smtp.scheme" => $smtp["scheme"] === "ssl" ? "smtps" : null,
            "mail.mailers.smtp.host" => $smtp["host"] ?: config("mail.mailers.smtp.host"),
            "mail.mailers.smtp.port" => $smtp["port"] ?: config("mail.mailers.smtp.port"),
            "mail.mailers.smtp.username" => $smtp["username"] ?: null,
            "mail.mailers.smtp.password" => $smtp["password"] ?: null,
            "mail.from.address" => $mailFrom ?: config("mail.from.address"),
            "mail.from.name" => AppSetting::organizationName(),
        ]);
        foreach ([AppSetting::class, MenuItem::class, MenuSection::class, User::class, UserGroup::class] as $modelClass) {
            $modelClass::created(fn ($model) => SystemLogWriter::recordModelEvent("created", $model));
            $modelClass::updated(fn ($model) => SystemLogWriter::recordModelEvent("updated", $model));
            $modelClass::deleted(fn ($model) => SystemLogWriter::recordModelEvent("deleted", $model));
        }
    }
}
