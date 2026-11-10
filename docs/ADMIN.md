# Guida amministratore

## Primo accesso

Creare l’account con `php artisan hub:create-admin --username=nome.scelto`. Impostare una password lunga e personale. Accedere con email oppure username e password. Per assegnare uno username a un account esistente usare `php artisan hub:set-username email@azienda.it nome.scelto`: non cambia password, ruolo o tenant. Gli username ammettono 3–64 lettere ASCII, numeri, punti, trattini e underscore, iniziano con una lettera o un numero e sono normalizzati in minuscolo. In Referenti e accessi lo username è visibile e può essere scelto durante l’invito; se omesso, viene generato un identificativo univoco.

## Avvio di un rapporto

1. In **Clienti**, aggiungere azienda, identificativo URL, dati fiscali facoltativi, contatti e referente. Nessun campo fiscale è inventato dal software.
2. Aggiungere progetti, applicativi e servizi indicando la stessa azienda. I menu dipendenti filtrano le scelte; il server e il database verificano comunque l’associazione.
3. In **Contratti**, descrivere modello economico, date, canone, tariffa oraria, minuti inclusi, attività incluse/escluse e condizioni degli extra. Il contratto deve coprire l’intero mese da attivare.
4. Caricare il contratto firmato in **Documenti**, categoria Contratto, associandolo all’azienda e al contratto. La piattaforma non appone firme elettroniche.
5. In **Consuntivi**, scegliere il cliente e aprire «Approva un’attivazione mensile». Inserire esplicitamente prezzi e ore per quel mese, quindi confermare. Un riferimento al catalogo **non copia né impone** un prezzo: l’accordo effettivo è quello indicato nel modulo.
6. In **Referenti e accessi**, creare gli utenti. Ricevono il link per impostare la password via SMTP. Il ruolo amministratore cliente può consultare economia, decidere sulle approvazioni e creare utenti cliente. Il ruolo utente cliente vede le attività e può usare ticket/documenti. Si possono revocare singole capacità.

Il catalogo iniziale Light / Standard / Plus / Extended è dimostrativo e modificabile. Non esistono rinnovi o attivazioni automatiche. Per assistenza a consuntivo inserire canone e minuti inclusi a zero; per canone fisso impostare l’importo e gli eventuali minuti compresi. Le tariffe delle attivazioni approvate restano immutabili; cambiare il contratto o il catalogo influenza soltanto gli accordi successivi. Verificare prima di approvare.

## Registrazione del lavoro

Creare un intervento da dashboard o da Interventi. I campi essenziali sono cliente, data, titolo, categoria e stato. Si possono collegare progetto, applicativo e richiesta. Descrizione e note pubbliche sono condivise; note interne sono escluse dal portale cliente e dai report.

- **Manuale:** indicare inizio in Europe/Rome e durata intera in minuti, da 1 a 1440. Non sono accettati intervalli futuri o sovrapposti ad altri dello stesso operatore, anche per clienti diversi.
- **Timer:** avviare, interrompere e riprendere. Ogni pausa salva un segmento; il successivo avvio ne crea uno nuovo. Esiste un solo timer attivo per operatore. I timer molto lunghi vengono suddivisi in segmenti quando fermati; verificare e correggere eventuali dimenticanze prima della chiusura mensile.
- **Correzioni:** espandere la registrazione, indicare inizio, minuti e motivo. Un controllo di revisione impedisce che due modifiche concorrenti si sovrascrivano. Le registrazioni create da un altro operatore non sono correggibili da questa schermata.
- **Non fatturabile:** resta nello storico, ma non consuma pacchetto e non contribuisce agli importi.
- **Fuori pacchetto:** resta fatturabile ma necessita dell’autorizzazione extra; non consuma le ore incluse. La categoria descrive il lavoro e non determina l’inclusione: anche Nuovo sviluppo può rientrare nel monte ore se previsto dal contratto. La scelta è esplicita nel campo Incluso nel monte ore.

Il filtro Data attività usa la data dell’intervento; i consuntivi e le esportazioni usano i segmenti temporali effettivi. I segmenti a cavallo del mese sono ripartiti ai confini di Europe/Rome. Gli orari inesistenti del passaggio all’ora legale vengono rifiutati; per l’ora ripetuta in autunno controllare l’intervallo risultante e preferire il timer in tempo reale.

## Ticket e autorizzazioni

I ticket non generano automaticamente ore. Impostare priorità e stato, rispondere pubblicamente o con nota interna. Collegare gli interventi tramite il loro modulo. Il cliente può confermare la risoluzione o richiedere riapertura con motivazione.

