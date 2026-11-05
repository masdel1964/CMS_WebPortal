<?php

namespace App\Providers;

use App\Services\Modules\ModuleCatalog;
use Illuminate\Support\ServiceProvider;

/** Registra codice e viste dei pacchetti senza interrogare il database durante la cache delle rotte. */
class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $loader = require base_path('vendor/autoload.php');
        foreach ($this->app->make(ModuleCatalog::class)->all() as $package) {
            $loader->addPsr4($package['namespace'], $package['path'].'/src');
            $loader->addPsr4($package['namespace'].'Database\\Seeders\\', $package['path'].'/database/seeders');
        }
    }

    public function boot(): void
    {
        foreach ($this->app->make(ModuleCatalog::class)->all() as $code => $package) {
            $this->loadViewsFrom($package['path'].'/resources/views', $code);
        }
        if ($this->app->runningInConsole()) {
            $this->commands([\App\Console\Commands\ManageModules::class, \App\Console\Commands\InstallPortalBase::class]);
        }
    }
}
