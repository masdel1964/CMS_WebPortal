<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    protected $fillable = [
        "name",
        "street",
        "city",
        "postal_code",
        "province",
        "latitude",
        "longitude",
        "is_headquarters",
    ];

    protected $casts = [
        "latitude" => "float",
        "longitude" => "float",
        "is_headquarters" => "boolean",
    ];

    // Collega il record agli utenti associati.
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    // Recupera lo stabilimento indicato come sede principale.
    public static function headquarters(): ?self
    {
        return self::query()->where("is_headquarters", true)->first();
    }

    // Compone l’etichetta della località mostrata nel meteo.
    public function weatherLabel(): string
    {
        return $this->name ?: $this->city;
    }
}
