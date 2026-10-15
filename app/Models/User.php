<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    public const PRIVILEGE_ADMIN = 0;
    public const PRIVILEGE_USER = 1;
    public const SUPERVISOR_NAME = "supervisor";
    public const AUTH_SOURCE_LOCAL = "local";
    public const AUTH_SOURCE_LDAP = "ldap";

    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        "name",
        "email",
        "email_verified_at",
        "password",
        "privilege_level",
        "auth_source",
        "is_active",
        "site_id",
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        "password",
        "remember_token",
    ];

    // Restituisce i gruppi associati al record.
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(UserGroup::class, "user_group_user")->withTimestamps();
    }

    // Collega l’utente allo stabilimento assegnato.
    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    // Riconosce supervisor e utenti con livello amministrativo.
    public function isAdmin(): bool
    {
        return $this->isSupervisor() || $this->privilege_level === self::PRIVILEGE_ADMIN;
    }

    // Identifica l’account supervisor tramite il nome riservato.
    public function isSupervisor(): bool
    {
        return $this->name === self::SUPERVISOR_NAME;
    }

    /**
     * Converte gli attributi nei tipi previsti dall’applicazione.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            "email_verified_at" => "datetime",
            "password" => "hashed",
            "privilege_level" => "integer",
            "is_active" => "boolean",
        ];
    }
}
