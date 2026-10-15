<?php

use App\Jobs\GeneratePrintPdf;
use App\Models\AppSetting;
use App\Models\PrintJob;
use App\Services\SystemLogWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Verifica che la stampa appartenga all’utente o sia accessibile a un amministratore.
$authorizePrintJob = function (Request $request, PrintJob $printJob): void {
    if (! $request->user()?->isAdmin() && $printJob->user_id !== $request->user()?->id) {
        abort(403);
    }
};

// Limita gli elenchi alle stampe consentite all’utente.
$visiblePrintJobs = function (Request $request) {
    return PrintJob::query()
        ->when(! $request->user()?->isAdmin(), fn ($query) => $query->where("user_id", $request->user()?->id));
};

// Nasconde le funzioni di stampa quando disabilitate.
$ensurePrintsEnabled = function (): void {
    if (! AppSetting::printsEnabled()) {
        abort(404);
    }
};

// Rimuove dalla coda i job collegati alle stampe da eliminare.
$deleteQueuedPrintJobs = function (?int $printJobId = null): int {
    $query = DB::table("jobs")
        ->where("queue", "prints")
        ->where("payload", "like", "%GeneratePrintPdf%");

    if ($printJobId !== null) {
        $query->where("payload", "like", "%printJobId%")
            ->where(function ($subQuery) use ($printJobId) {
                $subQuery->where("payload", "like", "%i:".$printJobId.";%")
                    ->orWhere("payload", "like", "%\"printJobId\";i:".$printJobId.";%");
            });
    }

    return $query->delete();
};

// Mostra le richieste di stampa accessibili all’utente.
Route::get("/stampe", function (Request $request) use ($ensurePrintsEnabled, $visiblePrintJobs) {
    $ensurePrintsEnabled();

    $perPage = in_array((int) $request->integer("per_page", 10), [10, 25, 50, 100], true) ? (int) $request->integer("per_page", 10) : 10;

    $query = $visiblePrintJobs($request)
        ->with(["user", "downloadedBy"])
        ->newest();

    if (filled($request->string("status")->toString())) {
        $query->where("status", $request->string("status")->toString());
    }

    if (filled($request->string("type")->toString())) {
        $query->where("type", $request->string("type")->toString());
    }

    if (filled($request->string("user")->toString())) {
        $user = $request->string("user")->toString();
        $query->whereHas("user", function ($subQuery) use ($user) {
            $subQuery->where("name", "like", "%".$user."%")
                ->orWhere("email", "like", "%".$user."%");
        });
    }

    if (filled($request->string("q")->toString())) {
        $search = $request->string("q")->toString();
        $query->where(function ($subQuery) use ($search) {
            $subQuery->where("title", "like", "%".$search."%")
                ->orWhere("type", "like", "%".$search."%")
                ->orWhere("file_path", "like", "%".$search."%")
                ->orWhere("error_message", "like", "%".$search."%");

            if (is_numeric($search)) {
                $subQuery->orWhere("id", (int) $search);
            }
        });
    }

    $printJobs = $query->paginate($perPage)->withQueryString();
    $statuses = $visiblePrintJobs($request)->select("status")->distinct()->orderBy("status")->pluck("status");
    $types = $visiblePrintJobs($request)->select("type")->distinct()->orderBy("type")->pluck("type");

    return view("stampe.index", compact("printJobs", "statuses", "types"));
})->name("stampe.index");

// Gestisce le richieste di stampa accessibili all’utente.
Route::post("/stampe", function (Request $request) use ($ensurePrintsEnabled) {
    $ensurePrintsEnabled();

    $validated = $request->validate([
        "title" => ["required", "string", "max:255"],
        "content" => ["required", "string", "max:2000"],
    ]);

    $printJob = PrintJob::create([
        "user_id" => $request->user()?->id,
        "type" => "test_pdf",
        "title" => $validated["title"],
        "status" => PrintJob::STATUS_PENDING,
        "payload" => [
            "contenuto" => $validated["content"],
            "route" => $request->route()?->getName(),
        ],
        "requested_by_ip" => $request->ip(),
        "requested_user_agent" => $request->userAgent(),
        "queued_at" => now(),
    ]);

    GeneratePrintPdf::dispatch($printJob->id);
    SystemLogWriter::log("created", "print_requested", "Stampa richiesta: ".$printJob->title.".", $printJob, [
        "table_name" => "print_jobs",
        "record_id" => $printJob->id,
        "payload" => $printJob->payload,
    ]);

    return back()->with("status", "Stampa accodata. Avvia il worker queue se non e gia attivo.");
})->name("stampe.store");

