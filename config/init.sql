SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS prg1_RICHIESTA_CORSA;
DROP TABLE IF EXISTS prg1_OCCUPAZIONE_POSTO;
DROP TABLE IF EXISTS prg1_BIGLIETTO;
DROP TABLE IF EXISTS prg1_PERCORRENZA;
DROP TABLE IF EXISTS prg1_FERMATA;
DROP TABLE IF EXISTS prg1_CORSA;
DROP TABLE IF EXISTS prg1_COMPOSIZIONE;
DROP TABLE IF EXISTS prg1_CONVOGLIO;
DROP TABLE IF EXISTS prg1_POSTO;
DROP TABLE IF EXISTS prg1_MATERIALE_ROTABILE;
DROP TABLE IF EXISTS prg1_SUB_TRATTA;
DROP TABLE IF EXISTS prg1_STAZIONE;
DROP TABLE IF EXISTS prg1_UTENTE;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE prg1_UTENTE (
    IdUtente INT AUTO_INCREMENT PRIMARY KEY,
    Nome VARCHAR(50) NOT NULL,
    Cognome VARCHAR(50) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    DataRegistrazione TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Ruolo ENUM('Cliente', 'Amministratore', 'OperatoreEsercizio') NOT NULL DEFAULT 'Cliente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_STAZIONE (
    IdStazione INT AUTO_INCREMENT PRIMARY KEY,
    NomeStazione VARCHAR(100) NOT NULL UNIQUE,
    KmProgressivo DECIMAL(5,2) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_SUB_TRATTA (
    IdSubTratta INT AUTO_INCREMENT PRIMARY KEY,
    OrdineProgressivo INT NOT NULL UNIQUE,
    LunghezzaKm DECIMAL(5,2) NOT NULL,
    IdStazionePartenza INT NOT NULL,
    IdStazioneArrivo INT NOT NULL,
    UNIQUE KEY UQ_SubTratta_Stazioni (IdStazionePartenza, IdStazioneArrivo),
    CONSTRAINT FK_SubTratta_Partenza FOREIGN KEY (IdStazionePartenza) REFERENCES prg1_STAZIONE(IdStazione),
    CONSTRAINT FK_SubTratta_Arrivo FOREIGN KEY (IdStazioneArrivo) REFERENCES prg1_STAZIONE(IdStazione)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_MATERIALE_ROTABILE (
    Matricola VARCHAR(20) PRIMARY KEY,
    Tipologia ENUM('Locomotiva', 'Carrozza', 'Bagagliaio', 'Automotrice') NOT NULL,
    Denominazione VARCHAR(120) NOT NULL,
    AnnoCostruzione SMALLINT NULL,
    PostiTotali SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_POSTO (
    MatricolaRotabile VARCHAR(20) NOT NULL,
    NumeroPosto SMALLINT UNSIGNED NOT NULL,
    Fila VARCHAR(5) NULL,
    PRIMARY KEY (MatricolaRotabile, NumeroPosto),
    CONSTRAINT FK_Posto_Rotabile FOREIGN KEY (MatricolaRotabile)
        REFERENCES prg1_MATERIALE_ROTABILE(Matricola) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_CONVOGLIO (
    CodConvoglio INT AUTO_INCREMENT PRIMARY KEY,
    Denominazione VARCHAR(100) NOT NULL UNIQUE,
    Stato ENUM('InCorsa', 'InSosta', 'InManutenzione') NOT NULL DEFAULT 'InSosta',
    StazioneAttuale INT NULL,
    IdUtenteCreatore INT NOT NULL,
    CONSTRAINT FK_Convoglio_Stazione FOREIGN KEY (StazioneAttuale)
        REFERENCES prg1_STAZIONE(IdStazione) ON DELETE SET NULL,
    CONSTRAINT FK_Convoglio_Utente FOREIGN KEY (IdUtenteCreatore) REFERENCES prg1_UTENTE(IdUtente)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_COMPOSIZIONE (
    CodConvoglio INT NOT NULL,
    MatricolaRotabile VARCHAR(20) NOT NULL UNIQUE,
    OrdineNelConvoglio SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (CodConvoglio, MatricolaRotabile),
    UNIQUE KEY UQ_Composizione_Ordine (CodConvoglio, OrdineNelConvoglio),
    CONSTRAINT FK_Composizione_Convoglio FOREIGN KEY (CodConvoglio)
        REFERENCES prg1_CONVOGLIO(CodConvoglio) ON DELETE CASCADE,
    CONSTRAINT FK_Composizione_Rotabile FOREIGN KEY (MatricolaRotabile)
        REFERENCES prg1_MATERIALE_ROTABILE(Matricola)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_CORSA (
    IdCorsa INT AUTO_INCREMENT PRIMARY KEY,
    DataCorsa DATE NOT NULL,
    StatoCorsa ENUM('Programmata', 'In Viaggio', 'Completata', 'Soppressa') NOT NULL DEFAULT 'Programmata',
    CodConvoglio INT NOT NULL,
    IdUtenteGestore INT NOT NULL,
    CONSTRAINT FK_Corsa_Convoglio FOREIGN KEY (CodConvoglio) REFERENCES prg1_CONVOGLIO(CodConvoglio),
    CONSTRAINT FK_Corsa_Utente FOREIGN KEY (IdUtenteGestore) REFERENCES prg1_UTENTE(IdUtente),
    KEY IX_Corsa_DataStato (DataCorsa, StatoCorsa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_FERMATA (
    IdCorsa INT NOT NULL,
    IdStazione INT NOT NULL,
    OrdineFermata SMALLINT UNSIGNED NOT NULL,
    OraArrivoPrevista TIME NULL,
    OraPartenzaPrevista TIME NULL,
    PRIMARY KEY (IdCorsa, IdStazione),
    UNIQUE KEY UQ_Fermata_Ordine (IdCorsa, OrdineFermata),
    CONSTRAINT FK_Fermata_Corsa FOREIGN KEY (IdCorsa) REFERENCES prg1_CORSA(IdCorsa) ON DELETE CASCADE,
    CONSTRAINT FK_Fermata_Stazione FOREIGN KEY (IdStazione) REFERENCES prg1_STAZIONE(IdStazione)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_PERCORRENZA (
    IdCorsa INT NOT NULL,
    IdSubTratta INT NOT NULL,
    OraInizioImpegno DATETIME NOT NULL,
    OraFineImpegno DATETIME NOT NULL,
    PRIMARY KEY (IdCorsa, IdSubTratta),
    KEY IX_Percorrenza_Intervallo (IdSubTratta, OraInizioImpegno, OraFineImpegno),
    CONSTRAINT FK_Percorrenza_Corsa FOREIGN KEY (IdCorsa) REFERENCES prg1_CORSA(IdCorsa) ON DELETE CASCADE,
    CONSTRAINT FK_Percorrenza_SubTratta FOREIGN KEY (IdSubTratta) REFERENCES prg1_SUB_TRATTA(IdSubTratta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_BIGLIETTO (
    IdBiglietto INT AUTO_INCREMENT PRIMARY KEY,
    DataEmissione TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Importo DECIMAL(8,2) NOT NULL,
    StatoPagamento ENUM('InAttesa', 'Confermato', 'Rimborsato', 'Annullato') NOT NULL DEFAULT 'Confermato',
    CodTransazione VARCHAR(80) NOT NULL UNIQUE,
    IdUtente INT NOT NULL,
    IdCorsa INT NOT NULL,
    IdStazionePartenza INT NOT NULL,
    IdStazioneArrivo INT NOT NULL,
    CONSTRAINT FK_Biglietto_Utente FOREIGN KEY (IdUtente) REFERENCES prg1_UTENTE(IdUtente),
    CONSTRAINT FK_Biglietto_Corsa FOREIGN KEY (IdCorsa) REFERENCES prg1_CORSA(IdCorsa),
    CONSTRAINT FK_Biglietto_Partenza FOREIGN KEY (IdStazionePartenza) REFERENCES prg1_STAZIONE(IdStazione),
    CONSTRAINT FK_Biglietto_Arrivo FOREIGN KEY (IdStazioneArrivo) REFERENCES prg1_STAZIONE(IdStazione),
    KEY IX_Biglietto_Utente (IdUtente, DataEmissione)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_OCCUPAZIONE_POSTO (
    IdOccupazione INT AUTO_INCREMENT PRIMARY KEY,
    Stato ENUM('Prenotato', 'Confermato', 'Rilasciato') NOT NULL DEFAULT 'Confermato',
    IdBiglietto INT NOT NULL,
    IdCorsa INT NOT NULL,
    IdSubTratta INT NOT NULL,
    MatricolaRotabile VARCHAR(20) NOT NULL,
    NumeroPosto SMALLINT UNSIGNED NOT NULL,
    CONSTRAINT FK_Occupazione_Biglietto FOREIGN KEY (IdBiglietto)
        REFERENCES prg1_BIGLIETTO(IdBiglietto) ON DELETE CASCADE,
    CONSTRAINT FK_Occupazione_Corsa FOREIGN KEY (IdCorsa) REFERENCES prg1_CORSA(IdCorsa),
    CONSTRAINT FK_Occupazione_SubTratta FOREIGN KEY (IdSubTratta) REFERENCES prg1_SUB_TRATTA(IdSubTratta),
    CONSTRAINT FK_Occupazione_Posto FOREIGN KEY (MatricolaRotabile, NumeroPosto)
        REFERENCES prg1_POSTO(MatricolaRotabile, NumeroPosto),
    UNIQUE KEY UQ_Posto_SubTratta_Corsa (IdCorsa, IdSubTratta, MatricolaRotabile, NumeroPosto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE prg1_RICHIESTA_CORSA (
    IdRichiesta INT AUTO_INCREMENT PRIMARY KEY,
    IdUtente INT NOT NULL,
    DataRichiesta TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    DataCorsa DATE NOT NULL,
    IdStazionePartenza INT NOT NULL,
    IdStazioneArrivo INT NOT NULL,
    OraPartenza TIME NOT NULL,
    Stato ENUM('In attesa', 'Pianificata', 'Rifiutata') NOT NULL DEFAULT 'In attesa',
    CONSTRAINT FK_Richiesta_Utente FOREIGN KEY (IdUtente) REFERENCES prg1_UTENTE(IdUtente),
    CONSTRAINT FK_Richiesta_Partenza FOREIGN KEY (IdStazionePartenza) REFERENCES prg1_STAZIONE(IdStazione),
    CONSTRAINT FK_Richiesta_Arrivo FOREIGN KEY (IdStazioneArrivo) REFERENCES prg1_STAZIONE(IdStazione)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO prg1_STAZIONE (NomeStazione, KmProgressivo) VALUES
('Torre Spaventa', 0.00),
('Prato Terra', 2.70),
('Rocca Pietrosa', 7.58),
('Villa Pietrosa', 12.68),
('Villa Santa Maria', 16.90),
('Pietra Santa Maria', 23.95),
('Castro Marino', 31.50),
('Porto Spigola', 39.50),
('Porto San Felice', 46.00),
('Villa San Felice', 54.68);

SET @ordineProgressivo := 0;
INSERT INTO prg1_SUB_TRATTA (OrdineProgressivo, LunghezzaKm, IdStazionePartenza, IdStazioneArrivo)
SELECT (@ordineProgressivo := @ordineProgressivo + 1), t.LunghezzaKm, t.IdStazionePartenza, t.IdStazioneArrivo
FROM (
    SELECT s2.KmProgressivo - s1.KmProgressivo AS LunghezzaKm,
           s1.IdStazione AS IdStazionePartenza,
           s2.IdStazione AS IdStazioneArrivo
    FROM prg1_STAZIONE s1
    JOIN prg1_STAZIONE s2 ON s2.KmProgressivo > s1.KmProgressivo
    WHERE NOT EXISTS (
        SELECT 1 FROM prg1_STAZIONE sx
        WHERE sx.KmProgressivo > s1.KmProgressivo AND sx.KmProgressivo < s2.KmProgressivo
    )
    ORDER BY s1.KmProgressivo
) t;

INSERT INTO prg1_MATERIALE_ROTABILE (Matricola, Tipologia, Denominazione, AnnoCostruzione, PostiTotali) VALUES
('B1', 'Carrozza', 'Carrozza passeggeri Serie 1928', 1928, 36),
('B2', 'Carrozza', 'Carrozza passeggeri Serie 1928', 1928, 36),
('B3', 'Carrozza', 'Carrozza passeggeri Serie 1928', 1928, 36),
('C6', 'Carrozza', 'Carrozza passeggeri Serie 1930', 1930, 48),
('C9', 'Carrozza', 'Carrozza passeggeri Serie 1930', 1930, 48),
('C12', 'Carrozza', 'Carrozza passeggeri Serie 1952', 1952, 52),
('CD1', 'Bagagliaio', 'Bagagliaio con scomparto viaggiatori Serie 1910', 1910, 12),
('CD2', 'Bagagliaio', 'Bagagliaio con scomparto viaggiatori Serie 1910', 1910, 12),
('AN 56.2', 'Automotrice', 'Automotrice a trazione autonoma', NULL, 56),
('AN 56.4', 'Automotrice', 'Automotrice a trazione autonoma', NULL, 56),
('SFT.3', 'Locomotiva', 'Locomotiva a vapore Cavour', NULL, 0),
('SFT.4', 'Locomotiva', 'Locomotiva a vapore Vittorio Emanuele', NULL, 0),
('SFT.6', 'Locomotiva', 'Locomotiva a vapore Garibaldi', NULL, 0);

INSERT INTO prg1_POSTO (MatricolaRotabile, NumeroPosto)
SELECT m.Matricola, n.NumeroPosto
FROM prg1_MATERIALE_ROTABILE m
JOIN (
    SELECT 1 NumeroPosto UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL
    SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL
    SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15 UNION ALL SELECT 16 UNION ALL
    SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20 UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL
    SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25 UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL
    SELECT 29 UNION ALL SELECT 30 UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL
    SELECT 35 UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40 UNION ALL
    SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45 UNION ALL SELECT 46 UNION ALL
    SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50 UNION ALL SELECT 51 UNION ALL SELECT 52 UNION ALL
    SELECT 53 UNION ALL SELECT 54 UNION ALL SELECT 55 UNION ALL SELECT 56
) n ON n.NumeroPosto <= m.PostiTotali;

INSERT INTO prg1_UTENTE (Nome, Cognome, Email, Password, Ruolo) VALUES
('Admin', 'SFT', 'admin@sft.local', '$2y$10$0vN9lQxmsf6Q2olEU3Bp3O6pWzTmkVAxB1kwg4cYALSl4vKYMKz8q', 'Amministratore'),
('Operatore', 'SFT', 'esercizio@sft.local', '$2y$10$0vN9lQxmsf6Q2olEU3Bp3O6pWzTmkVAxB1kwg4cYALSl4vKYMKz8q', 'OperatoreEsercizio'),
('Mario', 'Rossi', 'utente@mail.local', '$2y$10$0vN9lQxmsf6Q2olEU3Bp3O6pWzTmkVAxB1kwg4cYALSl4vKYMKz8q', 'Cliente');

INSERT INTO prg1_CONVOGLIO (Denominazione, Stato, StazioneAttuale, IdUtenteCreatore) VALUES
('Vapore storico A', 'InSosta', 1, 2),
('Vapore storico B', 'InSosta', 10, 2),
('Vapore storico C', 'InSosta', 1, 2),
('Automotrice AN 56.2', 'InSosta', 1, 2),
('Automotrice AN 56.4', 'InSosta', 10, 2);

INSERT INTO prg1_COMPOSIZIONE (CodConvoglio, MatricolaRotabile, OrdineNelConvoglio) VALUES
(1, 'SFT.3', 1), (1, 'B1', 2), (1, 'B2', 3), (1, 'CD1', 4),
(2, 'SFT.4', 1), (2, 'C6', 2), (2, 'C9', 3), (2, 'CD2', 4),
(3, 'SFT.6', 1), (3, 'B3', 2), (3, 'C12', 3),
(4, 'AN 56.2', 1), (5, 'AN 56.4', 1);
