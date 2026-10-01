<?php
declare(strict_types=1);

class Corsa
{
    private PDO $conn;

    public function __construct(PDO $conn)
    {
        $this->conn = $conn;
    }

    public function getStazioni(): array
    {
        return $this->conn->query(
            'SELECT IdStazione, NomeStazione, KmProgressivo FROM STAZIONE ORDER BY KmProgressivo'
        )->fetchAll();
    }

    public function getOrariRicerca(?int $idStazionePartenza, ?int $idStazioneArrivo, string $dataViaggio): array
    {
        $sql = "
            SELECT c.IdCorsa, c.DataCorsa, c.StatoCorsa, cv.Denominazione AS NomeConvoglio,
                   fp.OraPartenzaPrevista, fa.OraArrivoPrevista,
                   sp.NomeStazione AS StazionePartenza, sa.NomeStazione AS StazioneArrivo,
                   sp.KmProgressivo AS KmPartenza, sa.KmProgressivo AS KmArrivo
            FROM CORSA c
            JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
            JOIN FERMATA fp ON fp.IdCorsa = c.IdCorsa
            JOIN FERMATA fa ON fa.IdCorsa = c.IdCorsa AND fp.OrdineFermata < fa.OrdineFermata
            JOIN STAZIONE sp ON sp.IdStazione = fp.IdStazione
            JOIN STAZIONE sa ON sa.IdStazione = fa.IdStazione
            WHERE c.DataCorsa = :data AND c.StatoCorsa = 'Programmata'
        ";
        $params = [':data' => $dataViaggio];
        if ($idStazionePartenza !== null && $idStazioneArrivo !== null) {
            $sql .= ' AND fp.IdStazione = :partenza AND fa.IdStazione = :arrivo';
            $params[':partenza'] = $idStazionePartenza;
            $params[':arrivo'] = $idStazioneArrivo;
        }
        $sql .= ' ORDER BY fp.OraPartenzaPrevista';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCorsa(int $idCorsa): ?array
    {
        $stmt = $this->conn->prepare(
            'SELECT c.*, cv.Denominazione AS NomeConvoglio
             FROM CORSA c JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
             WHERE c.IdCorsa = :id'
        );
        $stmt->execute([':id' => $idCorsa]);
        $run = $stmt->fetch();
        return $run ?: null;
    }

    public function getFermate(int $idCorsa): array
    {
        $stmt = $this->conn->prepare(
            'SELECT f.*, s.NomeStazione, s.KmProgressivo
             FROM FERMATA f JOIN STAZIONE s ON s.IdStazione = f.IdStazione
             WHERE f.IdCorsa = :id ORDER BY f.OrdineFermata'
        );
        $stmt->execute([':id' => $idCorsa]);
        return $stmt->fetchAll();
    }

    public function getSubTratte(int $idCorsa, int $idPartenza, int $idArrivo): array
    {
        $stmt = $this->conn->prepare(
            'SELECT fp.OrdineFermata AS OrdinePartenza, fa.OrdineFermata AS OrdineArrivo,
                    sp.KmProgressivo AS KmPartenza, sa.KmProgressivo AS KmArrivo
             FROM FERMATA fp
             JOIN FERMATA fa ON fa.IdCorsa = fp.IdCorsa
             JOIN STAZIONE sp ON sp.IdStazione = fp.IdStazione
             JOIN STAZIONE sa ON sa.IdStazione = fa.IdStazione
             WHERE fp.IdCorsa = :id AND fp.IdStazione = :partenza
               AND fa.IdStazione = :arrivo AND fp.OrdineFermata < fa.OrdineFermata'
        );
        $stmt->execute([':id' => $idCorsa, ':partenza' => $idPartenza, ':arrivo' => $idArrivo]);
        $route = $stmt->fetch();
        if (!$route) {
            throw new RuntimeException('La corsa non ferma nelle stazioni selezionate, oppure la direzione non è valida.');
        }

        $startKm = (float) $route['KmPartenza'];
        $endKm = (float) $route['KmArrivo'];
        $fromKm = min($startKm, $endKm);
        $toKm = max($startKm, $endKm);
        $segments = $this->conn->prepare(
            'SELECT IdSubTratta FROM SUB_TRATTA
             WHERE (SELECT KmProgressivo FROM STAZIONE WHERE IdStazione = IdStazionePartenza) >= :fromKm
               AND (SELECT KmProgressivo FROM STAZIONE WHERE IdStazione = IdStazioneArrivo) <= :toKm
             ORDER BY OrdineProgressivo'
        );
        $segments->execute([':fromKm' => $fromKm, ':toKm' => $toKm]);
        $ids = array_map('intval', $segments->fetchAll(PDO::FETCH_COLUMN));
        if (!$ids) {
            throw new RuntimeException('Il percorso richiesto non contiene sub-tratte valide.');
        }
        return $ids;
    }

    public function getPostiDisponibili(int $idCorsa, int $idPartenza, int $idArrivo): array
    {
        $segments = $this->getSubTratte($idCorsa, $idPartenza, $idArrivo);
        $placeholders = implode(',', array_fill(0, count($segments), '?'));
        $sql = "
            SELECT p.MatricolaRotabile, p.NumeroPosto
            FROM COMPOSIZIONE comp
            JOIN MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
            JOIN POSTO p ON p.MatricolaRotabile = m.Matricola
            WHERE comp.CodConvoglio = (SELECT CodConvoglio FROM CORSA WHERE IdCorsa = ?)
              AND EXISTS (
                  SELECT 1 FROM MATERIALE_ROTABILE pas
                  WHERE pas.Matricola = m.Matricola AND pas.Tipologia <> 'Locomotiva'
              )
              AND NOT EXISTS (
                  SELECT 1 FROM OCCUPAZIONE_POSTO op
                  WHERE op.IdCorsa = ? AND op.IdSubTratta IN ($placeholders)
                    AND op.MatricolaRotabile = p.MatricolaRotabile
                    AND op.NumeroPosto = p.NumeroPosto
                    AND op.Stato = 'Confermato'
              )
            ORDER BY comp.OrdineNelConvoglio, p.NumeroPosto
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(array_merge([$idCorsa, $idCorsa], $segments));
        return $stmt->fetchAll();
    }

    public function getConvogli(): array
    {
        return $this->conn->query(
            "SELECT cv.CodConvoglio, cv.Denominazione, cv.Stato, cv.StazioneAttuale,
                    s.NomeStazione AS NomeStazione, GROUP_CONCAT(
                        CONCAT(comp.OrdineNelConvoglio, '. ', m.Matricola, ' — ', m.Denominazione)
                        ORDER BY comp.OrdineNelConvoglio SEPARATOR ' | '
                    ) AS Composizione
             FROM CONVOGLIO cv
             LEFT JOIN STAZIONE s ON s.IdStazione = cv.StazioneAttuale
             LEFT JOIN COMPOSIZIONE comp ON comp.CodConvoglio = cv.CodConvoglio
             LEFT JOIN MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
             GROUP BY cv.CodConvoglio ORDER BY cv.Denominazione"
        )->fetchAll();
    }

    public function getInventario(): array
    {
        return $this->conn->query(
            'SELECT m.*, cv.Denominazione AS Convoglio, COUNT(p.NumeroPosto) AS PostiGenerati
             FROM MATERIALE_ROTABILE m
             LEFT JOIN COMPOSIZIONE comp ON comp.MatricolaRotabile = m.Matricola
             LEFT JOIN CONVOGLIO cv ON cv.CodConvoglio = comp.CodConvoglio
             LEFT JOIN POSTO p ON p.MatricolaRotabile = m.Matricola
             GROUP BY m.Matricola ORDER BY m.Tipologia, m.Matricola'
        )->fetchAll();
    }

    public function getCorseFuture(): array
    {
        return $this->conn->query(
            "SELECT c.IdCorsa, c.DataCorsa, cv.Denominazione AS NomeConvoglio,
                    MIN(f.OraPartenzaPrevista) AS OraPartenzaPrevista,
                    MAX(f.OraArrivoPrevista) AS OraArrivoPrevista
             FROM CORSA c JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
             JOIN FERMATA f ON f.IdCorsa = c.IdCorsa
             WHERE c.DataCorsa >= CURRENT_DATE AND c.StatoCorsa = 'Programmata'
             GROUP BY c.IdCorsa ORDER BY c.DataCorsa, OraPartenzaPrevista"
        )->fetchAll();
    }

    public function creaCorsa(int $convoglioId, int $gestoreId, string $data, string $ora, int $partenza, int $arrivo): int
    {
        $ownsTransaction = !$this->conn->inTransaction();
        if ($ownsTransaction) {
            $this->conn->beginTransaction();
        }
        try {
            $newId = $this->scriviCorsa(null, $convoglioId, $gestoreId, $data, $ora, $partenza, $arrivo);
            if ($ownsTransaction) {
                $this->conn->commit();
            }
            return $newId;
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $error;
        }
    }

    public function modificaCorsa(int $idCorsa, int $convoglioId, int $gestoreId, string $data, string $ora, int $partenza, int $arrivo): void
    {
        $ownsTransaction = !$this->conn->inTransaction();
        if ($ownsTransaction) {
            $this->conn->beginTransaction();
        }
        try {
            $lock = $this->conn->prepare(
                "SELECT IdCorsa FROM CORSA WHERE IdCorsa = :id AND StatoCorsa = 'Programmata' FOR UPDATE"
            );
            $lock->execute([':id' => $idCorsa]);
            if (!$lock->fetch()) {
                throw new RuntimeException('La corsa non è modificabile.');
            }
            $sold = $this->conn->prepare('SELECT COUNT(*) FROM BIGLIETTO WHERE IdCorsa = :id');
            $sold->execute([':id' => $idCorsa]);
            if ((int) $sold->fetchColumn() > 0) {
                throw new RuntimeException('La corsa ha biglietti confermati e non può essere modificata.');
            }
            $this->conn->prepare('DELETE FROM FERMATA WHERE IdCorsa = :id')->execute([':id' => $idCorsa]);
            $this->conn->prepare('DELETE FROM PERCORRENZA WHERE IdCorsa = :id')->execute([':id' => $idCorsa]);
            $this->scriviCorsa($idCorsa, $convoglioId, $gestoreId, $data, $ora, $partenza, $arrivo);
            if ($ownsTransaction) {
                $this->conn->commit();
            }
        } catch (Throwable $error) {
            if ($ownsTransaction && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $error;
        }
    }

    public function eliminaCorsa(int $idCorsa): void
    {
        $stmt = $this->conn->prepare(
            'SELECT c.StatoCorsa, COUNT(b.IdBiglietto) AS Biglietti
             FROM CORSA c LEFT JOIN BIGLIETTO b ON b.IdCorsa = c.IdCorsa
             WHERE c.IdCorsa = :id GROUP BY c.IdCorsa'
        );
        $stmt->execute([':id' => $idCorsa]);
        $run = $stmt->fetch();
        if (!$run || $run['StatoCorsa'] !== 'Programmata' || (int) $run['Biglietti'] > 0) {
            throw new RuntimeException('È possibile eliminare solo corse programmate senza biglietti associati.');
        }
        $delete = $this->conn->prepare('DELETE FROM CORSA WHERE IdCorsa = :id');
        $delete->execute([':id' => $idCorsa]);
    }

    public function sopprimiCorsaVuota(int $idCorsa): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE CORSA c SET StatoCorsa = 'Soppressa'
             WHERE c.IdCorsa = :id AND c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
               AND NOT EXISTS (
                   SELECT 1 FROM BIGLIETTO b WHERE b.IdCorsa = :id2
                     AND b.StatoPagamento = 'Confermato'
               )"
        );
        $stmt->execute([':id' => $idCorsa, ':id2' => $idCorsa]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('La corsa ha già vendite oppure non è più programmata.');
        }
    }

