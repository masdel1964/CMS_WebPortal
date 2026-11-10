# Portale aziendale Laravel

Documentazione del codice attuale:

- [Descrizione generale e manutenzione](DESCRIZIONE_PORTALE.md)
- [Base, moduli e ritorno al checkpoint](MODULI.md)
- [Modulo Produzione: portale, base dati e integrazioni](PRODUZIONE.md)
- [Installazione e aggiornamento](INSTALLAZIONE_PORTALE.md)
- [Acquisizione macchine esterna](ACQUISIZIONE_MACCHINE.md)
- [Script SQL di creazione delle tabelle PRD](../modules/produzione/database/schema.sql)

Il portale gestisce le anagrafiche e visualizza le informazioni delle macchine.
L'acquisizione appartiene a programmi esterni. Le dashboard usano lo snapshot
JSON aggiornato ogni 30 secondi dal servizio esterno; lo storico SQL contiene un
dataset esplicitamente simulato.

- [Struttura del pacchetto Produzione](MODULO_PRODUZIONE.md)

- [Nuova acquisizione: area di sviluppo scanner](SCANNER_MACCHINE.md)
