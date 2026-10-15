<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MachineConfigurationController extends Controller
{
    // Mostra macchine, stabilimenti e intervallo di scansione.
    public function index(): View
    {
        return view("machine-configuration.index", [
            "machines" => $this->readMachines(),
            "pollingMinutes" => AppSetting::machinesPollingIntervalMinutes(),
            "sites" => Site::query()->orderByDesc("is_headquarters")->orderBy("name")->get(),
        ]);
    }

    // Valida e salva la frequenza delle scansioni.
    public function updatePolling(Request $request): RedirectResponse
    {
        $data = $request->validate([
            "polling_minutes" => ["required", "integer", "min:".AppSetting::MIN_MACHINES_POLLING_INTERVAL_MINUTES, "max:".AppSetting::MAX_MACHINES_POLLING_INTERVAL_MINUTES],
        ]);
        AppSetting::setValue(AppSetting::MACHINES_POLLING_INTERVAL_MINUTES_KEY, (string) $data["polling_minutes"]);
        return redirect()->route("machine-configuration.index")->with("status", "Intervallo di polling aggiornato.");
    }

    // Valida e aggiunge una macchina alla configurazione.
    public function store(Request $request): RedirectResponse
    {
        $machines = $this->readMachines();
        $machines[] = $this->validatedMachine($request, $machines);
        $this->writeMachines($machines);
        return redirect()->route("machine-configuration.index")->with("status", "Macchina aggiunta.");
    }

    // Aggiorna la macchina selezionata.
    public function update(Request $request, int $machine): RedirectResponse
    {
        $machines = $this->readMachines();
        abort_unless(array_key_exists($machine, $machines), 404);
        $machines[$machine] = $this->validatedMachine($request, $machines, $machine);
        $this->writeMachines($machines);
        return redirect()->route("machine-configuration.index")->with("status", "Macchina modificata.");
    }

    // Rimuove la macchina selezionata dalla configurazione.
    public function destroy(int $machine): RedirectResponse
    {
        $machines = $this->readMachines();
        abort_unless(array_key_exists($machine, $machines), 404);
        array_splice($machines, $machine, 1);
        $this->writeMachines($machines);
        return redirect()->route("machine-configuration.index")->with("status", "Macchina eliminata.");
    }

    // Valida endpoint, credenziali e stabilimento della macchina.
    private function validatedMachine(Request $request, array $machines, ?int $ignoreIndex = null): array
    {
        $otherNames = collect($machines)->except($ignoreIndex === null ? [] : [$ignoreIndex])->pluck("name")->filter()->all();
        $data = Validator::make($request->all(), [
            "name" => ["required", "string", "max:255", Rule::notIn($otherNames)],
            "ip" => ["required", "ip"],
            "port" => ["required", "integer", "between:1,65535"],
            "username" => ["nullable", "string", "max:255"],
            "password" => ["nullable", "string", "max:255"],
            "site_id" => ["required", "integer", "exists:sites,id"],
            "department" => ["nullable", "string", "max:255"],
        ], ["name.not_in" => "Esiste già una macchina con questo nome.", "ip.ip" => "Inserire un indirizzo IP valido."])->validate();

        foreach (["username", "password", "department"] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? trim($data[$field]) : null;
        }
        $data["plant"] = Site::query()->findOrFail($data["site_id"])->name;
        unset($data["site_id"]);
        $data["name"] = trim($data["name"]);
        $data["ip"] = trim($data["ip"]);
        $data["port"] = (int) $data["port"];
        return $data;
    }

    // Legge e controlla la struttura del file di configurazione.
    private function readMachines(): array
    {
        $path = $this->configPath();
        abort_unless(is_file($path) && is_readable($path), 503, "Il file di configurazione macchine non è leggibile.");
        try {
            $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable $exception) {
            report($exception);
            abort(503, "Il file di configurazione macchine non contiene JSON valido.");
        }
        abort_unless(is_array($data) && isset($data["machines"]) && is_array($data["machines"]), 503, "Elenco macchine non valido.");
        return array_values($data["machines"]);
    }

    // Salva la configurazione evitando scritture concorrenti o incomplete.
    private function writeMachines(array $machines): void
    {
        $path = $this->configPath();
        $directory = dirname($path);
        abort_unless(is_dir($directory) && is_writable($directory), 503, "La configurazione macchine non è scrivibile.");
        $json = json_encode(["machines" => array_values($machines)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
        $temporary = tempnam($directory, ".machines_config.");
        abort_if($temporary === false, 503, "Impossibile preparare il salvataggio.");
        try {
            if (file_put_contents($temporary, $json, LOCK_EX) === false) throw new \RuntimeException("Scrittura non riuscita.");
            chmod($temporary, 0660);
            if (! rename($temporary, $path)) throw new \RuntimeException("Sostituzione del file non riuscita.");
        } catch (\Throwable $exception) {
            @unlink($temporary);
            report($exception);
            abort(503, "Impossibile salvare la configurazione macchine.");
        }
    }

    // Risolve il percorso configurato per l’elenco macchine.
    private function configPath(): string
    {
        return (string) config("machines.config_file");
    }
}
