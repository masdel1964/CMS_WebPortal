# Installazione su un nuovo server

Lo script `scripts/install_portale_ubuntu.sh` prepara **Ubuntu Server 24.04 LTS, amd64 o arm64, con systemd**. Deve essere copiato su un server nuovo ed eseguito con `sudo`. Non è un programma di aggiornamento: rifiuta directory e configurazioni del portale già esistenti.

## Esecuzione

Copiare lo script sul nuovo server, per esempio con `scp`, quindi eseguire:

```bash
sudo bash /tmp/install_portale_ubuntu.sh --server-name portale.example.it
```

Sostituire il nome di esempio con il DNS o IPv4 reale. Per una verifica preliminare senza modifiche:

```bash
bash /tmp/install_portale_ubuntu.sh --server-name portale.example.it --check
```

Tutte le opzioni sono disponibili con `--help`. La destinazione predefinita è `/var/www/portale`, il repository è `masdel1964/CMS_WebPortal` e la release è `v1.0.0`. `--release` permette di scegliere un altro tag o branch. Lo script non deve essere collocato nella directory applicativa di destinazione prima dell’avvio, perché tale directory deve essere assente.

## Accesso al repository privato

L’utente che invoca `sudo` diventa normalmente il proprietario del codice; con avvio diretto da root viene usato l’utente dedicato `portale`. È possibile scegliere `--deploy-user`.

Per SSH lo script usa `~/.ssh/CMS_WebPortal`, oppure la chiave indicata con `--ssh-key`. Se assente, genera una chiave dedicata, ne mostra soltanto la parte pubblica e attende che venga aggiunta in **GitHub → CMS_WebPortal → Settings → Deploy keys**. È sufficiente l’accesso in lettura. La chiave host GitHub viene verificata usando la chiave Ed25519 ufficiale; il comando SSH viene salvato nella configurazione Git locale per gli accessi successivi.

Il nuovo server richiede una propria chiave autorizzata: non riceve automaticamente le credenziali del server attuale. In modalità `--yes`, una chiave appena generata deve essere autorizzata prima di ripetere l’avvio; in questa fase il database e la directory applicativa non sono ancora stati creati.

## Cosa viene installato

- Apache, PHP 8.3 e le estensioni per Laravel, LDAP, PostgreSQL, MySQL e SQLite.
- PostgreSQL 16, un nuovo database e un ruolo dedicato, senza modificare ruoli o database omonimi già presenti.
- Composer e le dipendenze bloccate in `composer.lock`, senza pacchetti di sviluppo.
- Python e le dipendenze OPC UA in `runtime/opcua-python`, usando un ambiente temporaneo per l’installazione.
- Codice della release, `.env` di produzione, chiave Laravel, migrazioni e cache applicative.
- Un elenco macchine vuoto e uno snapshot iniziale valido. Non vengono importati dati o credenziali di produzione.
- Collegamento `public/storage`, permessi delle directory e virtual host limitato a `public`.
- Cron ogni minuto e worker systemd `portale-queue.service`, dipendente dal cluster PostgreSQL effettivo.

Node.js e Vite non vengono installati: la release utilizza CSS pubblici e JavaScript incorporato nelle viste. Il setup imposta il nome dell’organizzazione, rende disponibili le voci delle macchine e sostituisce la password iniziale del supervisor con quella scelta durante l’installazione.

## Password e modalità non interattiva

La password del database è casuale ed è memorizzata nel `.env` privato. La password supervisor viene richiesta due volte, non è mostrata e deve contenere almeno 12 caratteri. In alternativa usare un file con permessi `600`:

```bash
chmod 600 /percorso/privato/password-supervisor
sudo bash /tmp/install_portale_ubuntu.sh \
  --server-name portale.example.it \
  --deploy-user amministratore \
  --ssh-key /home/amministratore/.ssh/CMS_WebPortal \
  --admin-password-file /percorso/privato/password-supervisor \
  --yes
```

Preparare il contenuto del file in modo riservato. Lo script elimina i propri file temporanei con le credenziali; il file password fornito dall’amministratore resta a sua disposizione e va gestito separatamente.

## Opzioni aggiuntive

**HTTPS:** aggiungere `--tls-email amministratore@example.it`. Occorrono un dominio pubblico già diretto al server e le porte 80/443 raggiungibili. Lo script installa Certbot, richiede il certificato e configura il reindirizzamento HTTPS. L’opzione accetta i termini di Let's Encrypt. Senza questa opzione viene configurato HTTP.

**SQL Server come database di scambio:** aggiungere `--with-sqlserver --accept-ms-eula`. Vengono installati Microsoft ODBC 18 e le estensioni PHP `sqlsrv` e `pdo_sqlsrv`. Il database principale del portale resta PostgreSQL; non viene installato un server Microsoft SQL Server.

**Macchine Juaristi:** aggiungere `--juaristi-public-key /percorso/chiave-pubblica.pem` per importare la chiave reale del server OPC UA. È una chiave pubblica della macchina, distinta dalla deploy key GitHub. Non è possibile ricavarla dal codice del portale.

## Completamento e controlli

Accedere come `supervisor` con la password scelta. Configurare stabilimenti e macchine dall’interfaccia; impostare LDAP nel `.env` e SMTP nelle impostazioni del portale quando necessari. Il meteo richiede accesso alla rete esterna. Predisporre DNS, firewall, sincronizzazione oraria e backup secondo l’infrastruttura: lo script non modifica il firewall e non crea copie dei dati del vecchio server.

L’installer controlla estensioni PHP, dipendenze scanner, migrazioni, pianificazioni, servizi e risposta HTTP 200 di `/up`. Lo scanner viene verificato con `--help`, senza collegarsi alle macchine. I collegamenti reali a LDAP, SMTP, SQL Server e OPC UA richiedono una verifica dopo aver inserito i relativi parametri.

In caso di errore il processo si ferma e rimuove i file temporanei, conservando quanto eventualmente già creato. Non cancella automaticamente database o codice per tentare nuovamente l’installazione: controllare l’errore prima di ripartire.

L’installer è stato controllato sintatticamente e con verifiche isolate dei componenti generati; non è stato eseguito integralmente su una VM pulita durante la sua preparazione.

## Riferimenti tecnici

- [Requisiti di distribuzione Laravel 11](https://laravel.com/docs/11.x/deployment).
- [Chiavi host SSH ufficiali GitHub](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints).
- [Installazione Microsoft ODBC per Linux](https://learn.microsoft.com/en-us/sql/connect/odbc/linux-mac/installing-the-microsoft-odbc-driver-for-sql-server).
- [Installazione dei driver PHP Microsoft SQL Server](https://learn.microsoft.com/en-us/sql/connect/php/installation-tutorial-linux-mac).
