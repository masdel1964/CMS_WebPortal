<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserGroup;
use App\Models\Site;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class ActiveDirectoryAuthenticator
{
    // Autentica sul dominio e aggiorna l’utente locale corrispondente.
    public function attempt(string $login, string $password): ?User
    {
        if (! function_exists("ldap_connect")) {
            throw new RuntimeException("Estensione PHP LDAP non installata.");
        }

        $username = $this->normalizeUsername($login);

        if ($username === "" || $password === "") {
            return null;
        }

        $connection = $this->connect();
        $userPrincipalName = $username."@".config("services.active_directory.domain");

        if (! @ldap_bind($connection, $userPrincipalName, $password)) {
            Log::warning("Active Directory bind failed", [
                "user" => $userPrincipalName,
                "host" => config("services.active_directory.host"),
                "ldap_error" => ldap_error($connection),
                "ldap_errno" => ldap_errno($connection),
            ]);

            @ldap_unbind($connection);

            return null;
        }

        $attributes = $this->findUserAttributes($connection, $username);
        @ldap_unbind($connection);

        $email = $attributes["mail"] ?? $attributes["userprincipalname"] ?? $userPrincipalName;
        $name = $attributes["displayname"] ?? $attributes["cn"] ?? $username;

        $user = User::updateOrCreate(
            ["email" => Str::lower($email)],
            [
                "name" => $name,
                "password" => Hash::make(Str::random(48)),
                "email_verified_at" => now(),
                "auth_source" => User::AUTH_SOURCE_LDAP,
                "site_id" => User::query()->where("email", Str::lower($email))->value("site_id") ?: Site::headquarters()?->id,
            ]
        );

        UserGroup::syncSystemGroups();

        return $user;
    }

    // Apre e configura la connessione LDAP.
    private function connect()
    {
        $host = config("services.active_directory.host");
        $port = config("services.active_directory.port");

        if (config("services.active_directory.use_ssl")) {
            $host = "ldaps://".$host;
        }

        $connection = @ldap_connect($host, $port);

        if (! $connection) {
            throw new RuntimeException("Impossibile inizializzare la connessione Active Directory.");
        }

        ldap_set_option($connection, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($connection, LDAP_OPT_REFERRALS, 0);

        if (defined("LDAP_OPT_NETWORK_TIMEOUT")) {
            ldap_set_option($connection, LDAP_OPT_NETWORK_TIMEOUT, config("services.active_directory.timeout"));
        }

        return $connection;
    }

    // Cerca gli attributi dell’account nella directory aziendale.
    private function findUserAttributes($connection, string $username): array
    {
        $filter = "(&(objectClass=user)(sAMAccountName=".$this->escapeFilter($username)."))";
        $search = @ldap_search(
            $connection,
            config("services.active_directory.base_dn"),
            $filter,
            ["displayName", "cn", "mail", "userPrincipalName"]
        );

        if (! $search) {
            return [];
        }

        $entries = ldap_get_entries($connection, $search);

        if (($entries["count"] ?? 0) < 1) {
            return [];
        }

        $entry = $entries[0];

        return [
            "displayname" => $entry["displayname"][0] ?? null,
            "cn" => $entry["cn"][0] ?? null,
            "mail" => $entry["mail"][0] ?? null,
            "userprincipalname" => $entry["userprincipalname"][0] ?? null,
        ];
    }

    // Uniforma il nome utente ricevuto dal modulo di accesso.
    private function normalizeUsername(string $login): string
    {
        $login = trim($login);

        if (str_contains($login, "\\")) {
            return Str::afterLast($login, "\\");
        }

        if (str_contains($login, "@")) {
            return Str::before($login, "@");
        }

        return $login;
    }

    // Protegge il valore usato nei filtri di ricerca LDAP.
    private function escapeFilter(string $value): string
    {
        return str_replace(
            ["\\", "*", "(", ")", "\x00"],
            ["\\5c", "\\2a", "\\28", "\\29", "\\00"],
            $value
        );
    }
}
