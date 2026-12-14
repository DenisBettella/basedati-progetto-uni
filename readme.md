# 📁 Portfolio Progetti — Basi di Dati e Sviluppo Software

Benvenuto nella repository dedicata ai miei progetti accademici e di ingegneria del software. Questa raccolta documenta l'intero ciclo di vita della progettazione di sistemi informativi: dall'analisi dei requisiti alla modellazione concettuale e logica, fino all'implementazione su DBMS relazionali.

---

## 🚂 Progetto Principale: Società Ferroviaria Turistica (SFT)

Progettazione completa di una base di dati relazionale per la gestione di una linea ferroviaria turistica di 54 km a singolo binario con 10 stazioni, dotata di sistema di prenotazione online con assegnazione dinamica dei posti e moduli di backoffice.

### 🎯 Obiettivi e Funzionalità Implementate
* **Prenotazione Granulare per Sub-tratta:** Gestione intelligente della disponibilità dei posti a sedere per singoli segmenti elementari di linea, permettendo il riutilizzo dello stesso sedile su tratte non sovrapposte nella medesima corsa.
* **Gestione Composizioni Storiche:** Modellazione fisica del materiale rotabile (locomotive a vapore, carrozze d'epoca, bagagliai e automotrici) e assemblaggio dinamico dei convogli.
* **Traccia Oraria e Circolazione:** Pianificazione delle corse ordinarie e straordinarie con controllo delle fermate, dei tempi di percorrenza e dei vincoli di circolazione su binario unico.
* **Backoffice Amministrativo:** Calcolo automatizzato della redditività per singola corsa (ricavi da biglietteria al netto dei costi operativi chilometrici) e monitoraggio del tasso di riempimento.
* **Backoffice di Esercizio:** Strumenti tecnici per la composizione dei treni, la gestione dell'inventario rotabile e la variazione degli orari.

### 🛠️ Metodologia e Artefatti Prodotti
1. **Analisi dei Requisiti e Glossario:** Definizione dei profili utente (*Visitatore, Utente Registrato, Backoffice Amministrativo, Backoffice di Esercizio*) e delle regole di business.
2. **Progettazione Concettuale:**
   * Analisi delle operazioni e tavola degli accessi (ottimizzata per picchi di lettura fino a 300 req/sec).
   * Dimensionamento annuale tramite Tabella dei Volumi delle entità e delle relazioni.
   * Diagramma Entity-Relationship (E-R) ristrutturato.
3. **Progettazione Logica e Fisica:**
   * Traduzione nel Modello Relazionale normalizzato in Terza Forma Normale (3NF).
   * Script DDL SQL per la creazione delle tabelle, chiavi primarie naturali/surrogate e vincoli di integrità referenziale.

### 📂 Struttura della Cartella `/SFT-Database-Design`
```text
├── docs/
│   └── Relazione_Progetto_SFT.pdf    # Documentazione tecnica completa
├── diagrams/
│   └── Schema_ER_SFT.drawio.png      # Diagramma Entità-Relazione finale
└── sql/
    ├── 01_schema_ddl.sql             # Creazione tabelle e vincoli
    ├── 02_popolamento_dati.sql       # Dati di test (stazioni, rotabili, corse)
    └── 03_query_analitiche.sql       # Query di prenotazione e calcolo redditività
```

---

## 🧩 Altri Progetti in Repository

*(Sezione predisposta per aggiungere ulteriori progetti)*

| Progetto | Descrizione | Tecnologie / Concetti | Stato |
| :--- | :--- | :--- | :---: |
| **[Nome Progetto 2]** | Breve descrizione dell'obiettivo del progetto. | `SQL`, `ER-Model`, `Python` | 🚧 In corso |
| **[Nome Progetto 3]** | Breve descrizione dell'obiettivo del progetto. | `Java`, `OOP`, `Design Patterns` | 📋 Pianificato |

---

## 💻 Competenze Tecniche Dimostrate
* **Database Design:** Modellazione Concettuale (E-R), Modellazione Logica, Normalizzazione (1NF, 2NF, 3NF), Analisi delle prestazioni e dei volumi.
* **Linguaggi & Strumenti:** SQL (DDL, DML, Query complesse), Draw.io, Git/GitHub.

---

## 👤 Autore
**Denis Bettella**  
* Studente / Sviluppatore Software  
* GitHub: [@tuo-username](https://github.com/tuo-username)