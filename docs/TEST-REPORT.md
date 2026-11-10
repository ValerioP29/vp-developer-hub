# Report di collaudo — 20 ottobre 2026

> Report storico del collaudo precedente. Per la modifica autenticazione e la correzione pagina bianca del 2 novembre 2026, consultare [IMPLEMENTATION-REPORT.md](../IMPLEMENTATION-REPORT.md). I riferimenti alle vecchie verifiche a due fattori descrivono esclusivamente la release precedente.

Applicazione eseguita realmente nell’ambiente locale con PHP 8.4.25, Laravel 13.37.0, PostgreSQL 16.15 e Node 24.18.0. Dati esclusivamente fittizi. Nessun test eseguito contro servizi o database dei clienti.

## Esiti

| Verifica eseguita | Esito | Evidenza |
|---|---|---|
| PHPUnit, SQLite in memoria | **80 test, 266 asserzioni, tutti superati** | [sqlite.json](test-results/sqlite.json) |
| Stessa suite, PostgreSQL dedicato | **80 test, 266 asserzioni, tutti superati** | [postgresql.json](test-results/postgresql.json) |
| Processi PHP indipendenti su PostgreSQL | **3 scenari concorrenti superati** | [concurrency.txt](test-results/concurrency.txt) |
| Browser Chromium / Playwright | **6 test superati**, desktop e mobile | [browser.txt](test-results/browser.txt) |
| Accessibilità automatizzata axe | Nessuna violazione serious/critical nelle pagine login e dashboard chiara/scura verificate | Inclusa nella suite browser |
| CSRF reale via HTTP | Richiesta senza token respinta con **419** | Suite browser |
| Build Vite/Tailwind, font locali | **Riuscita** | [frontend-build.txt](test-results/frontend-build.txt) |
| Laravel Pint | **Superato** | [style.txt](test-results/style.txt) |
| Validazione Composer e requisiti PHP | **Superati** | [composer-validation.txt](test-results/composer-validation.txt), [php-platform.txt](test-results/php-platform.txt) |
| Audit dipendenze Composer | **0 advisory**, 0 dipendenze abbandonate segnalate | [composer-audit.json](test-results/composer-audit.json) |
| Audit dipendenze npm | **0 vulnerabilità segnalate** | [npm-audit.json](test-results/npm-audit.json) |
| Dump PostgreSQL e ripristino isolato | **Riuscito**, conteggi corrispondenti su 10 tabelle principali | [restore.json](test-results/restore.json) |
| Archivio file privati e ripristino separato | **Riuscito**, SHA-256 corrispondente per tutti i file della prova | [restore.json](test-results/restore.json) |
| Cache configurazione, route e viste | **Compilate**, suite browser eseguita anche con cache attiva | Comandi Artisan eseguiti localmente |
| Health finale | **HTTP 200**, `{"status":"ok"}` | Richiesta HTTP locale dopo le migrazioni finali |
| Compose e script operativi | YAML analizzato; dipendenze servizi controllate; sintassi Bash/sh valida | Verifica statica locale |

Gli audit delle dipendenze sono una rilevazione alla data della prova, non una garanzia futura. I test automatici di accessibilità non sostituiscono una revisione manuale completa con tecnologie assistive.

## Copertura funzionale

- Login/password errata/logout, registrazione pubblica assente, recupero password, password forte, MFA obbligatoria admin, challenge MFA, codice di recupero monouso, rate limiting, cliente sospeso.
- Scope fail-closed per guest, IDOR su interventi, ticket, documenti, report e slug; permessi per ruoli e revoche granulari; impossibilità di creare amministratori globali dal team cliente.
- Associazioni cross-tenant respinte dal controller e dalle chiavi esterne composte; impossibilità di trasferire una risorsa a un altro tenant.
- Rendering schermate amministratore/moduli, CRUD cliente/progetto/applicativo, archiviazione con conservazione storico, filtri, dettagli contrattuali e escaping XSS.
- Pacchetto a ore, canone fisso, consuntivo, attivazione approvata, importi in centesimi, date di validità, duplicati mensili, storicizzazione prezzi, scadenza e riporto. Anche i secondi residui dei timer vengono conservati senza perdita nel riporto.
- Extra senza autorizzazione, approvazioni pendenti/rifiutate, limiti monetari e temporali, decisione cliente amministratore e impossibilità di decidere due volte o su altro tenant.
- Non fatturabile e fuori pacchetto, nuovi sviluppi separati, confini del mese in Europe/Rome, passaggio all’ora legale e rifiuto degli orari inesistenti.
- Sovrapposizioni, registrazioni adiacenti, tempi futuri, pausa/ripresa e retry, un solo timer, correzione con audit e revisione, blocco dei mesi consolidati.
- Fatturato distinto da Pagato, data pagamento obbligatoria, voci manuali separate e nessuna aliquota automatica.
- Ticket senza consumo ore, commenti pubblici/interni, conferma/riapertura, allegati, file eseguibili respinti, download privati, nuove versioni.
- PDF realmente generato (`%PDF-`), CSV con neutralizzazione formule, note interne escluse; notifiche configurabili e implementate come notifiche in coda.
- Export ZIP dati/documenti senza segreti di autenticazione, permessi del file; cancellazione controllata con archivio e frase esatta, conservazione degli altri tenant.
- Riepiloghi aggregati di 22 tenant ottenuti con massimo 7 query, senza una query aggiuntiva per ogni cliente.

