<?php
declare(strict_types=1);

// Classe biglietto
class Biglietto
{
    private PDO $connessione;

    public function __construct(PDO $connessione)
    {
        $this->connessione = $connessione;
    }

    // Regola: lo stesso posto viene occupato su tutte le sub-tratte del viaggio, in un'unica transazione.
    public function acquistaBiglietto(
        int $idUtente,
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): int {
        $this->connessione->beginTransaction();
        try {
            $idBiglietto = $this->creaPrenotazione(
                $idUtente,
                $idCorsa,
                $idPartenza,
                $idArrivo,
                $matricolaRotabile,
                $numeroPosto
            );
            $this->connessione->commit();
            return $idBiglietto;
        } catch (Throwable $errore) {
            $this->connessione->rollBack();
            throw $errore;
        }
    }

    // Possibilità di cambiare il posto e la tratta; il vecchio posto è liberato solo se il nuovo è disponibile.
    public function modificaBiglietto(
        int $idBiglietto,
        int $idUtente,
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): void {
        if (!pagamento_abilitato()) {
            throw new RuntimeException('Il gateway di pagamento non è configurato per ricalcolare prenotazioni.');
        }
        $this->connessione->beginTransaction();
        try {
            $blocco = $this->connessione->prepare(
                "SELECT b.IdBiglietto FROM BIGLIETTO b JOIN CORSA c ON c.IdCorsa = b.IdCorsa
                 WHERE b.IdBiglietto = :id AND b.IdUtente = :utente AND b.StatoPagamento = 'Confermato'
                   AND c.DataCorsa >= CURRENT_DATE
                 FOR UPDATE"
            );
            $blocco->execute([':id' => $idBiglietto, ':utente' => $idUtente]);
            if (!$blocco->fetch()) {
                throw new RuntimeException('Biglietto non trovato o non più modificabile.');
            }
            $this->connessione->prepare('DELETE FROM OCCUPAZIONE_POSTO WHERE IdBiglietto = :id')
                ->execute([':id' => $idBiglietto]);

            $dettagli = $this->convalidaDisponibilita(
                $idCorsa,
                $idPartenza,
                $idArrivo,
                $matricolaRotabile,
                $numeroPosto
            );
            $tariffa = $this->calcolaImporto($dettagli['KmPartenza'], $dettagli['KmArrivo']);
            if (pagamento_paysteam()) {
                $importoAttuale = $this->connessione->prepare('SELECT Importo FROM BIGLIETTO WHERE IdBiglietto = :id');
                $importoAttuale->execute([':id' => $idBiglietto]);
                if (abs((float) $importoAttuale->fetchColumn() - $tariffa) > 0.004) {
                    throw new RuntimeException('Il nuovo percorso ha un prezzo diverso: annulla il biglietto (con rimborso) e prenotane uno nuovo.');
                }
            }
            $aggiorna = $this->connessione->prepare(
                'UPDATE BIGLIETTO SET IdCorsa = :corsa, IdStazionePartenza = :partenza,
                 IdStazioneArrivo = :arrivo, Importo = :importo WHERE IdBiglietto = :id'
            );
            $aggiorna->execute([
                ':corsa' => $idCorsa,
                ':partenza' => $idPartenza,
                ':arrivo' => $idArrivo,
                ':importo' => $tariffa,
                ':id' => $idBiglietto,
            ]);
            $this->inserisciOccupazioni(
                $idBiglietto,
                $idCorsa,
                $dettagli['subTratte'],
                $matricolaRotabile,
                $numeroPosto
            );
            $this->connessione->commit();
        } catch (Throwable $errore) {
            $this->connessione->rollBack();
            throw $errore;
        }
    }

