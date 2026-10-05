# Pay Steam

Web app di pagamento online (PHP 7.4 + MariaDB), usata da SFT (Prova1) per i biglietti.

- Schema e dati demo: `config/paysteam.sql` (tabelle `prg2_PS_*`). Su DB esistente: `mysql < config/paysteam.sql`.
- Demo: `utente@paysteam.local` (cliente, 500 €) e `sft@paysteam.local` (esercente), password `password12`.
- API M2M: `POST ?action=api` (urlInviante, urlRisposta, idEsercente, idTransazione, descrizione, prezzo) -> token di checkout; `POST ?action=api-rimborso` (idEsercente, idTransazione).
- Esito: redirect del browser a `urlRisposta` con `urlInviante`, `idTransazione`, `esito` (OK/KO). Sicurezza (firme, CSRF) volutamente non implementata.
