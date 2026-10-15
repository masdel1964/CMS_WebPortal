<?php

namespace App\Jobs;

use App\Models\AppSetting;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Process;
use RuntimeException;

class ScanMachines implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 120;
    public int $uniqueFor = 300;

    // Accoda la scansione e memorizza l’eventuale richiesta forzata.
    public function __construct(public bool $force = false)
    {
        $this->onQueue("default");
    }

    // Usa una chiave comune per evitare scansioni accodate duplicate.
    public function uniqueId(): string
    {
        return "opcua-machine-scan";
    }

    // Rispetta il polling configurato ed esegue lo scanner Python con un tempo massimo.
    public function handle(): void
    {
        $lastRunAt = AppSetting::machinesPollingLastRunAt();
        $intervalSeconds = AppSetting::machinesPollingIntervalMinutes() * 60;
        if (! $this->force && $lastRunAt > 0 && (time() - $lastRunAt) < $intervalSeconds) {
            return;
        }

        AppSetting::setValue(AppSetting::MACHINES_POLLING_LAST_RUN_AT_KEY, (string) time());

        $result = Process::env([
            "PYTHONPATH" => (string) config("machines.python_path"),
        ])->timeout($this->timeout - 5)->run([
            (string) config("machines.python_binary"),
            (string) config("machines.scanner_script"),
            "--config", (string) config("machines.config_file"),
            "--output", (string) config("machines.status_file"),
            "--public-key", (string) config("machines.public_key_file"),
            "--once",
        ]);

        if ($result->failed()) {
            throw new RuntimeException("Scansione OPC UA non riuscita: ".trim($result->errorOutput() ?: $result->output()));
        }
    }
}
