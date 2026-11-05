<?php

namespace App\Services\Modules;

use RuntimeException;

/** Catalogo dei soli pacchetti locali distribuiti con il codice; non esegue upload o comandi remoti. */
class ModuleCatalog
{
    private array $errors = [];
    public function all(): array
    {
        $packages = [];
        $this->errors = [];
        foreach (glob(config('modules.path').'/*/manifest.json') ?: [] as $file) {
            $code = basename(dirname($file));
            try { $packages[$code] = $this->get($code); }
            catch (\Throwable $e) { $this->errors[$code] = $e->getMessage(); }
        }
        return $packages;
    }

    public function errors(): array
    {
        $this->all();
        return $this->errors;
    }

    public function get(string $code): array
    {
        if (! preg_match('/^[a-z][a-z0-9_]*$/', $code)) {
            throw new RuntimeException('Codice modulo non valido.');
        }
        $path = config('modules.path').'/'.$code;
        $file = $path.'/manifest.json';
        if (! is_file($file)) {
            throw new RuntimeException('Pacchetto locale non trovato: '.$code);
        }
        $manifest = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        if (($manifest['code'] ?? null) !== $code || empty($manifest['name'])
            || ! preg_match('/^\d+\.\d+\.\d+$/', $manifest['version'] ?? '')
            || ! preg_match('/^\d+\.\d+\.\d+$/', $manifest['required_base_version'] ?? '')
            || ! preg_match('/^PortalModules\\\\[A-Za-z][A-Za-z0-9]*\\\\$/', $manifest['namespace'] ?? '')
            || ! preg_match('/^[A-Z][A-Z0-9]*_$/', $manifest['table_prefix'] ?? '')) {
            throw new RuntimeException('Manifesto del modulo non valido: '.$code);
        }
        return $manifest + ['path' => $path];
    }
}