// Gestisce l’elaborazione manuale delle stampe in attesa.
Route::post("/stampe/processa-coda", function () use ($ensurePrintsEnabled) {
    $ensurePrintsEnabled();

    Artisan::call("queue:work", [
        "connection" => "database",
        "--queue" => "prints,default",
        "--once" => true,
        "--tries" => 3,
    ]);

    SystemLogWriter::log("updated", "print_queue_processed", "Elaborazione manuale della coda stampe avviata.", null, [
        "table_name" => "jobs",
        "menu_item" => "Stampe",
    ]);

    return back()->with("status", "Elaborazione coda eseguita.");
})->name("stampe.process");

// Elimina le richieste di stampa accessibili all’utente.
Route::delete("/stampe", function (Request $request) use ($ensurePrintsEnabled, $deleteQueuedPrintJobs, $visiblePrintJobs) {
    $ensurePrintsEnabled();

    $deletedFiles = 0;
    $deletedRecords = 0;
    $deletedQueuedJobs = $request->user()?->isAdmin() ? $deleteQueuedPrintJobs() : 0;

    $visiblePrintJobs($request)->chunkById(100, function ($printJobs) use (&$deletedFiles, &$deletedRecords, &$deletedQueuedJobs, $deleteQueuedPrintJobs) {
        foreach ($printJobs as $printJob) {
            $deletedQueuedJobs += $deleteQueuedPrintJobs($printJob->id);

            if ($printJob->file_path && Storage::disk("local")->exists($printJob->file_path)) {
                Storage::disk("local")->delete($printJob->file_path);
                $deletedFiles++;
            }

            $printJob->delete();
            $deletedRecords++;
        }
    });

    SystemLogWriter::log("deleted", "print_jobs_flushed", "Storico stampe svuotato: eliminati ".$deletedRecords." record.", null, [
        "table_name" => "print_jobs",
        "deleted_records" => $deletedRecords,
        "deleted_files" => $deletedFiles,
        "deleted_queued_jobs" => $deletedQueuedJobs,
        "menu_item" => "Stampe",
    ]);

    return back()->with("status", "Stampe eliminate: ".$deletedRecords.". File eliminati: ".$deletedFiles.".");
})->name("stampe.flush");

// Mostra l’anteprima del PDF autorizzato.
Route::get("/stampe/{printJob}/view", function (Request $request, PrintJob $printJob) use ($ensurePrintsEnabled, $authorizePrintJob) {
    $ensurePrintsEnabled();
    $authorizePrintJob($request, $printJob);
    if (! $printJob->isReady() || ! Storage::disk("local")->exists($printJob->file_path)) {
        return back()->withErrors(["print" => "PDF non disponibile."]);
    }

    $filename = Str::slug($printJob->title)."-".$printJob->id.".pdf";

    SystemLogWriter::log("viewed", "print_viewed", "PDF visualizzato: ".$printJob->title.".", $printJob, [
        "table_name" => "print_jobs",
        "record_id" => $printJob->id,
    ]);

    return response()->file(Storage::disk("local")->path($printJob->file_path), [
        "Content-Type" => "application/pdf",
        "Content-Disposition" => "inline; filename=\"".$filename."\"",
    ]);
})->name("stampe.view");

