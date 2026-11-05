# Modulo Produzione — portale e base dati

**Stato verificato: 5 novembre 2026.** Questo documento descrive le funzionalità
presenti, distinguendole dalle integrazioni ancora da realizzare.

## 1. Responsabilità e confini

Il portale Laravel gestisce stabilimenti e anagrafiche produttive, autorizzazioni e
visualizzazione. Parametri di connessione, credenziali e acquisizione appartengono
ai programmi esterni. Nel database non esiste `PRD_work_unit_link`.

```mermaid
flowchart LR
    C["JSON e credenziali esterni"] --> A["Agent / driver esterni"]
    M["Macchine"] --> A
    A -. "Integrazione futura" .-> H[("PRD_work_unit_state")]
    A --> J["Snapshot JSON disponibile"] --> D["Dashboard attuali Laravel"]
    P["Pagine anagrafiche Laravel"] --> R[("Anagrafiche PRD_ e sites")]
```

Dal 30 ottobre 2026 lo scanner Python storico è attivo come servizio esterno
`machine-acquisition.service` dell’utente `master`, ogni 30 secondi nominali.
Risiede in `/home/master/machine-acquisition/` e aggiorna lo snapshot JSON.
L’agent per lo storico non è ancora implementato. Laravel non esegue acquisizioni
e non alimenta automaticamente lo storico. Le dashboard attuali leggono ancora lo
snapshot JSON; non usano lo storico simulato come stato corrente.

Articoli, OdP, fasi e quantità prodotte/scartate non fanno parte dello schema
attuale. Lo stato macchina è tenuto concettualmente distinto dal lavoro prodotto.

## 2. Pagine operative

| Voce | Percorso | Funzione e filtri |
|---|---|---|
| Reparti | `/produzione/reparti` | Gestione `PRD_area`; filtro stabilimento |
| Centri di lavoro | `/produzione/centri-di-lavoro` | Gestione CdL; filtri stabilimento/reparto |
| Macchine | `/produzione/macchine` | Gestione macchine; filtri stabilimento/reparto/collegamento |
| Stati macchina | `/produzione/stati` | Catalogo stati, colori e abilitazione |
| Calendari macchina | `/produzione/calendari` | Standard, specifici e versioni storiche |
| Statistiche macchina | `/produzione/statistiche` | Utilizzo e copertura, filtri temporali dipendenti |
| Dashboard macchine | `/dashboard-machines` | Visualizzazione autenticata dello snapshot |
| Stato macchine pubblico | `/stato-macchine` | Vista pubblica con soli dati sintetici |

Le anagrafiche consentono inserimento, modifica, disabilitazione e cancellazione
quando i vincoli referenziali lo permettono. Gli elenchi sono paginati. I filtri
restano nella paginazione; i reparti selezionabili si adattano allo stabilimento.
I moduli richiedono autenticazione e token CSRF.

Le quattro pagine anagrafiche controllano voce e area attive e appartenenza a un
gruppo abilitato alla relativa area. Dashboard autenticata e dashboard pubblica
seguono invece le rispettive rotte. Non sono presenti le pagine di configurazione
delle connessioni: il portale gestisce i calendari e analizza lo storico SQL
tramite Statistiche macchina. Non è presente un editor manuale degli intervalli.

Il riordino e la rinomina delle voci conservano la rotta esistente. La gestione
menu non deve rigenerare i nomi delle rotte operative.

## 3. Gerarchia delle anagrafiche

```mermaid
erDiagram
    sites ||--o{ PRD_area : contiene
    PRD_area ||--o{ PRD_work_center : contiene
    PRD_area ||--o{ PRD_work_unit : contiene
    PRD_work_center o|--o{ PRD_work_unit : raggruppa
    PRD_work_unit ||--o{ PRD_work_unit_state : storico
    PRD_state ||--o{ PRD_work_unit_state : classifica
    PRD_area ||--o{ PRD_work_unit_state : reparto_storico
```