Per gli extra, creare un’approvazione con mese, minuti massimi, importo massimo e descrizione. Il cliente amministratore può approvare o rifiutare. Se l’autorizzazione arriva fuori dal portale, l’amministratore può registrarla ma deve indicare un riferimento. La decisione è definitiva e tracciata. Le approvazioni ordinarie senza pacchetto, approvate per uno stesso mese, formano un tetto cumulativo: valgono sia il limite temporale sia quello monetario, applicati alla tariffa storica. Non si fattura semplicemente il massimale approvato: si conteggia soltanto il tempo effettivamente registrato entro i limiti.

## Chiusura del mese

1. Fermare tutti i timer e controllare le registrazioni.
2. Risolvere ore senza autorizzazione: ottenere l’approvazione oppure classificare gli interventi non fatturabili se il lavoro è gratuito. Il software non forza la fatturazione degli extra.
3. Verificare l’accordo e il report. Le ore residue scadono salvo riporto contrattuale. Per riportarle, consolidare il mese precedente **prima** dell’attivazione del successivo.
4. Inserire eventuali voci separate con importo e motivazione verificati: non esistono aliquote o aumenti automatici.
5. A mese concluso, confermare **Consolida mese**. I dati economici e temporali interessati non sono più modificabili dalle schermate.
6. Scaricare PDF/CSV. Il PDF è un riepilogo, non una fattura. Può essere caricato nell’archivio per conservarne una copia.
7. Registrare la fattura emessa in Aruba tramite «Registra nel registro fatture» e inserire gli incassi effettivi dal suo dettaglio. Lo stato amministrativo diventa Pagato soltanto al saldo. Per i riferimenti storici non ancora collegati resta disponibile il vecchio modulo.

## Documenti, accessi e storico

Gli upload sono privati; si accettano PDF, PNG/JPEG, TXT e CSV entro 10 MB. Per una nuova versione, scegliere il documento precedente. Il file precedente resta disponibile. Per il logo usare PNG/JPEG, categoria Logo, visibilità cliente attiva; appare sul dashboard aziendale.

Sospendere o archiviare un cliente impedisce l’accesso ai suoi referenti mantenendo lo storico. Disabilitare un utente revoca le sessioni memorizzate. L’archiviazione è la procedura ordinaria. Dal dettaglio si può eliminare soltanto un cliente archiviato vuoto, con conferma esatta; la presenza di dati collegati blocca la cancellazione UI. La cancellazione completa resta una procedura CLI controllata, descritta nella guida privacy.

Il **Registro attività** mostra modifiche, autore e valori prima/dopo; nessun pulsante lo modifica. Le password, i dati di autenticazione riservati e i percorsi dei file sono esclusi dai valori di audit. I dati liberi possono contenere informazioni personali: evitare contenuti non necessari.

## Scheda Applicativi

In **Applicativi → Aggiungi applicativo** (oppure Dettagli → Modifica) selezionare azienda e progetto della stessa azienda. I campi tecnici sono facoltativi: le schede esistenti restano valide senza completarli.

Indicare URL produzione e staging nei due campi dedicati, tecnologie utilizzate, hosting/provider, versione corrente e data dell’ultimo rilascio effettivo (non futura). Per altri ambienti indicare nomi separati da virgola; non ripetere gli URL di produzione e staging. Questa gestione leggera evita di introdurre anagrafiche ambienti indipendenti: gli ambienti rimangono informazioni della stessa applicazione e dello stesso tenant.

Repository Git e note tecniche sono riservati agli amministratori globali; gli altri dati sono consultabili dai referenti del cliente. Usare per il repository l’URL HTTPS della pagina, non un URL di clonazione con credenziali. Gli URL non ammettono credenziali, query o frammenti. Non salvare password, token o chiavi nelle descrizioni o nelle note: questi campi non sono un archivio di segreti. Nessun URL viene contattato dal portale.

Il salvataggio aggiorna la scheda e il registro attività; non effettua rilasci né cambia contratti, ore o consuntivi.

## Contratti con monte ore settimanale

Il calendario settimanale è un’opzione dei contratti **Canone fisso** o **Pacchetto a ore**. Non cambia i tre modelli economici esistenti. Il modello A consuntivo continua a conteggiare le ore alla tariffa concordata e non ammette un calendario incluso.

