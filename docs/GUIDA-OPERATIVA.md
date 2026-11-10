# VP Developer Hub — Guida operativa

Manuale d’uso dell’interfaccia locale aggiornata, verificato il 10 novembre 2026. Destinatario principale: l’amministratore del portale. Le differenze per i referenti cliente sono indicate nelle singole sezioni.

Il percorso ordinario è **cliente → progetto/applicativo → contratto → attivazione mensile → interventi e tempo → consuntivo → fattura → incassi**. Non tutti i passaggi sono obbligatori: una fattura può essere autonoma e un intervento può riguardare il cliente senza un applicativo specifico.

Le cifre MarketTribe e l’esempio di fattura GED Group provengono dai casi forniti per il progetto. **Prima di usarli su dati reali, verificare intestatario e accordi sottoscritti.** Le denominazioni negli esempi non dimostrano che le anagrafiche esistano nel portale o siano equivalenti ad altre. Per Ricchi Marine si usano soltanto esempi di organizzazione e titoli, senza attribuire prezzi, tecnologie o servizi commerciali non verificati.

## Indice

- [Primi passi, unità e ruoli](#primi-passi)
- [1. Panoramica](#panoramica)
- [2. Clienti](#clienti)
- [3. Progetti](#progetti)
- [4. Applicativi](#applicativi)
- [5. Servizi](#servizi)
- [6. Interventi e tempo](#interventi)
- [7. Richieste assistenza](#richieste)
- [8. Consuntivi](#consuntivi)
- [9. Approvazioni](#approvazioni)
- [10. Contratti](#contratti)
- [11. Documenti](#documenti)
- [12. Referenti e accessi](#accessi)
- [13. Catalogo pacchetti](#catalogo)
- [14. Categorie](#categorie)
- [15. Registro attività](#registro)
- [16. Fatture e incassi](#fatture)
- [17. Entrate e accantonamenti](#entrate)
- [18. Impostazioni amministrative](#impostazioni)
- [A. Nuovo cliente, progetto e documenti](#tutorial-a)
- [B. Collaborazione continuativa MarketTribe](#tutorial-b)
- [C. Registrare quattro ore e usare il timer](#tutorial-c)
- [D. Fattura GED Group, acconto e saldo](#tutorial-d)
- [E. Creare e revocare accessi cliente](#tutorial-e)
- [F. Chiusura mensile](#tutorial-f)
- [FAQ e problemi comuni](#faq)
- [Glossario](#glossario)
- [Limiti e documenti di approfondimento](#limiti)

<a id="primi-passi"></a>
## Primi passi, unità e ruoli

Accedere con **email o username e password**. Il nome visualizzato della persona non è uno username. Non esiste registrazione pubblica: l’account deve essere creato dall’amministratore o da un referente abilitato. Usare **Password dimenticata?** per il recupero; la consegna delle email richiede il servizio email configurato. Il pulsante del sole cambia tema; su smartphone il pulsante in alto a sinistra apre il menu. Terminare con **Esci** su dispositivi condivisi.

### Come compilare i moduli

- L’asterisco indica normalmente un campo obbligatorio; nei moduli di tempo, invito, documenti e fatture leggere anche le indicazioni di questa guida, perché l’asterisco non è mostrato ovunque.
- Gli importi nei campi **(€)** sono euro con massimo due decimali. Non scrivere il simbolo € né separatori delle migliaia. Quando occorre il punto decimale, usare per esempio `130.00`; il browser può presentare il valore secondo la lingua del dispositivo.
- Le durate si compilano in **minuti interi**, salvo indicazione diversa: quattro ore = **240**, sedici ore = **960**. Le schede riassuntive usano ore decimali: `4,50 h` significa quattro ore e trenta minuti, non quattro ore e cinquanta.
- Anche le righe dei pacchetti extra dentro un contratto chiedono il prezzo in **euro**: per 130 € inserire **130.00**. Il server converte esattamente in centesimi; i dati esistenti restano in centesimi.
- Gli inizi delle registrazioni di tempo sono nel fuso **Europe/Rome**. Scegliere sempre date e orari effettivi.
- Prima selezionare l’azienda, poi le risorse collegate. Non associare risorse di clienti diversi. Per progetto e applicativo scegliere anche una combinazione coerente: i menu dipendenti filtrano per azienda, non ricostruiscono da soli tutta la gerarchia del progetto.
- In caso di errore leggere il riquadro in alto e correggere il campo indicato. Se un record è stato modificato nel frattempo, ricaricare la pagina prima di riprovare.

Negli elenchi con barra filtri, scegliere i valori e premere **Filtra**. **Azzera** rimuove tutti i filtri; controllare anche ricerca testuale e paginazione. In Panoramica e Consuntivi il cambio del mese invia invece automaticamente la selezione.

### Chi può fare cosa

| Funzione | Amministratore globale | Amministratore cliente | Utente cliente |
| --- | --- | --- | --- |
| Clienti, catalogo, categorie, audit | Gestisce tutte le aziende | Non disponibili | Non disponibili |
| Progetti, applicativi e servizi | Crea e modifica | Consulta quelli della propria azienda | Consulta quelli della propria azienda |
| Interventi e tempo | Crea interventi, registra e corregge il proprio tempo | Consulta | Consulta |
| Richieste assistenza | Gestisce, commenta, cambia stato | Apre, commenta, conferma/riapre le proprie richieste | Stesse funzioni per la propria azienda |
| Consuntivi, contratti, PDF/CSV | Gestisce | Consulta i propri dati economici | Non disponibili |
| Approvazioni extra | Crea; può registrare autorizzazione esterna con riferimento | Approva o rifiuta per la propria azienda | Non disponibili |
| Documenti | Pubblica e versiona | Consulta i condivisi; allega sui ticket | Stesse funzioni |
| Referenti | Crea utenti cliente e ne revoca accessi | Crea e gestisce utenti cliente semplici della propria azienda | Non disponibile |
| Registro Fatture e incassi | Gestisce | Non disponibile; vede lo stato del consuntivo | Non disponibile |
| Entrate, accantonamenti e impostazioni | Gestisce e scarica CSV | Non disponibili | Non disponibili |

I permessi individuali possono **ridurre** le capacità del ruolo, mai aumentarle. Un amministratore cliente non può creare altri amministratori cliente o Super Admin. Nessun cliente vede le aziende altrui. Le note interne degli interventi, i commenti interni, repository Git e note tecniche degli applicativi sono riservati all’amministratore globale.

> **Accesso sospeso:** disabilitare una persona oppure sospendere/archiviare la sua azienda impedisce l’accesso al workspace. Archiviare un progetto o un applicativo è una classificazione della risorsa e non equivale a sospendere il cliente.

<a id="panoramica"></a>
## 1. Panoramica

**Quando e dove:** aprire **Panoramica** dopo l’accesso, per controllare lavoro, richieste e disponibilità di ore prima di iniziare la giornata.

**Cosa si legge:** il mese è l’unico campo di selezione principale ed è già compilato. L’amministratore vede indicatori complessivi, ore lavorate, compensi previsti, richieste aperte, interventi recenti e situazione dei clienti. Il referente vede i dati della propria azienda, i suoi applicativi e servizi attivi; gli importi sono riservati a chi può consultare l’economia. Il grafico mostra l’andamento delle ore su sei mesi. I riquadri recenti e le richieste aperte sono scorciatoie e non sostituiscono un elenco filtrato completo.

**Esempio:** scegliere novembre 2026 e aprire il consuntivo di MarketTribe dalla situazione clienti, dopo aver verificato l’azienda corretta. L’eventuale voce «Nessun accordo mensile attivo» invita a controllare l’attivazione, non a inventare un prezzo.

**Effetto e collegamenti:** cambiare mese aggiorna la consultazione, senza salvare accordi. **Nuovo intervento** conduce alla creazione del lavoro; l’eventuale timer attivo rimanda all’intervento su cui fermarlo. Le somme economiche sono compensi maturati/previsti dai consuntivi, non fatture emesse o denaro incassato.

**Errore comune:** aspettarsi che il tempo del timer ancora in corso appaia già nei totali. Fermarlo con **Interrompi e salva** e ricaricare il riepilogo.

<a id="clienti"></a>
## 2. Clienti

**Quando e dove:** **Clienti → Aggiungi cliente**, prima di organizzare attività e accessi. Questa sezione è riservata all’amministratore globale.

| Campo | Obbligatorio | Come compilarlo |
| --- | --- | --- |
| Ragione sociale | Sì | Denominazione verificata dell’entità contrattuale, massimo 180 caratteri |
| Identificativo URL | Sì | Identificativo univoco fino a 100 caratteri; lettere, numeri, trattini o underscore. Non è una password né un dominio |
| Partita IVA, Codice fiscale | No | Dati verificati, senza usare questi campi come prova automatica dell’identità |
| Email aziendale | No | Indirizzo valido, fino a 180 caratteri |
| Telefono, Referente | No | Recapito e nome della persona di contatto; il referente testuale non crea un accesso |
| Indirizzo | No | Indirizzo aziendale verificato |
| Stato | Sì | Attivo, Sospeso oppure Archiviato |
| Abilita notifiche email | Casella | Abilita le notifiche cliente previste, se il servizio generale è configurato |

**Esempio:** per Ricchi Marine, usare la ragione sociale e l’identificativo verificati sui documenti. Lasciare vuoti i dati fiscali che non si conoscono. Non usare questa guida come fonte dei dati anagrafici.

**Dopo Salva cliente:** si torna all’elenco; non vengono creati contratti, utenti o canoni. Da **Dettagli** si accede a **Modifica** e alle scorciatoie Interventi, Applicativi, Consuntivi, Documenti e Contratti del cliente.

**Filtri:** selezionare Attivo/Sospeso/Archiviato e premere **Filtra**. La ricerca testuale si combina con lo stato: per verificare tutti gli archiviati usare prima **Azzera**, poi soltanto Archiviato.

**Archiviare e cancellare:** usare normalmente **Modifica → Stato → Archiviato**. Lo storico resta e i referenti non accedono più. Il dettaglio contiene **Eliminazione definitiva**, ammessa solo per un cliente archiviato senza dati collegati. Occorre scrivere esattamente `DELETE:` seguito dal suo identificativo e spuntare la conferma. Utenti, progetti, contratti, interventi, documenti, fatture o incassi bloccano l’eliminazione dall’interfaccia. Non cancellare lo storico per superare il blocco; la procedura tecnica completa richiede valutazione separata e autorizzazione.

> **Definitivo:** eliminare un cliente vuoto non è un’archiviazione e non offre un comando Annulla.

**Errori comuni:** identificativo già usato → scegliere quello corretto o verificare il record già esistente; cliente sospeso → riattivarlo solo se autorizzato; JungleTeam e MarketTribe → non rinominare né unire per far coincidere una schermata: verificare prima soggetti fiscali, contratto e associazioni.

<a id="progetti"></a>
## 3. Progetti

**Quando e dove:** **Progetti → Aggiungi progetto** per raggruppare un’iniziativa del cliente. Amministratore: crea e modifica; clienti: consultano i propri progetti.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Azienda | Sì | Cliente titolare; non trasferibile a un’altra azienda dopo la creazione |
| Nome | Sì | Titolo comprensibile, massimo 180 caratteri |
| Descrizione | No | Obiettivo e perimetro, condivisi con il cliente |
| Stato | Sì | Pianificato, In corso, In attesa, Sospeso, Completato, Annullato, Archiviato |

**Esempio di esercizio:** per il cliente Ricchi Marine verificato, nome «Organizzazione attività», descrizione del perimetro concordato e stato Pianificato. È un esempio di titolo, non un progetto commerciale attestato.

**Dopo il salvataggio:** il progetto appare nell’elenco e nei collegamenti degli applicativi/interventi dello stesso cliente. Lo stato non registra ore, non chiude ticket e non interrompe automaticamente un contratto. **Dettagli → Modifica** aggiorna la scheda; i filtri consentono ricerca, azienda e stato.

**Errori comuni:** tentare di usare lo stato cliente Attivo, che non è uno stato progetto; scegliere un’azienda diversa in modifica, che viene rifiutata. I progetti precedentemente Attivi sono stati previsti per la conversione a In corso dalla migrazione dedicata, senza cancellare gli altri dati.

<a id="applicativi"></a>
## 4. Applicativi

**Quando e dove:** **Applicativi → Aggiungi applicativo** per descrivere il software seguito. L’amministratore compila; il cliente consulta le proprie schede con le esclusioni indicate.

| Campo | Obbligatorio | Come usarlo |
| --- | --- | --- |
| Azienda | Sì | Cliente proprietario della scheda |
| Progetto | No | Progetto della stessa azienda |
| Nome | Sì | Nome riconoscibile del software, massimo 180 caratteri |
| Descrizione | No | Funzione del software, visibile al cliente |
| Stato | Sì | Attivo, Sospeso, Archiviato |
| URL produzione | No | Indirizzo HTTP/HTTPS del servizio effettivo |
| URL staging | No | Indirizzo HTTP/HTTPS dell’ambiente di prova |
| Tecnologie utilizzate | No | Tecnologie effettivamente verificate, non supposizioni |
| Hosting / provider | No | Fornitore verificato |
| Altri ambienti | No | Nomi separati da virgola, senza ripetere produzione/staging |
| Versione / release corrente | No | Identificativo della release installata |
| Data ultimo rilascio | No | Giorno effettivo, non futuro |
| Repository Git | No; riservato admin | URL HTTP/HTTPS della pagina repository |
| Note tecniche riservate | No; riservato admin | Informazioni operative necessarie, senza segreti |

Gli URL, fino a 2048 caratteri, non ammettono credenziali incorporate, query o frammenti. Per il repository usare la pagina HTTPS, non una stringa di clonazione SSH. Password, token, chiavi e URL firmati non vanno salvati in alcun campo, nemmeno nelle note riservate.

**Esempio:** per un applicativo GED verificato, inserire il nome realmente in uso e il progetto corretto. Compilare URL, tecnologia, provider e release solo da informazioni confermate; lasciare vuoti gli altri campi.

**Dopo il salvataggio:** la scheda diventa consultabile e selezionabile negli interventi, servizi e ticket della stessa azienda. Non avvengono rilasci, verifiche degli URL o sincronizzazioni Git. Gli ambienti sono informazioni della scheda: non esiste un elenco autonomo di ambienti con credenziali o release per ciascuno.

**Errori comuni:** collegare un applicativo al progetto sbagliato dello stesso cliente → correggere il progetto; inserire un URL con token → usare un indirizzo privo di segreti; non vedere repository o note tecniche come cliente → comportamento previsto.

<a id="servizi"></a>
## 5. Servizi

**Quando e dove:** **Servizi → Aggiungi servizio**, per descrivere un servizio effettivamente concordato. Amministratore: gestione; cliente: consultazione dei propri servizi.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Azienda | Sì | Cliente del servizio |
| Applicativo | No | Software della stessa azienda a cui si riferisce |
| Nome | Sì | Nome del servizio, massimo 180 caratteri |
| Descrizione | No | Perimetro comprensibile anche al cliente |
| Stato | Sì | Attivo, Sospeso, Archiviato |

**Esempio di esercizio:** «Supporto applicativo» per Ricchi Marine, soltanto se questo servizio è realmente concordato; descrivere il perimetro verificato senza inventare SLA o coperture.

**Dopo il salvataggio:** si aggiorna l’elenco e, per i servizi attivi, la presentazione nella panoramica cliente. La scheda non attiva un canone né genera tempo: condizioni economiche in Contratti/Consuntivi, lavoro negli Interventi.

**Errori comuni:** creare un servizio pensando di aver attivato ore mensili; indicare obblighi o tempi di risposta non contrattualizzati. Correggere la descrizione e verificare separatamente il contratto.

<a id="interventi"></a>
## 6. Interventi e tempo

**Quando e dove:** **Interventi → Aggiungi intervento**, oppure **Nuovo intervento** dalla Panoramica. Il cliente consulta; solo l’amministratore registra il lavoro e il tempo.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Azienda | Sì | Cliente beneficiario |
| Progetto, Applicativo | No | Risorse dello stesso cliente, da scegliere coerentemente |
| Richiesta collegata | No | Ticket a cui risponde il lavoro |
| Categoria | Sì | Tipo di attività, da catalogo |
| Data attività | Sì | Data descrittiva dell’intervento; può differire dai singoli segmenti di lavoro |
| Titolo | Sì | Sintesi fino a 180 caratteri |
| Descrizione | No | Lavoro svolto o da svolgere, condiviso |
| Note per il cliente | No | Aggiornamento pubblico, incluso nei report |
| Note interne riservate | No | Visibili solo all’amministratore |
| Stato | Sì | Da iniziare, In corso, Completato nel modulo |
| Fatturabile | Casella | Abilita il trattamento economico del lavoro secondo l’accordo |
| Incluso nel monte ore | Casella | Classifica il lavoro come rientrante nell’accordo, se fatturabile |

**Categoria e contratto sono decisioni distinte.** Manutenzione descrive il mantenimento del software; Nuovo sviluppo descrive la realizzazione di funzionalità. Anche Nuovo sviluppo può essere incluso, se il contratto lo prevede. Cambiare categoria non approva un extra. Le due caselle sono inizialmente selezionate: verificarle prima di salvare.

| Fatturabile | Incluso nel monte ore | Effetto sulle ore |
| --- | --- | --- |
| No | Qualsiasi valore | Tempo visibile, senza consumo incluso e senza importo |
| Sì | Sì | Nei modelli con ore incluse consuma disponibilità; l’eccedenza richiede autorizzazione |
| Sì | No | Non consuma l’incluso; è extra da autorizzare |

Nel modello **A consuntivo**, il lavoro fatturabile classificato nell’accordo è valorizzato alla tariffa dell’attivazione senza consumo di ore incluse; il lavoro fuori accordo resta extra. Senza attivazione le ore non diventano automaticamente compensi fatturabili.

**Dopo Salva intervento:** si apre direttamente il dettaglio. A destra ci sono **Timer attività** e **Registra tempo**; su schermi stretti scorrere sotto le altre schede. Salvare l’intervento, anche Completato, non registra alcuna durata.

### I campi della registrazione manuale e delle correzioni

| Campo/comando | Obbligatorio | Effetto |
| --- | --- | --- |
| Inizio (Europe/Rome) | Sì | Data e ora effettive del segmento |
| Durata in minuti | Sì | Intero da 1 a 1440; quattro ore = 240 |
| Salva tempo | — | Aggiunge un segmento e aggiorna i totali |
| Correggi registrazione | — | Apre la modifica su una riga creata dallo stesso operatore |
| Motivo della correzione | Sì in correzione | Spiega la modifica, massimo 2000 caratteri |
| Salva correzione | — | Sostituisce quel segmento, incrementa revisione e conserva la traccia |

L’intero intervallo deve essere già trascorso. Lo stesso operatore non può avere sovrapposizioni, neppure su clienti differenti. Due intervalli adiacenti sono ammessi. Un mese consolidato impedisce nuove registrazioni o correzioni che lo interessano. Anche modificare un intervento con tempo consolidato viene bloccato.

### Timer

**Avvia timer** inizia un segmento. **Interrompi e salva** lo registra e mette in pausa. **Riprendi timer** apre un nuovo segmento, senza riaggiungere quelli salvati. È ammesso un timer attivo per operatore; se un altro è aperto, usare **Vai al timer attivo**. Non registrare manualmente lo stesso lavoro già misurato dal timer. Chiudere il browser non equivale a fermare il timer.

**Esempio:** intervento MarketTribe di quattro ore, categoria scelta in base al lavoro effettivo; Fatturabile e Incluso selezionati se previsti dall’accordo. Inserire 240 minuti nel dettaglio, non nel titolo.

**Controlli ed errori:** la colonna Ore dell’elenco somma tutte le registrazioni di quell’intervento; il consuntivo ripartisce invece i segmenti secondo il mese effettivo. Il filtro Mese dell’elenco usa la **Data attività**. Un intervento può quindi essere trovato in un mese diverso da quello del suo tempo. Per i totali mensili usare Consuntivi. Gli orari inesistenti al cambio dell’ora vengono rifiutati; per l’ora ripetuta controllare attentamente il segmento risultante. Le correzioni sono in minuti interi: i secondi di un timer possono essere arrotondati dal modulo, da verificare prima di salvare.

<a id="richieste"></a>
## 7. Richieste assistenza

**Quando e dove:** **Richieste assistenza → Apri una richiesta**, per segnalazioni, richieste di verifica o nuove esigenze. Amministratore e clienti abilitati possono aprirle.

| Campo | Obbligatorio | Come usarlo |
| --- | --- | --- |
| Azienda | Sì per admin | Per il cliente è determinata dal suo account |
| Applicativo | No | Software interessato, della stessa azienda |
| Oggetto | Sì | Sintesi del problema, massimo 180 caratteri |
| Descrivi la richiesta | Sì | Passaggi, risultato atteso ed effettivo; massimo 10000 caratteri |
| Stato | Sì, admin | Nuova, In valutazione, In lavorazione, In attesa del cliente, Risolta, Chiusa |
| Priorità | Sì, admin | Bassa, Normale, Alta, Urgente |

Per le richieste create da clienti, stato Nuova e priorità Normale vengono assegnati dal sistema. La priorità non promette un tempo di risposta diverso dal contratto.

**Esempio di esercizio:** per un applicativo verificato di Ricchi Marine, oggetto «Verifica comportamento segnalato» e descrizione dei passaggi effettivi. Evitare password, token e dati personali non necessari.

**Dopo Invio:** si apre il dettaglio con conversazione, stato, allegati e interventi collegati. Per aggiungere un commento è obbligatorio il testo; solo l’amministratore può selezionare **Nota interna, nascosta al cliente**. Le altre risposte sono condivise. Se configurate, partono notifiche email per gli eventi pubblici.

**Stato e chiusura:** l’amministratore usa **Aggiorna stato**; per una riapertura a Nuova occorre il motivo. Su una richiesta Risolta o Chiusa, il cliente può scegliere **Confermo la risoluzione** o **Richiedo la riapertura**, con motivo obbligatorio per riaprire. Non può imporre gli altri stati.

**Allegati:** nel riquadro del ticket, Titolo e File sono obbligatori; valgono i limiti della sezione Documenti. Il cliente abilitato può allegare solo alle richieste della propria azienda.

**Collegamento al lavoro:** l’amministratore crea un intervento scegliendo la Richiesta collegata. Ticket e commenti non consumano ore: solo le registrazioni sull’intervento alimentano il consuntivo. Non esiste conversione automatica della richiesta in lavoro fatturabile.

<a id="consuntivi"></a>
## 8. Consuntivi

**Quando e dove:** **Consuntivi**, per controllare l’accordo e il lavoro del mese, approvare l’attivazione e chiudere il periodo. L’amministratore sceglie cliente e mese; l’amministratore cliente vede solo il proprio ambito economico, se non revocato. L’utente cliente semplice non accede.

La selezione di cliente/mese aggiorna la pagina e non approva condizioni. Se non esiste attivazione, il riepilogo lo dichiara. Creare un contratto non basta ad applicarlo al mese.

### Leggere i numeri

| Indicatore | Come interpretarlo |
| --- | --- |
| Ore incluse | Disponibilità approvata del mese più eventuale riporto |
| Ore utilizzate | Tempo fatturabile incluso assorbito dalla disponibilità |
| Ore residue | Disponibilità non consumata; può comprendere il riporto |
| Ore lavorate/registrate | Tutto il tempo salvato, incluse attività non fatturabili |
| Ore extra | Tempo fuori accordo più eccedenza rispetto alla disponibilità |
| Extra autorizzati | Solo tempo effettivo e importo coperti da approvazioni valide |
| In attesa di autorizzazione | Extra esclusi dall’importo e ostacolo al consolidamento |
| Pacchetto / canone | Importo base storico dell’attivazione |
| Assistenza a consuntivo | Compenso del lavoro nell’accordo nel modello A consuntivo |
| Totale previsto | Base + assistenza a consuntivo + extra autorizzati |
| Compensi + voci separate | Totale previsto più gli elementi manuali verificati |

Per un calendario settimanale la scheda aggiunge monte settimanale, ore previste nel mese, registrate, residue ed extra. La **tariffa equivalente del canone** è un rapporto informativo; la tariffa extra storica è una condizione distinta.

### Approvare un’attivazione mensile

Solo l’amministratore apre **Approva un’attivazione mensile**.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Contratto | Sì | Attivo e valido per tutto il mese |
| Pacchetto di riferimento | No | Riferimento al catalogo; non copia automaticamente prezzo o minuti |
| Mese | Sì | Periodo da attivare, una sola attivazione per cliente/mese |
| Nome accordo | Sì | Descrizione riconoscibile, massimo 180 caratteri |
| Minuti inclusi | Sì | Intero da 0 a 1000000; con calendario viene ricalcolato dal server |
| Importo mensile (€) | Sì | Canone approvato; per il calendario deve coincidere con il contratto |
| Tariffa extra / a consuntivo (€) | Sì | Prezzo orario storico; zero se nessuna tariffa ordinaria è concordata |
| Approvo le condizioni economiche | Sì | Conferma esplicita prima di Approva e attiva |

**Dopo approvazione:** sono conservati prezzi, ore, calendario e pacchetti extra per quel mese. Non ci sono rinnovi automatici. Le modifiche successive al contratto non cambiano l’attivazione.

> **Condizioni bloccate:** non esiste un comando per modificare o cancellare dall’interfaccia un’attivazione già approvata. Controllare prima cliente, mese e cifre. Quella di novembre 2026 già approvata non va ricreata per correggere le ore.

### Voci separate

In **Gestisci voci manuali**, prima del consolidamento, sono obbligatori Descrizione, Tipo (Rivalsa previdenziale, Imposta di bollo, Altro elemento), Importo esplicito positivo e Condizioni/motivazione. Il sistema non calcola aliquote. **Aggiungi voce** la somma separatamente ai compensi; **Rimuovi voce** la elimina finché il mese è aperto. Nessuna di queste voci rappresenta un incasso o un pacchetto ore.

### Chiusura, storico ed esportazioni

**Consolida mese** richiede la casella di conferma, mese concluso, assenza di timer che interessino il periodo e assenza di ore extra non autorizzate. Conserva una fotografia definitiva dei dati economici e temporali. **Report PDF** e **Esporta CSV** sono disponibili dal riepilogo; possono essere scaricati anche prima, come provvisori. Il PDF non è una fattura.

Il CSV normale contiene attività con minuti e note pubbliche; per gli accordi settimanali aggiunge Riepilogo con unità nei nomi: `_seconds` = secondi, `_cents` = centesimi, `weekly_minutes` = minuti. Non interpretare questi numeri come ore o euro senza conversione. Le note interne sono escluse.

**Storico accordi** mostra attivazioni, ore, riporto, canone e tariffa. **Storico compensi** mostra mesi consolidati e stato amministrativo. L’amministratore usa **Registra nel registro fatture** oppure, se già collegato, **Fattura e incassi**. **Aggiorna solo riferimento storico** rimane per dati non ancora portati nel registro; non crea uno storico completo degli incassi.

**Errori comuni:** nessun residuo nonostante contratto presente → verificare l’attivazione; ore mancanti → controllare date effettive e timer; canone corretto ma extra a zero → controllare approvazione e tariffa/pacchetto storico; tentativo di secondo accordo → aprire quello esistente, non duplicare il cliente.

<a id="approvazioni"></a>
## 9. Approvazioni

**Quando e dove:** **Approvazioni**, prima di valorizzare lavori fuori accordo o oltre le ore disponibili. L’amministratore crea richieste; il cliente amministratore abilitato decide per la propria azienda.

| Campo di creazione | Obbligatorio | Significato |
| --- | --- | --- |
| Cliente | Sì | Beneficiario dell’extra |
| Richiesta collegata | No | Ticket dello stesso cliente |
| Mese | Sì | Periodo delle ore da autorizzare |
| Titolo | Sì | Sintesi fino a 180 caratteri |
| Attività e condizioni | Sì | Lavoro e accordo economico, fino a 10000 caratteri |
| Pacchetto extra storico | No | Pacchetto copiato nell’attivazione di quel cliente/mese |
| Tempo massimo (minuti) | Sì | Da 1 a 100000, entro il pacchetto se selezionato |
| Importo massimo (€) | Sì | Positivo, entro il pacchetto se selezionato |

**Dopo Crea richiesta:** lo stato è In attesa; non sono aggiunte ore o somme ai compensi. Nella decisione sono obbligatorie scelta Approvo/Non approvo e conferma. La nota è facoltativa per il cliente; per l’amministratore è obbligatorio un **riferimento all’autorizzazione esterna**. Non è possibile votare due volte o cambiare una decisione dall’interfaccia.

**Esempio:** dopo avere attivato le condizioni MarketTribe, selezionare il pacchetto storico 10 ore / 130 €, tempo massimo 600 minuti e importo massimo 130 €. Un’approvazione non addebita il massimale: due ore effettive valgono 26 €, entro i limiti. La durata autorizzata non aumenta il monte ore incluso del canone.

Senza pacchetto si applicano tariffa extra storica e massimali cumulativi delle approvazioni ordinarie. Con i pacchetti, ciascuno conserva prezzo e limiti; il conteggio usa prima le autorizzazioni ordinarie, poi i pacchetti in ordine di creazione, senza contare la stessa ora due volte. Lavoro non fatturabile non produce extra.

**Errori comuni:** pacchetto di un mese diverso → selezionare l’attivazione corretta; prezzo del contratto cambiato → le condizioni dell’attivazione restano storiche; zero tariffa ordinaria → non autorizza valorizzazioni ordinarie, scegliere un pacchetto con prezzo proprio se concordato; decisione già registrata o mese consolidato → non forzare una seconda decisione.

<a id="contratti"></a>
## 10. Contratti

**Quando e dove:** **Contratti → Aggiungi contratto**, per descrivere condizioni valide per un periodo. L’amministratore gestisce, il cliente amministratore con permesso economico consulta. Il contratto firmato è un documento separato da caricare in archivio.

| Campo | Obbligatorio | Come compilarlo |
| --- | --- | --- |
| Azienda, Nome | Sì | Cliente e titolo dell’accordo |
| Modello economico | Sì | Pacchetto a ore, A consuntivo, Canone fisso |
| Valido dal | Sì | Inizio validità |
| Valido fino al | No | Fine, non precedente all’inizio |
| Importo mensile (€) | Sì | Canone o prezzo base; zero per A consuntivo |
| Tariffa oraria extra / a consuntivo (€) | Sì | Condizione ordinaria degli extra o dell’assistenza a consumo; zero se non concordata |
| Minuti inclusi | Sì | Monte mensile ordinario; zero per A consuntivo. Il calendario opzionale prevale nelle nuove attivazioni |
| Monte ore settimanale (minuti) | No | Da 1 a 10080; abilita la distribuzione settimanale |
| Giorni lunedì–domenica | Se calendario | Minuti per giorno, da 0 a 1440; somma uguale al monte settimanale |
| Pacchetti extra | No | Fino a dieci righe; ciascuna completa di Nome, Durata in minuti e Prezzo in euro (due decimali) |
| Consenti riporto delle ore residue | Casella | Abilita il riporto secondo la chiusura del mese precedente |
| Attività incluse | No | Perimetro contrattuale da consultare prima di classificare gli interventi |
| Attività escluse | No | Lavori da trattare separatamente |
| Condizioni per gli extra | No | Condizioni e modalità di autorizzazione |
| Stato | Sì | Attivo, Sospeso, Archiviato |

**Scelta del modello:** Pacchetto a ore e Canone fisso possono prevedere ore incluse e calendario; A consuntivo richiede canone e minuti inclusi zero e non ammette calendario settimanale. Il calendario usa le date reali del mese: festività, ferie e assenze non vengono sottratte automaticamente.

**Esempio:** MarketTribe, Canone fisso 700 €, 960 minuti settimanali e 240 per ciascun giorno lunedì–giovedì. La tariffa extra ordinaria va presa dall’accordo: non ricavarla dividendo 700 € per le ore. Se si autorizzano soltanto pacchetti, zero nel campo tariffa ordinaria non impedisce di usare il loro prezzo separato.

**Dopo Salva contratto:** l’accordo appare tra quelli disponibili per nuove attivazioni, se attivo e valido per l’intero mese. Non viene approvato automaticamente alcun mese e nessun contratto viene firmato dal portale. Per disabilitare il calendario svuotare il monte settimanale e azzerare tutti i giorni. Per rimuovere un pacchetto svuotare tutti i campi della riga.

**Riporto:** per riportare ore occorrono riporto previsto nelle condizioni storiche e mese precedente consolidato prima dell’attivazione successiva. Un’approvazione extra o la modifica successiva del contratto non aggiunge retroattivamente riporto.

**Errori comuni:** 16 inserito al posto di 960 → si stanno confondendo ore e minuti; per 130 € nel prezzo extra usare 130.00; non inserire 13000; somma giorni diversa dal monte → correggere la distribuzione; modificare il contratto per rettificare novembre approvato → lo storico non cambia, seguire la procedura controllata in [ADMIN](ADMIN.md#calendario-e-storico-limiti-e-rettifiche-controllate).

<a id="documenti"></a>
## 11. Documenti

**Quando e dove:** **Documenti**, per contratti firmati esternamente, preventivi, materiale tecnico, report e logo. L’amministratore pubblica; i clienti vedono soltanto i propri documenti condivisi. I caricamenti cliente si effettuano dal dettaglio delle richieste, non dall’archivio generale.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Cliente | Sì nel caricamento generale | Azienda destinataria |
| Categoria | Sì | Contratto, Allegato tecnico, Preventivo, Report interventi, Documentazione servizio, Logo azienda |
| Contratto associato | No | Accordo della stessa azienda |
| Nuova versione di | No | Documento precedente della stessa azienda; lasciare Nuovo documento per iniziare una serie |
| Titolo | Sì | Nome leggibile fino a 180 caratteri |
| File | Sì | PDF, PNG/JPEG, TXT o CSV; limite indicato nel modulo, predefinito 10 MB |
| Visibile al cliente | Casella, admin | Se attiva condivide il file; deselezionare per archivio interno |

**Esempio:** caricare il contratto effettivamente firmato con Ricchi Marine come categoria Contratto e collegarlo all’accordo corretto. Il titolo può descrivere il documento, senza attribuirgli una firma digitale generata dall’Hub.

**Dopo Carica documento:** il file resta privato e appare nell’elenco con azienda, categoria, versione, data, dimensione e pulsante **Scarica**. Una nuova versione mantiene le precedenti; non le sovrascrive. Il logo deve essere PNG/JPEG e condiviso per essere mostrato nella panoramica cliente. Gli allegati da ticket conservano il collegamento alla richiesta.

**Errori comuni:** file troppo grande → ridurre il file senza perdere contenuti necessari; estensione ammessa ma tipo non valido → esportarlo nel formato corretto; collegamento ad altro cliente → scegliere il documento/contratto corretto; visibilità lasciata attiva su materiale interno → verificarla prima del caricamento. Non è presente un modulo generale per correggere metadati o cancellare singoli documenti: non descrivere una nuova versione come rimozione di quella precedente.

L’archivio non mostra una barra filtri per categoria/cliente: i collegamenti dal cliente possono aprire elenchi già limitati all’azienda. Non aspettarsi un selettore di filtro inesistente nella schermata.

<a id="accessi"></a>
## 12. Referenti e accessi

**Quando e dove:** **Referenti e accessi**, per creare accessi nominativi e limitarli. L’amministratore globale opera sui clienti; un amministratore cliente abilitato gestisce soltanto utenti semplici della propria azienda.

| Campo invito | Obbligatorio | Significato |
| --- | --- | --- |
| Nome e cognome | Sì | Nome visualizzato, massimo 100 caratteri |
| Email | Sì | Indirizzo valido e univoco, massimo 180 caratteri |
| Username | No | Se scelto: 3–64 lettere ASCII, numeri, punti, trattini, underscore; primo carattere lettera/numero, univoco e normalizzato in minuscolo |
| Cliente | Sì per admin | Per l’amministratore cliente è determinato dall’account |
| Ruolo | Sì | Utente cliente oppure, solo per admin globale, Amministratore cliente |

**Esempio di compilazione:** nome e email reali del referente verificato di Ricchi Marine; lasciare username vuoto per farlo assegnare. Non usare un account condiviso tra persone.

**Dopo Crea accesso e invia invito:** viene creato l’utente e richiesta la spedizione del link per scegliere la password. Non si sceglie né si invia una password in chiaro dal modulo. Verificare la ricezione: il messaggio del portale non sostituisce la verifica del servizio email. I Super Admin non si creano da questo modulo; il primo accesso amministrativo richiede la procedura di setup descritta in README/ADMIN.

### Gestire gli accessi esistenti

Aprire **Gestisci autorizzazioni** sulla persona:

- **Accesso: Abilitato/Disabilitato** è obbligatorio. Disabilitato blocca l’account.
- Le caselle **Disabilita Richieste assistenza / Documenti / Consuntivi e contratti / Approvazioni / Gestione referenti** sono revoche facoltative. Spuntarle toglie la capacità, non la concede.
- **Aggiorna accessi** salva e revoca le sessioni memorizzate della persona; i nuovi controlli valgono al rientro.
- **Invia recupero password** richiede una nuova email per impostarla; non comunica quella precedente.

Non è consentito modificare il proprio accesso da questo modulo, né gestire un Super Admin. Un amministratore cliente non può gestire un altro amministratore cliente. Non esiste qui un modulo per cambiare ruolo, email o username già assegnati; per lo username la procedura tecnica è in ADMIN.

**Errori comuni:** email/username già usati → verificare l’account esistente; invito non ricevuto → controllare indirizzo, spam e configurazione/consegna email; menu mancante → controllare ruolo e revoche, non creare un secondo account per aggirarle.

<a id="catalogo"></a>
## 13. Catalogo pacchetti

**Quando e dove:** **Pacchetti** nel menu apre **Catalogo pacchetti**. Solo l’amministratore gestisce i riferimenti mensili riutilizzabili.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Nome | Sì | Denominazione fino a 180 caratteri |
| Minuti inclusi | Sì | Monte indicativo, intero da 0 a 1000000 |
| Prezzo indicativo (€) | Sì | Importo in euro, anche zero se appropriato |
| Disponibile | Casella | Se attiva, rende il riferimento selezionabile nelle nuove attivazioni |

**Esempio di esercizio:** creare un nome descrittivo e durata/prezzo ricavati da un’offerta verificata. Light/Standard/Plus/Extended iniziali sono indicativi: non sono prezzi automaticamente validi per GED Group o altri clienti.

**Dopo Salva pacchetto:** aggiorna il catalogo. Non assegna clienti, non attiva mesi e non cambia prezzi approvati. Anche selezionando un riferimento nell’attivazione, occorre compilare esplicitamente prezzo, minuti e tariffa.

**Errore comune:** usare questo catalogo per comprare dieci ore extra del contratto MarketTribe. I pacchetti extra personalizzati sono nelle righe del **Contratto**, diventano storici con l’attivazione e richiedono **Approvazione**: sono un percorso distinto.

<a id="categorie"></a>
## 14. Categorie

**Quando e dove:** **Categorie**, per mantenere un vocabolario comune del tipo di lavoro. Gestione solo amministratore; scelta della categoria nel modulo intervento.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Nome | Sì | Unico nel catalogo, massimo 180 caratteri |
| Attività di manutenzione | Casella | Descrive la natura della categoria, senza imporre l’addebito o l’inclusione |

**Esempio:** selezionare **Nuovo sviluppo** sull’intervento che realizza funzionalità nuove; indicare separatamente Fatturabile e Incluso nel monte ore secondo contratto. Per manutenzione scegliere la categoria effettivamente pertinente.

**Dopo il salvataggio:** il catalogo diventa disponibile nei menu e filtri degli interventi. Non vengono create registrazioni, approvazioni o compensi. La modifica della categoria non riclassifica da sola il trattamento economico storico degli interventi.

**Errori comuni:** pensare che «Fuori manutenzione» significhi necessariamente «Fuori contratto»; duplicare una categoria perché non è selezionata l’azienda corretta nel resto del modulo. Le categorie sono condivise dal catalogo, non prezzi per singolo cliente. Il seeding categorie già eseguito non deve essere ripetuto in produzione per usare la guida.

<a id="registro"></a>
## 15. Registro attività

**Quando e dove:** **Registro attività**, per ricostruire creazioni, modifiche, decisioni, correzioni e download tracciati. È riservato all’amministratore globale.

Non si compila alcun campo. Le righe mostrano tipo e identificativo della risorsa, evento, data/ora, identificativo dell’operatore e cliente. **Dettagli della modifica** apre i valori Prima e Dopo, quando presenti. I numeri sono identificativi di record, non codici fiscali o importi; i nomi tecnici dei campi possono differire dalle etichette dei moduli. Le date sono presentate in Europe/Rome.

**Esempio:** dopo una correzione di incasso controllare l’evento InvoicePayment e confrontare importo precedente, nuovo importo, revisione e motivo. Il dettaglio fattura offre una Tracciabilità limitata a quella fattura e ai suoi incassi.

**Effetti e limiti:** la consultazione non modifica i dati e non permette annullamenti. Il registro non è un backup: conserva gli eventi previsti dal sistema, non autorizza un ripristino dall’interfaccia. Non ha un form di ricerca/filtro in questa versione; usare paginazione e, per fatture, la tracciabilità del dettaglio.

**Errore comune:** tentare di «ripristinare Prima» cliccando sul dato. Le correzioni vanno fatte dal modulo autorizzato della risorsa, con le regole applicabili e un motivo.

<a id="fatture"></a>
## 16. Fatture e incassi

**Quando e dove:** **Fatture e incassi**, per registrare documenti emessi in Aruba e riconciliare il denaro ricevuto. Sezione disponibile solo all’amministratore globale. Il cliente amministratore vede lo stato amministrativo del proprio consuntivo, non questo registro o le note bancarie.

### Registrare e correggere la fattura

Usare **Registra fattura esterna** oppure il collegamento dallo Storico compensi in Consuntivi.

| Campo | Obbligatorio | Significato |
| --- | --- | --- |
| Cliente | Sì alla creazione | Intestatario verificato; non modificabile dopo |
| Consuntivo | No, alla creazione | Mese consolidato dello stesso cliente; collegamento non modificabile dopo |
| Numero fattura | Sì | Numero emesso esternamente, massimo 100 caratteri |
| Data emissione | Sì | Data del documento, non futura |
| Totale fattura (€) | Sì | Totale effettivo positivo, fino a 1.000.000 €, massimo due decimali |
| Scadenza | No | Data non precedente all’emissione |
| Descrizione | No | Riferimento comprensibile al documento |
| Note amministrative riservate | No | Informazioni per chi riconcilia, non visibili ai clienti |
| Conferma incasso storico | Solo se consuntivo già Pagato | Conferma esplicita del totale incassato e della data già presente, dopo verifica |
| Motivo correzione | Sì in modifica | Spiega la rettifica da **Correggi fattura** |

**Dopo registrazione:** si apre il dettaglio con totale, incassato, residuo, percentuale e storico. Non viene emessa una fattura elettronica, incassato denaro né aggiunto compenso al consuntivo. La fattura può essere autonoma o avere importo diverso dal compenso del mese: inserire il documento reale. Si ammette una fattura per consuntivo e un consuntivo per fattura; non sono gestite ripartizioni tra più mesi.

Il registro rifiuta lo stesso numero per cliente e anno di emissione, ignorando maiuscole e spazi esterni. Se esiste un riferimento storico coincidente, occorre collegare il consuntivo corretto; non creare un duplicato autonomo. Se più consuntivi riportano lo stesso riferimento, riconciliare prima l’anomalia. Un consuntivo già Pagato richiede una conferma aggiuntiva prima di riportare il saldo storico nel registro: nessuna importazione avviene al solo aggiornamento del software.

**Correggi fattura** richiede motivo e controllo revisione; il totale non può scendere sotto gli incassi attivi. Non esiste pulsante per cancellare una fattura, cambiarne cliente o aggiungere un consuntivo dopo la creazione. Verificare questi dati prima di salvare; gli errori di intestazione richiedono valutazione amministrativa dedicata.

### Registrare e correggere gli incassi

| Campo/comando | Obbligatorio | Significato |
| --- | --- | --- |
| Importo (€) | Sì | Somma effettivamente attribuita alla fattura, positiva e non oltre il residuo |
| Data incasso effettiva | Sì | Data reale, non futura; ammessi acconti anteriori alla fattura |
| Metodo | No | Ad esempio il metodo realmente usato, fino a 100 caratteri |
| Riferimento operazione | No | Riferimento riconciliabile, fino a 180 caratteri; non riutilizzabile su un incasso attivo della stessa fattura |
| Note | No | Contesto amministrativo, senza credenziali o dati non necessari |
| Conferma operazione distinta | Solo per apparenti duplicati | Casella e motivazione per due incassi diversi con stessa data/importo |
| Motivo correzione/annullamento | Sì in correzione | Perché si cambia una registrazione |
| Annulla mantenendo lo storico | Casella in correzione | Esclude l’incasso dai totali senza eliminarne la traccia |

**Registra incasso** aggiorna totale incassato, residuo e percentuale. Un doppio invio identico non duplica il pagamento. Un importo/data coincidente con un’altra riga richiede verifica e conferma motivata; lo stesso riferimento operazione non è un modo per forzare il duplicato. Le eccedenze e gli importi negativi vengono rifiutati.

Per una correzione aprire **Storico incassi → Correggi o annulla questo incasso**, modificare i dati, inserire motivo e salvare. Per annullare spuntare la casella dedicata lasciando i valori originali nel modulo. Una riga annullata resta visibile e non può essere riattivata; se occorre, inserire una nuova registrazione verificata. Il controllo revisione impedisce di sovrascrivere modifiche concorrenti. **Tracciabilità** mostra autore, data e valori prima/dopo.

### Stati e filtri

| Stato/segnalazione | Condizione |
| --- | --- |
| Da incassare | Nessun incasso attivo |
| Parzialmente pagata | Incassato positivo, inferiore al totale |
| Pagata | Incassato uguale al totale |
| Scaduta | Residuo positivo e scadenza superata; può accompagnare il parziale |

I filtri Cliente, Pagamento, Emissione dal/Al si applicano con **Filtra**. Gli indicatori aggregati rispettano questi filtri. Il periodo riguarda la **data emissione**, non la data degli incassi: il registro non è un rendiconto bancario per periodo di valuta.

**Esempio:** documento da 4.800 €, primo incasso 1.300 € → residuo 3.500 € e 27,08% incassato. Il collegamento a GED Group è soltanto l’ipotesi del caso d’uso: prima verificare l’intestatario come nel [tutorial D](#tutorial-d).

**Effetto sul consuntivo collegato:** Fatturato senza incassi, Parzialmente pagato con acconti e Pagato al saldo. La data di pagamento completo resta vuota fino al saldo e poi è la più recente degli incassi attivi. Una correzione può riaprire il saldo e svuotarla. Il vecchio modulo dei riferimenti non può sovrascrivere una fattura del registro; i compensi consolidati restano invariati.

<a id="entrate"></a>
## 17. Entrate e accantonamenti

**Quando e dove:** menu Gestione → **Entrate e accantonamenti**, esclusivamente per il **Super Admin**. Un riepilogo è presente anche in Panoramica e segue il mese selezionato. Non è visibile ai clienti, neppure agli amministratori cliente.

La pagina usa soltanto gli incassi attivi del registro Fatture e incassi. Ogni acconto o saldo conta una volta, alla sua **data effettiva**, anche se la fattura è stata emessa in un altro mese o dopo l’acconto. Rettifiche di data/importo e annullamenti aggiornano il riepilogo; lo storico rimane nel registro. Nessun pagamento nuovo viene creato da questa pagina.

| Indicatore | Significato |
| --- | --- |
| Incassi lordi effettivi | Somma degli incassi non annullati la cui data effettiva ricade nel periodo |
| Accantonamento stimato | Percentuale prudenziale configurata, inizialmente 30%, sugli incassi effettivi |
| Disponibile stimato | Incassi meno accantonamento stimato; non è il saldo bancario né il netto fiscale effettivo |
| Totale fatturato | Somma delle fatture del registro **emesse nel periodo**; ogni fattura conta una sola volta |
| Crediti ancora da incassare | Residuo delle stesse fatture emesse nel periodo, sottraendo gli incassi attivi fino all’ultimo giorno selezionato, inclusi eventuali acconti precedenti |

**Esempio fittizio:** fattura 4.800 €, incasso effettivo 1.300 €, percentuale 30% → accantonamento 390 €, disponibile stimato 910 €, residuo 3.500 €, selezionando un periodo che include emissione e incasso. Selezionando il solo mese successivo all’emissione l’incasso conta comunque, mentre fatturato e relativi crediti seguono la data di emissione. Per il quadro complessivo scegliere **Tutto lo storico**.

### Filtri, ripartizione e andamento

1. Selezionare **Periodo**: Mese, Anno, Personalizzato oppure Tutto lo storico.
2. Per Mese compilare Mese; per Anno compilare Anno; per Personalizzato compilare entrambi Dal e Al. I filtri mese/anno/personalizzato consentono date dal 1900 al 2100. Le date sono civili Europe/Rome, estremi inclusi. Tutto lo storico comprende tutte le date presenti, oltre alla data corrente.
3. Scegliere un **Cliente**, oppure Tutti i clienti: sono inclusi anche clienti sospesi o archiviati con dati registrati. Premere **Filtra**. **Azzera** torna al mese corrente e a tutti i clienti.
4. Consultare la ripartizione per cliente e l’andamento mensile/annuale con importi e barre. I mesi senza incassi sono a zero; il primo e l’ultimo anno possono rappresentare soltanto la parte coperta dal periodo personalizzato.
5. **Esporta CSV** conserva gli stessi filtri e la percentuale corrente. Contiene metadati, totale, clienti, mesi e anni, con colonne monetarie in **centesimi interi**, separatore `;`. Non sommare tra loro sezioni che rappresentano gli stessi incassi.

I vecchi riferimenti fattura e gli stati Pagato nei consuntivi **non generano incassi**. Se non sono collegati al registro, vengono segnalati come **non riconciliati** e restano fuori dai totali; la segnalazione segue la data fattura storica, oppure il mese del consuntivo quando manca la data. Aprire i consuntivi e verificare i documenti prima di collegare la fattura e confermare eventuali movimenti storici. Non sono importati importi dai compensi previsti, dalle voci manuali o da altri stati amministrativi.

Gli importi sono calcolati in centesimi interi. Ogni accantonamento visualizzato viene arrotondato al centesimo, con mezzo centesimo verso l’alto; la somma delle stime per cliente o mese può differire di qualche centesimo dalla stima sul totale. La percentuale è una scelta prudenziale dell’amministratore, **non un calcolo fiscale definitivo della partita IVA forfettaria**.

<a id="impostazioni"></a>
## 18. Impostazioni amministrative

Solo il Super Admin può aprire **Impostazioni amministrative**. Inserire **Percentuale di accantonamento (%)** tra 0 e 100, con massimo due decimali, per esempio `30.00` o `27.55`; premere **Salva impostazioni**. Il valore iniziale è **30%** e vale per tutti i clienti.

La modifica è salvata e tracciata nel Registro attività. Le viste e i CSV, anche dei periodi passati, usano la percentuale attuale: si tratta di una simulazione prudenziale, non di un accantonamento contabilizzato. Fatture, incassi, attivazioni e snapshot economici storici non vengono modificati. Non sono gestiti versamenti fiscali o prelievi effettivi.

<a id="tutorial-a"></a>
## A. Inserire un nuovo cliente e organizzare il lavoro

**Prima di iniziare:** raccogliere ragione sociale, dati fiscali disponibili, contatti e perimetro reale del rapporto. Cercare il nome in Clienti con **Azzera** per includere anche sospesi e archiviati. L’esempio usa Ricchi Marine come riferimento organizzativo, non come autorizzazione a creare un duplicato reale.

1. Aprire **Clienti → Aggiungi cliente**.
2. Inserire ragione sociale verificata, identificativo URL univoco e Stato Attivo. Aggiungere i soli dati fiscali/contatti disponibili. Il testo Referente non crea un account.
3. Premere **Salva cliente**. Nell’elenco cercare la nuova voce e aprire **Dettagli** per ricontrollare i dati.
4. Aprire **Progetti → Aggiungi progetto**. Scegliere la stessa Azienda, inserire un nome descrittivo del progetto concordato, descrizione e stato Pianificato o In corso secondo la realtà. Salvare.
5. Aprire **Applicativi → Aggiungi applicativo**. Selezionare Azienda, il progetto appena creato, il nome verificato e lo stato appropriato. Compilare URL e informazioni tecniche disponibili; non inventare provider, versione o repository. Salvare e controllare il dettaglio.
6. Se esiste un servizio concordato, aprire **Servizi → Aggiungi servizio**, scegliere Azienda ed eventuale Applicativo, inserire nome, descrizione e stato. Salvare. Questo passaggio non crea un canone.
7. Per disciplinare il compenso, creare separatamente il contratto e approvare il mese seguendo le sezioni Contratti e Consuntivi. Se l’accordo non è ancora verificato, non approvare importi provvisori pensando di modificarli dopo.
8. Aprire **Documenti**, selezionare il cliente, la categoria adatta, l’eventuale Contratto associato e il titolo. Scegliere il file effettivo, controllare **Visibile al cliente** e premere **Carica documento**.
9. Per il logo usare categoria Logo azienda e un PNG/JPEG condiviso. Per una versione successiva del contratto scegliere **Nuova versione di**, senza caricarla come documento scollegato se deve continuare la stessa serie.
10. Creare gli account nominativi soltanto dopo la verifica dell’azienda, con il [tutorial E](#tutorial-e). Controllare dal ruolo cliente i documenti effettivamente condivisi, senza comunicare credenziali amministrative.

**Risultato atteso:** l’azienda ha una scheda, un progetto e le risorse collegate coerenti. Nessun tempo o pagamento è stato creato da questi passaggi. Per il primo lavoro serve un intervento; per il primo canone serve un’attivazione esplicitamente approvata.

<a id="tutorial-b"></a>
## B. Gestire la collaborazione continuativa MarketTribe

### B1. Verificare il cliente e predisporre il contratto

1. In **Clienti**, cercare MarketTribe e l’eventuale JungleTeam senza modificare nulla. Confrontare identificativi, ragioni sociali e dati fiscali con il contratto firmato. Se non è chiaro chi sia la controparte, fermare l’associazione commerciale e richiedere i documenti: nomi simili o rapporto storico non provano che siano lo stesso soggetto.
2. Aprire il contratto corretto, oppure crearne uno soltanto se manca e l’accordo è verificato. Scegliere **Canone fisso**, cliente corretto e date che coprano interamente il mese da attivare.
3. Inserire **Importo mensile = 700.00 €**. Il canone è lordo come da caso fornito: il portale non determina ritenute, imposte o netto da pagare.
4. Nel campo **Monte ore settimanale (minuti)** inserire **960**. Compilare **240** per lunedì, martedì, mercoledì e giovedì; zero per venerdì, sabato e domenica.
5. Per un nuovo accordo settimanale il campo ordinario **Minuti inclusi** può restare a zero: il mese verrà calcolato dal calendario. Se si sta modificando un vecchio contratto, non cambiare altri valori storici senza necessità; l’attivazione già approvata resta comunque invariata.
6. Compilare **Tariffa oraria extra / a consuntivo** solo con una tariffa effettivamente concordata. Non dedurla dal canone: i pacchetti forniti hanno prezzi propri. Se l’accordo prevede solo tali pacchetti e nessuna tariffa ordinaria, usare zero.
7. Descrivere attività incluse, escluse e condizioni extra sulla base dell’accordo sottoscritto. Scegliere il riporto solo se realmente previsto, non per correggere un residuo inatteso.
8. Compilare le condizioni extra:

   | Nome indicativo | Durata da inserire (minuti) | Prezzo da inserire (€) | Equivalente |
   | --- | ---: | ---: | --- |
   | 10 ore | 600 | 130.00 | 130 € |
   | 20 ore | 1200 | 234.00 | 234 € |
   | 30 ore | 1800 | 315.00 | 315 € |

9. Salvare il contratto. Aprire il dettaglio e ricontrollare calendario e prezzi; caricare il documento firmato in Documenti, se disponibile.

### B2. Attivare il mese senza riscrivere lo storico

1. Aprire **Consuntivi**, scegliere il cliente verificato e il mese da preparare.
2. Controllare lo **Storico degli accordi**. **Se novembre 2026 è già approvato, non effettuare una nuova attivazione né tentare una correzione tramite il contratto.** Il valore storico resta quello approvato; consultare la procedura controllata in ADMIN se occorre rettificarlo.
3. Per un mese non ancora attivato, aprire **Approva un’attivazione mensile** e scegliere il contratto settimanale. Il menu riporta le ore previste per il mese scelto nel filtro principale.
4. Inserire un nome accordo riconoscibile, lo stesso mese, **700.00** come importo e la tariffa extra concordata. Il campo Minuti inclusi è presente, ma per il calendario il valore verrà ricalcolato dal server. Il catalogo mensile di riferimento è facoltativo e non sostituisce i pacchetti extra del contratto.
5. Verificare i valori attesi: novembre 2026 **68 ore / 4080 minuti**, dicembre 2026 **76 ore / 4560 minuti**, febbraio 2027 **64 ore / 3840 minuti**. Il canone è sempre 700 €.
6. Spuntare la conferma e premere **Approva e attiva**. Verificare nel riepilogo e nello storico che ore e canone corrispondano. Ripetere ogni mese futuro: non esiste rinnovo automatico.

### B3. Capire le ore e gestire gli extra

| Termine | Nell’esempio |
| --- | --- |
| Monte settimanale concordato | 16 ore; definisce la distribuzione ordinaria |
| Previste nel mese | Date lunedì–giovedì del mese × 4 ore; novembre 2026 ha 17 di quelle giornate, quindi 68 ore |
| Media teorica | 16 × 52 / 12 = 69 ore e 20 minuti; non è il monte del singolo mese |
| Disponibilità inclusa | Ore approvate nel mese più eventuale riporto contrattuale già determinato |
| Lavorate | Segmenti realmente registrati, anche non fatturabili |
| Utilizzate | Parte del lavoro fatturabile incluso assorbita dalla disponibilità |
| Residue | Disponibilità ancora utilizzabile; non aumenta perché si approva un extra |
| Extra | Attività escluse dall’accordo più eccedenza rispetto alla disponibilità |

1. Per ogni lavoro creare un intervento e registrare i segmenti come nel tutorial C.
2. In **Consuntivi**, scegliere il mese effettivo del lavoro. Se l’attivazione ha davvero 68 ore, non c’è riporto e sono state registrate quattro ore fatturabili incluse, le residue diventano **64 ore**. Se l’attivazione storica ha condizioni diverse, valgono quelle, non questo risultato teorico.
3. Prima di valorizzare extra, aprire **Approvazioni** e creare la richiesta del mese corretto. Selezionare il pacchetto storico appropriato, per esempio 600 minuti / 130 €; indicare attività e massimali.
4. Ottenere la decisione del cliente amministratore oppure registrare l’autorizzazione esterna con riferimento obbligatorio. Una richiesta In attesa non autorizza compensi.
5. Registrare le ore effettive con classificazione coerente. Due ore fuori accordo, coperte dal pacchetto 10 ore / 130 € e da massimali sufficienti, generano **26 €** extra. Il canone rimane 700 €: non si sostituisce con 726 € nel contratto, il riepilogo distingue base ed extra.
6. Se manca autorizzazione sufficiente, la parte scoperta resta in attesa ed esclusa dal totale. Non aumentare la tariffa o il tetto senza accordo per far sparire l’avviso.

<a id="tutorial-c"></a>
## C. Creare un intervento e registrare quattro ore

### C1. Preparare l’intervento

1. Aprire **Interventi → Aggiungi intervento**.
2. Scegliere Azienda ed eventuali progetto, applicativo e richiesta. Controllare che descrivano lo stesso lavoro per lo stesso cliente.
3. Inserire Data attività e un titolo comprensibile, per esempio «Attività concordata della giornata», completando la descrizione con il lavoro reale.
4. Scegliere la categoria: manutenzione se si sta mantenendo o correggendo il funzionamento, Nuovo sviluppo se si realizzano funzionalità nuove. Non usare la categoria per decidere il prezzo.
5. Controllare **Fatturabile**. Se il lavoro è gratuito/non fatturabile, deselezionare: le ore saranno visibili senza consumare il monte né produrre compenso.
6. Controllare **Incluso nel monte ore**. Se lo sviluppo rientra nel contratto, lasciarlo selezionato anche con categoria Nuovo sviluppo. Deselezionarlo soltanto per lavoro effettivamente fuori accordo; la sua valorizzazione richiederà autorizzazione.
7. Selezionare lo stato del lavoro. Aggiungere note pubbliche o interne solo nei campi appropriati.
8. Premere **Salva intervento**. Si apre il dettaglio: il salvataggio dell’anagrafica non equivale a quattro ore di lavoro registrate.

### C2. Inserire manualmente quattro ore già lavorate

1. Nel dettaglio cercare **Registra tempo**, a destra su desktop o più in basso su telefono.
2. In **Inizio (Europe/Rome)** scegliere il giorno effettivo e, per esempio, le **09:00** di una giornata già trascorsa.
3. Inserire **240** in Durata in minuti. L’intervallo risultante è 09:00–13:00. Usare l’esempio solo se è quello realmente lavorato e l’intervallo è interamente passato.
4. Verificare che non esistano registrazioni dello stesso operatore che coprono quelle ore, neppure su un altro cliente, e che non ci sia un timer sovrapposto.
5. Premere **Salva tempo** una volta e controllare il messaggio. La nuova riga compare in **Registrazioni di tempo**, con autore, origine manuale, revisione e durata **4,00 h**.
6. Se il salvataggio viene rifiutato, leggere l’errore: un’interferenza con altro lavoro va corretta sul dato sbagliato, non aggirata spostando orari veri.

### C3. Usare il timer al posto dell’inserimento manuale

1. Nel dettaglio dell’intervento premere **Avvia timer** al momento di iniziare.
2. Quando si interrompe il lavoro premere **Interrompi e salva**. La durata del segmento compare nelle registrazioni. La pausa non consuma tempo.
3. Tornando al lavoro premere **Riprendi timer**. Fermarlo di nuovo alla fine. Due segmenti di due ore producono quattro ore complessive; la pausa tra loro non viene conteggiata.
4. Se il portale segnala un timer su un’altra attività, aprire quel timer e fermarlo prima di iniziare il nuovo.
5. Non aggiungere poi un manuale di quattro ore sullo stesso intervallo: si registrerebbe due volte lo stesso lavoro e il sistema rifiuterebbe la sovrapposizione.
6. Prima di chiudere la giornata o il mese, verificare che il timer sia fermo. Un timer dimenticato può generare segmenti molto lunghi quando viene fermato; ricostruire e correggere il tempo reale prima del consolidamento.

### C4. Correggere una registrazione

1. Individuare la riga in **Registrazioni di tempo** e aprire **Correggi registrazione**. L’opzione compare solo all’amministratore autore della riga.
2. Modificare inizio e/o minuti, senza sovrapporre altri segmenti. Per sostituire tre ore con quattro, inserire 240 minuti: non aggiungere una nuova riga da quattro ore.
3. Compilare il motivo, per esempio descrivendo la verifica effettivamente fatta sull’orario. Non usare un testo fittizio come prova del lavoro.
4. Premere **Salva correzione**. Il totale usa il nuovo segmento al posto del vecchio e la revisione aumenta. Lo storico della modifica rimane nel Registro attività.
5. Se la revisione non è più attuale, ricaricare e confrontare la riga prima di correggerla di nuovo. Se il mese è consolidato, non esiste una riapertura ordinaria dall’interfaccia.

### C5. Verificare il consuntivo

1. Aprire **Consuntivi**, scegliere la stessa azienda e il mese in cui ricade l’intervallo effettivo.
2. Controllare Ore lavorate e Ore utilizzate. Quattro ore fatturabili incluse devono aumentare il lavoro e consumare disponibilità, se c’è un accordo con ore incluse.
3. Controllare le residue e l’eventuale avviso extra. Se il lavoro era non fatturabile, il lavoro totale aumenta ma le incluse non vengono consumate. Se era fuori accordo, controllare gli extra e la loro approvazione.
4. Per un intervallo a cavallo tra mesi, verificare entrambi i consuntivi: la durata viene divisa al confine del mese in Europe/Rome.
5. Scaricare un PDF di controllo, se serve. Se l’elenco interventi mostra un mese diverso, ricordare la distinzione fra Data attività descrittiva e date delle registrazioni.

<a id="tutorial-d"></a>
## D. Registrare una fattura GED Group, l’acconto e il saldo

**Premessa obbligatoria:** questo è il caso numerico richiesto, non un’attestazione dell’intestatario. Prima di selezionare GED Group verificare sul documento Aruba la ragione sociale e i dati fiscali. Se l’intestatario è diverso, non associare la fattura a GED Group per comodità e non rinominare un cliente. Numero, date, scadenza e riferimento bancario non sono forniti dall’esempio: usare solo quelli reali.

### D1. Registrare il documento esterno

1. Verificare che la fattura sia già stata emessa in Aruba. Il PDF del consuntivo Hub non la sostituisce.
2. Aprire **Fatture e incassi** e cercare il cliente verificato. Controllare che il numero non sia già registrato; verificare anche gli eventuali riferimenti nello Storico compensi.
3. Se il documento si riferisce a un consuntivo specifico non ancora collegato, aprire da quel mese **Registra nel registro fatture**. Altrimenti usare **Registra fattura esterna** e lasciare Consuntivo vuoto.
4. Scegliere cliente corretto, numero e data reali, **Totale fattura = 4800.00**. Inserire scadenza se nota, descrizione e note amministrative necessarie.
5. Controllare il totale suggerito dal consuntivo sulla fattura effettiva. Non cambiare le voci consolidate per far coincidere importi che hanno significato diverso.
6. Premere **Registra fattura**. Prima dell’incasso, il dettaglio mostra **4.800 € da incassare**, incassato zero e stato Da incassare.

### D2. Registrare l’acconto di 1.300 €

1. Verificare sull’estratto conto che 1.300 € siano effettivamente ricevuti e attribuibili alla fattura.
2. Nel dettaglio, in **Registra incasso**, inserire **1300.00**, la data effettiva e, se disponibili, metodo e riferimento operazione reali. Aggiungere note utili alla riconciliazione.
3. Premere **Registra incasso**. Il risultato atteso è:

   | Indicatore | Valore |
   | --- | ---: |
   | Totale fattura | 4.800 € |
   | Incassato | 1.300 € |
   | Residuo | 3.500 € |
   | Percentuale incassata | 27,08% |
   | Stato | Parzialmente pagata |

4. Controllare la riga nello storico incassi. Se è collegato un consuntivo, il suo stato diventa Parzialmente pagato e la data del saldo resta vuota.
5. Se la scadenza è superata, appare anche Scaduta finché c’è residuo. Il filtro Scaduta aiuta a trovare queste posizioni.

### D3. Registrare il saldo

1. Solo dopo la ricezione effettiva del saldo, aprire la stessa fattura.
2. Inserire **3500.00**, la data effettiva e il riferimento reale del secondo incasso; non creare una nuova fattura per il saldo.
3. Salvare e controllare incassato 4.800 €, residuo zero, 100% e stato **Pagata**.
4. Il consuntivo collegato diventa Pagato; la data di saldo è la più recente fra gli incassi attivi. I compensi e le ore consolidate restano quelli del mese.
5. Se l’ultimo incasso è errato, correggerlo o annullarlo dalla sua riga con motivo. Un residuo riaperto riporta coerentemente lo stato al parziale o al fatturato.

**Da non fare:** registrare 1.300 € come compenso nuovo; aggiungere 3.500 € alle voci manuali; segnare Pagato solo perché la fattura è stata emessa; forzare un’eccedenza o inserire un pagamento negativo per compensare. Rimborsi, crediti ed eccedenze richiedono riconciliazione separata.

<a id="tutorial-e"></a>
## E. Creare un accesso cliente, limitarlo e revocarlo

1. Verificare che il cliente sia Attivo e che la persona debba accedere proprio a quell’azienda. Il referente testuale in Clienti non costituisce un account.
2. Aprire **Referenti e accessi → Invita un referente**.
3. Compilare nome e cognome reali, email personale di lavoro verificata, eventuale username. Se lo username resta vuoto viene generato e poi mostrato nell’elenco.
4. Come amministratore globale, selezionare il cliente. Scegliere **Utente cliente** per consultazione operativa e ticket, oppure **Amministratore cliente** se deve vedere economia e decidere sugli extra. Un amministratore cliente può invitare soltanto utenti semplici della propria azienda.
5. Premere **Crea accesso e invia invito**. Verificare che la persona abbia ricevuto il link e imposti autonomamente la password. Non inoltrare credenziali amministrative.
6. Aprire **Gestisci autorizzazioni** sul nuovo utente se occorre una limitazione. Per impedire l’accesso ai documenti, spuntare **Disabilita Documenti**; per limitare l’economia di un amministratore cliente, spuntare **Disabilita Consuntivi e contratti**. Revocare Approvazioni e Gestione referenti separatamente se necessario: non presumere che una revoca ne implichi automaticamente altre.
7. Premere **Aggiorna accessi**. La persona deve rientrare nelle condizioni aggiornate. Una revoca non attribuisce capacità assenti dal ruolo: togliere il divieto Billing a un utente semplice non lo rende amministratore cliente.
8. Se il link non arriva o va rinnovato, usare **Invia recupero password** sulla persona gestibile e verificare la consegna email. Controllare prima l’indirizzo e lo spam.
9. Quando l’accesso non serve più, impostare **Accesso → Disabilitato** e aggiornare. Conservare l’identità per lo storico anziché creare o riutilizzare account di altre persone.
10. Se termina l’intero rapporto, valutare l’archiviazione del cliente, che impedisce l’accesso a tutti i suoi referenti mantenendo lo storico.

**Controllo finale:** chiedere al referente di verificare con il proprio account le sezioni attese. Deve vedere soltanto la propria azienda, senza note interne o repository riservati. Il registro completo Fatture e incassi e il Registro attività rimangono amministrativi anche per il ruolo Amministratore cliente.

<a id="tutorial-f"></a>
## F. Chiudere correttamente un mese

### F1. Preparare la chiusura

1. Aprire **Consuntivi**, selezionare cliente e mese concluso. Non confondere il mese del consuntivo con il mese di emissione della fattura o di ricezione degli incassi.
2. Verificare che l’attivazione esistente contenga le condizioni approvate. Non creare una seconda attivazione per correggere una tariffa storica.
3. Fermare i timer che interessano il mese, quindi controllare i segmenti negli interventi: date, durate, classificazione e pause reali. Non usare lo stato Completato come prova che il tempo sia stato salvato.
4. Verificare gli interventi inclusi/esclusi e non fatturabili. Categoria Nuovo sviluppo non impone esclusione: usare il contratto come riferimento.
5. Risolvere tutte le ore in attesa di autorizzazione ottenendo approvazioni effettive e sufficienti. Se il lavoro è realmente gratuito, classificarlo non fatturabile con una decisione motivata prima del consolidamento. Non inventare approvazioni per chiudere il mese.
6. Controllare canone, assistenza a consuntivo, extra autorizzati e residue. Per il calendario settimanale verificare le giornate reali e distinguere il monte del mese dall’eventuale riporto.
7. Se necessario, inserire le voci manuali separate con importo e motivazione verificati. Il sistema non propone né certifica aliquote fiscali.
8. Scaricare un PDF provvisorio per confronto, se utile. Controllare con l’accordo/documenti e chiedere chiarimenti prima di bloccare dati incerti.

### F2. Consolidare

1. Attendere la fine del mese civile: un mese non terminato viene rifiutato.
2. Se è previsto riporto, consolidare questo mese **prima** di attivare quello successivo. Un’attivazione già approvata non assorbirà un riporto calcolato dopo.
3. Spuntare **Confermo il blocco del consuntivo a mese concluso**.
4. Premere **Consolida mese** e confermare l’eventuale finestra del browser.
5. Verificare il badge **Consolidato** e la voce nello Storico compensi.

> **Blocco delle modifiche:** dopo consolidamento, non si possono correggere i segmenti coinvolti, riclassificare dall’interfaccia gli interventi con quel tempo o cambiare le condizioni economiche del mese. Non esiste pulsante di riapertura. Le successive fatture e registrazioni di incasso aggiornano solo lo stato amministrativo, non i totali consolidati.

### F3. Esportare e completare l’amministrazione

1. Scaricare **Report PDF** e **Esporta CSV** dal mese corretto. Il PDF è un riepilogo, non il documento fiscale da emettere in Aruba.
2. Se serve conservarne una copia condivisa, caricare il file in **Documenti**, categoria Report interventi, azienda corretta e visibilità voluta. Il download non archivia automaticamente una versione nei Documenti.
3. Emettere la fattura nel sistema esterno secondo la procedura amministrativa vigente.
4. Dal mese consolidato premere **Registra nel registro fatture**, verificare intestatario, numero, date e totale effettivo. Se già registrata, usare **Fattura e incassi**.
5. Registrare acconti e saldo solo quando ricevuti, con le date reali, come nel tutorial D. Non aumentare i compensi per rappresentare denaro entrato.
6. Se si sta gestendo solo un vecchio riferimento, **Aggiorna solo riferimento storico** ammette Da fatturare/Fatturato/Pagato, numero/data fattura e data pagamento obbligatoria per Pagato. Non offre acconti: per questi usare il registro completo. Dopo il collegamento il vecchio modulo è bloccato.
7. Controllare che stato e residuo siano coerenti, e conservare eventuali documenti di riconciliazione secondo la procedura dell’organizzazione.

<a id="faq"></a>
## FAQ e problemi comuni

| Domanda o sintomo | Verifica e azione |
| --- | --- |
| Ho creato il contratto ma il mese non ha ore incluse. | Manca un’attivazione approvata del mese, oppure si sta consultando un altro cliente/periodo. Il contratto da solo non attiva nulla. |
| Il filtro clienti sembra non cambiare l’elenco. | Premere Filtra dopo la scelta; controllare parametro stato, ricerca e altri filtri. Usare Azzera e riprovare con un solo filtro. Il report di verifica separa prova backend e browser. |
| Vedo ancora JungleTeam nei consuntivi. | Il nome deriva dall’azienda associata, non dalle note del contratto. Confrontare l’ID cliente e i documenti dell’entità corretta. Non rinominare o unire aziende sulla base del solo nome attuale del rapporto. |
| L’intervento è Completato ma indica zero ore. | Il tempo si salva dal dettaglio, con manuale o Interrompi e salva sul timer. Lo stato non crea durata. |
| Nuovo sviluppo compare negli extra. | Controllare Fatturabile, Incluso nel monte ore, disponibilità dell’attivazione e date. La categoria da sola non decide il consumo; vecchi interventi possono conservare una classificazione esclusa precedentemente salvata. Correggere solo accordi aperti e verificati. |
| Lavorate e utilizzate non coincidono. | Le lavorate comprendono anche non fatturabili e fuori accordo; le utilizzate assorbono soltanto disponibilità inclusa. Nel modello A consuntivo non c’è consumo di un pacchetto. |
| Le ore dell’elenco interventi non coincidono con il mese. | Elenco: Data attività e durata complessiva dell’intervento. Consuntivo: segmenti effettivi ripartiti per mese. Consultare date delle singole registrazioni. |
| Il manuale da quattro ore è rifiutato. | Inserire 240 minuti; verificare intervallo già trascorso, sovrapposizioni, timer attivo e mese non consolidato. |
| Non vedo Correggi registrazione. | Occorre essere l’amministratore autore del segmento. Le registrazioni di altri operatori non sono correggibili da quel modulo. |
| Ho dimenticato un timer. | Fermarlo, ricostruire i tempi reali e correggere i segmenti prima del consolidamento. Non aggiungere una durata negativa o un altro intervento per compensare. |
| Le 16 ore settimanali non diventano sempre 69 ore e 20. | Il sistema conta le date dei giorni configurati; novembre 2026 produce 68 ore. La media annuale non è la disponibilità mensile. |
| Novembre approvato mostra ancora un altro monte. | Le condizioni storiche sono intenzionalmente conservate. Modificare il contratto vale per nuove attivazioni; una rettifica del passato richiede la procedura controllata. |
| Il canone non cambia tra un mese corto e uno lungo. | Corretto: il calendario cambia le ore previste, non il canone fisso. |
| Ho approvato un pacchetto ma non vedo tutto il prezzo addebitato. | Si valorizza il tempo effettivo entro i massimali, non l’acquisto anticipato dell’intero pacchetto. |
| L’approvazione copre il tempo ma restano ore in attesa. | Verificare anche il limite monetario, la tariffa storica, cliente e mese. Entrambi i massimali sono vincolanti. |
| Il riporto non è apparso. | Verificare condizioni di riporto approvate e chiusura del mese precedente prima dell’attivazione del successivo. Non alterare retroattivamente l’attivazione per simularlo. |
| Non posso consolidare. | Mese ancora aperto nel calendario, timer non fermo, ore non autorizzate o mese già consolidato. Risolvere la causa reale. |
| L’email di invito non arriva. | Verificare indirizzo, spam, servizio email e consegna con chi gestisce il sistema. Il testo di conferma nell’Hub non prova il recapito. |
| Il referente perde l’accesso. | Verificare account abilitato e azienda Attiva; poi permessi revocati e password. Non condividere un account Super Admin. |
| Un campo o menu cliente è assente. | Verificare ruolo e revoche. Repository, note tecniche/interne, Registro attività e Fatture e incassi sono riservati all’amministratore. |
| Non posso inserire un URL Git SSH o un URL con token. | Il campo ammette pagina HTTP/HTTPS senza credenziali, query o frammenti. Conservare i segreti fuori dall’Hub. |
| Il documento è stato caricato ma il cliente non lo vede. | Verificare azienda e Visibile al cliente. Il cliente non vede file interni. Non esiste un modulo di modifica generale dei metadati documentali. |
| La fattura è emessa ma resta Da incassare. | È corretto fino alla registrazione del denaro ricevuto. Emissione e pagamento sono eventi diversi. |
| Non vedo i vecchi consuntivi fatturati nel nuovo registro. | Non esiste importazione automatica. Usare il collegamento dal consuntivo, verificando riferimenti e importi. |
| Il registro rifiuta una fattura già presente nei consuntivi. | Collegare il consuntivo corretto. Se più mesi hanno lo stesso riferimento, riconciliare prima i duplicati; non cambiare il numero per aggirare il controllo. |
| L’incasso sembra doppio. | Verificare le operazioni reali. Il doppio invio identico è protetto; due operazioni distinte con data/importo uguali richiedono conferma motivata. Un riferimento operazione già usato viene rifiutato. |
| L’incasso supera il residuo. | Le eccedenze non sono gestite nel registro. Riconciliare separatamente la parte attribuibile a credito/rimborso, senza forzare somme negative o alterare il totale della fattura per comodità. |
| Dopo una correzione la fattura non è più Pagata. | Il saldo viene ricalcolato dagli incassi attivi. Se torna un residuo, lo stato e la data del saldo si aggiornano coerentemente. |
| Ho scelto il cliente sbagliato nella fattura. | Cliente e collegamento al consuntivo non sono trasferibili nel modulo di rettifica. Richiedere verifica amministrativa dedicata; non creare subito un altro record duplicato. |
| Il software rifiuta una modifica per revisione. | Un’altra operazione ha già cambiato la riga. Ricaricare e confrontare i dati prima di riprovare. |

<a id="glossario"></a>
## Glossario

| Termine | Significato nell’Hub |
| --- | --- |
| Cliente / azienda / tenant | Ambito di dati e accessi di un’entità; non un progetto o un singolo referente |
| Referente | Persona di contatto; diventa utente solo con un account nominativo |
| Progetto | Iniziativa che può raggruppare applicativi e interventi |
| Applicativo | Software descritto in anagrafica; non connessione automatica al sistema del cliente |
| Servizio | Descrizione operativa di ciò che si eroga; non un canone automaticamente attivo |
| Intervento | Scheda del lavoro; può avere molti segmenti di tempo |
| Segmento / registrazione | Intervallo effettivo salvato, con autore e durata |
| Timer | Misurazione di un segmento in corso, da interrompere per salvarlo |
| Categoria | Tipo di attività; non decide da sola il contratto o l’addebito |
| Fatturabile | Classificazione economica del lavoro; non significa già fatturato o pagato |
| Incluso nel monte ore | Lavoro classificato dentro l’accordo; il consumo dipende anche da modello e disponibilità |
| Contratto | Condizioni generali con validità; la firma rimane nel documento esterno |
| Attivazione mensile | Accordo approvato e storicizzato per cliente/mese |
| Canone | Importo base mensile concordato, indipendente dalle giornate del calendario settimanale |
| Monte settimanale | Minuti/ore concordati distribuiti sui giorni della settimana |
| Ore previste | Calendario reale del mese applicato alla distribuzione approvata |
| Ore incluse / disponibilità | Monte approvato più eventuale riporto; non coincide necessariamente con tutto il lavoro registrato |
| Residuo ore | Disponibilità inclusa non ancora consumata; diverso dal residuo di una fattura |
| Extra | Lavoro fuori accordo o oltre disponibilità, soggetto ad approvazione esplicita |
| Massimale | Limite massimo autorizzato di tempo o importo; non somma automaticamente dovuta |
| Tariffa equivalente | Canone diviso per le ore previste; indicazione informativa |
| Tariffa extra | Prezzo ordinario storico per le ore aggiuntive, distinto da canone e prezzo dei pacchetti |
| Catalogo pacchetti | Riferimenti mensili indicativi; nessuna assegnazione automatica |
| Pacchetto extra | Condizione personalizzata del contratto, copiata nel mese e selezionabile in approvazione |
| Riporto | Disponibilità non consumata trasferita con le condizioni previste dopo consolidamento |
| Consuntivo | Riepilogo mensile di tempo, condizioni e compensi |
| Consolidamento | Blocco della fotografia del mese; non emissione di una fattura |
| Compenso maturato | Valore del lavoro/accordo calcolato dal consuntivo, indipendente dall’incasso |
| Voce manuale separata | Importo esplicito e motivato distinto dai compensi, non un pagamento |
| Fattura esterna | Documento emesso in Aruba e registrato nell’Hub tramite riferimenti e totale |
| Incasso / acconto / saldo | Denaro effettivamente ricevuto, registrato in una o più operazioni sulla fattura |
| Residuo fattura | Totale documento meno incassi attivi |
| Revisione | Numero che protegge da correzioni concorrenti e sovrascritture |
| Audit / Registro attività | Traccia di eventi, autori e valori prima/dopo; non pulsante di ripristino |
| Archivio privato | File scaricabili solo con autorizzazione; non collegamenti pubblici |
| Staging | Ambiente di prova dell’applicativo, distinto dalla produzione |

<a id="limiti"></a>
## Limiti e approfondimenti

Questa guida descrive i comandi presenti nell’interfaccia. Non esistono, in questa versione, rinnovi automatici, riapertura ordinaria di consuntivi, modifica delle attivazioni approvate, firma contratti, emissione elettronica, pagamenti online, rimborsi/note di credito, gestione eccedenze, ripartizione di una fattura su più consuntivi o calendario automatico di ferie/festività. Gli ambienti applicativi sono campi descrittivi, non risorse autonome con segreti.

Per le verifiche residue e le incoerenze osservate consultare [VERIFICA-GUIDA-OPERATIVA.md](VERIFICA-GUIDA-OPERATIVA.md). La relazione reale JungleTeam/MarketTribe e l’intestazione della fattura dell’esempio non sono dimostrate dal codice o dai dati fittizi di collaudo.

Per configurazione, comandi tecnici, rilascio e ripristino usare i documenti specifici, senza eseguire procedure tecniche su produzione come parte degli esempi d’uso:

- [Guida amministratore e procedure storiche](ADMIN.md)
- [Guida sintetica per il cliente](CLIENT.md)
- [Architettura e vincoli dei dati](ARCHITECTURE.md)
- [Report delle verifiche eseguite](TEST-REPORT.md)
- [Setup e rilascio](DEPLOYMENT.md)
- [Backup e ripristino](BACKUP.md)
- [Sicurezza e retention](SECURITY-PRIVACY.md)