Ogni macchina appartiene obbligatoriamente a un reparto. Il CdL è facoltativo;
se indicato, deve appartenere allo stesso reparto. Lo stabilimento si ricava dal
reparto. `sites` è l'anagrafica generale degli stabilimenti già presente nel portale.

`id` è la chiave tecnica; `code` il codice aziendale; `name` la denominazione;
`description` contiene eventuali dettagli. Gli identificativi referenziati non si
eliminano liberamente: le chiavi esterne usano la protezione dalla cancellazione.

## 4. Dizionario delle tabelle

Le colonne seguenti sono rilevate dallo schema PostgreSQL attuale. I nomi con
prefisso maiuscolo sono case-sensitive: in SQL usare le virgolette doppie.

### PRD_area — Reparti

| Campo | Tipo PostgreSQL | Obbligatorio | Significato |
|---|---|---|---|
| `id` | bigint | Sì | Chiave primaria |
| `site_id` | bigint | Sì | Stabilimento di appartenenza |
| `code` | character varying(50) | Sì | Codice aziendale |
| `name` | character varying(150) | Sì | Denominazione |
| `description` | text | No | Dettagli facoltativi |
| `is_active` | boolean | Sì | Abilitazione anagrafica; non è lo stato operativo |
| `created_at` | timestamp(0) with time zone | No | Creazione del record |
| `updated_at` | timestamp(0) with time zone | No | Ultima modifica |

Vincoli:

- `PRIMARY KEY (id)`
- `UNIQUE (site_id, code)`
- `FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE RESTRICT`

### PRD_work_center — Centri di lavoro

| Campo | Tipo PostgreSQL | Obbligatorio | Significato |
|---|---|---|---|
| `id` | bigint | Sì | Chiave primaria |
| `area_id` | bigint | Sì | Reparto; nello storico conserva la collocazione dell’intervallo |
| `code` | character varying(50) | Sì | Codice aziendale |
| `name` | character varying(150) | Sì | Denominazione |
| `description` | text | No | Dettagli facoltativi |
| `is_active` | boolean | Sì | Abilitazione anagrafica; non è lo stato operativo |
| `created_at` | timestamp(0) with time zone | No | Creazione del record |
| `updated_at` | timestamp(0) with time zone | No | Ultima modifica |

Vincoli:

- `PRIMARY KEY (id)`
- `UNIQUE (area_id, code)`
- `FOREIGN KEY (area_id) REFERENCES "PRD_area"(id) ON DELETE RESTRICT`
- `UNIQUE (id, area_id)`

### PRD_work_unit — Macchine

| Campo | Tipo PostgreSQL | Obbligatorio | Significato |
|---|---|---|---|
| `id` | bigint | Sì | Chiave primaria |
| `area_id` | bigint | Sì | Reparto; nello storico conserva la collocazione dell’intervallo |
| `work_center_id` | bigint | No | CdL facoltativo, coerente col reparto |
| `code` | character varying(50) | Sì | Codice aziendale |
| `name` | character varying(150) | Sì | Denominazione |
| `description` | text | No | Dettagli facoltativi |
| `manufacturer` | character varying(150) | No | Costruttore |
| `model` | character varying(150) | No | Modello |
| `serial_number` | character varying(100) | No | Matricola |
| `commissioned_on` | date | No | Entrata in servizio |
| `decommissioned_on` | date | No | Dismissione |
| `is_active` | boolean | Sì | Abilitazione anagrafica; non è lo stato operativo |
| `created_at` | timestamp(0) with time zone | No | Creazione del record |
| `updated_at` | timestamp(0) with time zone | No | Ultima modifica |
| `is_connected` | boolean | Sì | Macchina interconnessa: indicazione anagrafica, non stato online e non comando di avvio |
| `use_standard_schedule` | boolean | Sì | Usa il calendario standard; predefinito true anche per le macchine già presenti |

Vincoli:

- `PRIMARY KEY (id)`
- `FOREIGN KEY (area_id) REFERENCES "PRD_area"(id) ON DELETE RESTRICT`
- `FOREIGN KEY (work_center_id, area_id) REFERENCES "PRD_work_center"(id, area_id) ON DELETE RESTRICT`
- `UNIQUE (code)`
- `CHECK ((decommissioned_on >= commissioned_on))`

