<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrintJob extends Model
{
    public const STATUS_PENDING = "pending";
    public const STATUS_PROCESSING = "processing";
    public const STATUS_COMPLETED = "completed";
    public const STATUS_FAILED = "failed";
    public const STATUS_CANCELLED = "cancelled";

    protected $fillable = [
        "user_id",
        "downloaded_by_user_id",
        "type",
        "title",
        "status",
        "payload",
        "file_path",
        "error_message",
        "requested_by_ip",
        "requested_user_agent",
        "queued_at",
        "started_at",
        "finished_at",
        "downloaded_at",
        "download_count",
    ];

    protected $casts = [
        "payload" => "array",
        "queued_at" => "datetime",
        "started_at" => "datetime",
        "finished_at" => "datetime",
        "downloaded_at" => "datetime",
        "download_count" => "integer",
    ];

    // Identifica l’utente associato al record.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Identifica chi ha scaricato la stampa.
    public function downloadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, "downloaded_by_user_id");
    }

    // Ordina le stampe dalla più recente.
    public function scopeNewest(Builder $query): Builder
    {
        return $query->orderByDesc("created_at")->orderByDesc("id");
    }

    // Verifica se il PDF è disponibile per l’utilizzo.
    public function isReady(): bool
    {
        return $this->status === self::STATUS_COMPLETED && filled($this->file_path);
    }

    // Traduce lo stato tecnico in un’etichetta leggibile.
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => "In coda",
            self::STATUS_PROCESSING => "In elaborazione",
            self::STATUS_COMPLETED => "Completata",
            self::STATUS_FAILED => "Fallita",
            self::STATUS_CANCELLED => "Annullata",
            default => $this->status,
        };
    }
}