## Concorrenza

Lo script non simula il lock in memoria: avvia due processi PHP separati e connessioni PostgreSQL indipendenti per ciascun caso. Verifica:

1. Due avvii simultanei del timer → uno accettato, uno respinto; una sola riga timer.
2. Due registrazioni simultanee dello stesso intervallo → una accettata, una respinta.
3. Due correzioni della stessa revisione → una accettata, una respinta; revisione incrementata una sola volta e durata attesa.

## Browser e ispezione visuale

Schermate realmente acquisite e ispezionate:

- [Dashboard amministratore desktop](screenshots/admin-desktop.png)
- [Dashboard cliente desktop](screenshots/client-desktop.png)
- [Dashboard cliente mobile](screenshots/client-mobile.png)
- [Area cliente mobile scura](screenshots/client-mobile-dark.png)

Viewport desktop 1440×1050, mobile 390×844; verificata assenza di overflow orizzontale nel dashboard mobile. Testati navigazione mobile, tema, PDF scaricato dal browser, creazione richiesta/commento/allegato e CRUD progetto amministratore dopo MFA reale. La configurazione MFA del solo account demo è stata revocata dopo il collaudo per consentire la configurazione personale al primo accesso di consegna.

## Problemi individuati e corretti durante il collaudo

Valori predefiniti dei modelli appena creati; confronto date su SQLite; fuso orario implicito PostgreSQL; validità del contratto al primo giorno del mese; calcolo durante cambio ora; precisione dei secondi riportati; compilazione di direttive Blade adiacenti; filtro ricerca portabile; contrasto testi; bootstrap dello script di concorrenza. I test di regressione pertinenti sono inclusi.

## Non eseguito / da completare in staging

- Build e avvio Docker/Compose: Docker non è disponibile nell’ambiente. Il job CI container è incluso ma non è stato eseguito su GitHub.
- Deployment Coolify, certificato HTTPS reale, DNS/Cloudflare e proxy di produzione: nessuna modifica effettuata.
- Invio email verso un server SMTP reale: non sono state fornite credenziali. Flussi applicativi verificati con notifiche simulate/configurazione locale; recapito e configurazione del provider richiedono prova staging.
- Script container di backup/ripristino end-to-end: verificata la sintassi. Sono state eseguite separatamente una prova reale PostgreSQL e una prova archivio file, non un ripristino dello stack Docker completo.
- Load test di produzione, pentest indipendente, audit legale/GDPR e verifica completa con screen reader.

Questi punti sono passaggi di rilascio espliciti. La consegna è collaudabile localmente; non è una dichiarazione di produzione già validata o pubblicata.

## Contratti settimanali — verifica locale 10 novembre 2026