### PRD_state — Catalogo degli stati

| Campo | Tipo PostgreSQL | Obbligatorio | Significato |
|---|---|---|---|
| `id` | bigint | Sì | Chiave primaria |
| `code` | character varying(50) | Sì | Codice aziendale |
| `name` | character varying(100) | Sì | Denominazione |
| `description` | text | No | Dettagli facoltativi |
| `color` | character varying(7) | No | Colore esadecimale facoltativo #RRGGBB |
| `is_active` | boolean | Sì | Abilitazione anagrafica; non è lo stato operativo |
| `created_at` | timestamp(0) with time zone | No | Creazione del record |
| `updated_at` | timestamp(0) with time zone | No | Ultima modifica |

Vincoli:

- `PRIMARY KEY (id)`
- `UNIQUE (code)`
- `CHECK (((color IS NULL) OR ((color)::text ~ '^#[0-9A-Fa-f]{6}$'::text)))`

### PRD_work_unit_state — Storico degli stati

| Campo | Tipo PostgreSQL | Obbligatorio | Significato |
|---|---|---|---|
| `id` | bigint | Sì | Chiave primaria |
| `work_unit_id` | bigint | Sì | Macchina interessata |
| `state_id` | bigint | Sì | Stato definito in PRD_state |
| `area_id` | bigint | Sì | Reparto; nello storico conserva la collocazione dell’intervallo |
| `started_at` | timestamp(0) with time zone | Sì | Inizio incluso dell’intervallo |
| `year` | smallint generato STORED | Automatico | Anno civile dell’inizio, Europe/Rome |
| `month` | smallint generato STORED | Automatico | Mese dell’inizio, da 1 a 12 |
| `week` | smallint generato STORED | Automatico | Settimana ISO dell’inizio, da 1 a 53 |
| `ended_at` | timestamp(0) with time zone | No | Fine esclusa; NULL indica intervallo aperto |
| `last_observed_at` | timestamp(0) with time zone | Sì | Ultima rilevazione che conferma lo stato |
| `source` | character varying(20) | Sì | DRIVER, MANUAL, SYSTEM oppure SIMULATION |
| `quality` | character varying(20) | Sì | DIRECT, ESTIMATED, MISSING oppure SIMULATED |
| `is_simulated` | boolean | Sì | Identifica i dati di simulazione |
| `source_event_id` | uuid | No | UUID facoltativo univoco dell’evento sorgente; non è un registro completo dei messaggi |
| `created_at` | timestamp(0) with time zone | No | Creazione del record |
| `updated_at` | timestamp(0) with time zone | No | Ultima modifica |

Vincoli:

- `PRIMARY KEY (id)`
- `CHECK (((ended_at IS NULL) OR (ended_at > started_at)))`
- `EXCLUDE USING gist (work_unit_id WITH =, tstzrange(started_at, ended_at, '[)'::text) WITH &&)`
- `CHECK (((last_observed_at >= started_at) AND ((ended_at IS NULL) OR (last_observed_at <= ended_at))))`
- `CHECK (((quality)::text = ANY ((ARRAY['DIRECT'::character varying, 'ESTIMATED'::character varying, 'MISSING'::character varying, 'SIMULATED'::character varying])::text[])))`
- `CHECK (((is_simulated = ((source)::text = 'SIMULATION'::text)) AND (is_simulated = ((quality)::text = 'SIMULATED'::text))))`
- `CHECK (((source)::text = ANY ((ARRAY['DRIVER'::character varying, 'MANUAL'::character varying, 'SYSTEM'::character varying, 'SIMULATION'::character varying])::text[])))`
- `FOREIGN KEY (area_id) REFERENCES "PRD_area"(id) ON DELETE RESTRICT`
- `UNIQUE (source_event_id)`
- `FOREIGN KEY (state_id) REFERENCES "PRD_state"(id) ON DELETE RESTRICT`
- `FOREIGN KEY (work_unit_id) REFERENCES "PRD_work_unit"(id) ON DELETE RESTRICT`

