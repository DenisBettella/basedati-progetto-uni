<?php
declare(strict_types=1);

class Biglietto
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function acquistaBiglietto(
        int $idUtente,
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): int {
        $this->conn->beginTransaction();
        try {
            $ticketId = $this->creaPrenotazione(
                $idUtente,
                $idCorsa,
                $idPartenza,
                $idArrivo,
                $matricolaRotabile,
                $numeroPosto
            );
            $this->conn->commit();
            return $ticketId;
        } catch (Throwable $error) {
            $this->conn->rollBack();
            throw $error;
        }
    }

    public function modificaBiglietto(
        int $idBiglietto,
        int $idUtente,
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): void {
        if (getenv('PAYMENT_MODE') !== 'demo') {
            throw new RuntimeException('Il gateway di pagamento non è configurato per ricalcolare prenotazioni.');
        }
        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT b.IdBiglietto FROM BIGLIETTO b JOIN CORSA c ON c.IdCorsa = b.IdCorsa
                 WHERE b.IdBiglietto = :id AND b.IdUtente = :utente AND b.StatoPagamento = 'Confermato'
                   AND c.DataCorsa >= CURRENT_DATE
                 FOR UPDATE"
            );
            $lock->execute([':id' => $idBiglietto, ':utente' => $idUtente]);
            if (!$lock->fetch()) {
                throw new RuntimeException('Biglietto non trovato o non più modificabile.');
            }
            $this->conn->prepare('DELETE FROM OCCUPAZIONE_POSTO WHERE IdBiglietto = :id')
                ->execute([':id' => $idBiglietto]);

            $details = $this->convalidaDisponibilita(
                $idCorsa,
                $idPartenza,
                $idArrivo,
                $matricolaRotabile,
                $numeroPosto
            );
            $fare = $this->calcolaImporto($details['KmPartenza'], $details['KmArrivo']);
            $update = $this->conn->prepare(
                'UPDATE BIGLIETTO SET IdCorsa = :corsa, IdStazionePartenza = :partenza,
                 IdStazioneArrivo = :arrivo, Importo = :importo WHERE IdBiglietto = :id'
            );
            $update->execute([
                ':corsa' => $idCorsa,
                ':partenza' => $idPartenza,
                ':arrivo' => $idArrivo,
                ':importo' => $fare,
                ':id' => $idBiglietto,
            ]);
            $this->inserisciOccupazioni(
                $idBiglietto,
                $idCorsa,
                $details['segments'],
                $matricolaRotabile,
                $numeroPosto
            );
            $this->conn->commit();
        } catch (Throwable $error) {
            $this->conn->rollBack();
            throw $error;
        }
    }

    public function cancellaBiglietto(int $idBiglietto, int $idUtente): void
    {
        if (getenv('PAYMENT_MODE') !== 'demo') {
            throw new RuntimeException('Il gateway di pagamento non è configurato per elaborare rimborsi.');
        }
        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT b.IdBiglietto FROM BIGLIETTO b JOIN CORSA c ON c.IdCorsa = b.IdCorsa
                 WHERE b.IdBiglietto = :id AND b.IdUtente = :utente AND b.StatoPagamento = 'Confermato'
                   AND c.DataCorsa >= CURRENT_DATE
                 FOR UPDATE"
            );
            $lock->execute([':id' => $idBiglietto, ':utente' => $idUtente]);
            if (!$lock->fetch()) {
                throw new RuntimeException('Biglietto non trovato o già annullato.');
            }
            $this->conn->prepare('DELETE FROM OCCUPAZIONE_POSTO WHERE IdBiglietto = :id')
                ->execute([':id' => $idBiglietto]);
            $this->conn->prepare(
                "UPDATE BIGLIETTO SET StatoPagamento = 'Annullato' WHERE IdBiglietto = :id"
            )->execute([':id' => $idBiglietto]);
            $this->conn->commit();
        } catch (Throwable $error) {
            $this->conn->rollBack();
            throw $error;
        }
    }

    public function getStorico(int $idUtente): array
    {
        $stmt = $this->conn->prepare(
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
        $stmt->execute([':utente' => $idUtente]);
        return $stmt->fetchAll();
    }

    public function getPerModifica(int $idBiglietto, int $idUtente): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT b.*, op.MatricolaRotabile, op.NumeroPosto
             FROM BIGLIETTO b
             LEFT JOIN OCCUPAZIONE_POSTO op ON op.IdBiglietto = b.IdBiglietto
             WHERE b.IdBiglietto = :id AND b.IdUtente = :utente
               AND b.StatoPagamento = 'Confermato'
             ORDER BY op.IdOccupazione LIMIT 1"
        );
        $stmt->execute([':id' => $idBiglietto, ':utente' => $idUtente]);
        $ticket = $stmt->fetch();
        return $ticket ?: null;
    }

    private function creaPrenotazione(
        int $idUtente,
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): int {
        if (getenv('PAYMENT_MODE') !== 'demo') {
            throw new RuntimeException('Il gateway di pagamento Pay Steam non è configurato: la prenotazione non è stata completata.');
        }
        $details = $this->convalidaDisponibilita(
            $idCorsa,
            $idPartenza,
            $idArrivo,
            $matricolaRotabile,
            $numeroPosto
        );
        $fare = $this->calcolaImporto($details['KmPartenza'], $details['KmArrivo']);
        $insert = $this->conn->prepare(
            "INSERT INTO BIGLIETTO
             (Importo, StatoPagamento, CodTransazione, IdUtente, IdCorsa, IdStazionePartenza, IdStazioneArrivo)
             VALUES (:importo, 'Confermato', :transazione, :utente, :corsa, :partenza, :arrivo)"
        );
        $insert->execute([
            ':importo' => $fare,
            ':transazione' => 'DEMO-' . bin2hex(random_bytes(12)),
            ':utente' => $idUtente,
            ':corsa' => $idCorsa,
            ':partenza' => $idPartenza,
            ':arrivo' => $idArrivo,
        ]);
        $ticketId = (int) $this->conn->lastInsertId();
        $this->inserisciOccupazioni(
            $ticketId,
            $idCorsa,
            $details['segments'],
            $matricolaRotabile,
            $numeroPosto
        );
        return $ticketId;
    }

    private function convalidaDisponibilita(
        int $idCorsa,
        int $idPartenza,
        int $idArrivo,
        string $matricolaRotabile,
        int $numeroPosto
    ): array {
        $run = $this->conn->prepare(
            "SELECT DataCorsa FROM CORSA WHERE IdCorsa = :id AND StatoCorsa = 'Programmata'
             AND DataCorsa >= CURRENT_DATE FOR UPDATE"
        );
        $run->execute([':id' => $idCorsa]);
        if (!$run->fetch()) {
            throw new RuntimeException('La corsa non è più acquistabile.');
        }

        $routeModel = new Corsa($this->conn);
        $segments = $routeModel->getSubTratte($idCorsa, $idPartenza, $idArrivo);

        $seatLock = $this->conn->prepare(
            "SELECT p.MatricolaRotabile, s1.KmProgressivo AS KmPartenza, s2.KmProgressivo AS KmArrivo
             FROM POSTO p
             JOIN COMPOSIZIONE comp ON comp.MatricolaRotabile = p.MatricolaRotabile
             JOIN CORSA c ON c.CodConvoglio = comp.CodConvoglio
             JOIN STAZIONE s1 ON s1.IdStazione = :partenza
             JOIN STAZIONE s2 ON s2.IdStazione = :arrivo
             WHERE c.IdCorsa = :corsa AND p.MatricolaRotabile = :matricola AND p.NumeroPosto = :posto
             FOR UPDATE"
        );
        $seatLock->execute([
            ':partenza' => $idPartenza,
            ':arrivo' => $idArrivo,
            ':corsa' => $idCorsa,
            ':matricola' => $matricolaRotabile,
            ':posto' => $numeroPosto,
        ]);
        $seat = $seatLock->fetch();
        if (!$seat) {
            throw new RuntimeException('Il posto selezionato non appartiene al convoglio della corsa.');
        }
        $type = $this->conn->prepare(
            "SELECT Tipologia FROM MATERIALE_ROTABILE WHERE Matricola = :matricola"
        );
        $type->execute([':matricola' => $matricolaRotabile]);
        if ($type->fetchColumn() === 'Locomotiva') {
            throw new RuntimeException('Non è possibile prenotare un posto su una locomotiva.');
        }

        $placeholders = implode(',', array_fill(0, count($segments), '?'));
        $busy = $this->conn->prepare(
            "SELECT COUNT(*) FROM OCCUPAZIONE_POSTO
             WHERE IdCorsa = ? AND IdSubTratta IN ($placeholders)
               AND MatricolaRotabile = ? AND NumeroPosto = ? AND Stato = 'Confermato'"
        );
        $busy->execute(array_merge([$idCorsa], $segments, [$matricolaRotabile, $numeroPosto]));
        if ((int) $busy->fetchColumn() > 0) {
            throw new RuntimeException('Il posto selezionato non è disponibile per tutto il percorso.');
        }
        $seat['segments'] = $segments;
        return $seat;
    }

    private function inserisciOccupazioni(
        int $ticketId,
        int $runId,
        array $segments,
        string $matricolaRotabile,
        int $numeroPosto
    ): void {
        $stmt = $this->conn->prepare(
            "INSERT INTO OCCUPAZIONE_POSTO
             (Stato, IdBiglietto, IdCorsa, IdSubTratta, MatricolaRotabile, NumeroPosto)
             VALUES ('Confermato', :biglietto, :corsa, :subtratta, :matricola, :posto)"
        );
        foreach ($segments as $segmentId) {
            $stmt->execute([
                ':biglietto' => $ticketId,
                ':corsa' => $runId,
                ':subtratta' => $segmentId,
                ':matricola' => $matricolaRotabile,
                ':posto' => $numeroPosto,
            ]);
        }
    }

    private function calcolaImporto($kmPartenza, $kmArrivo): float
    {
        return round(abs((float) $kmPartenza - (float) $kmArrivo), 2);
    }
}
