# Acquisizione macchine esterna al portale

Ripristinata il 30 ottobre 2026 come servizio systemd dell’utente `master`.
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
`Linger=yes` dell’utente consente l’avvio anche senza login. La cartella storica `obsolete` è stata eliminata; il servizio usa esclusivamente
la directory operativa esterna.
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
storico. Nessuna alimentazione di `PRD_work_unit_state` è attiva: i suoi 1000 record
restano simulati. Il refresh del browser resta distinto dalla scansione.

Per migrare l’acquisizione su un altro server occorre trasferire l’ambiente Python
e la configurazione e predisporre la pubblicazione dello snapshot verso il portale.