## 5. Regole particolari delle macchine

- `is_connected` serve a distinguere macchine collegate e non collegate e a filtrare
  l'elenco. Non rappresenta la raggiungibilità in tempo reale e non avvia programmi.
- Le 10 macchine precedentemente configurate sono state conservate come collegate.
  Il valore iniziale per una nuova macchina è falso.
- `code` è univoco in tutta l'anagrafica; i codici dei reparti sono univoci nello
  stabilimento e quelli dei CdL nel reparto.
- La coppia `(work_center_id, area_id)` è controllata dal database contro
  `PRD_work_center(id, area_id)`. Cambiare reparto a un CdL con macchine assegnate
  richiede prima di risolvere le assegnazioni incoerenti.
- Una macchina o uno stato con dati storici non si possono cancellare: disabilitare
  l'anagrafica se deve essere conservato lo storico.

## 6. Catalogo stati

| Codice | Significato |
|---|---|
| OFF | Spenta |
| IDLE | Accesa in attesa |
| RUNNING | Lavorazione |
| SETUP | Attrezzaggio |
| FAULT | Guasto / allarme bloccante |
| MAINTENANCE | Manutenzione |
| UNKNOWN | Sconosciuto |

`PRD_state` non contiene category o sort_order. La pagina ordina per codice e
consente la scelta visuale del colore. Modificare il significato di uno stato già
usato altera l'interpretazione del passato: preferire nuovi codici o disabilitazione.

## 7. Intervalli di stato e futura alimentazione

Ogni record descrive un intervallo `[started_at, ended_at)`. Due intervalli
consecutivi possono condividere lo stesso confine senza sovrapporsi.
Un solo intervallo per macchina può restare aperto. La durata è calcolata, non
memorizzata. `last_observed_at` deve cadere nell'intervallo, includendo la fine.

Indici: `(work_unit_id, started_at)`, `(area_id, started_at)`, UUID sorgente univoco,
indice univoco parziale sull'intervallo aperto e vincolo GiST di esclusione.
Il GiST usa l'estensione PostgreSQL `btree_gist`.

Il futuro agent dovrà:

1. associare la macchina a un identificativo anagrafico stabile e risolvere il codice stato;
2. usare l'istante effettivo della rilevazione, con fuso, distinguendolo dalla ricezione;
3. aggiornare l'ultima conferma quando lo stato non cambia;
4. chiudere l'intervallo precedente e aprire quello nuovo nella stessa transazione;
5. gestire reinvii, concorrenza e dati tardivi senza produrre sovrapposizioni;
6. conservare il reparto storico e distinguere assenza di dati da macchina spenta.

Per dati reali: `is_simulated=false`, origine DRIVER/MANUAL/SYSTEM e qualità
DIRECT/ESTIMATED/MISSING. Per simulazioni il database impone contemporaneamente
`is_simulated=true`, `source=SIMULATION`, `quality=SIMULATED`.

`source_event_id` è un supporto all'identificazione dell'evento che apre un
intervallo; da solo non garantisce la deduplicazione di tutte le conferme.
Protocollo di ingestione, coda locale e agent non sono ancora implementati.

Il reparto dell'intervallo è uno snapshot dell'assegnazione. Per mantenere corretta
l'attribuzione storica allo stabilimento non cambiare retroattivamente lo
stabilimento di un reparto già usato; creare una nuova anagrafica o progettare
lo storico delle assegnazioni quando servirà.

## 8. Dataset dimostrativo

Dal 5 novembre 2026 sono presenti **51.060 intervalli simulati**, dal **1 gennaio
2025 al 5 novembre 2026 alle 10:13 Europe/Rome**, sulle **10 macchine collegate**.
Per ciascuno dei 674 giorni, da 5 a 10 macchine lavorano fra
4 e 15 ore totali. Anche i fine settimana sono inclusi. Le macchine non selezionate
per lavorare hanno zero ore RUNNING. Gli altri stati completano la copertura.

