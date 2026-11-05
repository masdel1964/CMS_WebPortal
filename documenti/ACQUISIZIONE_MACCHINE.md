# Acquisizione macchine esterna al portale

Stato verificato al 5 novembre 2026: servizio systemd dell’utente `master`.
Non usa lo scheduler Laravel né le code del portale. Non scrive nel database.

| Elemento | Percorso |
|---|---|
| Directory operativa | `/home/master/machine-acquisition/` |
| Script | `/home/master/machine-acquisition/opcua_scanner_service.py` |
| Configurazione privata | `/home/master/machine-acquisition/machines_config.json` |
| Librerie | `/home/master/machine-acquisition/python-libs/` |
| Chiave pubblica | `/home/master/machine-acquisition/certs/juaristi_server_pubkey.pem` |
| Unità systemd utente | `/home/master/.config/systemd/user/machine-acquisition.service` |
| Output letto dalle dashboard | `/var/www/portale/runtime/opcua/machine_status_normalized.json` |

Periodo nominale 30 secondi, senza scansioni sovrapposte. Se una scansione supera
il periodo, la successiva inizia dopo la sua conclusione. Scrittura atomica del JSON.
Riavvio automatico del processo dopo errore (10 secondi, massimo 10 avvii in 5 minuti).
`Linger=yes` dell’utente consente l’avvio anche senza login. Il servizio usa
esclusivamente la directory operativa esterna.
La directory operativa ha permessi 0700, il JSON di configurazione 0600.

Comandi da eseguire come `master`:

```sh
systemctl --user status machine-acquisition.service
systemctl --user restart machine-acquisition.service
journalctl --user -u machine-acquisition.service -n 50 --no-pager
systemctl --user disable --now machine-acquisition.service
```

Dopo modifiche ai parametri di connessione riavviare il servizio. Dopo modifiche
all’unità eseguire `systemctl --user daemon-reload` e riavviare il servizio.

Le macchine irraggiungibili vengono riportate offline nel JSON; online non implica
che ogni nodo sia leggibile. Restano i criteri di normalizzazione dello scanner
storico. Il servizio non alimenta `PRD_work_unit_state`: i suoi 51.060 intervalli
sono stati generati separatamente, dal 01/01/2025 al 05/11/2026 alle 10:13. Il refresh del browser resta distinto dalla scansione.

Per migrare l’acquisizione su un altro server occorre trasferire l’ambiente Python
e la configurazione e predisporre la pubblicazione dello snapshot verso il portale.


La scansione deve restare attiva fino a esplicita richiesta di dismissione. La
pulizia del portale non deve rimuovere questa directory, l’unità systemd o il JSON
di output, né sostituire il servizio con lo scheduler Laravel.
