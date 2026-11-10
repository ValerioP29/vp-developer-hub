# Architettura VP Developer Hub

Monolite Laravel 13 / PHP 8.4, PostgreSQL 16+, Blade e Tailwind. Pannello amministratore e portale cliente condividono componenti e servizi applicativi. Nessuna dipendenza dai software dei clienti.

## Confini di sicurezza

`tenant_id` identifica l'azienda. Scope Eloquent fail-closed, autorizzazioni server per capacità e vincoli relazionali composti impediscono associazioni fra aziende. L'amministratore globale opera su tutti i tenant; amministratori e utenti cliente soltanto sul proprio. File su disco privato, scaricati tramite controller autorizzato. Nessuna registrazione pubblica. Fortify gestisce login con email o username e password e recupero password. Lo username è un identificativo globale univoco, distinto da nome visualizzato ed email; l’indice `LOWER(username)` impedisce duplicati indipendentemente dalle maiuscole. Gli account esistenti ricevono `user-<id>` con una migrazione additiva.

## Contabilità e tempo

Denaro in centesimi interi, tempo in secondi. Ogni attivazione mensile conserva una copia delle condizioni economiche e diventa immutabile dopo l'approvazione. Nessuna attivazione automatica dei pacchetti demo. Gli extra richiedono un'approvazione esplicita con limite di tempo e importo. Il riepilogo distingue importi autorizzati e tempo in attesa di autorizzazione. Il consolidamento mensile blocca correzioni retroattive; emissione e pagamento sono stati distinti.

Un solo timer per operatore. Le operazioni acquisiscono un lock sulla riga dell'operatore, serializzando anche inserimenti manuali e correzioni. Le registrazioni usano intervalli semiaperti [inizio, fine); sovrapposizioni sono rifiutate. Le pause materializzano segmenti, il riavvio apre un segmento nuovo. I totali tagliano i segmenti ai confini del mese in Europe/Rome. Attività non fatturabili rimangono visibili senza consumare il monte ore.

## Moduli

Aziende e referenti; progetti, applicativi e servizi; contratti e catalogo pacchetti; attivazioni mensili; interventi e registrazioni; ticket, commenti e approvazioni; documenti versionati; consuntivi e audit. Notifiche email in coda configurabili. Scheduler per riepiloghi e pulizia controllata dei dati effimeri.

## Deployment

Container separati web, worker e scheduler, PostgreSQL persistente, volume privato condiviso per file. HTTPS terminato da Coolify, database non esposto. Migrazioni eseguite come attività di rilascio. Nessuna pubblicazione o modifica DNS automatica. Backup di database, file e chiave applicativa con ripristino documentato e verifica periodica.

## Schema relazionale

```mermaid
erDiagram
    TENANTS ||--o{ USERS : referenti
    TENANTS ||--o{ PROJECTS : progetti
    PROJECTS ||--o{ APPLICATIONS : applicativi
    APPLICATIONS ||--o{ SERVICES : servizi
    TENANTS ||--o{ CONTRACTS : accordi
    CONTRACTS ||--o{ ACTIVATIONS : condizioni_mensili
    PACKAGES ||--o{ ACTIVATIONS : riferimento_facoltativo
    TENANTS ||--o{ TICKETS : richieste
    TICKETS ||--o{ TICKET_COMMENTS : conversazione
    TICKETS ||--o{ INTERVENTIONS : lavoro
    INTERVENTIONS ||--o{ TIME_ENTRIES : segmenti
    USERS ||--o| TIMERS : timer_corrente
    INTERVENTIONS ||--o{ TIMERS : attivita
    TENANTS ||--o{ APPROVALS : limiti_extra
    TENANTS ||--o{ DOCUMENTS : versioni_private
    TENANTS ||--o{ ADJUSTMENTS : voci_manuali
    TENANTS ||--o{ SUMMARIES : consuntivi
    TENANTS ||--o{ AUDIT_LOGS : tracciabilita
```

