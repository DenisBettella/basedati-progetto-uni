-- Schema Pay Steam (Prova2). Idempotente: non tocca le tabelle SFT e può essere rieseguito su un database già popolato.
--   docker compose exec -T db sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < config/paysteam.sql

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS prg2_PS_UTENTE;
DROP TABLE IF EXISTS prg2_PS_CONTO;
DROP TABLE IF EXISTS prg2_PS_CARTA;
DROP TABLE IF EXISTS prg2_PS_TRANSAZIONE;
DROP TABLE IF EXISTS prg2_PS_MOVIMENTO;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS prg2_PS_UTENTE (
    IdUtente INT AUTO_INCREMENT PRIMARY KEY,
    Nome VARCHAR(80) NOT NULL,
    Cognome VARCHAR(80) NOT NULL DEFAULT '',
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    Ruolo ENUM('Cliente', 'Esercente') NOT NULL DEFAULT 'Cliente',
    DataRegistrazione TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prg2_PS_CONTO (
    IdConto INT AUTO_INCREMENT PRIMARY KEY,
    IdUtente INT NOT NULL UNIQUE,
    Saldo DECIMAL(10,2) NOT NULL DEFAULT 0,
    CONSTRAINT FK_PsConto_Utente FOREIGN KEY (IdUtente) REFERENCES prg2_PS_UTENTE(IdUtente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Delle carte si conservano solo i dati non sensibili: numero completo e CVV non vengono memorizzati.
CREATE TABLE IF NOT EXISTS prg2_PS_CARTA (
    IdCarta INT AUTO_INCREMENT PRIMARY KEY,
    IdUtente INT NOT NULL,
    Intestatario VARCHAR(100) NOT NULL,
    Circuito VARCHAR(20) NOT NULL,
    Ultime4 CHAR(4) NOT NULL,
    Scadenza CHAR(5) NOT NULL,
    CONSTRAINT FK_PsCarta_Utente FOREIGN KEY (IdUtente) REFERENCES prg2_PS_UTENTE(IdUtente) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prg2_PS_TRANSAZIONE (
    IdTransazione INT AUTO_INCREMENT PRIMARY KEY,
    Token CHAR(32) NOT NULL UNIQUE,
    IdEsercente INT NOT NULL,
    IdTransazioneEsercente VARCHAR(80) NOT NULL,
    Descrizione VARCHAR(255) NOT NULL,
    Importo DECIMAL(10,2) NOT NULL,
    UrlInviante VARCHAR(500) NOT NULL,
    UrlRisposta VARCHAR(500) NOT NULL,
    Stato ENUM('InAttesa', 'Confermata', 'Rifiutata', 'Rimborsata') NOT NULL DEFAULT 'InAttesa',
    IdPagante INT NULL,
    Metodo ENUM('Conto', 'Carta') NULL,
    IdCarta INT NULL,
    DataCreazione TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    DataEsito TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT FK_PsTransazione_Esercente FOREIGN KEY (IdEsercente) REFERENCES prg2_PS_UTENTE(IdUtente),
    CONSTRAINT FK_PsTransazione_Pagante FOREIGN KEY (IdPagante) REFERENCES prg2_PS_UTENTE(IdUtente),
    UNIQUE KEY UQ_PsTransazione_Esercente (IdEsercente, IdTransazioneEsercente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS prg2_PS_MOVIMENTO (
    IdMovimento INT AUTO_INCREMENT PRIMARY KEY,
    IdConto INT NOT NULL,
    IdTransazione INT NULL,
    Tipo ENUM('Entrata', 'Uscita') NOT NULL,
    Metodo ENUM('Conto', 'Carta') NOT NULL DEFAULT 'Conto',
    Importo DECIMAL(10,2) NOT NULL,
    SaldoDopo DECIMAL(10,2) NOT NULL,
    Descrizione VARCHAR(255) NOT NULL,
    DataMovimento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT FK_PsMovimento_Conto FOREIGN KEY (IdConto) REFERENCES prg2_PS_CONTO(IdConto),
    CONSTRAINT FK_PsMovimento_Transazione FOREIGN KEY (IdTransazione) REFERENCES prg2_PS_TRANSAZIONE(IdTransazione),
    KEY IX_PsMovimento_Conto (IdConto, DataMovimento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Account dimostrativi (password: password12). L'esercente 1 è SFT, usato da Prova1.
INSERT IGNORE INTO prg2_PS_UTENTE (IdUtente, Nome, Cognome, Email, Password, Ruolo) VALUES
(1, 'SFT Ferrovia Turistica', '', 'esercizio@sft.local', '$2y$10$0vN9lQxmsf6Q2olEU3Bp3O6pWzTmkVAxB1kwg4cYALSl4vKYMKz8q', 'Esercente'),
(2, 'Mario', 'Rossi', 'utente@mail.local', '$2y$10$0vN9lQxmsf6Q2olEU3Bp3O6pWzTmkVAxB1kwg4cYALSl4vKYMKz8q', 'Cliente');

INSERT IGNORE INTO prg2_PS_CONTO (IdUtente, Saldo) VALUES (1, 0.00), (2, 500.00);

INSERT INTO prg2_PS_MOVIMENTO (IdConto, Tipo, Metodo, Importo, SaldoDopo, Descrizione)
SELECT c.IdConto, 'Entrata', 'Conto', 500.00, 500.00, 'Credito iniziale di benvenuto'
FROM prg2_PS_CONTO c
WHERE c.IdUtente = 2 AND NOT EXISTS (SELECT 1 FROM prg2_PS_MOVIMENTO m WHERE m.IdConto = c.IdConto);