1. Aprire **Contratti → Aggiungi contratto** oppure modificare il contratto verificato del cliente.
2. Impostare date di validità che coprano l’intero mese, canone mensile e tariffa **extra / a consuntivo**. Quest’ultima è indipendente dal canone; zero significa che gli extra ordinari non sono valorizzabili, ma si possono autorizzare pacchetti con prezzo proprio.
3. Inserire il monte settimanale in minuti e distribuirlo nei sette campi giornalieri. Il totale deve coincidere. Per disabilitare l’opzione, svuotare il monte settimanale e azzerare i giorni. I minuti inclusi ordinari restano il riferimento per i contratti senza calendario.
4. Se necessario, compilare le righe dei pacchetti extra con nome, minuti e prezzo in euro con due decimali. Per eliminare una condizione, svuotare tutti i campi della riga. Massimo dieci condizioni. Nessun pacchetto è acquistato o attivato al salvataggio.
5. In **Consuntivi**, selezionare cliente e mese e aprire **Approva un’attivazione mensile**. Nel menu dei contratti sono mostrate ore settimanali, ore previste per il mese selezionato e canone. Inserire lo stesso canone del contratto: il server rifiuta un importo diverso per un contratto settimanale. I minuti inclusi vengono calcolati dal calendario, anche se il campo manuale contiene un altro valore. Se si cambia mese nel modulo, verificare prima il mese anche nel filtro del consuntivo per visualizzarne l’anteprima.
6. Verificare la tariffa extra e confermare esplicitamente. Il calendario, i minuti previsti e i pacchetti del contratto sono copiati nell’attivazione: le successive modifiche al contratto valgono soltanto per nuove attivazioni.

### Esempio MarketTribe SRL

Le condizioni fornite sono 700 € lordi mensili, 16 ore settimanali, quattro ore dal lunedì al giovedì. Inserire **960** minuti settimanali e **240** per ciascuno dei primi quattro giorni; venerdì, sabato e domenica a zero. Il calendario produce **4080 minuti / 68 ore per novembre 2026**, **4560 minuti / 76 ore per dicembre 2026** e **3840 minuti / 64 ore per febbraio 2027**. La media teorica annuale di 69 ore e 20 minuti non viene usata per l’attivazione. Il canone resta 700 € in ciascun mese.

Pacchetti extra concordati da configurare, solo dopo aver verificato la corretta anagrafica:

| Nome indicativo | Minuti | Prezzo da inserire (€) | Prezzo |
| --- | ---: | ---: | ---: |
| 10 ore | 600 | 130.00 | 130 € |
| 20 ore | 1200 | 234.00 | 234 € |
| 30 ore | 1800 | 315.00 | 315 € |

Questi valori sono un esempio operativo tratto dalle condizioni fornite: nessun dato MarketTribe viene creato o aggiornato dalle migrazioni. La tariffa equivalente del canone (700 € divisi per le ore del mese) è informativa; non determina il prezzo degli extra.

### Consumo, extra e approvazioni

Registrare gli interventi e il tempo con i flussi già disponibili. Solo il lavoro fatturabile incluso nell’accordo consuma il monte ore; il lavoro non fatturabile resta nello storico. Le attività escluse e le ore oltre disponibilità diventano extra in attesa di autorizzazione. Le ore previste del calendario sono distinte dal riporto: quest’ultimo aumenta la disponibilità solo con le regole contrattuali e il consolidamento già previsti.

In **Approvazioni**, scegliere cliente, mese e un pacchetto storico appartenente all’attivazione di quel cliente/mese. Compilare tempo e importo massimi entro i limiti del pacchetto. Il cliente amministratore approva o rifiuta; l’amministratore globale può registrare una decisione esterna con riferimento obbligatorio. Senza approvazione il costo extra resta zero. I pacchetti sono valorizzati proporzionalmente al lavoro effettivo: due ore del pacchetto da dieci ore / 130 € valgono 26 €, non l’intero prezzo del pacchetto. Non è una vendita anticipata di credito ore.

Le approvazioni ordinarie senza pacchetto mantengono i massimali cumulativi e la tariffa oraria storica. Il conteggio utilizza prima queste autorizzazioni, poi i pacchetti in ordine di creazione: la stessa ora non viene conteggiata due volte. Ogni pacchetto mantiene il proprio limite monetario e temporale; gli importi sono arrotondati al centesimo e le durate conteggiate in secondi. Nessun extra aumenta il canone fisso. Il consolidamento continua a rifiutare mesi con ore non autorizzate.

