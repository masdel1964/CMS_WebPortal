<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SystemLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        "user_id",
        "user_name",
        "user_email",
        "event",
        "action",
        "menu_area",
        "menu_item",
        "model_type",
        "table_name",
        "record_id",
        "description",
        "properties",
        "ip_address",
        "user_agent",
        "created_at",
    ];

    protected $casts = [
        "properties" => "array",
        "created_at" => "datetime",
    ];

    // Identifica l’utente associato al record.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}