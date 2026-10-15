# Portale aziendale — descrizione sintetica

Riferimento: struttura del codice presente sul server al 15 ottobre 2026.

## Funzioni e tecnologie

Il portale gestisce utenti, gruppi, abilitazioni, menu, stabilimenti e configurazioni aziendali. Comprende una dashboard con widget e meteo, il monitoraggio delle macchine tramite OPC UA, stampe PDF asincrone, sessioni, log e controllo dei servizi.

L’applicazione usa Laravel 11 con PHP 8.2 o superiore, PostgreSQL e viste Blade. Apache pubblica esclusivamente `/var/www/portale/public`. Le pagine usano i CSS pubblici e JavaScript incorporato; la precedente toolchain Vite non è presente nell’ambiente operativo. Lo scanner è scritto in Python e usa `asyncua`, `opcua` e `cryptography`.

## Struttura delle cartelle

La directory `/var/www/portale` è reale e contiene codice e dati locali.

| Percorso | Funzione |
|---|---|
| `app/Http/Controllers` | Gestione di richieste, autenticazione, profilo, stabilimenti e macchine. |
| `app/Http/Middleware` | Autorizzazione amministrativa, inattività e sessioni simultanee. |
| `app/Http/Requests` | Validazione di accesso e dati personali. |
| `app/Models` | Modelli dei dati: utenti, gruppi, menu, sedi, impostazioni, stampe e audit. |
| `app/Services` | LDAP, PDF, audit, pulizia sessioni e ripristino dei dati. |
| `app/Jobs` | Generazione PDF e scansioni macchine eseguite in coda. |
| `routes` | Rotte web, autenticazione, stampe e attività pianificate. |
| `resources/views` | Pagine Blade, layout e componenti riutilizzabili. |
| `public` | Punto di ingresso HTTP, CSS, immagini e collegamento ai file pubblici. |
| `config` e `bootstrap` | Configurazione Laravel, avvio e registrazione dei middleware. |
| `database` | Migrazioni dello schema e predisposizione dei dati iniziali. |
| `scripts` | Scanner OPC UA e relativo elenco delle dipendenze Python. |
| `runtime/opcua` | Configurazione macchine, certificati e stato prodotto dallo scanner. |
| `runtime/opcua-python` | Dipendenze Python locali dello scanner. |
| `storage` | File privati e pubblici, PDF, log e dati temporanei di Laravel. |
| `vendor` | Dipendenze PHP gestite da Composer. |

`.env` contiene la configurazione locale. `public/storage` punta a `storage/app/public`; le stampe si trovano in `storage/app/private/prints`. Il backup, quando presente, risiede separatamente in `/var/www/portale_backup`.

## Configurazioni e variabili condivise

Non esiste un unico elenco di variabili globali PHP: i valori condivisi appartengono a quattro livelli.

| Livello | Accesso | Scopo |
|---|---|---|
| Ambiente `.env` | `env()` nei file di configurazione | Parametri locali del server. |
| Configurazione `config/*.php` | `config('gruppo.chiave')` | Impostazioni disponibili nell’applicazione. |
| Tabella `app_settings` | Metodi di `AppSetting` | Opzioni modificabili dal portale. |
| Costanti dei modelli | Ad esempio `User::PRIVILEGE_ADMIN` | Nomi riservati, limiti e valori predefiniti. |

Le principali variabili di ambiente sono:

| Gruppo | Variabili principali |
|---|---|
| Applicazione | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`. |
| Database principale | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. |
| Persistenza | `SESSION_DRIVER`, `SESSION_LIFETIME`, `CACHE_STORE`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK`. |
| Email | `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`. |
| Dominio aziendale | `AD_HOST`, `AD_PORT`, `AD_SSL`, `AD_DOMAIN`, `AD_BASE_DN`, `AD_TIMEOUT`. |
| Meteo di riserva | `WEATHER_LOCATION`, `WEATHER_LATITUDE`, `WEATHER_LONGITUDE`. |
| Scanner | `MACHINES_CONFIG_FILE`, `MACHINES_STATUS_FILE`, `MACHINES_SCANNER_SCRIPT`, `MACHINES_PYTHON_BINARY`, `MACHINES_PYTHON_PATH`, `MACHINES_PUBLIC_KEY_FILE`, `MACHINES_REFRESH_SECONDS`. |

