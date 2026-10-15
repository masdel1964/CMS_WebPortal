# Scanner Python OPC UA — funzionamento sintetico

Lo script `scripts/opcua_scanner_service.py` legge i dati delle macchine e produce un file JSON uniforme, consultato dalla dashboard del portale. Non scrive direttamente nel database e non invia comandi di produzione alle macchine.

## Avvio dal portale

Lo scheduler Laravel controlla ogni minuto se è trascorso l’intervallo di scansione configurato. Quando necessario accoda `ScanMachines` nella coda `default`; il worker avvia Python con `--once`, eseguendo una sola scansione. La richiesta forzata ignora l’attesa del polling.

Il job imposta `PYTHONPATH`, evita job duplicati tramite una chiave univoca e limita il processo Python a 115 secondi. L’istante dell’ultima scansione viene registrato all’avvio del tentativo, anche se questo successivamente fallisce.

## File e parametri

I percorsi sono definiti in `config/machines.php` e possono essere sostituiti tramite le variabili `MACHINES_*` del file `.env`.

| Elemento | Percorso predefinito |
|---|---|
| Configurazione macchine | `runtime/opcua/machines_config.json` |
| Risultati della scansione | `runtime/opcua/machine_status_normalized.json` |
| Chiave pubblica Juaristi | `runtime/opcua/certs/juaristi_server_pubkey.pem` |
| Dipendenze Python locali | `runtime/opcua-python` |

Il JSON di configurazione contiene una lista, direttamente oppure nella proprietà `machines`. Ogni macchina deve avere `name`, `ip` e `port`; può indicare anche `plant`, `department`, `username` e `password`. Lo script costruisce l’endpoint `opc.tcp://IP:PORTA`.

## Sequenza della scansione

1. **Caricamento:** legge e valida la configurazione; un errore strutturale interrompe l’avvio. In modalità continua la configurazione viene caricata una sola volta, quindi una modifica richiede il riavvio dello script.
2. **Scelta del profilo:** il nome della macchina, senza distinzione tra maiuscole e minuscole, determina nodi OPC UA e client da usare.
3. **Connessione e lettura:** interroga le macchine in parallelo; all’interno di ciascuna macchina legge i nodi in sequenza.
4. **Normalizzazione:** converte i valori nel formato della dashboard e calcola stato, produzione e allarmi.
5. **Pubblicazione:** scrive uno snapshot completo su un file `.tmp`, quindi sostituisce atomicamente il JSON finale, evitando letture di file parziali.

## Profili supportati

| Nome contenente | Profilo e comportamento |
|---|---|
| `juaristi` | Client `opcua` con gestione dedicata della cifratura della password, chiave pubblica e nonce del server. |
| `piegatubi` e `blm` | Profilo piegatubi BLM, con contatori pezzi, ciclo, allarmi e dati di utilizzo. |
| `blm` oppure `laser` | Profilo BLM generico. |
| `saldatura` oppure `sa1305` | Profilo della cella di saldatura. |
| Nessuna corrispondenza | Client asincrono con elenco nodi vuoto: non viene effettuata una scoperta automatica dei nodi. |

La selezione segue l’ordine della tabella. Le associazioni tra segnali e identificativi dei nodi sono definite nel dizionario `PROFILES` dello script. I nodi non previsti dal profilo producono valori nulli.

## Risultati e interpretazione

Lo snapshot contiene `generated_at`, `interval_seconds`, `source_config` e l’elenco `machines`. Le date prodotte dallo scanner sono espresse in UTC.

Per ciascuna macchina vengono restituiti:

| Blocco | Contenuto |
|---|---|
| `machine` | Nome, sede, reparto, stato sintetico e programma. |
| `production` | Pezzi prodotti, obiettivo e durata del ciclo. |
| `alarm` e `process` | Indicazione di allarme e valore del processo. |
| `connection` | Endpoint, stato online/offline e istante di interrogazione. |
| `raw` | Valori letti dai nodi del profilo. |
| `errors` | Errori dei singoli nodi o della connessione. |

Lo stato sintetico segue queste priorità: segnale `ready` falso → **Spenta**; segnale `running` attivo, ciclo corrente valorizzato oppure stato macchina 3/4 → **Lavorazione**; segnale `ready` vero o stato macchina disponibile → **Accesa**; altrimenti **Spenta**. La presenza del ciclo è un criterio del codice, non una misura autonoma della lavorazione.

## Errori e frequenze

I client usano un timeout di 4 secondi; per le letture asincrone viene applicato anche un limite di 4 secondi a ogni nodo. Il fallimento di un nodo produce un valore nullo e un errore dedicato, senza interrompere le altre letture. Un errore di connessione mantiene la macchina `offline` e viene registrato in `errors.connection`.

Una macchina può risultare `online` anche con errori su singoli nodi; lo stato di connessione va quindi valutato insieme a `errors`. Analogamente, **Spenta** non dimostra da solo che una macchina sia fisicamente spenta.

Con `--once` lo script termina dopo lo snapshot. Senza questa opzione ripete le scansioni: `--interval` indica il periodo in secondi, con valore predefinito 30 e minimo 5. Il tempo impiegato dalla scansione viene sottratto dall’attesa; le scansioni non si sovrappongono nello stesso processo. I segnali `SIGINT` e `SIGTERM` richiedono l’arresto del ciclo.

Nel funzionamento ordinario del portale, la frequenza effettiva dipende invece dal polling Laravel in **minuti**: il valore `interval_seconds` scritto nel JSON non rappresenta tale pianificazione quando lo script è avviato con `--once`. L’aggiornamento del browser, predefinito a 10 secondi, rilegge lo stato disponibile senza avviare necessariamente una nuova scansione.

Dipendenze richieste: `asyncua`, `opcua` e `cryptography`, elencate in `scripts/opcua-requirements.txt`. Questo documento non riporta credenziali delle macchine.