Tutti i record sono chiusi, identificati come simulati e privi di sovrapposizioni;
anno, mese e settimana sono generati automaticamente. Oggi viene coperto soltanto
il tempo già trascorso. La simulazione usa le macchine attualmente collegate e il
loro reparto corrente anche per le date precedenti alla creazione dell’anagrafica;
non pretende di ricostruire assegnazioni storiche reali.

Il nuovo seeder richiede uno storico vuoto e non cancella dati esistenti. Prima
delle quattro del mattino rifiuta la generazione perché non potrebbe soddisfare
il minimo di quattro ore per oggi senza introdurre dati futuri. Nessun aggiornamento
periodico del dataset è pianificato.

```bash
# Catalogo stati: aggiunge solo codici mancanti.
php artisan db:seed --class='PortalModules\Produzione\Database\Seeders\ProductionStateSeeder' --force

# Solo per ambienti dimostrativi: non è una procedura di acquisizione.
php artisan db:seed --class='PortalModules\Produzione\Database\Seeders\ProductionHistoricalSimulationSeeder' --force

# Verifica tutti i giorni, la soglia del 50%, le durate e le date.
php scripts/test_production_historical_simulation.php
```

Escludere sempre la simulazione dai report reali. Una fine nulla significa uno
stato aperto, ma per considerarlo attuale bisogna controllare anche la freschezza
dell'ultima conferma: questo controllo dell'agent è ancora da implementare.

## 9. Esempi SQL in sola lettura

Quantità di intervalli per origine:

```sql
SELECT source, quality, is_simulated, count(*)
FROM "PRD_work_unit_state"
GROUP BY source, quality, is_simulated;
```

Ore per macchina e stato, soltanto intervalli reali chiusi:

```sql
SELECT u.code, s.code AS state_code,
       sum(extract(epoch FROM (h.ended_at - h.started_at))) / 3600 AS hours
FROM "PRD_work_unit_state" h
JOIN "PRD_work_unit" u ON u.id = h.work_unit_id
JOIN "PRD_state" s ON s.id = h.state_id
WHERE h.is_simulated = false AND h.ended_at IS NOT NULL
GROUP BY u.code, s.code ORDER BY u.code, s.code;
```

Per analisi giornaliere o per turno si deve intersecare ogni intervallo con il
periodo del report, usando il fuso dello stabilimento concordato. La query sopra
è un totale complessivo e non effettua questa ripartizione. I calendari turni
non sono ancora presenti nello schema.

## 10. Dashboard e compatibilità attuale

Le rotte `/dashboard-machines/status` (autenticata) e `/stato-macchine/status`
(pubblica) leggono il file indicato da `config('machines.status_file')`.
Predefinito: `runtime/opcua/machine_status_normalized.json`.
Il refresh del browser è `max(5, MACHINES_REFRESH_SECONDS)`, predefinito 10 secondi.
Il file deve essere pubblicato da un processo esterno con sostituzione atomica.

Formato minimo esemplificativo:

```json
{
  "generated_at": "2026-10-29T08:00:00Z",
  "machines": [{
    "machine": {"name":"MACCHINA ESEMPIO","plant":"STABILIMENTO","department":"REPARTO","state":"Lavorazione","program":null},
    "production": {"producedPieces":null,"targetPieces":null,"cycleTime":null},
    "alarm": {"active":false},
    "process": {"current":null},
    "connection": {"state":"online","lastUpdate":"2026-10-29T08:00:00Z"},
    "raw": {},
    "errors": {}
  }]
}
```

La vista pubblica espone solo nome, stabilimento, reparto e stato sintetico.
La normalizzazione esistente rappresenta anche un collegamento offline come
spenta: è un comportamento dello snapshot legacy, non una regola da replicare
nell'agent o nello storico nuovo. Mancanza/errore dello snapshot produce HTTP 503.
Nessun dato simulato SQL viene mescolato automaticamente allo snapshot.

## 11. File applicativi e manutenzione

