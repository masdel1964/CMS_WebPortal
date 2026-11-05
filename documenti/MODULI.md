# Base e moduli tematici

Implementazione verificata il **5 novembre 2026**.

## Separazione attuale

La base comprende Dashboard, Supervisor, autenticazione, utenti, gruppi, menu,
layout, configurazioni, stabilimenti condivisi, log, code, stampe e strumenti di
sistema. `sites` appartiene alla base. La versione base è `config/modules.php`
(`PORTAL_BASE_VERSION`, attualmente `1.0.0`), distinta dalle versioni dei moduli.

Produzione è un pacchetto locale in `modules/produzione/`, versione **1.0.0**.
Il passaggio ha adottato le sei tabelle PRD e i menu esistenti senza ricrearli.
I percorsi delle pagine e le abilitazioni precedenti sono conservati.

```mermaid
flowchart TD
    B[Base: Dashboard e Supervisor] --> R[Registro moduli e versioni]
    R --> P[Modulo Produzione]
    B --> S[(sites, utenti, gruppi, menu)]
    P --> T[(PRD_*)]
    P --> S
    A[Scanner esterno invariato] --> J[JSON stato macchine]
    J --> D[Pagine dinamiche indipendenti dal modulo]
```

Lo scanner esterno, gli endpoint e le pagine dello stato dinamico appartengono
all’integrazione esistente della base e non vengono disabilitati con Produzione.
Il loro codice è stato preservato. Il menu della dashboard macchine oggi si trova
nell’area Produzione: disabilitare il modulo nasconde quell’area, ma non blocca
gli URL `/dashboard-machines`, `/dashboard-machines/status`, `/stato-macchine` e
`/stato-macchine/status`.

## Dati della base

| Tabella/campo | Scopo |
|---|---|
| `portal_modules` | Codice, nome, descrizione, versione installata, base minima, prefisso, stato e abilitazione |
| `portal_module_updates` | Installazioni, aggiornamenti, adozione, abilitazioni; esito, versioni, operatore e backup |
| `portal_module_migrations` | Migrazioni del modulo, versione di applicazione e data; registro distinto dalla base |
| `menu_sections.module_id` | Collegamento facoltativo fra area tematica e modulo |

Le aree Dashboard e Supervisor hanno `module_id` nullo. Il modulo può avere più
aree, ma non può gestire quelle di sistema. La rimozione di un registro moduli
referenziato è impedita dalle chiavi esterne. La cancellazione di un utente non
elimina lo storico delle operazioni: il riferimento all’operatore diventa nullo.

La versione installata viene aggiornata solo al termine di una procedura riuscita.
Non coincide col numero delle migrazioni. Il codice del pacchetto indica la versione
disponibile, che la pagina confronta con quella effettivamente applicata.

## Pacchetto Produzione

```text
modules/produzione/
  manifest.json
  src/Http/Controllers/
  src/Services/
  resources/views/
  public/
  routes/web.php
  database/schema.sql
  database/migrations/
  database/seeders/
  scripts/install.php
  scripts/update.php
```

Il manifesto contiene codice, versione, namespace, base minima, prefisso, tabelle,
menu, seeders e dipendenze opzionali (modulo → versione minima). I namespace e le
viste vengono registrati dal `ModuleServiceProvider` senza dipendere dallo stato
del database. Le migrazioni dei pacchetti non vengono eseguite dal comando della base.
Gli asset del pacchetto sono pubblicati in `public/modules/produzione/`, inclusi gli
stili delle anagrafiche, dei calendari e delle statistiche.
Lo SQL in `documenti/sql/crea_tabelle_PRD.sql` descrive lo schema ma non registra
un’installazione nel gestore: per il portale usare lo script del modulo.

Sono ammessi pacchetti locali distribuiti dagli amministratori tramite gli strumenti
di deploy. Non è implementato un caricamento/esecuzione di archivi dal browser.
Prima di sostituire il codice di un pacchetto conservare una copia della versione
precedente: il backup automatico del gestore riguarda il database, non recupera
codice già sovrascritto prima di avviare l’aggiornamento.

## Gestione dal portale

**Supervisor → Moduli** consente installazione, aggiornamento, verifica integrità,
abilitazione e disabilitazione dei pacchetti locali. La pagina e tutte le azioni
richiedono il middleware amministrativo già usato da Supervisor.

La disabilitazione conserva tabelle e dati. Il menu viene filtrato dinamicamente e
il middleware `module:codice` rifiuta anche gli URL gestionali diretti. Abilitare un
modulo non assegna nuovi gruppi agli utenti: restano necessarie le abilitazioni
dell’area. Le aree appartenenti a un modulo non possono essere eliminate o cambiare
chiave dalla gestione ordinaria; etichette e gruppi rimangono gestibili.