// Restituisce il PDF autorizzato e registra chi lo scarica.
Route::get("/stampe/{printJob}/download", function (Request $request, PrintJob $printJob) use ($ensurePrintsEnabled, $authorizePrintJob) {
    $ensurePrintsEnabled();
    $authorizePrintJob($request, $printJob);
    if (! $printJob->isReady() || ! Storage::disk("local")->exists($printJob->file_path)) {
        return back()->withErrors(["print" => "PDF non disponibile."]);
    }

    $printJob->forceFill([
        "downloaded_by_user_id" => $request->user()?->id,
        "downloaded_at" => now(),
        "download_count" => $printJob->download_count + 1,
    ])->save();

    SystemLogWriter::log("downloaded", "print_downloaded", "PDF scaricato: ".$printJob->title.".", $printJob, [
        "table_name" => "print_jobs",
        "record_id" => $printJob->id,
        "download_count" => $printJob->download_count,
    ]);

    return Storage::disk("local")->download($printJob->file_path, Str::slug($printJob->title)."-".$printJob->id.".pdf", [
        "Content-Type" => "application/pdf",
    ]);
})->name("stampe.download");

// Elimina la stampa selezionata e i file associati.
Route::delete("/stampe/{printJob}", function (Request $request, PrintJob $printJob) use ($ensurePrintsEnabled, $deleteQueuedPrintJobs, $authorizePrintJob) {
    $ensurePrintsEnabled();
    $authorizePrintJob($request, $printJob);
    $deletedQueuedJobs = $deleteQueuedPrintJobs($printJob->id);
    $fileDeleted = false;

    if ($printJob->file_path && Storage::disk("local")->exists($printJob->file_path)) {
        Storage::disk("local")->delete($printJob->file_path);
        $fileDeleted = true;
    }

    SystemLogWriter::log("deleted", "print_job_deleted", "Stampa eliminata: ".$printJob->title.".", $printJob, [
        "table_name" => "print_jobs",
        "record_id" => $printJob->id,
        "file_deleted" => $fileDeleted,
        "deleted_queued_jobs" => $deletedQueuedJobs,
    ]);

    $printJob->delete();

    return back()->with("status", "Stampa eliminata.");
})->name("stampe.destroy");

// Gestisce il nuovo tentativo di generazione della stampa.
Route::post("/stampe/{printJob}/retry", function (Request $request, PrintJob $printJob) use ($ensurePrintsEnabled, $authorizePrintJob) {
    $ensurePrintsEnabled();
    $authorizePrintJob($request, $printJob);
    if (! in_array($printJob->status, [PrintJob::STATUS_FAILED, PrintJob::STATUS_CANCELLED], true)) {
        return back()->withErrors(["print" => "Questa stampa non puo essere rigenerata."]);
    }

    $printJob->forceFill([
        "status" => PrintJob::STATUS_PENDING,
        "error_message" => null,
        "queued_at" => now(),
        "started_at" => null,
        "finished_at" => null,
    ])->save();

    GeneratePrintPdf::dispatch($printJob->id);
    SystemLogWriter::log("updated", "print_retried", "Stampa rimessa in coda: ".$printJob->title.".", $printJob, [
        "table_name" => "print_jobs",
        "record_id" => $printJob->id,
    ]);

    return back()->with("status", "Stampa rimessa in coda.");
})->name("stampe.retry");

// Aggiorna l’annullamento della stampa.
Route::patch("/stampe/{printJob}/cancel", function (Request $request, PrintJob $printJob) use ($ensurePrintsEnabled, $authorizePrintJob) {
    $ensurePrintsEnabled();
    $authorizePrintJob($request, $printJob);
    if (! in_array($printJob->status, [PrintJob::STATUS_PENDING, PrintJob::STATUS_PROCESSING], true)) {
        return back()->withErrors(["print" => "Questa stampa non puo essere annullata."]);
    }

    $printJob->forceFill([
        "status" => PrintJob::STATUS_CANCELLED,
        "finished_at" => now(),
    ])->save();

    SystemLogWriter::log("updated", "print_cancelled", "Stampa annullata: ".$printJob->title.".", $printJob, [
        "table_name" => "print_jobs",
        "record_id" => $printJob->id,
    ]);

    return back()->with("status", "Stampa annullata.");
})->name("stampe.cancel");