    private function scriviCorsa(?int $idCorsa, int $convoglioId, int $gestoreId, string $data, string $ora, int $partenza, int $arrivo): int
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
        $departure = DateTimeImmutable::createFromFormat('!H:i', $ora);
        if (!$date || $date->format('Y-m-d') !== $data || $date < new DateTimeImmutable('today')
            || !$departure || $departure->format('H:i') !== $ora) {
            throw new RuntimeException('Data o ora non valida: la corsa deve essere futura e l’orario nel formato HH:MM.');
        }
        if ($partenza === $arrivo) {
            throw new RuntimeException('Partenza e arrivo devono essere stazioni diverse.');
        }

        $convoglio = $this->conn->prepare(
            "SELECT CodConvoglio FROM CONVOGLIO
             WHERE CodConvoglio = :id AND Stato <> 'InManutenzione' FOR UPDATE"
        );
        $convoglio->execute([':id' => $convoglioId]);
        if (!$convoglio->fetch()) {
            throw new RuntimeException('Convoglio inesistente.');
        }
        $this->verificaComposizione($convoglioId);

        $stations = $this->getStazioni();
        $byId = [];
        foreach ($stations as $station) {
            $byId[(int) $station['IdStazione']] = $station;
        }
        if (!isset($byId[$partenza], $byId[$arrivo])) {
            throw new RuntimeException('Seleziona stazioni valide.');
        }
        $ascending = (float) $byId[$partenza]['KmProgressivo'] < (float) $byId[$arrivo]['KmProgressivo'];
        $route = array_values(array_filter($stations, static function (array $station) use ($byId, $partenza, $arrivo): bool {
            $km = (float) $station['KmProgressivo'];
            return $km >= min((float) $byId[$partenza]['KmProgressivo'], (float) $byId[$arrivo]['KmProgressivo'])
                && $km <= max((float) $byId[$partenza]['KmProgressivo'], (float) $byId[$arrivo]['KmProgressivo']);
        }));
        if (!$ascending) {
            $route = array_reverse($route);
        }
        $routeIds = array_map(static fn(array $station): int => (int) $station['IdStazione'], $route);
        if (reset($routeIds) !== $partenza || end($routeIds) !== $arrivo) {
            throw new RuntimeException('Percorso stazione non valido.');
        }
        $scheduledStart = $date->setTime((int) $departure->format('H'), (int) $departure->format('i'))
            ->format('Y-m-d H:i:s');
        $this->verificaPosizioneConvoglio($convoglioId, $idCorsa, $partenza, $scheduledStart);

