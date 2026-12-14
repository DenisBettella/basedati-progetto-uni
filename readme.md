# 📁 Portfolio Progetto Universitario — Basi di Dati e Sviluppo Software

Questa raccolta documenta l'intero ciclo di vita della progettazione di sistemi informativi: dall'analisi dei requisiti alla modellazione concettuale e logica, fino all'implementazione su DBMS relazionali.
<a href="https://webstudenti.unimarconi.it/de.bettella/Prova1/">Sito SFT</a>
<a href="https://webstudenti.unimarconi.it/de.bettella/Prova2/">Sito PaySteam</a>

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

---

## 💻 Competenze Tecniche Dimostrate
* **Database Design:** Modellazione Concettuale (E-R), Modellazione Logica, Normalizzazione (1NF, 2NF, 3NF), Analisi delle prestazioni e dei volumi.
* **Linguaggi & Strumenti:** SQL (DDL, DML, Query complesse), Draw.io, Git/GitHub.

---

## 👤 Autore
**Denis Bettella**  
* Studente / Sviluppatore Software  
* GitHub: [@DenisBettella](https://github.com/DenisBettella)
