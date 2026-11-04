# Portale aziendale

Stato verificato sul codice e sul database al **29 ottobre 2026**.

## Funzioni operative

Il portale Laravel gestisce autenticazione locale/LDAP, utenti, gruppi, abilitazioni,
menu, stabilimenti, anagrafiche Produzione, configurazioni aziendali, stampe PDF,
sessioni, audit e manutenzione. PHP 8.2+ e PostgreSQL sono le dipendenze applicative
principali. Le pagine Blade usano CSS e JavaScript pubblici senza compilazione npm/Vite.

Apache deve pubblicare soltanto `public/`. `.env`, `runtime/`, `storage/` e gli
archivi privati non devono essere accessibili dal web o inclusi nel repository.

## Produzione

La descrizione completa di pagine, filtri, autorizzazioni, tabelle, vincoli ed esempi
SQL si trova in [documenti/PRODUZIONE.md](documenti/PRODUZIONE.md).

Laravel gestisce le anagrafiche di tutte le macchine. Non gestisce parametri,
credenziali o esecuzione dei programmi di acquisizione. Non esistono pagine attive
Link macchine, Configurazione macchine o Simulazione collegamenti.

Le dashboard continuano a leggere lo snapshot JSON già disponibile. Lo storico
`PRD_work_unit_state` è un archivio separato: contiene 1000 intervalli simulati,
non è ancora alimentato da un agent e non è ancora la sorgente delle dashboard.
Non è stata aggiunta una pagina di consultazione dello storico.

## Struttura del codice

| Percorso | Responsabilità |
|---|---|
| `app/Http/Controllers` | Richieste web, autenticazione, sedi, anagrafiche e dashboard |
| `app/Models` | Utenti, gruppi, menu, impostazioni, sedi, stampe e log |
| `app/Services` | LDAP, PDF, audit, pulizia sessioni e ripristino |
| `app/Jobs` | Generazione delle stampe PDF |
| `routes/web.php`, `auth.php`, `prints.php`, `production.php` | Pagine e operazioni del portale |
| `routes/console.php` | Pianificazione pulizia sessioni e lavorazione code |
| `database/migrations` | Evoluzione dello schema, incluse le migrazioni storiche |
| `database/seeders` | Catalogo stati e simulazione esplicita dello storico |
| `resources/views`, `public/css`, `public/js` | Interfaccia e asset effettivamente utilizzati |
| `scripts` | Installazione e verifiche del codice attuale |
| `documenti` | Documentazione del modulo Produzione |
| `runtime/opcua/machine_status_normalized.json` | Snapshot letto dalle dashboard |

## Configurazione

- `.env` e `config/*.php`: ambiente, database, servizi e percorsi locali.
- `app_settings`: autenticazione, sessioni, organizzazione, SMTP, dashboard,
  stampe, layout, versione e database di scambio.
- `config/machines.php`: soltanto percorso dello snapshot e refresh del browser.
- `MACHINES_STATUS_FILE` e `MACHINES_REFRESH_SECONDS`: override del percorso e
  della frequenza di consultazione. Non avviano interrogazioni delle macchine.

Le costanti storiche del polling ancora presenti in `AppSetting` servono solo alle
vecchie migrazioni; metodi operativi, valori nel database e pianificazione sono rimossi.

## Autorizzazioni e menu

L'account riservato è `supervisor`. Le funzioni amministrative usano il middleware
`admin`; le pagine Produzione verificano voce attiva, area attiva e appartenenza
ad almeno un gruppo abilitato all'area. I collegamenti delle pagine vengono
conservati quando si rinomina o riordina una voce di menu.

## Operazioni e manutenzione

Lo scheduler esegue pulizia delle sessioni ed elaborazione delle code `prints,default`.
Non esiste una scansione macchine Laravel. Il servizio queue già installato può
continuare a produrre stampe. `/up` verifica l'avvio dell'applicazione, non la
freschezza dello snapshot o lo stato delle macchine.

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Usare il restart dei worker quando il codice o la configurazione cambiano.
I log Laravel sono in `storage/logs`. Il ripristino amministrativo conserva
anagrafiche e storico Produzione; l'opzione che elimina la struttura personalizzata
può rimuovere anche l'area Produzione dal menu, senza cancellarne le tabelle.

## Pulizia e compatibilità

Sono rimossi dal codice operativo il vecchio scanner integrato, il comando di
importazione iniziale da JSON, i riferimenti al polling e i metadati frontend non
utilizzati. Le precedenti proposte documentali non descrivono più l'architettura.
Le cartelle obsolete, gli archivi della precedente pulizia e il backup della
tabella collegamenti dismessa sono stati eliminati dal portale.
I file necessari all’acquisizione sono in `/home/master/machine-acquisition/`.
Lo snapshot
`runtime/opcua/machine_status_normalized.json` rimane nella posizione originale
per la visualizzazione. Dal 30 ottobre 2026 lo scanner storico è ripristinato
come servizio esterno `machine-acquisition.service` dell’utente `master`, con
periodo nominale di 30 secondi. Script, configurazione e dipendenze operative sono
in `/home/master/machine-acquisition/`; Laravel non li avvia e non li configura.
Il servizio aggiorna solo lo snapshot e non alimenta lo storico nel database.
Istruzioni: `documenti/ACQUISIZIONE_MACCHINE.md`.

Le migrazioni già applicate sono conservate: quelle che citano componenti rimossi
rappresentano l'evoluzione storica, non funzionalità ancora attive.


## Calendari di disponibilità

Dal 3 novembre 2026 Produzione comprende la pagina **Calendari macchina**
(`/produzione/calendari`). Il calendario standard iniziale è di 24 ore dal lunedì
al venerdì e zero nel fine settimana. Dal 4 novembre 2026 ogni salvataggio attiva subito una nuova versione,
conservando le precedenti anche quando modificate nello stesso giorno.
Soltanto l’ultima versione è attiva per ciascun calendario. Sono gestibili anche calendari specifici;
l’anagrafica macchina permette di scegliere standard o specifico mediante
`use_standard_schedule`. I calendari non modificano l’acquisizione esterna e non
introducono automaticamente nuovi indicatori statistici.


## Statistiche Produzione

La voce **Statistiche** analizza lo storico simulato per singola macchina con
filtri per stabilimento, reparto e periodo, indicatori di utilizzo e copertura,
grafici giornalieri, ripartizione degli stati e timeline. Il calendario viene selezionato automaticamente dall’anagrafica macchina:
si applica la sua versione attiva a tutto il periodo, senza selettori aggiuntivi
né riferimenti ai dati simulati nell’interfaccia. Dati mancanti e sconosciuti sono
separati. Acquisizione esterna e pagine dello stato dinamico restano indipendenti.
