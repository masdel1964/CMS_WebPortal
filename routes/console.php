<?php

use App\Jobs\ScanMachines;
use App\Models\AppSetting;
use App\Services\ExpiredGenericSessionPruner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Pulisce le sessioni generiche solo quando è trascorso l’intervallo configurato.
Artisan::command('sessions:prune-generic-expired', function (ExpiredGenericSessionPruner $sessionPruner) {
    $now = time();
    $intervalSeconds = AppSetting::sessionPruneIntervalMinutes() * 60;
    $lastRunAt = AppSetting::sessionPruneLastRunAt();

    if ($lastRunAt > 0 && ($now - $lastRunAt) < $intervalSeconds) {
        $this->info('Pulizia sessioni non eseguita: intervallo non ancora trascorso.');

        return;
    }

    $deleted = $sessionPruner->prune();
    AppSetting::setValue(AppSetting::SESSION_PRUNE_LAST_RUN_AT_KEY, (string) $now);

    $this->info('Sessioni generiche scadute eliminate: '.$deleted);
})->purpose('Elimina le sessioni scadute degli utenti generici');

// Pianifica controllo delle sessioni e lavorazione delle code evitando sovrapposizioni.
Schedule::command('sessions:prune-generic-expired')->everyMinute();
Schedule::command('queue:work database --queue=prints,default --stop-when-empty --tries=3')
    ->everyMinute()
    ->withoutOverlapping();

// Accoda la scansione quando il polling delle macchine è scaduto.
Schedule::call(function () {
    $lastRunAt = AppSetting::machinesPollingLastRunAt();
    $intervalSeconds = AppSetting::machinesPollingIntervalMinutes() * 60;
    if ($lastRunAt === 0 || (time() - $lastRunAt) >= $intervalSeconds) {
        ScanMachines::dispatch();
    }
})->name("machines:scan-dispatch")->everyMinute()->withoutOverlapping();
