# Verifica della guida operativa e rilievi residui

Verifica locale del 10 novembre 2026, riferita a [GUIDA-OPERATIVA.md](GUIDA-OPERATIVA.md). Questo documento raccoglie evidenze e limiti del collaudo, separatamente dalle istruzioni d’uso. Non è una verifica dei dati di produzione.

## Materiale esaminato

- README, ADMIN, CLIENT, ARCHITECTURE e report dei test.
- Menu in `resources/views/components/layout.blade.php` e rotte in `routes/web.php`.
- Definizioni dei campi in `app/Support/Resources.php`, form e dettagli Blade, componenti upload e schede tempo, calendario e pacchetti.
- Controller delle risorse, Panoramica/audit, Interventi, Ticket, Documenti, Referenti, Consuntivi, Report e Fatture.
- Modelli tenant e relativi scope, ruoli/capacità in User, controllo account/azienda in HubAccess.
- Servizi TimeTracking, Billing, ContractSchedule, Invoicing, TenantDeletion e Audit, notifiche e procedura CLI di esportazione/cancellazione.
- Test HTTP e di regressione, incluse le funzionalità delle ultime sessioni.

La guida copre tutte le 16 voci del menu, i campi visibili e le conferme richieste, sei tutorial operativi, FAQ e glossario. Sono stati controllati automaticamente numero delle sezioni, presenza dei tutorial, ancore dell’indice e collegamenti ai documenti locali.

## Verifica browser effettivamente eseguita

È stato avviato un server locale di collaudo su `127.0.0.1:8091`, con una chiave applicativa temporanea, database SQLite dedicato `guide_test.sqlite`, account e tre clienti interamente fittizi: uno Attivo, uno Sospeso, uno Archiviato. Nessuna connessione al database normalmente configurato e nessun invio email. Il server è stato arrestato dopo la prova.

Chromium headless è stato scaricato nel percorso privato escluso da Git; una libreria audio mancante è stata estratta nello stesso ambito privato, senza installare pacchetti nel sistema. Fixture, credenziali e script di collaudo restano nell’area privata esclusa dal repository. Non sono stati aggiunti segreti, screenshot o tracce browser ai file da revisionare.

Esiti:

| Prova | Esito e perimetro |
| --- | --- |
| Navigazione amministratore | Tutte le **16 destinazioni** del menu raggiunte tramite i relativi percorsi; risposta HTTP 200 e voci presenti una sola volta |
| Filtro clienti Attivo | Selezione nel menu, pulsante Filtra, parametro `status=active` mantenuto; unica riga attesa |
| Filtro clienti Sospeso | Stesso controllo con `status=suspended`; unica riga attesa |
| Filtro clienti Archiviato | Stesso controllo con `status=archived`; unica riga attesa |
| Azzera | Dopo ciascun filtro, ritorno alle tre righe fittizie |
| Moduli amministrativi | Apertura e rendering dei moduli Crea progetto, applicativo, contratto, intervento e fattura |
| Menu cliente amministratore | Registro Fatture e incassi e Registro attività assenti |
| Scheda applicativo nel ruolo cliente | Repository e note tecniche di prova non presenti nel testo della pagina |
| Errori JavaScript | Nessun evento `pageerror` nei passaggi verificati |

**Conclusione sui filtri:** il problema segnalato non è riprodotto sul dataset isolato, né nei test HTTP già presenti né nella prova browser di questa sessione. Non è una prova del comportamento del server reale, delle sue cache, degli asset distribuiti o di ogni combinazione di ricerca/paginazione. Non è stata riscritta la logica di filtro.

Sono state inoltre rieseguite la suite completa SQLite (**135 test, 794 asserzioni**, tutti superati), Pint e build; `git diff --check` superato. Nessuna nuova prova PostgreSQL in questa sessione documentale: i risultati PostgreSQL e di concorrenza delle funzionalità economiche restano quelli registrati nelle sessioni precedenti in TEST-REPORT.

## JungleTeam / MarketTribe: cosa è verificabile

La ricerca statica non rileva nei controller, modelli, servizi o migrazioni una regola che trasformi JungleTeam in MarketTribe o li renda equivalenti. I nomi commerciali presenti nella documentazione sono esempi e avvertenze, non una mappatura anagrafica. Nei consuntivi il cliente viene selezionato dall’anagrafica tenant; il nome dell’accordo deriva dall’attivazione storica.

Non sono stati consultati database reali, fatture o contratti firmati: **non è accertato se le due denominazioni appartengano alla stessa entità, a entità diverse o a un’associazione storica errata**. Nessun cliente è stato unito, rinominato o trasferito.

Prima di qualsiasi correzione reale occorre confrontare:

1. Identificativi dei due clienti e dati fiscali verificati.
2. Intestatario e parti del contratto firmato, con relative date.
3. Cliente associato a contratti, attivazioni e consuntivi interessati.
4. Ragione sociale sulla fattura effettiva e riferimenti degli incassi.
5. Eventuale denominazione vecchia nel solo titolo dell’accordo storico, distinta dal cliente a cui è associato.

La guida chiede questa verifica prima dell’esempio MarketTribe e della fattura GED Group. Non propone rinomine come rimedio presunto.

## Incoerenze e limiti osservati