    // Regola: l'annullamento libera i posti su tutte le sub-tratte e conserva il biglietto in storico.
    public function cancellaBiglietto(int $idBiglietto, int $idUtente): void
    {
        if (!pagamento_abilitato()) {
            throw new RuntimeException('Il gateway di pagamento non è configurato per elaborare rimborsi.');
        }
        $this->connessione->beginTransaction();
        try {
            $blocco = $this->connessione->prepare(
                "SELECT b.IdBiglietto, b.CodTransazione FROM BIGLIETTO b JOIN CORSA c ON c.IdCorsa = b.IdCorsa
                 WHERE b.IdBiglietto = :id AND b.IdUtente = :utente AND b.StatoPagamento = 'Confermato'
                   AND c.DataCorsa >= CURRENT_DATE
                 FOR UPDATE"
            );
            $blocco->execute([':id' => $idBiglietto, ':utente' => $idUtente]);
            $biglietto = $blocco->fetch();
            if (!$biglietto) {
                throw new RuntimeException('Biglietto non trovato o già annullato.');
            }
            $this->connessione->prepare('DELETE FROM OCCUPAZIONE_POSTO WHERE IdBiglietto = :id')
                ->execute([':id' => $idBiglietto]);
            $this->connessione->prepare(
                "UPDATE BIGLIETTO SET StatoPagamento = 'Annullato' WHERE IdBiglietto = :id"
            )->execute([':id' => $idBiglietto]);
            // Rimborso prima del commit: se Pay Steam fallisce, il biglietto resta valido.
            if (strpos((string) $biglietto['CodTransazione'], 'PS-') === 0) {
                paysteam_rimborsa($biglietto['CodTransazione']);
            }
            $this->connessione->commit();
        } catch (Throwable $errore) {
            $this->connessione->rollBack();
            throw $errore;
        }
    }

    // Dopo l'esito di Pay Steam: OK conferma biglietto e posti, KO annulla la prenotazione e libera i posti.
    // Restituisce 'confermato', 'annullato' oppure 'scaduto' (pagato ma prenotazione già rilasciata: da rimborsare).
    public function applicaEsitoPagamento(string $codTransazione, int $idUtente, bool $pagato): string
    {
        $this->connessione->beginTransaction();
        try {
            $q = $this->connessione->prepare(
                'SELECT IdBiglietto, StatoPagamento FROM BIGLIETTO WHERE CodTransazione = :cod AND IdUtente = :utente FOR UPDATE'
            );
            $q->execute([':cod' => $codTransazione, ':utente' => $idUtente]);
            $biglietto = $q->fetch();
            if (!$biglietto) {
                throw new RuntimeException('Prenotazione non trovata.');
            }
            $id = (int) $biglietto['IdBiglietto'];
            if ($biglietto['StatoPagamento'] === 'Confermato') {
                $this->connessione->commit();
                return 'confermato';
            }
            if ($biglietto['StatoPagamento'] !== 'InAttesa') {
                $this->connessione->commit();
                return $pagato ? 'scaduto' : 'annullato';
            }
            if ($pagato) {
                $this->connessione->prepare("UPDATE OCCUPAZIONE_POSTO SET Stato = 'Confermato' WHERE IdBiglietto = :id")->execute([':id' => $id]);
                $this->connessione->prepare("UPDATE BIGLIETTO SET StatoPagamento = 'Confermato' WHERE IdBiglietto = :id")->execute([':id' => $id]);
                $esito = 'confermato';
            } else {
                $this->connessione->prepare('DELETE FROM OCCUPAZIONE_POSTO WHERE IdBiglietto = :id')->execute([':id' => $id]);
                $this->connessione->prepare("UPDATE BIGLIETTO SET StatoPagamento = 'Annullato' WHERE IdBiglietto = :id")->execute([':id' => $id]);
                $esito = 'annullato';
            }
            $this->connessione->commit();
            return $esito;
        } catch (Throwable $errore) {
            $this->connessione->rollBack();
            throw $errore;
        }
    }

    public function datiPagamento(int $idBiglietto): array
    {
        $q = $this->connessione->prepare(
            "SELECT b.CodTransazione, b.Importo, c.DataCorsa, sp.NomeStazione AS P, sa.NomeStazione AS A
             FROM BIGLIETTO b JOIN CORSA c ON c.IdCorsa = b.IdCorsa
             JOIN STAZIONE sp ON sp.IdStazione = b.IdStazionePartenza
             JOIN STAZIONE sa ON sa.IdStazione = b.IdStazioneArrivo
             WHERE b.IdBiglietto = :id"
        );
        $q->execute([':id' => $idBiglietto]);
        return $q->fetch();
    }

