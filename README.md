# VP Hub

Il gestionale personale di Valerio Persiani: clienti, fatture, incassi, tasse da mettere da parte, lavori svolti e obiettivi. Un solo utente. Laravel 13, Blade, PostgreSQL.

## Cosa fa

- **Panoramica**: incassato, quota tasse (30%, modificabile), quanto resta, prossime da incassare, tabella per cliente.
- **Clienti**: fatture divise in *Agenzia web* e *Manutenzione* (continuative) e *Sviluppo una tantum*; incassi e acconti; "Cosa ho fatto"; riepilogo PDF (da girare al cliente, senza tasse) e CSV (completo).
- **Fatture**: "Ripeti ogni mese" crea già tutte le prossime da incassare.
- **Statistiche**: mese per mese, per tipo, per cliente, proiezione e obiettivo di quest'anno e del prossimo.

## Come fa i conti

- Principio di cassa: un importo conta nell'anno in cui viene **incassato**.
- Tasse = percentuale dell'incassato. È un accantonamento prudenziale, non un calcolo fiscale.
- Continuativo mensile = media fatturata per cliente e tipo negli ultimi 12 mesi, contati dalla prima fattura. Escluso chi non fattura da oltre tre mesi.
- Proiezione anno prossimo = continuativo × 12 (o le fatture già inserite, se di più) + una tantum degli ultimi 12 mesi.
- I conti stanno tutti in `app/Services/Figures.php`. Importi in centesimi.

## Locale

```bash
composer install && npm ci
cp .env.example .env && php artisan key:generate   # poi impostare DB_*
php artisan migrate && npm run build
php artisan hub:create-admin
php artisan serve --port=8080
```

Test: `php artisan test`. Stile: `vendor/bin/pint --test`.

## Deploy (Coolify)

Push su `main`, poi Deploy. Servizi: `web` e `database`. Obbligatorie `APP_KEY` e `DB_PASSWORD`. Le migrazioni partono all'avvio di `web`, salvo `RUN_MIGRATIONS=false`. `/health` risponde `ok` quando lo schema è aggiornato. Non cancellare i volumi `hub-postgres` e `hub-storage`.

Backup: `BACKUP_DIR=/percorso/privato ./scripts/backup.sh`. Ripristino: `./scripts/restore.sh /percorso/backup --confirm-replace-hub`.

## Versione precedente

Il codice del portale completo (area clienti, ticket, contratti, approvazioni, timer, documenti) è nel branch `v1-portale-completo`, solo come archivio: non va unito a `main`. I suoi dati sono stati eliminati dalla migrazione `drop_old_portal`.
