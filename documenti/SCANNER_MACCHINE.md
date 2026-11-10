# Nuova acquisizione macchine — area di sviluppo

Il progetto separato si trova in `/home/master/scan-machine`.
L’acquisizione attuale in `/home/master/machine-acquisition` e le pagine che
leggono i JSON rimangono operative e non sono modificate da questa predisposizione.

## Programmi predisposti

- `configure_machines.py`: ingresso per la futura gestione dei parametri.
- `scan_machines.py`: ingresso per la futura scansione schedulata.
- `scanner_common.py`: configurazione della connessione PostgreSQL condivisa.
- `.env.example`: elenco delle variabili di ambiente, senza credenziali reali.
- `requirements.txt`: dipendenza PostgreSQL psycopg.
- `create_database.sql`: creazione amministrativa del database vuoto.

I programmi sono strutture iniziali: non gestiscono ancora configurazioni,
non interrogano macchine e non scrivono stati. Nessuna nuova schedulazione è attiva.
Lo schema delle tabelle sarà definito successivamente.

## Database: operazione amministrativa ancora necessaria

Alla predisposizione il database `scanner` non esiste. L’account del portale
non ha CREATEDB e sudo richiede autenticazione amministrativa.
Un amministratore può crearlo con:

```bash
sudo -u postgres psql -d postgres -f /home/master/scan-machine/create_database.sql
```

Lo script crea un proprietario dedicato `scanner_owner` senza LOGIN e il database
`scanner`, senza tabelle; revoca l’accesso pubblico. È rieseguibile senza ricreare
ruolo e database già esistenti. Se il ruolo postgres non può attraversare la home,
fornire il contenuto dello script a psql tramite lo standard input.
L’utenza applicativa e i privilegi saranno predisposti dopo aver definito lo schema;
non riutilizzare le credenziali del portale.

## Ambiente Python

```bash
cd /home/master/scan-machine
python3 -m venv .venv
.venv/bin/python -m pip install -r requirements.txt
.venv/bin/python configure_machines.py --help
.venv/bin/python scan_machines.py --help
```

La dipendenza è dichiarata ma non ancora installata. Il file `.env.example`
è solo un modello: i programmi leggono le variabili dell’ambiente e non caricano
automaticamente file `.env`. Una volta disponibile l’utenza dedicata, il comando
`--check-db` verifica soltanto la connessione, senza scrivere dati.
Credenziali e ambiente virtuale sono esclusi da Git.

## Verifiche eseguite

Sintassi Python, guida CLI e avvio senza operazioni verificati.
La connessione al nuovo database resta da verificare dopo la sua creazione.