| File | Scopo |
|---|---|
| `modules/produzione/routes/web.php` | Anagrafiche, calendari e statistiche |
| `modules/produzione/src/Http/Controllers/ProductionMasterController.php` | Autorizzazione, filtri e validazioni |
| `modules/produzione/resources/views` | Anagrafiche, calendari e cruscotto statistico |
| `app/Http/Controllers/MachineDashboardController.php` | Visualizzazione dello snapshot |
| `config/machines.php` | Percorso snapshot e refresh browser |
| `database/migrations` | Schema corrente tramite evoluzione storica |
| `modules/produzione/database/seeders/ProductionStateSeeder.php` | Catalogo stati |
| `modules/produzione/database/seeders/ProductionHistoricalSimulationSeeder.php` | Dataset storico 2025–oggi |
| `scripts/test_machine_state_history.php` | Verifica vincoli e filtri sul dataset demo |
| `scripts/test_menu_item_updates.php` | Regressione salvataggio e riordino menu |

Le migrazioni vecchie che creavano link, simulazione e polling restano come
storia dello schema. Le migrazioni successive li eliminano: non rappresentano
componenti operativi. Non eliminare o rieseguire indiscriminatamente migrazioni
già registrate; alcune non supportano rollback automatico.

Dopo modifiche al codice rigenerare cache e riavviare gentilmente i worker.
Backup: database completo, `.env`/APP_KEY, storage e snapshot. Il ripristino
amministrativo generale non svuota le tabelle PRD_; l'eliminazione della struttura
personalizzata ricrea i menu dei moduli installati, lasciando intatti i dati.

## 12. Stato delle integrazioni

**Operativo:** anagrafiche, filtri, autorizzazioni, catalogo stati, lettura snapshot,
schema storico e vincoli, dataset simulato, calendari versionati e statistiche SQL.

**Operativo esterno al portale:** scanner Python periodico e aggiornamento dello
snapshot JSON; vedere [Acquisizione macchine](ACQUISIZIONE_MACCHINE.md).

**Da realizzare:** agent per l’alimentazione reale dello storico, controllo freschezza,
articoli/OdP e storico delle quantità. Nessuna di queste funzioni viene dichiarata
attiva dalla sola presenza delle tabelle.


## 13. Disponibilità settimanale delle macchine

`PRD_work_unit.use_standard_schedule` sceglie il calendario standard condiviso
(true) o quello specifico della macchina (false). Il flag è modificabile
nell’inserimento e nell’elenco delle macchine.

La pagina **Produzione → Calendari macchina**, `/produzione/calendari`, distingue:

- **Calendario standard:** un calendario condiviso, modificabile.
- **Calendario specifico macchina:** si seleziona la macchina e si gestisce il suo calendario indipendente.

Per ogni calendario soltanto l’ultima versione è attiva. Ogni salvataggio crea
sette nuovi record e archivia la versione precedente nella stessa transazione.
Anche modifiche successive nello stesso giorno restano versioni distinte.
Non si impostano decorrenze o date future. Lo storico è consultabile, con una riga
per versione contenente giorni, ore, totale settimanale e note. Le vecchie versioni
non si modificano dall’interfaccia. Un controllo impedisce a una pagina rimasta
aperta di sovrascrivere una versione salvata da un’altra sessione.

Il calendario standard iniziale è di 24 ore dal lunedì al venerdì e zero nel
fine settimana (120 ore/settimana), modificabile con “Salva nuova versione”.
Un calendario specifico viene applicato alla macchina soltanto quando il suo flag
“Calendario standard” è disattivato. Configurarlo non cambia automaticamente il flag.

### Tabella PRD_work_unit_schedule

| Campo | Tipo | Significato |
|---|---|---|
| id | bigint | Chiave primaria del record giornaliero |
| use_standard_schedule | boolean, default false | true per lo standard, false per il calendario specifico |
| work_unit_id | bigint nullable | FK alla macchina, ON DELETE RESTRICT; NULL solo per lo standard |
| weekday | smallint | 1 lunedì fino a 7 domenica |
| available_hours | numeric(5,2) | Da 0 a 24 ore incluse |
| valid_from | timestamptz(6) | Istante di attivazione, comune ai sette record della versione |
| valid_to | timestamptz(6) nullable | Istante di archiviazione escluso; NULL soltanto per la versione attiva |
| description | text nullable | Note della versione |
| created_at, updated_at | timestamptz nullable | Date di gestione |

