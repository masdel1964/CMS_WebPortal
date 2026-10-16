<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class MachineDashboardController extends Controller
{
    // Mostra la dashboard di monitoraggio delle macchine.
    public function index(): View
    {
        return view("dashboard-machines.index", [
            "refreshSeconds" => max(5, (int) config("machines.refresh_seconds", 10)),
        ]);
    }

    public function publicIndex(): View
    {
        return view("stato-macchine.index", [
            "pagination" => \App\Models\AppSetting::publicDashboardSettings(),
            "refreshSeconds" => max(5, (int) config("machines.refresh_seconds", 10)),
        ]);
    }

    // Pubblica solo identità e stato, senza endpoint OPC UA o dati di produzione.
    public function publicStatus(): JsonResponse
    {
        $response = $this->status();
        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        $snapshot = $response->getData(true);
        $machines = collect($snapshot["machines"])->map(function (array $item) {
            $machine = $item["machine"] ?? [];
            $online = strtolower(trim($item["connection"]["state"] ?? "")) === "online";
            $state = strtolower(trim($machine["state"] ?? ""));

            return [
                "name" => $machine["name"] ?? "-",
                "plant" => $machine["plant"] ?? "-",
                "department" => $machine["department"] ?? "-",
                "state" => ! $online || $state === "spenta" ? "spenta" : match ($state) {
                    "lavorazione", "produzione" => "produzione",
                    "accesa" => "accesa",
                    default => "sconosciuto",
                },
            ];
        })->sortBy([["plant", "asc"], ["department", "asc"], ["name", "asc"]])->values();

        return response()->json([
            "generated_at" => $snapshot["generated_at"] ?? null,
            "machines" => $machines,
        ])->withHeaders($this->noCacheHeaders());
    }

    // Legge lo stato prodotto dallo scanner e restituisce i dati alla dashboard.
    public function status(): JsonResponse
    {
        $path = (string) config("machines.status_file");

        if ($path === "" || ! is_file($path) || ! is_readable($path)) {
            return $this->errorResponse("Il file di stato delle macchine non è disponibile.", 503);
        }

        try {
            $contents = file_get_contents($path);
            if ($contents === false) {
                throw new \RuntimeException("Lettura del file non riuscita.");
            }

            $status = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($status) || ! isset($status["machines"]) || ! is_array($status["machines"])) {
                throw new \UnexpectedValueException("Lo snapshot non contiene un elenco macchine valido.");
            }
        } catch (\Throwable $exception) {
            report($exception);

            return $this->errorResponse("Il file di stato delle macchine non è valido.", 503);
        }

        return response()->json($status)->withHeaders($this->noCacheHeaders());
    }

    // Prepara una risposta coerente quando lo stato macchine non è disponibile.
    private function errorResponse(string $message, int $status): JsonResponse
    {
        return response()->json(["message" => $message], $status)
            ->withHeaders($this->noCacheHeaders());
    }

    // Impedisce che browser o proxy riutilizzino uno stato macchine superato.
    private function noCacheHeaders(): array
    {
        return [
            "Cache-Control" => "no-store, no-cache, must-revalidate, max-age=0",
            "Pragma" => "no-cache",
        ];
    }
}