| Rilievo | Comportamento locale / impatto | Trattamento nella guida |
| --- | --- | --- |
| Vecchio test browser progetti | `tests/browser/hub.spec.js` seleziona ancora `active` nel test CRUD progetto; il modulo attuale offre stati specifici e non contiene quel valore | Non eseguita la vecchia suite browser completa come se fosse aggiornata; usato collaudo mirato privato. Il test va aggiornato in un intervento di manutenzione test, senza reintrodurre Attivo nei progetti |
| Etichette di stato condivise | La funzione generale delle etichette dà precedenza agli stati progetto: alcuni badge degli interventi mostrano Pianificato mentre il loro menu usa Da iniziare; analoga differenza In corso/In lavorazione per i ticket | La guida distingue le scelte del modulo dai badge; nessuna modifica funzionale in questa sessione |
| Documentazione ADMIN antecedente | Il paragrafo generale su documenti/accessi descrive ancora la cancellazione definitiva come operazione CLI; ora è presente anche la cancellazione UI dei soli clienti archiviati vuoti | Il nuovo manuale descrive entrambe e i relativi blocchi; la CLI completa non è una scorciatoia per eliminare dati reali |
| Ambienti applicativi | URL produzione/staging e nomi degli altri ambienti, senza anagrafiche autonome o configurazioni per ambiente | Presentati come informazioni descrittive, senza inventare gestione credenziali o deployment |
| Filtri di Documenti e Registro attività | Documenti ammette filtri dai collegamenti/parametri del controller, ma non ha barra filtri in vista; Registro attività ha paginazione senza ricerca visibile | Nessuna istruzione che richieda selettori o ricerca assenti |
| Messaggio invito | TeamController crea l’account e richiede l’email, ma il messaggio di conferma non attesta il recapito effettivo | Richiesta verifica ricezione, spam e servizio email; nessuna promessa di consegna |
| Correzione tempo timer | Il modulo corregge in minuti e inizializza la durata arrotondando in alto i secondi | Richiesto controllo prima di salvare; non promossa una correzione al secondo inesistente |
| Collegamenti tra risorse | I menu dipendenti filtrano per tenant; progetto e applicativo non si allineano automaticamente fra loro | Chiesto all’operatore di scegliere una gerarchia coerente |
| Fattura e consuntivo | Collegamento uno-a-uno, scelto alla creazione; interfaccia senza trasferimento di cliente/consuntivo o cancellazione fattura | Esplicitati vincolo e necessità di verifica prima del salvataggio |
| Totalizzazione fatture | Filtri temporali su emissione, non data incasso; dati legacy assenti dal registro finché non collegati esplicitamente | Distinti compensi, fatturato e incassato; non presentato il registro come rendiconto bancario per periodo |
| Importi nei pacchetti | Catalogo mensile in euro; righe extra contratto in centesimi | Eccezione evidenziata con conversioni e tutorial |

Questi rilievi sono documentati senza riscrivere funzionalità o modificare dati commerciali. Non sono automaticamente bug equivalenti: alcuni sono differenze di etichetta/documentazione, altri limiti dichiarati o punti di manutenzione test.

## Funzioni non disponibili come procedura ordinaria

Non sono state descritte come azioni eseguibili: riapertura di un consuntivo consolidato; rettifica UI di un’attivazione approvata; unione automatica clienti; rinnovi automatici; detrazione automatica di festività/ferie; release e credenziali per ambienti strutturati; modifica generale o cancellazione documenti; cambio ruolo/email/username di un referente dal modulo accessi; fatturazione elettronica, firma, pagamento online, rimborsi, note di credito, eccedenze e ripartizione fattura tra mesi. La guida distingue le procedure tecniche eventualmente esistenti dai comandi dell’interfaccia.

## File di questa consegna documentale

- `docs/GUIDA-OPERATIVA.md`: manuale completo.
- `docs/VERIFICA-GUIDA-OPERATIVA.md`: evidenze e rilievi della verifica.
- `README.md`: collegamento al manuale.
- `docs/TEST-REPORT.md`: esito delle verifiche documentali e browser.

Le modifiche locali precedenti sono conservate. Nessun commit, push, deploy, migrazione in produzione, anagrafica reale creata o diff finale rigenerato.


## Aggiornamento dell’audit finale

I rilievi precedenti descrivono lo stato al momento della stesura della guida. Nell’audit finale sono stati corretti il test browser che selezionava `active` sui progetti, la precedenza globale delle etichette di stato e il paragrafo ADMIN sulla cancellazione UI. È stato aggiunto alla suite Playwright un test dei tre filtri clienti tramite invio del modulo e reset. La cronologia delle verifiche precedenti resta conservata; per risultati aggiornati e criticità delle dipendenze consultare il report tecnico finale nella root e l’ultima sezione di TEST-REPORT.

## Aggiornamento Entrate e accantonamenti e prezzi extra

La guida ora copre 18 sezioni, compresi Entrate e accantonamenti e Impostazioni amministrative, entrambe solo Super Admin. Rimossa l’eccezione dei prezzi extra in centesimi: tutti i relativi esempi di inserimento usano euro con due decimali. Il database mantiene i centesimi. Il rilievo storico della tabella Importi nei pacchetti è quindi risolto.

Documentati data effettiva degli incassi, date di emissione per fatturato/crediti, residui delle fatture emesse nel periodo alla sua data finale, filtri inclusivi, CSV in centesimi, arrotondamento, percentuale corrente per le stime storiche e riferimenti non riconciliati esclusi. Il 30% resta una scelta prudenziale, senza calcolo fiscale definitivo.

Ultimo collaudo: SQLite 149 superati e uno saltato (985 asserzioni), PostgreSQL 150/150 (1100 asserzioni), entrambi gli script di concorrenza, Playwright completo 12/12, Pint e build verdi. Composer Audit e npm Audit a zero; dettaglio corrente in TEST-REPORT e nel report cumulativo. Verificati automaticamente 18 sezioni, sei tutorial, ancore indice e file locali collegati. Nessuna verifica dei dati reali o di staging aggiuntiva.