- Suite completa: **117 test, 565 asserzioni, tutti superati** su SQLite in memoria e PostgreSQL 16.15.
- Suite specifica `WeeklyContractTest`: **13 test, 86 asserzioni**, tutti superati. Calendario reale (incluso anno bisestile), canone fisso, modifiche per attivazioni future, protezione dello storico già approvato, migrazione up/down/up con dati preesistenti, consumo ore, prezzi e massimali dei pacchetti, più approvazioni senza duplicazioni, isolamento tenant e permessi, viste, PDF e CSV.
- PostgreSQL avviato appositamente in `/tmp`, su socket privato, senza listener TCP; database dedicato `vp_weekly_contracts_test`. Nessun database preesistente o di produzione usato. Server temporaneo arrestato al termine.
- `scripts/concurrency.php` superato su quel database: timer unico, inserimenti manuali sovrapposti e correzioni concorrenti con connessioni indipendenti. Questi sono i controlli di concorrenza esistenti sul tempo; non costituiscono nuovi scenari concorrenti specifici delle approvazioni economiche.
- `vendor/bin/pint --test`, `npm run build` e `git diff --check`: superati.
- Non eseguita una prova browser interattiva delle nuove schermate; la suite copre richieste HTTP, rendering Blade e download. Non verificati dati commerciali o attivazioni reali MarketTribe; nessuna rettifica storica eseguita.
- La migrazione `2026_11_10_000300_weekly_contracts.php` aggiunge soltanto colonne nullable. Il rollback rimuove le nuove condizioni: prima di un rollback reale occorre conservarne una copia. Nessun seed commerciale.

## Registro fatture e incassi parziali — verifica locale 10 novembre 2026

- Suite completa: **135 test, 794 asserzioni**, tutti superati su SQLite in memoria e PostgreSQL 16 dedicato (`vp_invoices_test`).
- Suite specifica `InvoiceTest`: **18 test, 229 asserzioni**, superati. Copertura: fattura autonoma, incassi multipli, esempio 4.800/1.300/3.500, saldo e paid_on, importi negativi/zero/eccedenti, date future, acconti anteriori all’emissione, duplicati e retry idempotenti, correzioni e annullamenti con motivo/revisione/audit, filtri e scadenze, collegamento univoco al consuntivo, vincoli tenant composti, autorizzazioni, migrazione senza importazioni automatiche, conferma del saldo storico, export e protezione cancellazione cliente.
- Snapshot economico e totale consolidato verificati invariati dopo fattura, acconti e saldo. I riferimenti legacy restano utilizzabili fino al collegamento esplicito, e il vecchio endpoint non può sovrascrivere fatture del registro.
- Nuovo `scripts/invoice-concurrency.php`, eseguito con connessioni PostgreSQL indipendenti: superamento residuo concorrente respinto; doppio invio identico produce una sola registrazione; correzioni concorrenti accettano una sola revisione. Tutti e tre gli scenari superati.
- PostgreSQL creato appositamente sotto `/tmp`, con solo socket locale e nessun listener TCP; server arrestato automaticamente dopo i controlli. Nessun database preesistente o di produzione consultato o modificato. La prima directory temporanea non era più disponibile dopo il cambio di esecuzione: il collaudo finale ha usato un nuovo cluster isolato creato e arrestato nella stessa esecuzione.
- `vendor/bin/pint --test`, `npm run build` e `git diff --check`: superati.
- Verificate richieste HTTP, rendering Blade, permessi e dati; nessuna prova browser interattiva. Non verificata la ragione sociale di una fattura reale: l’esempio usa esclusivamente fixture fittizie e non crea associazioni commerciali reali.
- Migrazione richiesta: `2026_11_10_000400_invoices_and_payments.php`, due tabelle nuove e nessun backfill. Il rollback elimina il registro e i suoi incassi: conservare un export prima di un eventuale rollback reale. Nessuna migrazione eseguita in produzione.

Ripetizione del controllo concorrente, esclusivamente su PostgreSQL isolato con suffisso `_test` e migrazioni già applicate:

```bash
APP_ENV=testing DB_CONNECTION=pgsql DB_DATABASE=vp_invoices_test php scripts/invoice-concurrency.php
```

Il comando crea soltanto fixture di collaudo nel database indicato; impostare host/utente/password del database di test dedicato. Non usare un database condiviso o reale.

## Guida operativa — verifica locale 10 novembre 2026

Creati GUIDA-OPERATIVA e relativo report VERIFICA-GUIDA-OPERATIVA. Rieseguiti **135 test / 794 asserzioni**, tutti superati su SQLite in memoria; Pint, build e controllo whitespace superati. Verificati indice, 16 sezioni, sei tutorial e collegamenti locali.

Collaudo mirato Chromium su server locale con database SQLite e account esclusivamente fittizi: 16 destinazioni del menu amministratore accessibili, tre filtri clienti Attivo/Sospeso/Archiviato corretti e Azzera funzionante, cinque moduli di creazione raggiungibili, menu amministrativi nascosti al cliente e repository/note tecniche applicativo non visibili al cliente. Nessun errore JavaScript `pageerror` nei passaggi verificati. Server di prova arrestato. Credenziali, fixture e strumenti browser conservati solo nell’area privata ignorata da Git.