Dal 4 novembre 2026 gli estremi di validità includono ora e microsecondi:
intervallo `[valid_from, valid_to)`. Le versioni esistenti sono conservate,
convertendo le vecchie date locali (Europe/Rome) in istanti. La migrazione
chiude ogni versione all’inizio della successiva e lascia aperta solo l’ultima.

CHECK e FK impongono destinatario, giorno, ore e validità coerenti; indici unici
parziali impediscono due record attivi per lo stesso giorno e destinatario.
I vincoli GiST impediscono sovrapposizioni fra intervalli storici. Il salvataggio
settimanale è atomico e serializzato. Una settimana assente significa calendario
non configurato; non equivale a zero ore e non attiva un ritorno automatico allo standard.

File: `ProductionScheduleController.php`, `produzione/schedules-index.blade.php`,
`modules/produzione/routes/web.php`. Verifica: `php scripts/test_production_schedules.php`
(versioni multiple nello stesso giorno, ultima versione attiva, storico conservato,
separazione fra calendari, validazione, autorizzazioni e modifiche concorrenti;
tutti i dati di prova vengono annullati).

Le ore giornaliere non definiscono gli orari dei turni o le festività. Il flag
macchina non conserva la storia dei passaggi fra standard e specifico. Questa
gestione non introduce automaticamente nuovi indicatori statistici e non cambia
l’acquisizione esterna delle macchine.


## 14. Statistiche delle singole macchine

Pagina **Produzione → Statistiche macchina**, `/produzione/statistiche`, disponibile dal
4 novembre 2026 con le autorizzazioni del menu Produzione. Non modifica né legge
lo snapshot dinamico delle macchine e non avvia acquisizioni.

La pagina usa esclusivamente `PRD_work_unit_state.is_simulated = true`. I dati
reali, se presenti, sono esclusi. Dal 5 novembre 2026 la pagina si apre senza
macchina selezionata e senza calcoli, con tutti gli indicatori a zero. Stabilimento
e reparto filtrano l’anagrafica corrente, senza selezionare automaticamente una
macchina. Per avviare l’analisi si sceglie esplicitamente una macchina.

Il periodo è definito da quattro tendine: **anno, mese, settimana, giorno**.
Sono ammesse esclusivamente queste combinazioni:

- solo anno: analisi annuale;
- anno e mese: analisi mensile;
- anno e settimana: analisi della settimana ISO (lunedì–domenica);
- anno, mese e giorno: analisi della giornata.

Tutte le altre combinazioni generano un errore. Le date devono esistere e i periodi
non possono essere futuri. Il server verifica anche la presenza della settimana 53
nell’anno ISO. Le tendine sono dipendenti e mostrano solo periodi che intersecano lo storico
della macchina: gli anni disponibili, i mesi o le settimane dell’anno scelto,
e i giorni del mese scelto. I giorni attraversati da un intervallo sono inclusi,
anche se differenti dal giorno di inizio. Le settimane sono attribuite all’anno ISO.

Scegliendo un mese si disabilita la settimana; scegliendo una settimana si
disabilitano mese e giorno. Il giorno si abilita solo dopo il mese. Cambiando
macchina si azzerano anno, mese, settimana e giorno; cambiando anno si azzerano
mese, settimana e giorno; cambiando mese si azzera il giorno. Il server rifiuta anche selezioni manuali fuori dallo storico.

All’apertura le tendine temporali sono disabilitate fino alla scelta della
macchina e nessuna macchina viene selezionata automaticamente. Alla scelta della
macchina si abilitano solo gli anni disponibili, senza preselezionarne uno;
gli altri campi restano vuoti e disabilitati fino alla scelta dell’anno. Le macchine senza storico non offrono opzioni temporali. L’anno e il mese correnti,
così come la settimana corrente, vengono limitati a oggi. Le settimane ISO possono
attraversare il cambio anno. I grafici annuali sono aggregati per mese; restano
disponibili il dettaglio giornaliero e la timeline. “Azzera” rimuove la macchina e
riporta gli indicatori a zero.

