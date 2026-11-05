# Portale aziendale

Stato verificato al **5 novembre 2026**. Applicazione Laravel 11, PHP 8.2+,
PostgreSQL. L’interfaccia usa Blade, CSS e JavaScript pubblici senza compilazione frontend.

## Funzioni attuali

- **Dashboard:** panoramica, informazioni e stampe PDF quando abilitate.
- **Supervisor:** configurazione, moduli, aree, menu, layout, gruppi, stabilimenti, utenti,
  abilitazioni, sessioni, job, informazioni di sistema, attività pianificate,
  log, stato servizi e tabelle del database.
- **Produzione:** dashboard macchine, reparti, macchine, stati, centri di lavoro,
  calendari e statistiche macchina.
- Autenticazione locale/LDAP, registrazione, recupero password, verifica email e profilo.
- Consultazione del database secondario tramite il collegamento in Configurazione.

L’area Supervisor conserva la chiave tecnica `amministrazione`. Le funzioni
amministrative richiedono il middleware `admin`; le pagine gestionali Produzione
verificano anche voce, area e gruppi abilitati. Le voci mantengono la propria rotta
quando rinominate o riordinate. Il ripristino predefinito ricrea Dashboard, Supervisor e i menu dei moduli installati;
non cancella le tabelle tematiche.

Tabelle di sistema distingue **Funzionamento del portale** e **Area Produzione**.
`sites` resta un’anagrafica condivisa fra utenti e produzione.

## Acquisizione e visualizzazione delle macchine

Il servizio systemd utente **`machine-acquisition.service`**, eseguito da `master`,
risiede in `/home/master/machine-acquisition/`. Interroga le macchine ogni 30 secondi
nominali, pubblicando atomicamente:

`/var/www/portale/runtime/opcua/machine_status_normalized.json`

Laravel non avvia lo scanner e non gestisce i parametri di connessione. Il servizio
resta attivo anche senza login, con riavvio automatico in caso di errore.
La gestione va mantenuta fino a esplicita richiesta di dismissione.

Le pagine `/dashboard-machines` e `/stato-macchine`, con i relativi endpoint JSON,
leggono questo snapshot. Il refresh del browser è indipendente dalla scansione.
Il database storico e le statistiche non alimentano le pagine dello stato dinamico.
Dettagli: [Acquisizione macchine](documenti/ACQUISIZIONE_MACCHINE.md).

## Produzione

Le sei tabelle `PRD_*` gestiscono anagrafiche, catalogo stati, calendari e storico.
La macchina appartiene a un reparto; il centro di lavoro è facoltativo e deve
appartenere allo stesso reparto. `is_connected` è una classificazione anagrafica,
non uno stato di connessione in tempo reale.

Il calendario standard o specifico è scelto nell’anagrafica. Ogni salvataggio crea
una nuova versione subito attiva e conserva le precedenti, anche nello stesso giorno.

Statistiche macchina si apre senza selezione e con indicatori azzerati. Le tendine
dipendono dallo storico: macchina → anni; anno → mesi o settimane; anno e mese →
giorni. Sono ammesse solo le combinazioni anno, anno+mese, anno+settimana,
anno+mese+giorno. L’anno è riepilogato per mese; resta il dettaglio giornaliero.
Il calcolo applica la versione attiva del calendario scelto nella macchina.

Lo storico contiene **51.060 intervalli simulati**, dal 01/01/2025 al 05/11/2026
alle 10:13 Europe/Rome, per dieci macchine collegate. Non è alimentato in tempo
reale. Il cruscotto SQL filtra ancora `is_simulated=true`, pur senza etichette di
simulazione nell’interfaccia. OEE completo, quantità, scarti e articolo/OdP non
sono implementati. Vedere [Modulo Produzione](documenti/PRODUZIONE.md).

## Organizzazione del codice

| Percorso | Responsabilità |
|---|---|
| `app/Http/Controllers` | Base, autenticazione, gestione moduli e lettura snapshot |
| `modules/produzione` | Controller, calcoli, viste, risorse, migrazioni e seeders Produzione |
| `app/Models` | Utenti, gruppi, menu, sedi, impostazioni, stampe e audit |
| `app/Services` | LDAP, PDF, audit, sessioni, ripristino e calcoli statistici |
| `app/Jobs/GeneratePrintPdf.php` | Generazione PDF in coda |
| `routes/web.php`, `auth.php`, `prints.php`, `modules.php` | Rotte base e caricamento dei pacchetti |
| `routes/console.php` | Pulizia sessioni e lavorazione delle code |
| `database/migrations` | Evoluzione completa dello schema, necessaria anche per nuove installazioni |
| `modules/*/database/seeders` | Dati iniziali e generazione esplicita dei dataset dei moduli |
| `resources/views`, `public/css`, `public/js` | Pagine e asset in uso |
| `scripts` | Installazione e verifiche delle funzionalità attuali |
| `documenti` | Documentazione Produzione, acquisizione e SQL di creazione |

## Configurazione e manutenzione

Apache deve pubblicare soltanto `public/`. `.env`, `runtime/` e `storage/` sono
privati. Le credenziali del database principale sono in `.env`; impostazioni
applicative e database di scambio sono gestiti in `app_settings`.
`config/machines.php` contiene solo percorso dello snapshot e refresh browser,
con override `MACHINES_STATUS_FILE` e `MACHINES_REFRESH_SECONDS`.

Lo scheduler Laravel esegue soltanto pulizia delle sessioni e lavorazione delle
code `prints,default`; il worker installato gestisce le stampe. Il controllo `/up`
non certifica la freschezza dello snapshot o la raggiungibilità delle macchine.

Dopo un aggiornamento del codice:

```bash
php scripts/update_base.php
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Conservare `APP_KEY`, database, storage e snapshot nei backup. Mantenere tutte le
migrazioni registrate, anche quelle relative a funzioni successivamente rimosse.
Le tre costanti storiche di polling in `AppSetting` sono necessarie esclusivamente
alle vecchie migrazioni e non attivano scansioni. I log applicativi restano in
`storage/logs`. Installazione e verifiche: [guida](INSTALLAZIONE_PORTALE.md).


## Versioni e moduli tematici

La base ha versione 1.0.0 e comprende Dashboard e Supervisor. La voce **Moduli**
mostra pacchetti locali, versioni, stato e storico delle operazioni. Produzione è
installato alla versione 1.0.0 con tutte le sue anagrafiche e i dati preesistenti.
Registro: `portal_modules`, `portal_module_updates`, `portal_module_migrations`.
Il collegamento `menu_sections.module_id` separa le aree tematiche da quelle base.

Disabilitare un modulo conserva i dati e blocca menu e URL gestionali; lo scanner
e le pagine dinamiche restano indipendenti. Installazione base e modulo usano
script distinti. Backup prima delle operazioni SQL e checkpoint completo precedente
alla modularizzazione sono descritti in [Base e moduli](documenti/MODULI.md).
