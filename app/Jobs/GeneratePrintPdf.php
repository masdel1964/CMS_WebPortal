<?php

namespace App\Jobs;

use App\Models\PrintJob;
use App\Services\SimplePdfGenerator;
use App\Services\SystemLogWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GeneratePrintPdf implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    // Associa il job alla stampa da generare.
    public function __construct(public int $printJobId)
    {
        $this->onQueue("prints");
    }

    // Prepara i dati, genera il PDF e aggiorna l’esito della stampa.
    public function handle(SimplePdfGenerator $pdfGenerator): void
    {
        $printJob = PrintJob::findOrFail($this->printJobId);

        if ($printJob->status === PrintJob::STATUS_CANCELLED) {
            return;
        }

        $printJob->forceFill([
            "status" => PrintJob::STATUS_PROCESSING,
            "started_at" => now(),
            "error_message" => null,
        ])->save();

        $payload = $printJob->payload ?? [];
        $lines = [
            "ID stampa: ".$printJob->id,
            "Tipo: ".$printJob->type,
            "Richiesta da: ".($printJob->user?->name ?? "Utente non disponibile"),
            "Email: ".($printJob->user?->email ?? "-"),
            "Data richiesta: ".$printJob->created_at?->timezone(config("app.timezone"))->format("d/m/Y H:i:s"),
            "IP richiesta: ".($printJob->requested_by_ip ?? "-"),
            "",
            "Parametri:",
        ];

        foreach ($payload as $key => $value) {
            $lines[] = $key.": ".(is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE));
        }

        Storage::disk("local")->makeDirectory("prints");
        @chmod(storage_path("app/private/prints"), 02775);

        $path = "prints/print-job-".$printJob->id."-".now()->format("YmdHis").".pdf";
        Storage::disk("local")->put($path, $pdfGenerator->make($printJob->title, $lines));

        $printJob->forceFill([
            "status" => PrintJob::STATUS_COMPLETED,
            "file_path" => $path,
            "finished_at" => now(),
        ])->save();

        SystemLogWriter::log("created", "print_pdf_generated", "PDF generato per la stampa ".$printJob->title.".", $printJob, [
            "table_name" => "print_jobs",
            "record_id" => $printJob->id,
            "file_path" => $path,
        ], $printJob->user);
    }

    // Registra il fallimento della generazione asincrona.
    public function failed(?Throwable $exception): void
    {
        $printJob = PrintJob::find($this->printJobId);

        if (! $printJob) {
            return;
        }

        $printJob->forceFill([
            "status" => PrintJob::STATUS_FAILED,
            "error_message" => $exception?->getMessage(),
            "finished_at" => now(),
        ])->save();

        SystemLogWriter::log("failed", "print_pdf_failed", "Generazione PDF fallita per la stampa ".$printJob->title.".", $printJob, [
            "table_name" => "print_jobs",
            "record_id" => $printJob->id,
            "error" => $exception?->getMessage(),
        ], $printJob->user);
    }
}