Il consuntivo mostra monte settimanale, previste nel mese, registrate, residue ed extra. Il PDF riporta questi valori insieme ai prezzi; per gli accordi settimanali il CSV mantiene le righe attività e aggiunge una sezione Riepilogo, con nomi dei campi e unità esplicite (`weekly_minutes` in minuti, campi `_seconds` in secondi, `_cents` in centesimi). Adeguare eventuali importatori CSV che assumevano solo righe attività.

### Calendario e storico: limiti e rettifiche controllate

Il calendario conta le date civili in Europe/Rome. Festività, ferie e assenze non sono sottratte automaticamente. Le date del contratto devono coprire l’intero mese: non si effettuano prorata del canone né attivazioni di mesi parziali.

**L’attivazione di novembre 2026 già approvata resta invariata**, anche se contiene un monte ore diverso. Non cancellarla e non duplicarla: l’Hub consente un solo accordo economico per cliente/mese. Non modificare il calendario del contratto aspettandosi una correzione retroattiva.

Procedura di verifica e rettifica:

1. Identificare con certezza tenant, contratto, attivazione e condizioni sottoscritte; chiarire prima l’eventuale relazione JungleTeam/MarketTribe. Conservare il report e i valori originali.
2. Acquisire l’autorizzazione scritta di cliente e amministratore per l’esatta differenza di ore, senza introdurre compensi o extra impliciti. Verificare presenza di consolidamento, fattura e pagamenti prima di scegliere il trattamento.
3. Preferire l’applicazione delle nuove condizioni dal primo mese futuro ancora da attivare. Un’eventuale compensazione commerciale deve avere condizioni esplicite proprie; non usare voci monetarie per simulare ore o incassi.
4. Se è indispensabile correggere lo stesso mese, il portale non offre una riapertura o modifica delle attivazioni approvate. Occorre un intervento tecnico dedicato e revisionato, con backup verificato, prova su copia PostgreSQL isolata, confronto prima/dopo dei report e audit dei valori originali e rettificati. Lo script deve acquisire il lock tenant, rifiutare uno stato diverso da quello revisionato e non modificare un consuntivo consolidato. L’esecuzione reale richiede autorizzazione separata; questa funzionalità non esegue né fornisce una rettifica automatica.
5. Per mesi già consolidati conservare lo storico e concordare una rettifica separata con chi cura la fatturazione. Nessuna modifica diretta del JSON del consuntivo o cancellazione di registrazioni.

## Fatture esterne e incassi parziali

Aprire **Fatture e incassi** nel menu Gestione. Il registro è riservato all’amministratore globale; i clienti abilitati all’economia continuano a consultare lo stato amministrativo dei propri consuntivi. Aruba resta il sistema di emissione: l’Hub registra riferimenti e incassi, senza inviare fatture elettroniche.

### Registrare una fattura

1. Verificare la ragione sociale e i dati fiscali dell’intestatario sul documento effettivo. L’esempio 4.800 € / 1.300 € non va attribuito a GED Group, JungleTeam, MarketTribe o altri clienti senza questa verifica.
2. Se esiste un consuntivo consolidato, aprirlo da **Consuntivi → Storico compensi → Registra nel registro fatture**. Il modulo suggerisce il cliente, l’eventuale riferimento e il totale comprensivo delle voci separate; confrontare sempre l’importo con la fattura Aruba. Per fatture autonome usare **Fatture e incassi → Registra fattura esterna**, lasciando il consuntivo vuoto.
3. Selezionare cliente, numero, data emissione e importo totale effettivo. Scadenza, descrizione e note amministrative sono facoltative. Le note restano riservate. Cliente e consuntivo devono appartenere alla stessa azienda.
4. Salvare. Il registro impedisce duplicati per cliente, anno di emissione e numero (ignorando maiuscole e spazi alle estremità), e consente al massimo una fattura per consuntivo. Il collegamento resta fisso: correggere il cliente richiede una verifica amministrativa dedicata, non un trasferimento dall’interfaccia.

La fattura può avere un importo diverso dal compenso del mese: registra il totale del documento esterno, senza cambiare il consuntivo. Il registro non aggiunge né duplica compensi, ore o voci manuali. La dashboard mostra separatamente gli incassi effettivi in Entrate e accantonamenti.

### Registrare acconti e saldo

Aprire il dettaglio della fattura e compilare **Registra incasso** con importo positivo in euro, data effettiva (non futura), eventuale metodo, riferimento bancario e note. È ammesso un acconto effettivamente ricevuto prima dell’emissione: conservare la sua data reale. Usare un riferimento riconciliabile con l’estratto conto, evitando dati bancari non necessari.