        if ($idCorsa === null) {
            $insert = $this->conn->prepare(
                "INSERT INTO CORSA (DataCorsa, StatoCorsa, CodConvoglio, IdUtenteGestore)
                 VALUES (:data, 'Programmata', :convoglio, :gestore)"
            );
            $insert->execute([':data' => $data, ':convoglio' => $convoglioId, ':gestore' => $gestoreId]);
            $idCorsa = (int) $this->conn->lastInsertId();
        } else {
            $update = $this->conn->prepare(
                'UPDATE CORSA SET DataCorsa = :data, CodConvoglio = :convoglio, IdUtenteGestore = :gestore
                 WHERE IdCorsa = :id'
            );
            $update->execute([':data' => $data, ':convoglio' => $convoglioId, ':gestore' => $gestoreId, ':id' => $idCorsa]);
        }

        $clock = $date->setTime((int) $departure->format('H'), (int) $departure->format('i'));
        $stopInsert = $this->conn->prepare(
            'INSERT INTO FERMATA (IdCorsa, IdStazione, OrdineFermata, OraArrivoPrevista, OraPartenzaPrevista)
             VALUES (:corsa, :stazione, :ordine, :arrivo, :partenza)'
        );
        $segmentInsert = $this->conn->prepare(
            'INSERT INTO PERCORRENZA (IdCorsa, IdSubTratta, OraInizioImpegno, OraFineImpegno)
             VALUES (:corsa, :subtratta, :inizio, :fine)'
        );
        $subroute = $this->conn->prepare(
            'SELECT IdSubTratta FROM SUB_TRATTA WHERE IdStazionePartenza = :a1 AND IdStazioneArrivo = :b1
             UNION SELECT IdSubTratta FROM SUB_TRATTA WHERE IdStazionePartenza = :b2 AND IdStazioneArrivo = :a2'
        );