    // Le prenotazioni non pagate entro 30 minuti vengono annullate e i posti tornano disponibili.
    public function rilasciaPrenotazioniScadute(): void
    {
        $this->connessione->exec(
            "DELETE FROM OCCUPAZIONE_POSTO WHERE Stato = 'Prenotato' AND IdBiglietto IN (
                SELECT IdBiglietto FROM BIGLIETTO WHERE StatoPagamento = 'InAttesa'
                  AND DataEmissione < (NOW() - INTERVAL 30 MINUTE))"
        );
        $this->connessione->exec(
            "UPDATE BIGLIETTO SET StatoPagamento = 'Annullato'
             WHERE StatoPagamento = 'InAttesa' AND DataEmissione < (NOW() - INTERVAL 30 MINUTE)"
        );
    }

    // Query di visualizzazione storico biglietti
    public function storicoBiglietti(int $idUtente): array
    {
        $istruzione = $this->connessione->prepare(
            'SELECT b.*, c.DataCorsa, c.StatoCorsa, cv.Denominazione AS NomeConvoglio,
                    sp.NomeStazione AS StazionePartenza, sa.NomeStazione AS StazioneArrivo,
                    MIN(op.MatricolaRotabile) AS MatricolaRotabile,
                    MIN(op.NumeroPosto) AS NumeroPosto
             FROM BIGLIETTO b
             JOIN CORSA c ON c.IdCorsa = b.IdCorsa
             JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
             JOIN STAZIONE sp ON sp.IdStazione = b.IdStazionePartenza
             JOIN STAZIONE sa ON sa.IdStazione = b.IdStazioneArrivo
             LEFT JOIN OCCUPAZIONE_POSTO op ON op.IdBiglietto = b.IdBiglietto
             WHERE b.IdUtente = :utente
             GROUP BY b.IdBiglietto ORDER BY b.DataEmissione DESC'
        );
        $istruzione->execute([':utente' => $idUtente]);
        return $istruzione->fetchAll();
    }

    // Ricerca dettagli singolo biglietto per apertura modifica biglietto
    public function bigliettoPerModifica(int $idBiglietto, int $idUtente): ?array
    {
        $istruzione = $this->connessione->prepare(
            "SELECT b.*, op.MatricolaRotabile, op.NumeroPosto
             FROM BIGLIETTO b
             LEFT JOIN OCCUPAZIONE_POSTO op ON op.IdBiglietto = b.IdBiglietto
             WHERE b.IdBiglietto = :id AND b.IdUtente = :utente
               AND b.StatoPagamento = 'Confermato'
             ORDER BY op.IdOccupazione LIMIT 1"
        );
        $istruzione->execute([':id' => $idBiglietto, ':utente' => $idUtente]);
        $biglietto = $istruzione->fetch();
        return $biglietto ?: null;
    }

    // Crea prenotazione corsa/tratta/convoglio/posto
    private function creaPrenotazione(
        int $idUtente,
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): int {
        if (!pagamento_abilitato()) {
            throw new RuntimeException('Il gateway di pagamento Pay Steam non è configurato: la prenotazione non è stata completata.');
        }
        $inAttesa = pagamento_paysteam();
        $dettagli = $this->convalidaDisponibilita(
            $idCorsa,
            $idPartenza,
            $idArrivo,
            $matricolaRotabile,
            $numeroPosto
        );
        $tariffa = $this->calcolaImporto($dettagli['KmPartenza'], $dettagli['KmArrivo']);
        $inserimento = $this->connessione->prepare(
            "INSERT INTO BIGLIETTO
             (Importo, StatoPagamento, CodTransazione, IdUtente, IdCorsa, IdStazionePartenza, IdStazioneArrivo)
             VALUES (:importo, :stato, :transazione, :utente, :corsa, :partenza, :arrivo)"
        );
        $inserimento->execute([
            ':importo' => $tariffa,
            ':stato' => $inAttesa ? 'InAttesa' : 'Confermato',
            ':transazione' => ($inAttesa ? 'PS-' : 'DEMO-') . bin2hex(random_bytes(12)),
            ':utente' => $idUtente,
            ':corsa' => $idCorsa,
            ':partenza' => $idPartenza,
            ':arrivo' => $idArrivo,
        ]);
        $idBiglietto = (int) $this->connessione->lastInsertId();
        $this->inserisciOccupazioni(
            $idBiglietto,
            $idCorsa,
            $dettagli['subTratte'],
            $matricolaRotabile,
            $numeroPosto,
            $inAttesa ? 'Prenotato' : 'Confermato'
        );
        return $idBiglietto;
    }

    // Regola: un posto è libero solo se nessuna sub-tratta richiesta è occupata da un altro biglietto valido.
    private function convalidaDisponibilita(
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): array {
        $corsa = $this->connessione->prepare(
            "SELECT DataCorsa FROM CORSA WHERE IdCorsa = :id AND StatoCorsa = 'Programmata'
             AND DataCorsa >= CURRENT_DATE FOR UPDATE"
        );
        $corsa->execute([':id' => $idCorsa]);
        if (!$corsa->fetch()) {
            throw new RuntimeException('La corsa non è più acquistabile.');
        }

        $corsaModel = new Corsa($this->connessione);
        $subTratte = $corsaModel->subTrattePercorso($idCorsa, $idPartenza, $idArrivo);

        $bloccoPosto = $this->connessione->prepare(
            "SELECT p.MatricolaRotabile, s1.KmProgressivo AS KmPartenza, s2.KmProgressivo AS KmArrivo
             FROM POSTO p
             JOIN COMPOSIZIONE comp ON comp.MatricolaRotabile = p.MatricolaRotabile
             JOIN CORSA c ON c.CodConvoglio = comp.CodConvoglio
             JOIN STAZIONE s1 ON s1.IdStazione = :partenza
             JOIN STAZIONE s2 ON s2.IdStazione = :arrivo
             WHERE c.IdCorsa = :corsa AND p.MatricolaRotabile = :matricola AND p.NumeroPosto = :posto
             FOR UPDATE"
        );
        $bloccoPosto->execute([
            ':partenza' => $idPartenza,
            ':arrivo' => $idArrivo,
            ':corsa' => $idCorsa,
            ':matricola' => $matricolaRotabile,
            ':posto' => $numeroPosto,
        ]);
        $posto = $bloccoPosto->fetch();
        if (!$posto) {
            throw new RuntimeException('Il posto selezionato non appartiene al convoglio della corsa.');
        }
        $tipo = $this->connessione->prepare(
            "SELECT Tipologia FROM MATERIALE_ROTABILE WHERE Matricola = :matricola"
        );
        $tipo->execute([':matricola' => $matricolaRotabile]);
        if ($tipo->fetchColumn() === 'Locomotiva') {
            throw new RuntimeException('Non è possibile prenotare un posto su una locomotiva.');
        }

        $segnaposto = implode(',', array_fill(0, count($subTratte), '?'));
        $occupati = $this->connessione->prepare(
            "SELECT COUNT(*) FROM OCCUPAZIONE_POSTO
             WHERE IdCorsa = ? AND IdSubTratta IN ($segnaposto)
               AND MatricolaRotabile = ? AND NumeroPosto = ? AND Stato IN ('Confermato', 'Prenotato')"
        );
        $occupati->execute(array_merge([$idCorsa], $subTratte, [$matricolaRotabile, $numeroPosto]));
        if ((int) $occupati->fetchColumn() > 0) {
            throw new RuntimeException('Il posto selezionato non è disponibile per tutto il percorso.');
        }
        $posto['subTratte'] = $subTratte;
        return $posto;
    }

    // Una riga di OCCUPAZIONE_POSTO per ogni sub-tratta percorsa: la chiave unica impedisce doppie vendite.
    private function inserisciOccupazioni(
        int $idBiglietto,
        int $idCorsa,
        array $subTratte,
        string $matricolaRotabile,
        int $numeroPosto,
        string $stato = 'Confermato'
    ): void {
        $istruzione = $this->connessione->prepare(
            "INSERT INTO OCCUPAZIONE_POSTO
             (Stato, IdBiglietto, IdCorsa, IdSubTratta, MatricolaRotabile, NumeroPosto)
             VALUES (:stato, :biglietto, :corsa, :subtratta, :matricola, :posto)"
        );
        foreach ($subTratte as $idSubTratta) {
            $istruzione->execute([
                ':stato' => $stato,
                ':biglietto' => $idBiglietto,
                ':corsa' => $idCorsa,
                ':subtratta' => $idSubTratta,
                ':matricola' => $matricolaRotabile,
                ':posto' => $numeroPosto,
            ]);
        }
    }

    // La tariffa è 5 € per km, come nel riepilogo dei ricavi dell'esercente.
    private function calcolaImporto($kmPartenza, $kmArrivo): float
    {
        return round(abs((float) $kmPartenza - (float) $kmArrivo) * 5, 2);
    }
}