Per una fattura di **4.800 €**, registrare **1.300 €** produce: incassato 1.300 €, residuo 3.500 €, percentuale 27,08%, stato **Parzialmente pagata**. Registrare poi 3.500 € porta a **Pagata** e residuo zero. Non aggiungere gli incassi come voci manuali del consuntivo.

Lo stato è calcolato: Da incassare se non ci sono incassi attivi, Parzialmente pagata con residuo positivo e Pagata soltanto al saldo. La segnalazione **Scaduta** appare dal giorno successivo alla scadenza se esiste un residuo, anche su fatture parzialmente pagate. Una fattura saldata non risulta scaduta.

I totali del registro rispettano i filtri cliente, stato e periodo di **emissione**; non rappresentano un rendiconto per data di incasso. I pagamenti annullati non entrano nei totali. La percentuale è incassato / fatturato. Il filtro Scaduta comprende anche le fatture parzialmente pagate; il filtro Da incassare seleziona quelle senza incassi.

### Duplicazioni e correzioni

Un doppio invio dello stesso modulo non crea un secondo incasso. Il riutilizzo del medesimo identificativo richiesta con dati diversi viene rifiutato: ricaricare la pagina. Uno stesso riferimento operazione non può essere riutilizzato sulla fattura. Se due operazioni distinte hanno identico importo e data, il sistema chiede una conferma esplicita e una motivazione nella sezione dedicata, dopo verifica dell’estratto conto.

Per correggere un incasso aprire **Storico incassi → Correggi o annulla questo incasso**, modificare i dati e inserire il motivo obbligatorio. Per una registrazione inesistente o erronea selezionare **Annulla la registrazione mantenendo lo storico**: la riga resta visibile ma non concorre al saldo. Gli incassi annullati non si riattivano; registrare un nuovo incasso verificato se necessario. Il controllo di revisione impedisce sovrascritture concorrenti. Ogni creazione, correzione e annullamento conserva autore, data e valori prima/dopo nella Tracciabilità del dettaglio e nel Registro attività.

Anche il comando **Correggi fattura** richiede motivo e revisione. Non si può ridurre il totale sotto gli incassi attivi. Le eccedenze vengono sempre rifiutate: non esiste una procedura di credito, rimborso o compensazione nel registro. Riconciliare separatamente l’eccedenza effettiva prima di registrare l’importo attribuibile alla fattura; non falsare le date o forzare un pagamento negativo.

### Compatibilità con i consuntivi storici

La migrazione crea tabelle vuote: nessun riferimento o pagamento preesistente viene importato, creato o riclassificato automaticamente. I vecchi consuntivi rimangono consultabili e possono continuare a usare **Aggiorna solo riferimento storico** finché non vengono collegati al registro.

Per portarli nel registro usare il collegamento dal consuntivo. Numero e data devono coincidere con quelli storici; un riferimento già presente impedisce di creare la stessa fattura senza collegamento. In presenza di riferimenti duplicati in più consuntivi occorre una riconciliazione amministrativa prima di procedere. Il modello attuale collega una fattura a un solo consuntivo: non gestisce ripartizioni di una fattura fra più mesi.

Se il consuntivo era già **Pagato**, il salvataggio richiede la casella di conferma dell’incasso storico totale. Solo dopo verifica del documento, dell’importo e della data già presente viene creata una registrazione storica esplicitamente confermata. Se lo stato storico è errato o nasconde pagamenti parziali, correggerlo prima di importare e registrare poi i singoli incassi reali; non confermare un saldo non verificato.

Dopo il collegamento, lo stato amministrativo del consuntivo deriva dal registro: Fatturato senza incassi, Parzialmente pagato con acconti e Pagato soltanto al saldo. `paid_on` resta vuoto finché manca il saldo e, al saldo, riporta la data più recente degli incassi attivi. Una correzione o annullamento può riaprire il residuo e azzerare `paid_on`. Il vecchio modulo non può sovrascrivere una fattura già gestita nel registro. Snapshot consolidato, totale compensi, registrazioni temporali e condizioni approvate restano invariati.

## Entrate e accantonamenti

Pagina e CSV riservati al Super Admin, con riepilogo mensile in dashboard. Le stime usano soltanto incassi attivi del registro per data effettiva; nessun incasso dedotto dagli stati legacy. La percentuale prudenziale iniziale del 30% è modificabile in Impostazioni amministrative (0–100%, due decimali). Non è il netto fiscale effettivo. Definizioni di periodo, crediti, arrotondamento e non riconciliati nella [guida operativa](GUIDA-OPERATIVA.md#entrate).
