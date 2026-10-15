<?php

namespace App\Http\Requests\Auth;

use App\Models\AppSetting;
use App\Models\User;
use App\Services\ActiveDirectoryAuthenticator;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class LoginRequest extends FormRequest
{
    /**
     * Consente la validazione della richiesta di accesso.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Definisce i campi obbligatori del modulo di accesso.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "login" => ["required", "string"],
            "password" => ["required", "string"],
        ];
    }

    /**
     * Seleziona l’autenticazione locale o LDAP e verifica l’accesso.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        $login = $this->string("login")->toString();
        $password = $this->string("password")->toString();
        $authMode = AppSetting::authMode();

        $user = $this->attemptLocalSupervisor($login, $password);

        if (! $user && in_array($authMode, [AppSetting::AUTH_MODE_LOCAL, AppSetting::AUTH_MODE_MIXED], true)) {
            $user = $this->attemptLocalUser($login, $password);
        }

        if (! $user && in_array($authMode, [AppSetting::AUTH_MODE_LDAP, AppSetting::AUTH_MODE_MIXED], true)) {
            try {
                $user = app(ActiveDirectoryAuthenticator::class)->attempt($login, $password);
            } catch (RuntimeException $exception) {
                RateLimiter::hit($this->throttleKey());

                throw ValidationException::withMessages([
                    "login" => $exception->getMessage(),
                ]);
            }
        }

        if (! $user) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                "login" => trans("auth.failed"),
            ]);
        }

        if (! $user->is_active) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                "login" => "Utente disabilitato. Contattare un amministratore.",
            ]);
        }

        $this->ensureUserCanStartSession($user);

        Auth::login($user, $this->boolean("remember"));
        RateLimiter::clear($this->throttleKey());
    }

    // Controlla abilitazione dell’account e vincoli sulle sessioni.
    private function ensureUserCanStartSession(User $user): void
    {
        if (AppSetting::allowsMultipleSessions() || config("session.driver") !== "database") {
            return;
        }

        $sessionLifetimeSeconds = $user->isAdmin()
            ? ((int) config("session.lifetime", 120) * 60)
            : (AppSetting::sessionTimeoutMinutes() * 60);
        $activeAfter = time() - $sessionLifetimeSeconds;
        $sessionTable = config("session.table", "sessions");

        DB::table($sessionTable)
            ->where("user_id", $user->id)
            ->where("last_activity", "<", $activeAfter)
            ->delete();

        $hasActiveSession = DB::table($sessionTable)
            ->where("user_id", $user->id)
            ->where("id", "!=", $this->session()->getId())
            ->where("last_activity", ">=", $activeAfter)
            ->exists();

        if (! $hasActiveSession) {
            return;
        }

        throw ValidationException::withMessages([
            "login" => "Accesso non consentito: esiste gia una sessione attiva per questo utente.",
        ]);
    }

    // Verifica le credenziali dell’account supervisor locale.
    private function attemptLocalSupervisor(string $login, string $password): ?User
    {
        $normalizedLogin = Str::lower(trim($login));

        if (! in_array($normalizedLogin, [User::SUPERVISOR_NAME, "supervisor@local"], true)) {
            return null;
        }

        $user = User::where("name", User::SUPERVISOR_NAME)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        $updates = [];

        if (! $user->isAdmin()) {
            $updates["privilege_level"] = User::PRIVILEGE_ADMIN;
        }

        if ($user->auth_source !== User::AUTH_SOURCE_LOCAL) {
            $updates["auth_source"] = User::AUTH_SOURCE_LOCAL;
        }

        if ($updates) {
            $user->forceFill($updates)->save();
        }

        return $user;
    }

    // Verifica le credenziali degli utenti locali.
    private function attemptLocalUser(string $login, string $password): ?User
    {
        $normalizedLogin = Str::lower(trim($login));
        $user = User::query()
            ->where("auth_source", User::AUTH_SOURCE_LOCAL)
            ->where(function ($query) use ($normalizedLogin) {
                $query->whereRaw("LOWER(email) = ?", [$normalizedLogin])
                    ->orWhereRaw("LOWER(name) = ?", [$normalizedLogin]);
            })
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    /**
     * Blocca temporaneamente tentativi di accesso troppo frequenti.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            "login" => trans("auth.throttle", [
                "seconds" => $seconds,
                "minutes" => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Compone la chiave che identifica i tentativi di accesso da limitare.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string("login"))."|".$this->ip());
    }
}
