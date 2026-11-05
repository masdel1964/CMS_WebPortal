# Installazione e aggiornamento del portale

Aggiornato al 5 novembre 2026. Il portale configura anagrafiche e visualizza dati;
l'acquisizione delle macchine è esterna. Vedere [documentazione Produzione](documenti/PRODUZIONE.md).

## Nuovo server

`scripts/install_portale_ubuntu.sh` prepara Ubuntu Server 24.04 LTS, amd64/arm64,
con systemd. È un installatore per server nuovo, non un programma di aggiornamento:
rifiuta directory e configurazioni applicative già esistenti.

```bash
bash scripts/install_portale_ubuntu.sh --help
sudo bash /tmp/install_portale_ubuntu.sh --server-name portale.example.it
```

Usare il codice di una release che contenga lo schema Produzione aggiornato,
indicandolo con `--release TAG_O_BRANCH`; il valore predefinito storico `v1.0.0`
non include necessariamente le modifiche successive. Non usare l'installer sul
server attuale. La modalità `--check` esegue i controlli preliminari senza installare.

## Componenti installati

- Apache e PHP 8.3 con le estensioni necessarie a Laravel, LDAP e database.
- PostgreSQL 16, database e account proprietario dedicato.
- Composer e dipendenze da `composer.lock`.
- Python 3 soltanto come utilità interna dell'installatore; nessuna libreria OPC UA.
- `.env` privato, chiave Laravel, migrazioni della sola base, registro moduli e cache.
- Storage, snapshot iniziale vuoto, virtual host su `public/`, scheduler e worker stampe.

Non vengono installati npm/Vite, driver di acquisizione o servizi scanner.
Il dataset simulato dello storico non viene creato automaticamente su nuove installazioni.
L’installazione separata di Produzione crea il calendario standard iniziale a
24 ore lunedì–venerdì.
PostgreSQL deve disporre dell'estensione `btree_gist` e il ruolo di migrazione deve
poterla installare: lo storico usa un vincolo di esclusione contro le sovrapposizioni.

L'installer crea il database con il ruolo applicativo come proprietario.
La base predispone Dashboard, Supervisor e la gestione Moduli. Produzione si
installa separatamente da Supervisor → Moduli o con il suo script dedicato.

## Accesso e opzioni

Il repository privato richiede una deploy key GitHub in lettura. Lo script usa
normalmente la chiave `~/.ssh/CMS_WebPortal` del deploy user; le opzioni
`--ssh-key` e `--deploy-user` permettono di cambiarle. Non inserire token negli URL.

La password supervisor è richiesta due volte oppure letta da un file privato:

```bash
chmod 600 /percorso/privato/password-supervisor
sudo bash /tmp/install_portale_ubuntu.sh \
  --server-name portale.example.it \
  --release TAG_O_BRANCH \
  --admin-password-file /percorso/privato/password-supervisor \
  --yes
```

La password database è generata e scritta nel `.env`. Il file password fornito
all'installatore non viene eliminato automaticamente.

- `--tls-email EMAIL`: configura HTTPS con Let's Encrypt; richiede DNS e porte adeguati.
- `--with-sqlserver --accept-ms-eula`: aggiunge driver PHP/ODBC SQL Server per il
  database di scambio; il database principale resta PostgreSQL.
- LDAP e SMTP si configurano separatamente.

Certificati e credenziali delle macchine appartengono all’ambiente di acquisizione
esterno e non vengono installati dal portale.

## Pubblicazione delle letture

Il portale consulta `MACHINES_STATUS_FILE`, predefinito a
`runtime/opcua/machine_status_normalized.json`. Un servizio esterno deve pubblicare
lo snapshot nel formato descritto nella documentazione Produzione, sostituendolo
atomicamente. `MACHINES_REFRESH_SECONDS` controlla soltanto il browser.
Il nuovo agent che alimenterà lo storico SQL è ancora da realizzare.

## Aggiornamento di un'installazione esistente

Preparare il backup di database, `.env`, storage e snapshot; distribuire il codice
con i normali strumenti dell'infrastruttura, quindi applicare migrazioni e cache:

```bash
php scripts/update_base.php
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan queue:restart
```

Non cambiare `APP_KEY`: viene utilizzata dai servizi applicativi di cifratura.
Le migrazioni storiche vanno distribuite insieme a quelle nuove.

## Verifiche

```bash
php artisan migrate:status
php artisan route:list --path=produzione
php artisan schedule:list
php scripts/test_menu_item_updates.php
php scripts/test_machine_state_history.php
php scripts/test_production_schedules.php
php scripts/test_production_statistics.php
php scripts/test_production_historical_simulation.php
```

Il test dello storico è riferito al dataset dimostrativo di questa installazione;
non eseguirlo su un archivio che non contiene tale dataset senza adattarlo.
I test scrivono soltanto dati temporanei in transazioni annullate.

L'intera sequenza delle migrazioni è stata verificata su un'istanza PostgreSQL
16 temporanea vuota, con creazione delle anagrafiche e dei 7 stati, senza storico
simulato automatico. L'installatore è controllato sintatticamente e nei suoi
blocchi generati. Non è
stato eseguito integralmente su una VM pulita durante questa revisione.


## Installazione separata dei moduli

Dopo l’installazione della base, per Produzione eseguire:

```bash
php modules/produzione/scripts/install.php
```

Per una nuova versione del modulo:

```bash
php modules/produzione/scripts/update.php
```

La base installa e aggiorna soltanto le sue migrazioni. Non avviare una nuova
installazione modulare con il vecchio comando generico migrate, che conserva le
migrazioni di compatibilità precedenti alla separazione.
Dettagli e ripristino: [Base e moduli](documenti/MODULI.md).