Indicatori: ore disponibili, ore RUNNING, rapporto RUNNING/disponibilità, copertura
dello storico. Grafici SVG senza dipendenze esterne: barre giornaliere disponibili
vs lavorate, ripartizione per stato, linea dell’utilizzo e timeline giornaliera
selezionabile. Sono presenti tabelle di frequenza/durata, le dieci interruzioni
più lunghe e una tabella giornaliera accessibile.

### Calendario e significato dei valori

La pagina applica automaticamente la versione attiva del calendario indicato da
`PRD_work_unit.use_standard_schedule`: standard condiviso se true, specifico della
macchina se false. Non è presente un selettore per cambiare calendario nelle statistiche.
La versione attiva è applicata a tutti i giorni del periodo selezionato; non è una
ricostruzione delle vecchie versioni di disponibilità.

La pagina non mostra etichette o riferimenti alla simulazione. Il filtro sottostante
`is_simulated = true` è conservato: questa modifica riguarda la presentazione e la
scelta del calendario, non l’origine dei dati né la scansione esterna.

Calendario incompleto: totale disponibile e utilizzo non calcolabili, non zero.
Zero ore pianificate: rapporto di utilizzo non calcolabile. Valori oltre il 100%
sono mostrati senza limitarli. Non è previsto ritorno automatico allo standard
quando manca il calendario specifico della macchina.

Gli intervalli sono ritagliati al periodo e divisi alle mezzanotti Europe/Rome,
con giornate di 23/25 ore al cambio dell’ora. Gli intervalli chiusi arrivano alla
fine registrata; quelli aperti solo all’ultima osservazione. La copertura considera
il tempo trascorso, senza includere il futuro della giornata corrente; le ore del
calendario rappresentano invece l’intera giornata pianificata.

Assenza di dati e stato UNKNOWN sono distinti. La barra degli stati comprende il
tempo senza dati; le percentuali della legenda sono sul solo tempo osservato.
Gli episodi contano gli intervalli che intersecano il periodo e le loro durate sono
ritagliate: non rappresentano necessariamente il numero di guasti iniziati nel periodo.
Lavorazione dentro/fuori turno, OEE, quantità e scarti non sono calcolati.

File: `ProductionStatisticsController.php`, `modules/produzione/src/Services/ProductionStatistics.php`,
`produzione/statistics-index.blade.php`, `modules/produzione/public/production-statistics.css`,
`modules/produzione/public/production-statistics.js`. Verifica:
`php scripts/test_production_statistics.php` (dati di prova annullati a fine test).


### Campi temporali dello storico (5 novembre 2026)

`PRD_work_unit_state.year`, `month`, `week` sono colonne calcolate e memorizzate
in PostgreSQL a partire da `started_at`, convertito nel fuso Europe/Rome.
Sono valorizzate anche per i record esistenti e si aggiornano automaticamente se
cambia l’inizio. Gli agent non devono inserirle o aggiornarle esplicitamente.

`year` è l’anno civile; `week` segue ISO 8601 (settimana da lunedì). Al cambio anno
l’anno ISO può essere diverso: per raggruppamenti settimanali tra anni usare
`EXTRACT(ISOYEAR FROM started_at AT TIME ZONE 'Europe/Rome')` insieme a `week`.
I campi classificano l’inizio dell’intervallo: per durate distribuite su più
mesi o settimane occorre comunque ritagliare gli intervalli ai confini del periodo.


## 15. Pacchetto e versione

Produzione è un modulo separato, versione 1.0.0, in `modules/produzione/`.
La base gestisce registro, compatibilità, backup e storico delle operazioni.
Gli URL delle pagine e i dati preesistenti sono stati conservati durante l’adozione.
Installazione e aggiornamenti successivi usano gli script del pacchetto e
`portal_module_migrations`, senza applicare migrazioni agli altri moduli.
Vedere [Base e moduli](MODULI.md) per le procedure e il checkpoint reversibile.