Non eseguita la vecchia suite browser completa: il test CRUD progetti usa ancora lo stato obsoleto `active`. Nessuna nuova prova PostgreSQL in questa sessione. La relazione reale JungleTeam/MarketTribe e l’intestazione della fattura dell’esempio non sono verificate su documenti o database reali. Dettagli e limiti in [VERIFICA-GUIDA-OPERATIVA.md](VERIFICA-GUIDA-OPERATIVA.md).

## Audit cumulativo finale — 10 novembre 2026

Verifica del codice locale `main`, HEAD `fc3a65ae04bcb6d3ba41461cf728468f3b0c1fda`; nessun allineamento remoto verificato e nessun rilascio autorizzato.

- **SQLite:** 139 test scoperti, **138 superati, 1 saltato**, 824 asserzioni. Il controllo di aggiornamento delle quattro migrazioni su dati preesistenti è riservato a PostgreSQL: SQLite ricostruisce le tabelle referenziate durante ALTER e rifiuta la ricostruzione con foreign key popolate. La suite rapida non dimostra l’aggiornamento di un database SQLite popolato.
- **PostgreSQL 16:** **139/139 superati, 938 asserzioni**, su database nuovo `vp_final_audit_test` in cluster temporaneo senza listener TCP. Inclusa migrazione down/up delle quattro nuove migrazioni con righe pregresse: verificati dati anagrafici, conversione solo `active` → `in_progress`, relazioni, attivazioni approvate, totali/snapshot e riferimenti fattura legacy conservati. Nessun import automatico di fatture/incassi. Server arrestato al termine.
- **Concorrenza PostgreSQL:** script tempo superato (timer, sovrapposizioni manuali, correzioni con revisione); script incassi superato (eccedenza concorrente, richiesta idempotente, correzioni concorrenti), con processi e connessioni indipendenti.
- **Playwright:** **10/10 superati** su localhost:8092 e database SQLite demo nuovo; desktop/mobile, tema, ticket/allegati, CRUD progetto, filtri clienti tramite form e Azzera, accessibilità limitata a login/dashboard, CSRF HTTP reale, asset compilati/CSP login, username/logout e accesso senza JavaScript. Il precedente test progetto è aggiornato a Pianificato; un selettore del nuovo test filtri è stato corretto prima della riesecuzione completa verde. Server arrestato; credenziali/report/tracce esclusi dal diff.
- **Pint, build Vite e whitespace:** superati. I test autenticazione/proxy verificano riconoscimento HTTPS da proxy fidato, cookie Secure/HttpOnly/SameSite, HSTS e rifiuto di header proxy falsificati; non sostituiscono il collaudo del reverse proxy Coolify effettivo.
- **npm audit:** completato, zero vulnerabilità riportate.
- **composer audit:** completato, esito **non superato**: 10 advisory su 5 pacchetti Symfony presenti nelle dipendenze di produzione. `composer.lock` e `package-lock.json` sono invariati rispetto a HEAD. Non applicati aggiornamenti indiscriminati e non ignorati advisory. Dettagli, riferimenti e vincolo prima del rilascio nel `codex-review-summary.md` della root.

Regressioni riscontrate e corrette: URL applicativo inviato come array causava 500 anziché validazione 422; precedenza globale degli stati progetto alterava etichette di altre risorse; test browser progetto usava ancora `active`. Aggiunta inoltre la traccia esplicita di eliminazione del cliente vuoto, conservata nell’audit dopo distacco del tenant. Nuovi test coprono questi casi e la compatibilità delle migrazioni.

Non eseguiti build container Docker/Coolify, invio SMTP reale, verifica DNS/TLS pubblica, restore dello stack reale o verifica delle anagrafiche/documenti commerciali. Docker non è disponibile nell’ambiente; questi controlli restano di staging con autorizzazione separata. Nessun dato reale consultato o modificato.

Verificato inoltre in un caso dedicato novembre 2026: 68 ore previste, quattro ore incluse registrate, 64 residue; due ore fuori accordo restano a zero senza autorizzazione, poi valgono 26 € con pacchetto 10 h / 130 € approvato, lasciando il canone a 700 € e le residue a 64 ore. Fixture esclusivamente fittizie. Dopo l’aggiunta del caso, entrambe le suite complete sono state rieseguite con i conteggi sopra riportati.