`AppSetting` centralizza le famiglie `auth.*`, `session.*`, `jobs.session_prune.*`, `machines.polling.*`, `organization.*`, `mail.smtp.*`, `exchange_database.*`, `dashboard.widgets.*`, `prints.enabled`, `layout.*` e `portal.*`. Alcune impostazioni, come quelle SMTP, integrano o sostituiscono i valori iniziali di configurazione all’avvio.

I valori predefiniti del codice comprendono: inattività di 15 minuti, controllo della pulizia sessioni ogni minuto, polling macchine di 30 minuti e aggiornamento della dashboard macchine ogni 10 secondi. La frequenza dello scanner e quella del browser sono indipendenti. I valori configurati possono differire dai predefiniti.

Nelle viste ricorrono `$user` o `$currentUser`, `$menuSections`, `$organizationName` e `$portalLayout`. La dashboard riceve anche `$dashboardWidgets` e `$weather`. Sono variabili del contesto della pagina, non variabili globali disponibili automaticamente ovunque.

## Dati e autorizzazioni

Le tabelle principali sono `users`, `sites`, `user_groups`, `menu_sections`, `menu_items`, `app_settings`, `print_jobs` e `system_logs`. Le tabelle di collegamento associano utenti, gruppi e aree; quelle tecniche gestiscono sessioni, token, cache, code e migrazioni.

L’account riservato si chiama `supervisor`. I livelli utente sono `0` per amministratore e `1` per utente generico; il middleware amministrativo verifica il supervisor o l’appartenenza al gruppo amministrativo. Le aree contestuali verificano i gruppi abilitati. L’autenticazione supporta modalità locale, LDAP e mista.

## Flussi operativi

- **Richieste web:** Apache → `public/index.php` → avvio Laravel → middleware → rotta/controller → vista Blade o risposta JSON.
- **Macchine:** lo scheduler accoda `ScanMachines`; il job avvia Python, che legge `machines_config.json` e aggiorna atomicamente `machine_status_normalized.json`. La dashboard consulta il risultato.
- **Stampe:** la richiesta crea un `PrintJob`; `GeneratePrintPdf` produce il documento e ne aggiorna lo stato. Download e visibilità sono controllati per utente.
- **Audit:** `SystemLogWriter` registra accessi e modifiche dei modelli collegati in `AppServiceProvider`.
- **Ripristino:** `PortalDataResetter`, riservato al supervisor, elimina dati operativi e ripristina impostazioni. L’opzione aggiuntiva ricrea anche aree, menu, gruppi e abilitazioni. Conserva password del supervisor, versione, stabilimenti e configurazione OPC UA. I file vengono temporaneamente spostati per poterli recuperare se la transazione fallisce.

## Servizi e manutenzione

Il cron `/etc/cron.d/portale-scheduler` esegue `php artisan schedule:run` ogni minuto. Il servizio `portale-queue.service` lavora sulle code `prints,default`; lo scheduler prevede anche un’elaborazione periodica delle stesse code. Apache e `postgresql@16-main.service` forniscono accesso web e database.

Le rotte sono in `routes/web.php`, `routes/auth.php` e `routes/prints.php`; i comandi e le pianificazioni sono in `routes/console.php`. L’endpoint `/up` controlla l’avvio dell’applicazione, senza certificare ogni funzione o collegamento OPC UA.

Dopo modifiche di configurazione o distribuzione del codice, rigenerare le cache necessarie con `php artisan config:cache`, `php artisan route:cache` e `php artisan view:cache`; segnalare ai worker il riavvio con `php artisan queue:restart`. I log applicativi si trovano in `storage/logs`.

La gestione degli aggiornamenti dal portale è stata rimossa. Le migrazioni storiche rimangono per ricostruire lo schema, seguite da quelle che eliminano i componenti dismessi. `package.json` e `package-lock.json` conservano i metadati delle precedenti dipendenze frontend; non è presente una pipeline di compilazione attiva.

Questo documento non contiene password, chiavi o token; `.env`, `runtime` e i file operativi dello storage non devono essere pubblicati nel repository.