`User::allowed()` centralizza le capacità dei tre ruoli; `HubAccess` verifica account/azienda attivi a ogni richiesta del workspace. `TenantModel` applica scope di lettura e identificativo tenant per creazione cliente; i controller verificano esplicitamente le relazioni prima di scrivere. `Tenant` usa uno scope sul proprio ID. `User` non ha uno scope globale per consentire login: tutte le operazioni di team filtrano esplicitamente tenant e ruoli ammessi.

`ResourceController` usa una definizione chiusa delle risorse e dei campi (`Support/Resources.php`): l’URL non può selezionare classi o tabelle arbitrarie. Le logiche economiche e di tempo restano in servizi dedicati e non vengono affidate al CRUD generico. Non sono esposte API pubbliche o token API nella prima versione: il frontend leggero usa endpoint web con sessione e CSRF.

Il lock per operatore precede il lock tenant nelle operazioni di tempo. Consolidamento, attivazioni, approvazioni e modifiche economiche acquisiscono il lock tenant. Le modifiche dell’intervento verificano tutte le sue registrazioni prima di cambiare criteri di consumo. Il campo `uses_package` conserva la classificazione effettiva; modificare in seguito il catalogo categorie non riclassifica implicitamente le registrazioni storiche.

Tutti gli istanti sono salvati in UTC e la connessione PostgreSQL imposta esplicitamente UTC; date contrattuali e mesi sono date civili. Il fuso di presentazione/contabilità è Europe/Rome. Le attivazioni coprono mesi interi e la prima versione permette un solo accordo economico per azienda/mese. Più applicativi del cliente condividono quel monte ore; contratti simultanei con pacchetti separati per applicativo richiedono un’evoluzione del modello.

Filament non è utilizzato: Blade con componenti condivisi mantiene l’interfaccia coerente fra aree e riduce le dipendenze. Fortify fornisce i flussi di autenticazione, DomPDF i PDF locali. Non sono presenti microservizi o integrazioni infrastrutturali remote.

## Calendario settimanale e pacchetti extra

`contracts.weekly_minutes` abilita un calendario opzionale `work_schedule` (JSON: giorno ISO 1–7 → minuti interi); la somma deve coincidere con il monte settimanale. È compatibile con `fixed` e `package`, non con `payg`. `ContractSchedule` valida calendario e condizioni extra, e conta le date reali del mese in Europe/Rome, senza dedurre festività. L’attivazione copia calendario, monte settimanale e catalogo `extra_packages` in JSON; `included_minutes` conserva il totale mensile effettivo. Le colonne nuove sono nullable: le attivazioni pregresse non sono ricalcolate. Il canone di un’attivazione settimanale deve corrispondere al canone fisso del contratto letto sotto lock tenant.

Le approvazioni possono contenere `extra_package`, una copia server del pacchetto dell’attivazione approvata dello stesso tenant/mese. Nessun ID di pacchetto trasmesso dal browser è considerato affidabile: il server rilegge l’attivazione dopo il lock e verifica massimali, mese e tenant. I prezzi sono centesimi interi e le durate dei pacchetti minuti interi, convertiti in secondi per il consumo. Non sono creati pagamenti né acquisti anticipati. Il calcolo mantiene i tetti cumulativi delle autorizzazioni storiche a tariffa oraria; poi assegna il tempo extra residuo ai pacchetti approvati in ordine di ID, ciascuno con prezzo proporzionale e massimali propri. La stessa durata è assegnata una sola volta. La tariffa equivalente del canone è soltanto un valore informativo, distinto dalla tariffa extra e dai prezzi dei pacchetti.

I consuntivi nuovi includono calendario, ore previste e tariffa equivalente; quelli già consolidati restituiscono il JSON storico senza arricchimenti retroattivi. PDF e viste tollerano l’assenza dei nuovi campi. Per gli accordi settimanali il CSV aggiunge una sezione di riepilogo dopo le righe attività; eventuali importatori devono distinguerla. La migrazione additiva non inserisce clienti, contratti o attivazioni commerciali.

## Registro fatture e incassi

`invoices` e `invoice_payments` sono entità tenant separate dai compensi (`Billing`) e dalle voci manuali. Importi interi in centesimi, date civili; nessuna emissione elettronica o integrazione Aruba. Entrambi i modelli applicano lo scope fail-closed di `TenantModel`. I controller richiedono amministratore globale e capacità billing; note e storico completo sono esclusivamente amministrativi. `Invoice.admin_notes` è inoltre escluso dalla serializzazione standard.

