# VP Hub — regole del progetto

Gestionale personale a utente singolo. Laravel 13 / PHP 8.4 / PostgreSQL. **Deve restare semplice**: prima di aggiungere una sezione, chiedersi se serve davvero.

- Lavorare soltanto in questo progetto; nessun accesso a GED, CRM, WA_NODE, RAG o loro database.
- Nessun deploy, modifica DNS o cancellazione di dati reali senza autorizzazione esplicita.
- Tutte le pagine stanno dietro `auth` + `owner`: entra solo il titolare (`super_admin`).
- Importi in centesimi. I conti stanno solo in `app/Services/Figures.php`, a principio di cassa. Gli incassi si annullano (`voided_at`), non si cancellano.
- Le tabelle della versione precedente (`tenants`, `summaries`, `interventions`, …) non si eliminano: `Client` usa `tenants`, `Payment` usa `invoice_payments`. Migrazioni solo additive.
- Il PDF di riepilogo può andare al cliente: mai tasse, netto o note private.
- Repository pubblico: nessun segreto, nome di cliente o importo reale in codice, test o documentazione.
- Blade e asset locali, niente nuove dipendenze senza un'esigenza concreta.
- Prima della consegna: `php artisan test`, Pint, build.
