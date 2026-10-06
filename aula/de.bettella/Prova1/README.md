# SFT — Società Ferroviaria Turistica

Web application PHP/MySQL per consultare la linea e gli orari SFT, prenotare posti e gestire il backoffice amministrativo e di esercizio.

## Avvio locale

È necessario Docker Compose. Dalla cartella del progetto:

```sh
docker compose up --build
```

- Applicazione: <http://localhost/aula/de.bettella/Prova1/>
- phpMyAdmin: <http://localhost:8080>
- MariaDB: porta `3306`

Al primo avvio, lo script `config/init.sql` crea le tabelle con prefisso `prg1_` e carica stazioni, sub-tratte, rotabili, posti, composizioni e account dimostrativi. Lo script viene eseguito solo quando il volume database è vuoto. Per l’uso locale si possono configurare `DB_ROOT_PASSWORD`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_HOST` e `PAYMENT_MODE` tramite variabili d’ambiente. `DB_HOST` predefinito è `db` (il servizio MariaDB in Compose) e `PAYMENT_MODE` predefinito è `paysteam` (pagamento reale su Pay Steam, Prova2); con `demo` l'acquisto è confermato subito senza addebito. In modalità `paysteam` la prenotazione resta `InAttesa` (posto riservato 30 minuti) finché Pay Steam non comunica l'esito; l'annullamento di un biglietto pagato genera il rimborso. Variabili opzionali: `PAYSTEAM_URL`, `PAYSTEAM_ID_ESERCENTE` (default 1), `P2_DIR`.

Le versioni di PHP, MariaDB e phpMyAdmin sono quelle previste dalla specifica di progetto (`php:7.4-apache`, `mariadb:5.5`, `phpmyadmin/phpmyadmin:5.1.0`) e non vanno aggiornate. Il codice applicativo è scritto per essere compatibile con PHP 7.4 e lo script `config/init.sql` evita funzioni finestra (`ROW_NUMBER() OVER`) non supportate da MariaDB 5.5, sostituite con una variabile di sessione incrementata su una subquery ordinata. L'immagine `php` viene comunque ricostruita tramite `Dockerfile` (basato su `php:7.4-apache`) per abilitare l'estensione `pdo_mysql`, `mod_rewrite` e impostare la radice del progetto come document root.

### Account dimostrativi

| Profilo | Email | Password |
|---|---|---|
| Amministratore | `admin@sft.local` | `password12` |
| Operatore esercizio | `esercizio@sft.local` | `password12` |
| Cliente (utente) | `utente@sft.local` | `password12` |

Queste credenziali sono esclusivamente per lo sviluppo locale e vanno cambiate prima di qualsiasi installazione non dimostrativa. La registrazione pubblica crea esclusivamente account Cliente.

## Struttura del codice

| Percorso | Contenuto |
|---|---|
| `index.php` | Punto di ingresso: carica i file, smista l'azione (`?action=…`) e gestisce gli errori |
| `assets/` | `style.css` (unico foglio di stile), logo e favicon |
| `routes/` | Un file per area: `pubblico.php`, `cliente.php`, `admin.php`, `esercizio.php` |
| `models/Corsa.php` | Pianificazione corse: percorso, binario unico, continuità del convoglio |
| `models/Biglietto.php` | Acquisto, modifica e annullamento con posto su ogni sub-tratta |
| `config/` | Connessione al database, helper di sessione/CSRF/viste (`helpers.php`), validazione richieste (`request.php`), schema e dati (`init.sql`) |
| `views/` | Template HTML (`layout.php` contiene intestazione e piè di pagina) |

Nomi di variabili, funzioni e metodi sono in italiano, coerenti con le tabelle del database.

## Funzionalità

- Pagine pubbliche per stazioni, chilometraggio, inventario e composizione dei convogli.
- Ricerca orari per data e tratta, con tabella dinamica giornaliera di arrivi e partenze per stazione; le soste d’attesa per l’incrocio sono evidenziate. Prenotazioni associate al posto su ogni sub-tratta.
- Account Cliente, autenticazione, acquisto dimostrativo, storico, modifica e annullamento con rilascio del posto.
- Backoffice amministrativo per riempimento, redditività, corse vuote e richieste straordinarie.
- Backoffice di esercizio per composizioni, disponibilità dei rotabili e pianificazione/modifica/eliminazione corse.
- Controlli transazionali sulla disponibilità dei posti e sul conflitto di occupazione delle sub-tratte a binario unico; se un treno in arrivo occupa la tratta successiva, il convoglio attende in stazione e gli orari successivi vengono aggiornati.

## Assunzioni e limiti

- La tariffa è `1,00 € / km`; il costo operativo è `5,00 € / km`, come da assunzioni della relazione.
- Gli orari vengono stimati a 50 km/h senza soste intermedie.
- In modalità `demo`, la prenotazione registra una transazione locale dimostrativa. Non contatta Pay Steam e non esegue addebiti o rimborsi reali. Per abilitare pagamenti reali serve integrare le API e le credenziali ufficiali del gateway; la modalità attuale non deve essere presentata come pagamento reale.
- Le corse ordinarie e i calendari stagionali vanno caricati dall’ufficio esercizio; l’app consente di pianificare corse individuali e corse straordinarie richieste dall’amministrazione.
- `config/init.sql` ricrea lo schema: va usato solo su un database vuoto.