L’eventuale `summary_id` è univoco e protetto da FK composta con `tenant_id`; anche il pagamento riferisce la fattura tramite FK composta. Le cancellazioni sono RESTRICT. Il numero normalizzato e l’anno di emissione sono univoci per tenant. Il servizio controlla anche riferimenti legacy coincidenti nei consuntivi per impedire duplicazioni. Le nuove tabelle sono incluse nell’export e nell’ordine esplicito di purge CLI; la cancellazione UI del cliente rifiuta la presenza di fatture o incassi.

`Invoicing` serializza registrazioni e rettifiche tramite lock tenant e rilegge i dati prima del controllo residuo. Ogni modulo nuovo incasso ha una UUID idempotente univoca per fattura: retry identici restituiscono l’incasso esistente, payload diversi sono respinti. Importo/data coincidenti richiedono conferma motivata; riferimenti operazione già usati sulla fattura sono respinti. Rettifiche di fatture/incassi richiedono revisione e motivo. Gli annullamenti conservano la riga originale e le revisioni sono nel log prima/dopo automatico. Non si ammettono eccedenze, somme negative o incassi futuri. Acconti anteriori all’emissione conservano la data effettiva.

Stato, residuo e percentuale sono derivati dalla somma degli incassi non annullati; scaduta è una segnalazione aggiuntiva sui residui oltre scadenza. Sul consuntivo collegato si sincronizzano soltanto numero/data fattura, `status` (`invoiced`, `partially_paid`, `paid`) e `paid_on` (massima data degli incassi attivi soltanto al saldo). Snapshot e totale consolidato sono immutati. Il vecchio endpoint dei riferimenti rifiuta aggiornamenti su consuntivi collegati al registro e riferimenti già presenti come fatture autonome. Nessun importo del registro entra nel calcolo dei compensi. La dashboard espone separatamente gli incassi effettivi e le stime di accantonamento.

La migrazione non importa riferimenti storici. Il collegamento esplicito di un consuntivo già pagato richiede conferma dell’incasso totale alla data storica; non si inferiscono pagamenti dalla sola emissione. Un consuntivo può essere collegato a una sola fattura e viceversa. Rettifiche del cliente, ripartizioni fra mesi, note di credito, rimborsi ed eccedenze richiedono procedure ulteriori e non sono simulate alterando le voci del consuntivo.

## Entrate e accantonamenti

`Income` legge soltanto `invoice_payments` attivi per data civile `paid_on`, aggregando senza join che moltiplichino fatture/acconti. UI, CSV e widget dashboard sono esclusivamente Super Admin e riutilizzano lo stesso servizio. Riferimenti legacy non collegati al registro sono contati come non riconciliati, senza inferire importi incassati. Nessuna scrittura su dati economici. Fatturato e crediti riguardano le fatture emesse nel periodo; il residuo sottrae i movimenti attivi fino al termine del periodo, anche anteriori all’emissione. Le correzioni riflettono lo stato corretto corrente, non ricostruiscono un registro immutabile come appariva allora.

`hub_settings` contiene una riga globale con `reserve_basis_points` (3000 iniziali = 30%); aggiornamento transazionale con lock della riga e audit, senza mutare movimenti o snapshot. Il report acquisisce lock condivisi su impostazione e tenant selezionati in ordine di ID per impedire letture incoerenti durante scritture economiche concorrenti. Calcolo esclusivamente intero: arrotondamento mezzo centesimo verso l’alto su ciascun aggregato; disponibile = incassi meno stima. Le viste storiche usano la percentuale corrente. Nessuna contabilizzazione di imposte, accantonamenti reali o netto fiscale.

Il form pacchetti extra invia `price` in euro, validato a massimo due decimali e convertito senza float da `Invoicing::cents`; il JSON salvato mantiene `price_cents`. La validazione del JSON storico in `ContractSchedule::packages` rimane in centesimi e non ricalcola condizioni approvate. Nessuna migrazione prezzi o attivazioni.
