# Modulo Produzione 1.0.0

Pacchetto tematico per anagrafiche industriali, stati, calendari e statistiche.
Richiede base portale >= 1.0.0 e PostgreSQL con `btree_gist`.

- `manifest.json`: versione, dipendenze, tabelle e menu.
- `src/`: controller e calcoli, namespace `PortalModules\Produzione`.
- `database/migrations`: aggiornamenti esclusivi del modulo, con registro separato.
- `database/schema.sql`: schema iniziale delle sei tabelle PRD, senza dati storici.
- `database/seeders`: catalogo stati e generazione esplicita dello storico simulato.
- `resources/views`, `public`, `routes`: pagine, risorse e rotte del modulo.

```bash
php modules/produzione/scripts/install.php
php modules/produzione/scripts/update.php
php artisan modules:manage check produzione
```

Gli script vanno eseguiti dalla radice del portale. L’installazione crea catalogo
stati e calendario standard, non anagrafiche o dati simulati. Gli aggiornamenti
richiedono una versione successiva nel manifesto e conservano i dati.

La scansione esterna e le pagine dello stato dinamico non sono gestite dal modulo.
Documentazione: [Produzione](../../documenti/PRODUZIONE.md) e
[Base e moduli](../../documenti/MODULI.md).