        foreach ($route as $index => $station) {
            $arrival = $index === 0 ? null : $clock->format('H:i:s');
            $departureTime = $index === count($route) - 1 ? null : $clock->format('H:i:s');
            $stopInsert->execute([
                ':corsa' => $idCorsa,
                ':stazione' => (int) $station['IdStazione'],
                ':ordine' => $index + 1,
                ':arrivo' => $arrival,
                ':partenza' => $departureTime,
            ]);
            if ($index === count($route) - 1) {
                continue;
            }
            $next = $route[$index + 1];
            $distance = abs((float) $station['KmProgressivo'] - (float) $next['KmProgressivo']);
            $minutes = max(1, (int) ceil($distance / 50 * 60));
            $nextClock = $clock->modify('+' . $minutes . ' minutes');
            if ($nextClock->format('Y-m-d') !== $date->format('Y-m-d')) {
                throw new RuntimeException('La corsa supera la mezzanotte; scegli un orario di partenza precedente.');
            }
            $subroute->execute([
                ':a1' => (int) $station['IdStazione'],
                ':b1' => (int) $next['IdStazione'],
                ':b2' => (int) $next['IdStazione'],
                ':a2' => (int) $station['IdStazione'],
            ]);
            $subrouteId = $subroute->fetchColumn();
            if (!$subrouteId) {
                throw new RuntimeException('Manca una sub-tratta tra due stazioni consecutive.');
            }
            $startAt = $clock->format('Y-m-d H:i:s');
            $endAt = $nextClock->format('Y-m-d H:i:s');
            $segmentLock = $this->conn->prepare(
                'SELECT IdSubTratta FROM SUB_TRATTA WHERE IdSubTratta = :id FOR UPDATE'
            );
            $segmentLock->execute([':id' => (int) $subrouteId]);
            $segmentLock->fetchColumn();
            $this->verificaConflitti((int) $idCorsa, $convoglioId, (int) $subrouteId, $startAt, $endAt);
            $segmentInsert->execute([
                ':corsa' => $idCorsa,
                ':subtratta' => (int) $subrouteId,
                ':inizio' => $startAt,
                ':fine' => $endAt,
            ]);
            $clock = $nextClock;
        }
        $this->verificaProssimaPosizione(
            $convoglioId,
            $idCorsa,
            (int) end($routeIds),
            $clock->format('Y-m-d H:i:s')
        );
        return $idCorsa;
    }

    private function verificaComposizione(int $convoglioId): void
    {
        $stmt = $this->conn->prepare(
            "SELECT SUM(m.Tipologia = 'Locomotiva') AS Locomotive,
                    SUM(m.Tipologia = 'Automotrice') AS Automotrici,
                    SUM(m.Tipologia <> 'Locomotiva') AS Passeggeri
             FROM COMPOSIZIONE comp JOIN MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
             WHERE comp.CodConvoglio = :id"
        );
        $stmt->execute([':id' => $convoglioId]);
        $counts = $stmt->fetch();
        $locomotives = (int) ($counts['Locomotive'] ?? 0);
        $automotrices = (int) ($counts['Automotrici'] ?? 0);
        $passengerCars = $this->conn->prepare(
            "SELECT COUNT(*) FROM COMPOSIZIONE comp
             JOIN MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
             WHERE comp.CodConvoglio = :id AND m.Tipologia IN ('Carrozza', 'Bagagliaio')"
        );
        $passengerCars->execute([':id' => $convoglioId]);
        if (!$counts || $locomotives > 1
            || ($locomotives === 1 && ($automotrices > 0 || (int) $passengerCars->fetchColumn() < 1))
            || ($locomotives === 0 && $automotrices < 1)) {
            throw new RuntimeException('Composizione non marciante: serve una locomotiva e almeno un veicolo passeggeri, oppure un’automotrice.');
        }
    }

    private function verificaPosizioneConvoglio(int $convoglioId, ?int $runId, int $origin, string $start): void
    {
        $location = $this->conn->prepare('SELECT StazioneAttuale FROM CONVOGLIO WHERE CodConvoglio = :id');
        $location->execute([':id' => $convoglioId]);
        $expectedStation = $location->fetchColumn();
        if ($expectedStation === false || $expectedStation === null) {
            throw new RuntimeException('La posizione attuale del convoglio non è registrata.');
        }

        $previousSql =
            "SELECT c.IdCorsa, MAX(p.OraFineImpegno) AS FineCorsa
             FROM CORSA c JOIN PERCORRENZA p ON p.IdCorsa = c.IdCorsa
             WHERE c.CodConvoglio = :convoglio AND c.StatoCorsa <> 'Soppressa'";
        $params = [':convoglio' => $convoglioId, ':start' => $start];
        if ($runId !== null) {
            $previousSql .= ' AND c.IdCorsa <> :runId';
            $params[':runId'] = $runId;
        }
        $previousSql .= ' GROUP BY c.IdCorsa HAVING MAX(p.OraFineImpegno) <= :start ORDER BY FineCorsa DESC LIMIT 1';
        $previous = $this->conn->prepare($previousSql);
        $previous->execute($params);
        $previousRunId = $previous->fetchColumn();
        if ($previousRunId !== false) {
            $stops = $this->getFermate((int) $previousRunId);
            $lastStop = $stops ? $stops[count($stops) - 1] : null;
            if ($lastStop) {
                $expectedStation = (int) $lastStop['IdStazione'];
            }
        }
        if ((int) $expectedStation !== $origin) {
            throw new RuntimeException('Il convoglio non risulta fisicamente presente nella stazione di partenza.');
        }
    }

    private function verificaProssimaPosizione(int $convoglioId, int $runId, int $destination, string $end): void
    {
        $next = $this->conn->prepare(
            "SELECT c.IdCorsa, MIN(p.OraInizioImpegno) AS InizioCorsa
             FROM CORSA c JOIN PERCORRENZA p ON p.IdCorsa = c.IdCorsa
             WHERE c.CodConvoglio = :convoglio AND c.StatoCorsa = 'Programmata'
               AND c.IdCorsa <> :corsa
             GROUP BY c.IdCorsa
             HAVING MIN(p.OraInizioImpegno) >= :fine
             ORDER BY InizioCorsa LIMIT 1"
        );
        $next->execute([':convoglio' => $convoglioId, ':corsa' => $runId, ':fine' => $end]);
        $nextRunId = $next->fetchColumn();
        if ($nextRunId === false) {
            return;
        }
        $stops = $this->getFermate((int) $nextRunId);
        if ($stops && (int) $stops[0]['IdStazione'] !== $destination) {
            throw new RuntimeException('La corsa successiva assegnata al convoglio parte da una stazione diversa da quella di arrivo.');
        }
    }

    private function verificaConflitti(int $runId, int $convoglioId, int $segmentId, string $start, string $end): void
    {
        $track = $this->conn->prepare(
            'SELECT p.IdCorsa FROM PERCORRENZA p JOIN CORSA c ON c.IdCorsa = p.IdCorsa
             WHERE p.IdSubTratta = :subtratta AND c.StatoCorsa <> \'Soppressa\'
               AND p.IdCorsa <> :corsa AND p.OraInizioImpegno < :fine AND p.OraFineImpegno > :inizio
             LIMIT 1 FOR UPDATE'
        );
        $track->execute([
            ':subtratta' => $segmentId, ':corsa' => $runId, ':inizio' => $start, ':fine' => $end,
        ]);
        if ($track->fetchColumn() !== false) {
            throw new RuntimeException('Orario non disponibile: una sub-tratta a binario unico è già impegnata in quel momento.');
        }
        $train = $this->conn->prepare(
            'SELECT p.IdCorsa FROM PERCORRENZA p JOIN CORSA c ON c.IdCorsa = p.IdCorsa
             WHERE c.CodConvoglio = :convoglio AND c.StatoCorsa <> \'Soppressa\'
               AND p.IdCorsa <> :corsa AND p.OraInizioImpegno < :fine AND p.OraFineImpegno > :inizio
             LIMIT 1 FOR UPDATE'
        );
        $train->execute([
            ':convoglio' => $convoglioId, ':corsa' => $runId, ':inizio' => $start, ':fine' => $end,
        ]);
        if ($train->fetchColumn() !== false) {
            throw new RuntimeException('Il convoglio è già assegnato a un’altra corsa in quell’orario.');
        }
    }
}