## Correzioni Symfony, prezzi extra ed Entrate e accantonamenti — 10 novembre 2026

Questa verifica sostituisce l’esito Composer rosso dell’audit precedente. Aggiornate esclusivamente cinque dipendenze di produzione: `symfony/http-foundation`, `http-kernel`, `routing`, `serializer` da 8.1.9 a **8.1.11**, `symfony/mime` da 8.1.7 a **8.1.10**. Soglie corrette verificate nei metadati advisory e negli avvisi ufficiali Symfony; in particolare MIME 8.1.10 contiene la correzione, mentre alcune vecchie versioni originariamente indicate dall’avviso non la contenevano. Nessun advisory ignorato; `composer.json`, Laravel 13.37.0 e package-lock npm invariati.

- **SQLite:** 150 scoperti, **149 superati / 1 saltato, 985 asserzioni**. Solo il test di ALTER con dati preesistenti resta specifico PostgreSQL.
- **PostgreSQL 16:** **150/150 superati, 1100 asserzioni**, database nuovo `vp_release_income_test`, cluster temporaneo sotto `/tmp`, socket locale e TCP disabilitato. Compatibilità verificata per tutte le **cinque** migrazioni cumulative. Server arrestato.
- **Concorrenza PostgreSQL:** entrambi gli script superati, tre scenari sul tempo e tre sugli incassi, con processi/connessioni indipendenti.
- **Playwright Chromium:** **12/12 superati** su localhost:8095, database SQLite demo isolato, account fittizi, email disabilitate. Aggiunti flussi di inserimento/modifica/rilettura prezzi extra in euro e fattura/acconto → Entrate → CSV filtrato → percentuale configurata; verificato mobile senza overflow del documento. Le nuove destinazioni restituiscono 403 al cliente. Selettori iniziali troppo generici/rigidi corretti prima della riesecuzione completa verde. Server arrestato; credenziali, screenshot e tracce privati, esclusi dal diff.
- **Pint, build Vite, composer validate --strict, composer check-platform-reqs:** superati con PHP **8.4.25**. `git diff --check` superato. Guida: 18 sezioni, sei tutorial, ancore indice e file collegati controllati.
- **Composer Audit sul lock:** exit 0, **zero advisory**, zero abbandonati, nessun filtro. Risolti i 10 advisory precedenti; dettagli e fonti nel report cumulativo della root. npm Audit: exit 0, **zero vulnerabilità**.

I primi tentativi di rete e apertura server entro sandbox non erano verifiche completate: ripetuti con i permessi necessari su target locali dedicati. Il primo giro PostgreSQL ha individuato l’aspettativa di quattro migrazioni nel test cumulativo: aggiornato a cinque, aggiunto controllo della percentuale iniziale, quindi rieseguita la suite completa verde.

Nuovi test economici: 4.800 € fattura / 1.300 € incasso → 390 € accantonamento, 910 € disponibile stimato, 3.500 € residuo; più clienti, acconti precedenti all’emissione, saldo, confini mese/anno inclusivi, mesi vuoti, correzioni e annullamenti, percentuali 0/100/27,55%, arrotondamento al centesimo, CSV con neutralizzazione formule, accesso riservato, legacy non riconciliati e nessuna modifica agli snapshot. I prezzi extra sono inviati in euro e convertiti esattamente in centesimi; il JSON esistente rimane compatibile. La logica proporzionale al consumo resta invariata.

Nuova migrazione `2026_11_10_000500_income_settings.php`: crea soltanto la riga globale di configurazione al 30%, senza backfill economici. Nessun aggiornamento dell’attivazione MarketTribe di novembre, nessun dato reale consultato/modificato, nessun commit, push o deploy. Stima prudenziale con percentuale corrente anche sui periodi passati, senza dichiarazioni di netto fiscale; fatturato e crediti per emissione, incassi per data movimento, come descritto nella guida.

Restano la **conferma commerciale separata dei pacchetti valorizzati a consumo** e i controlli di staging Docker/Coolify, SMTP, TLS/DNS, backup/restore reali e volume/lock su dati rappresentativi. Nessuna di queste verifiche reali è stata eseguita; i test locali e gli audit verdi non costituiscono autorizzazione al deploy.