Il ripristino che elimina la struttura personalizzata ricrea anche i menu dei
moduli installati: non elimina tabelle, registro versioni o stato di abilitazione.
Non è prevista una disinstallazione distruttiva dal browser.

## Installazioni e aggiornamenti separati

Su un database dedicato **vuoto**, con `.env`, dipendenze e APP_KEY già predisposti:

```bash
php scripts/install_base.php
# equivalente: php artisan portal:base install
```

Si ottengono soltanto le aree base e le loro tabelle. Un pacchetto presente su disco
può risultare disponibile, ma non installato. Per aggiungere Produzione:

```bash
php modules/produzione/scripts/install.php
```

Per gli aggiornamenti:

```bash
php scripts/update_base.php
php modules/produzione/scripts/update.php
```

L’aggiornamento del modulo richiede una versione del manifesto successiva e le
relative nuove migrazioni. I dati iniziali sono idempotenti; lo storico simulato
non viene generato automaticamente. I comandi di gestione sono anche disponibili:

```bash
php artisan modules:manage list
php artisan modules:manage check produzione
php artisan modules:manage disable produzione
php artisan modules:manage enable produzione
php artisan modules:manage assets produzione
```

Dopo aver distribuito il codice della base o aggiunto un nuovo pacchetto locale:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Le rotte dei pacchetti locali sono presenti nella cache anche prima dell’abilitazione:
il controllo avviene a ogni richiesta. Gli script del modulo aggiornano le cache
di rotte e viste dopo un’operazione riuscita.

## Transazioni e backup

Le operazioni sono serializzate tramite lock PostgreSQL. Prima di installare o
aggiornare, il gestore crea un dump completo del database; se il backup fallisce,
non applica migrazioni. Le modifiche SQL sono transazionali: in caso di errore la
versione precedente rimane registrata e attiva, e il fallimento viene conservato
nello storico.

I backup sono privati (directory 0700) in
`storage/app/private/module-backups-<PHP_SAPI>/`: web e CLI usano archivi separati,
accessibili al processo proprietario. `portal_module_updates.backup_path` registra
il percorso. Non è stata ampliata la leggibilità dei backup a gruppi o altri utenti.

Le migrazioni dei moduli devono evitare effetti esterni non transazionali. File e
servizi remoti non possono essere annullati da una transazione PostgreSQL.

## Ritorno al portale precedente

È stato creato un checkpoint completo **prima** della modularizzazione:

`/home/master/portal-backups/before-modules-20261105-163811/`

Contiene codice completo, dump del database, metadati/hash, configurazione privata
di recupero, `restore.py` e istruzioni `RIPRISTINO.md`.

Verifica senza modifiche:

```bash
python3 /home/master/portal-backups/before-modules-20261105-163811/restore.py
```

Il ripristino operativo richiede un comando esplicito:

```bash
python3 /home/master/portal-backups/before-modules-20261105-163811/restore.py \
  --apply --confirm RESTORE-PORTAL
```

Prima di eseguirlo creare un nuovo backup: **il database torna al checkpoint e perde
le modifiche successive**. La procedura pone temporaneamente il portale in
manutenzione, ripristina database e codice, rigenera le cache e riapre il portale.
Preserva runtime, storage, `.env`, `.git` e lo scanner esterno. L’archivio conserva
anche le copie precedenti di `.env` e repository per eventuale recupero manuale.

Il ripristino completo è stato realmente verificato su una copia isolata di codice
e PostgreSQL: recuperati il portale precedente e i 51.060 intervalli. Non è stato
eseguito sul portale operativo.

## Compatibilità prima del punto zero

Le migrazioni storiche rimangono per il database esistente. `portal:base` seleziona
quelle della base; il manifesto elenca quelle storiche appartenenti a Produzione.
Non usare il comando generico `migrate` per installare una nuova base senza moduli:
comprende ancora le migrazioni storiche precedenti alla separazione.

Al futuro punto zero si potrà consolidare lo schema iniziale della base ed eliminare
questa compatibilità, con un passaggio distinto e nuovamente verificato.

## Verifiche

- Suite corrente: `scripts/test_menu_item_updates.php`, `test_machine_state_history.php`,
  `test_production_schedules.php`, `test_production_statistics.php` e
  `test_production_historical_simulation.php`.
- `bash scripts/test_modules_isolated.sh` crea e rimuove automaticamente un PostgreSQL
  16 temporaneo su socket, senza ascolto TCP. Il relativo script PHP rifiuta
  l’esecuzione senza i parametri dell’ambiente isolato.
- Verificati base senza PRD, installazione separata, abilitazione/disabilitazione,
  aggiornamento riuscito, errore con rollback DDL e incompatibilità della base.
