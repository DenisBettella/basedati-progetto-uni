<?php
declare(strict_types=1);

class Corsa
{
    private PDO $connessione;

    public function __construct(PDO $connessione)
    {
        $this->connessione = $connessione;
    }

    public function elencoStazioni(): array
    {
        return $this->connessione->query(
            'SELECT IdStazione, NomeStazione, KmProgressivo FROM prg1_STAZIONE ORDER BY KmProgressivo'
        )->fetchAll();
    }

    public function cercaOrari(?int $idStazionePartenza, ?int $idStazioneArrivo, string $dataViaggio): array
    {
        $sql = "
            SELECT c.IdCorsa, c.DataCorsa, c.StatoCorsa, cv.Denominazione AS NomeConvoglio,
                   fp.OraPartenzaPrevista, fa.OraArrivoPrevista,
                   sp.NomeStazione AS StazionePartenza, sa.NomeStazione AS StazioneArrivo,
                   sp.KmProgressivo AS KmPartenza, sa.KmProgressivo AS KmArrivo
            FROM prg1_CORSA c
            JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
            JOIN prg1_FERMATA fp ON fp.IdCorsa = c.IdCorsa
            JOIN prg1_FERMATA fa ON fa.IdCorsa = c.IdCorsa AND fp.OrdineFermata < fa.OrdineFermata
            JOIN prg1_STAZIONE sp ON sp.IdStazione = fp.IdStazione
            JOIN prg1_STAZIONE sa ON sa.IdStazione = fa.IdStazione
            WHERE c.DataCorsa = :data AND c.StatoCorsa = 'Programmata'
        ";
        $parametri = [':data' => $dataViaggio];
        if ($idStazionePartenza !== null && $idStazioneArrivo !== null) {
            $sql .= ' AND fp.IdStazione = :partenza AND fa.IdStazione = :arrivo';
            $parametri[':partenza'] = $idStazionePartenza;
            $parametri[':arrivo'] = $idStazioneArrivo;
        }
        $sql .= ' ORDER BY fp.OraPartenzaPrevista';
        $istruzione = $this->connessione->prepare($sql);
        $istruzione->execute($parametri);
        return $istruzione->fetchAll();
    }

    public function dettaglioCorsa(int $idCorsa): ?array
    {
        $istruzione = $this->connessione->prepare(
            'SELECT c.*, cv.Denominazione AS NomeConvoglio
             FROM prg1_CORSA c JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
             WHERE c.IdCorsa = :id'
        );
        $istruzione->execute([':id' => $idCorsa]);
        $corsa = $istruzione->fetch();
        return $corsa ?: null;
    }

    public function fermateCorsa(int $idCorsa): array
    {
        $istruzione = $this->connessione->prepare(
            'SELECT f.*, s.NomeStazione, s.KmProgressivo
             FROM prg1_FERMATA f JOIN prg1_STAZIONE s ON s.IdStazione = f.IdStazione
             WHERE f.IdCorsa = :id ORDER BY f.OrdineFermata'
        );
        $istruzione->execute([':id' => $idCorsa]);
        return $istruzione->fetchAll();
    }

    public function subTrattePercorso(int $idCorsa, int $idPartenza, int $idArrivo): array
    {
        $istruzione = $this->connessione->prepare(
            'SELECT fp.OrdineFermata AS OrdinePartenza, fa.OrdineFermata AS OrdineArrivo,
                    sp.KmProgressivo AS KmPartenza, sa.KmProgressivo AS KmArrivo
             FROM prg1_FERMATA fp
             JOIN prg1_FERMATA fa ON fa.IdCorsa = fp.IdCorsa
             JOIN prg1_STAZIONE sp ON sp.IdStazione = fp.IdStazione
             JOIN prg1_STAZIONE sa ON sa.IdStazione = fa.IdStazione
             WHERE fp.IdCorsa = :id AND fp.IdStazione = :partenza
               AND fa.IdStazione = :arrivo AND fp.OrdineFermata < fa.OrdineFermata'
        );
        $istruzione->execute([':id' => $idCorsa, ':partenza' => $idPartenza, ':arrivo' => $idArrivo]);
        $percorso = $istruzione->fetch();
        if (!$percorso) {
            throw new RuntimeException('La corsa non ferma nelle stazioni selezionate, oppure la direzione non è valida.');
        }

        $kmInizio = (float) $percorso['KmPartenza'];
        $kmFine = (float) $percorso['KmArrivo'];
        $kmDa = min($kmInizio, $kmFine);
        $kmA = max($kmInizio, $kmFine);
        $subTratte = $this->connessione->prepare(
            'SELECT IdSubTratta FROM prg1_SUB_TRATTA
             WHERE (SELECT KmProgressivo FROM prg1_STAZIONE WHERE IdStazione = IdStazionePartenza) >= :fromKm
               AND (SELECT KmProgressivo FROM prg1_STAZIONE WHERE IdStazione = IdStazioneArrivo) <= :toKm
             ORDER BY OrdineProgressivo'
        );
        $subTratte->execute([':fromKm' => $kmDa, ':toKm' => $kmA]);
        $ids = array_map('intval', $subTratte->fetchAll(PDO::FETCH_COLUMN));
        if (!$ids) {
            throw new RuntimeException('Il percorso richiesto non contiene sub-tratte valide.');
        }
        return $ids;
    }

    public function postiDisponibili(int $idCorsa, int $idPartenza, int $idArrivo): array
    {
        $subTratte = $this->subTrattePercorso($idCorsa, $idPartenza, $idArrivo);
        $segnaposto = implode(',', array_fill(0, count($subTratte), '?'));
        $sql = "
            SELECT p.MatricolaRotabile, p.NumeroPosto
            FROM prg1_COMPOSIZIONE comp
            JOIN prg1_MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
            JOIN prg1_POSTO p ON p.MatricolaRotabile = m.Matricola
            WHERE comp.CodConvoglio = (SELECT CodConvoglio FROM prg1_CORSA WHERE IdCorsa = ?)
              AND EXISTS (
                  SELECT 1 FROM prg1_MATERIALE_ROTABILE pas
                  WHERE pas.Matricola = m.Matricola AND pas.Tipologia <> 'Locomotiva'
              )
              AND NOT EXISTS (
                  SELECT 1 FROM prg1_OCCUPAZIONE_POSTO op
                  WHERE op.IdCorsa = ? AND op.IdSubTratta IN ($segnaposto)
                    AND op.MatricolaRotabile = p.MatricolaRotabile
                    AND op.NumeroPosto = p.NumeroPosto
                    AND op.Stato IN ('Confermato', 'Prenotato')
              )
            ORDER BY comp.OrdineNelConvoglio, p.NumeroPosto
        ";
        $istruzione = $this->connessione->prepare($sql);
        $istruzione->execute(array_merge([$idCorsa, $idCorsa], $subTratte));
        return $istruzione->fetchAll();
    }

    public function elencoConvogli(): array
    {
        return $this->connessione->query(
            "SELECT cv.CodConvoglio, cv.Denominazione, cv.Stato, cv.StazioneAttuale,
                    s.NomeStazione AS NomeStazione, GROUP_CONCAT(
                        CONCAT(comp.OrdineNelConvoglio, '. ', m.Matricola, ' — ', m.Denominazione)
                        ORDER BY comp.OrdineNelConvoglio SEPARATOR ' | '
                    ) AS Composizione
             FROM prg1_CONVOGLIO cv
             LEFT JOIN prg1_STAZIONE s ON s.IdStazione = cv.StazioneAttuale
             LEFT JOIN prg1_COMPOSIZIONE comp ON comp.CodConvoglio = cv.CodConvoglio
             LEFT JOIN prg1_MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
             GROUP BY cv.CodConvoglio ORDER BY cv.Denominazione"
        )->fetchAll();
    }

    public function inventarioRotabili(): array
    {
        return $this->connessione->query(
            'SELECT m.*, cv.Denominazione AS Convoglio, COUNT(p.NumeroPosto) AS PostiGenerati
             FROM prg1_MATERIALE_ROTABILE m
             LEFT JOIN prg1_COMPOSIZIONE comp ON comp.MatricolaRotabile = m.Matricola
             LEFT JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = comp.CodConvoglio
             LEFT JOIN prg1_POSTO p ON p.MatricolaRotabile = m.Matricola
             GROUP BY m.Matricola ORDER BY m.Tipologia, m.Matricola'
        )->fetchAll();
    }

    public function corseFuture(): array
    {
        return $this->connessione->query(
            "SELECT c.IdCorsa, c.DataCorsa, cv.Denominazione AS NomeConvoglio,
                    fp.IdStazione AS IdStazionePartenza, sp.NomeStazione AS StazionePartenza,
                    fp.OraPartenzaPrevista, fa.IdStazione AS IdStazioneArrivo,
                    sa.NomeStazione AS StazioneArrivo, fa.OraArrivoPrevista
             FROM prg1_CORSA c JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
             JOIN prg1_FERMATA fp ON fp.IdCorsa = c.IdCorsa
                 AND fp.OrdineFermata = (
                     SELECT MIN(f1.OrdineFermata) FROM prg1_FERMATA f1 WHERE f1.IdCorsa = c.IdCorsa
                 )
             JOIN prg1_STAZIONE sp ON sp.IdStazione = fp.IdStazione
             JOIN prg1_FERMATA fa ON fa.IdCorsa = c.IdCorsa
                 AND fa.OrdineFermata = (
                     SELECT MAX(f2.OrdineFermata) FROM prg1_FERMATA f2 WHERE f2.IdCorsa = c.IdCorsa
                 )
             JOIN prg1_STAZIONE sa ON sa.IdStazione = fa.IdStazione
             WHERE c.DataCorsa >= CURRENT_DATE AND c.StatoCorsa = 'Programmata'
             ORDER BY c.DataCorsa, fp.OraPartenzaPrevista"
        )->fetchAll();
    }

    public function diagrammaOrario(string $data): array
    {
        $istruzione = $this->connessione->prepare(
            "SELECT c.IdCorsa, cv.Denominazione AS NomeConvoglio,
                    f.IdStazione, f.OraArrivoPrevista, f.OraPartenzaPrevista
             FROM prg1_CORSA c
             JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
             JOIN prg1_FERMATA f ON f.IdCorsa = c.IdCorsa
             WHERE c.DataCorsa = :data AND c.StatoCorsa = 'Programmata'
             ORDER BY c.IdCorsa, f.OrdineFermata"
        );
        $istruzione->execute([':data' => $data]);
        $corse = [];
        foreach ($istruzione->fetchAll() as $riga) {
            $idCorsa = (int) $riga['IdCorsa'];
            if (!isset($corse[$idCorsa])) {
                $corse[$idCorsa] = [
                    'IdCorsa' => $idCorsa,
                    'NomeConvoglio' => $riga['NomeConvoglio'],
                    'Fermate' => [],
                ];
            }
            $corse[$idCorsa]['Fermate'][(int) $riga['IdStazione']] = [
                'Arrivo' => $riga['OraArrivoPrevista'],
                'Partenza' => $riga['OraPartenzaPrevista'],
            ];
        }
        return array_values($corse);
    }

    public function creaCorsa(int $convoglioId, int $gestoreId, string $data, string $ora, int $partenza, int $arrivo): int
    {
        // Se la transazione è già aperta dal chiamante (es. approvazione richiesta) si usa quella.
        $gestisceTransazione = !$this->connessione->inTransaction();
        if ($gestisceTransazione) {
            $this->connessione->beginTransaction();
        }
        try {
            $nuovoId = $this->scriviCorsa(null, $convoglioId, $gestoreId, $data, $ora, $partenza, $arrivo);
            if ($gestisceTransazione) {
                $this->connessione->commit();
            }
            return $nuovoId;
        } catch (Throwable $errore) {
            if ($gestisceTransazione && $this->connessione->inTransaction()) {
                $this->connessione->rollBack();
            }
            throw $errore;
        }
    }

    public function modificaCorsa(int $idCorsa, int $convoglioId, int $gestoreId, string $data, string $ora, int $partenza, int $arrivo): void
    {
        $gestisceTransazione = !$this->connessione->inTransaction();
        if ($gestisceTransazione) {
            $this->connessione->beginTransaction();
        }
        try {
            $blocco = $this->connessione->prepare(
                "SELECT IdCorsa FROM prg1_CORSA WHERE IdCorsa = :id AND StatoCorsa = 'Programmata' FOR UPDATE"
            );
            $blocco->execute([':id' => $idCorsa]);
            if (!$blocco->fetch()) {
                throw new RuntimeException('La corsa non è modificabile.');
            }
            $venduti = $this->connessione->prepare('SELECT COUNT(*) FROM prg1_BIGLIETTO WHERE IdCorsa = :id');
            $venduti->execute([':id' => $idCorsa]);
            if ((int) $venduti->fetchColumn() > 0) {
                throw new RuntimeException('La corsa ha biglietti confermati e non può essere modificata.');
            }
            $this->connessione->prepare('DELETE FROM prg1_FERMATA WHERE IdCorsa = :id')->execute([':id' => $idCorsa]);
            $this->connessione->prepare('DELETE FROM prg1_PERCORRENZA WHERE IdCorsa = :id')->execute([':id' => $idCorsa]);
            $this->scriviCorsa($idCorsa, $convoglioId, $gestoreId, $data, $ora, $partenza, $arrivo);
            if ($gestisceTransazione) {
                $this->connessione->commit();
            }
        } catch (Throwable $errore) {
            if ($gestisceTransazione && $this->connessione->inTransaction()) {
                $this->connessione->rollBack();
            }
            throw $errore;
        }
    }

    public function eliminaCorsa(int $idCorsa): void
    {
        $istruzione = $this->connessione->prepare(
            'SELECT c.StatoCorsa, COUNT(b.IdBiglietto) AS Biglietti
             FROM prg1_CORSA c LEFT JOIN prg1_BIGLIETTO b ON b.IdCorsa = c.IdCorsa
             WHERE c.IdCorsa = :id GROUP BY c.IdCorsa'
        );
        $istruzione->execute([':id' => $idCorsa]);
        $corsa = $istruzione->fetch();
        if (!$corsa || $corsa['StatoCorsa'] !== 'Programmata' || (int) $corsa['Biglietti'] > 0) {
            throw new RuntimeException('È possibile eliminare solo corse programmate senza biglietti associati.');
        }
        $elimina = $this->connessione->prepare('DELETE FROM prg1_CORSA WHERE IdCorsa = :id');
        $elimina->execute([':id' => $idCorsa]);
    }

    public function sopprimiCorsaVuota(int $idCorsa): void
    {
        $istruzione = $this->connessione->prepare(
            "UPDATE prg1_CORSA c SET StatoCorsa = 'Soppressa'
             WHERE c.IdCorsa = :id AND c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
               AND NOT EXISTS (
                   SELECT 1 FROM prg1_BIGLIETTO b WHERE b.IdCorsa = :id2
                     AND b.StatoPagamento = 'Confermato'
               )"
        );
        $istruzione->execute([':id' => $idCorsa, ':id2' => $idCorsa]);
        if ($istruzione->rowCount() !== 1) {
            throw new RuntimeException('La corsa ha già vendite oppure non è più programmata.');
        }
    }

    // Crea (o aggiorna, se $idCorsa è valorizzato) una corsa completa di fermate e sub-tratte impegnate.
    // Va chiamato dentro una transazione perché esegue più scritture dipendenti tra loro.
    private function scriviCorsa(?int $idCorsa, int $convoglioId, int $gestoreId, string $data, string $ora, int $partenza, int $arrivo): int
    {
        $giorno = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
        $orario = DateTimeImmutable::createFromFormat('!H:i', $ora);
        if (
            !$giorno || $giorno->format('Y-m-d') !== $data || $giorno < new DateTimeImmutable('today')
            || !$orario || $orario->format('H:i') !== $ora
        ) {
            throw new RuntimeException('Data o ora non valida: la corsa deve essere futura e l’orario nel formato HH:MM.');
        }
        if ($partenza === $arrivo) {
            throw new RuntimeException('Partenza e arrivo devono essere stazioni diverse.');
        }

        $convoglio = $this->connessione->prepare(
            "SELECT CodConvoglio FROM prg1_CONVOGLIO
             WHERE CodConvoglio = :id AND Stato <> 'InManutenzione' FOR UPDATE"
        );
        $convoglio->execute([':id' => $convoglioId]);
        if (!$convoglio->fetch()) {
            throw new RuntimeException('Convoglio inesistente.');
        }
        $this->verificaComposizione($convoglioId);

        $percorso = $this->calcolaPercorso($partenza, $arrivo);
        $inizio = $giorno->setTime((int) $orario->format('H'), (int) $orario->format('i'));
        $this->verificaPosizioneConvoglio($convoglioId, $idCorsa, $partenza, $inizio->format('Y-m-d H:i:s'));

        $idCorsa = $this->salvaCorsa($idCorsa, $convoglioId, $gestoreId, $data);
        $fine = $this->salvaFermateEPercorrenze($idCorsa, $convoglioId, $percorso, $inizio);
        $this->verificaProssimaPosizione($convoglioId, $idCorsa, $arrivo, $fine->format('Y-m-d H:i:s'));
        return $idCorsa;
    }

    // Restituisce le stazioni da toccare, in ordine di marcia, dalla partenza all'arrivo
    // (linea unica: tutte le stazioni comprese tra i due chilometri, in avanti o indietro).
    private function calcolaPercorso(int $partenza, int $arrivo): array
    {
        $stazioni = $this->elencoStazioni();
        $perId = [];
        foreach ($stazioni as $stazione) {
            $perId[(int) $stazione['IdStazione']] = $stazione;
        }
        if (!isset($perId[$partenza], $perId[$arrivo])) {
            throw new RuntimeException('Seleziona stazioni valide.');
        }
        $kmPartenza = (float) $perId[$partenza]['KmProgressivo'];
        $kmArrivo = (float) $perId[$arrivo]['KmProgressivo'];
        $percorso = array_values(array_filter(
            $stazioni,
            static function (array $stazione) use ($kmPartenza, $kmArrivo): bool {
                $km = (float) $stazione['KmProgressivo'];
                return $km >= min($kmPartenza, $kmArrivo) && $km <= max($kmPartenza, $kmArrivo);
            }
        ));
        if ($kmPartenza > $kmArrivo) {
            $percorso = array_reverse($percorso);
        }
        return $percorso;
    }

    // Inserisce la corsa (o ne aggiorna i dati) e restituisce il suo identificativo.
    private function salvaCorsa(?int $idCorsa, int $convoglioId, int $gestoreId, string $data): int
    {
        if ($idCorsa === null) {
            $inserimento = $this->connessione->prepare(
                "INSERT INTO prg1_CORSA (DataCorsa, StatoCorsa, CodConvoglio, IdUtenteGestore)
                 VALUES (:data, 'Programmata', :convoglio, :gestore)"
            );
            $inserimento->execute([':data' => $data, ':convoglio' => $convoglioId, ':gestore' => $gestoreId]);
            return (int) $this->connessione->lastInsertId();
        }
        $aggiorna = $this->connessione->prepare(
            'UPDATE prg1_CORSA SET DataCorsa = :data, CodConvoglio = :convoglio, IdUtenteGestore = :gestore
             WHERE IdCorsa = :id'
        );
        $aggiorna->execute([':data' => $data, ':convoglio' => $convoglioId, ':gestore' => $gestoreId, ':id' => $idCorsa]);
        return $idCorsa;
    }

    // Scrive una prg1_FERMATA per ogni stazione e una prg1_PERCORRENZA per ogni sub-tratta attraversata.
    // Se una sub-tratta è occupata, il convoglio attende nella stazione corrente prima di impegnarla.
    // Restituisce l'istante di arrivo all'ultima stazione.
    private function salvaFermateEPercorrenze(int $idCorsa, int $convoglioId, array $percorso, DateTimeImmutable $inizio): DateTimeImmutable
    {
        $inserisciFermata = $this->connessione->prepare(
            'INSERT INTO prg1_FERMATA (IdCorsa, IdStazione, OrdineFermata, OraArrivoPrevista, OraPartenzaPrevista)
             VALUES (:corsa, :stazione, :ordine, :arrivo, :partenza)'
        );
        $inserisciPercorrenza = $this->connessione->prepare(
            'INSERT INTO prg1_PERCORRENZA (IdCorsa, IdSubTratta, OraInizioImpegno, OraFineImpegno)
             VALUES (:corsa, :subtratta, :inizio, :fine)'
        );
        $cercaSubTratta = $this->connessione->prepare(
            'SELECT IdSubTratta FROM prg1_SUB_TRATTA WHERE IdStazionePartenza = :a1 AND IdStazioneArrivo = :b1
             UNION SELECT IdSubTratta FROM prg1_SUB_TRATTA WHERE IdStazionePartenza = :b2 AND IdStazioneArrivo = :a2'
        );
        $bloccaSubTratta = $this->connessione->prepare(
            'SELECT IdSubTratta FROM prg1_SUB_TRATTA WHERE IdSubTratta = :id FOR UPDATE'
        );

        $ultimo = count($percorso) - 1;
        $orologio = $inizio;
        foreach ($percorso as $indice => $stazione) {
            $orologioPartenza = null;
            $orologioSuccessivo = null;
            if ($indice < $ultimo) {
                $successiva = $percorso[$indice + 1];
                $distanza = abs((float) $stazione['KmProgressivo'] - (float) $successiva['KmProgressivo']);
                $minuti = max(1, (int) ceil($distanza / 50 * 60));
                $cercaSubTratta->execute([
                    ':a1' => (int) $stazione['IdStazione'],
                    ':b1' => (int) $successiva['IdStazione'],
                    ':b2' => (int) $successiva['IdStazione'],
                    ':a2' => (int) $stazione['IdStazione'],
                ]);
                $idSubTratta = (int) $cercaSubTratta->fetchColumn();
                if (!$idSubTratta) {
                    throw new RuntimeException('Manca una sub-tratta tra due stazioni consecutive.');
                }

                // Il blocco sulla sub-tratta serializza le corse concorrenti sullo stesso binario.
                $bloccaSubTratta->execute([':id' => $idSubTratta]);
                $bloccaSubTratta->fetchColumn();
                $orologioPartenza = $this->prossimaPartenzaLibera(
                    $idCorsa,
                    $convoglioId,
                    $idSubTratta,
                    $orologio,
                    $minuti
                );
                $orologioSuccessivo = $orologioPartenza->modify('+' . $minuti . ' minutes');
                if ($orologioSuccessivo->format('Y-m-d') !== $inizio->format('Y-m-d')) {
                    throw new RuntimeException('La corsa supera la mezzanotte; scegli un orario di partenza precedente.');
                }
                $inserisciPercorrenza->execute([
                    ':corsa' => $idCorsa,
                    ':subtratta' => $idSubTratta,
                    ':inizio' => $orologioPartenza->format('Y-m-d H:i:s'),
                    ':fine' => $orologioSuccessivo->format('Y-m-d H:i:s'),
                ]);
            }

            $inserisciFermata->execute([
                ':corsa' => $idCorsa,
                ':stazione' => (int) $stazione['IdStazione'],
                ':ordine' => $indice + 1,
                ':arrivo' => $indice === 0 ? null : $orologio->format('H:i:s'),
                ':partenza' => $orologioPartenza === null ? null : $orologioPartenza->format('H:i:s'),
            ]);
            if ($orologioSuccessivo !== null) {
                $orologio = $orologioSuccessivo;
            }
        }
        return $orologio;
    }

    // Regola: un convoglio può marciare solo con una locomotiva più almeno una carrozza/bagagliaio,
    // oppure con una sola automotrice (autonoma).
    private function verificaComposizione(int $convoglioId): void
    {
        $istruzione = $this->connessione->prepare(
            "SELECT SUM(m.Tipologia = 'Locomotiva') AS Locomotive,
                    SUM(m.Tipologia = 'Automotrice') AS Automotrici
             FROM prg1_COMPOSIZIONE comp JOIN prg1_MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
             WHERE comp.CodConvoglio = :id"
        );
        $istruzione->execute([':id' => $convoglioId]);
        $conteggi = $istruzione->fetch();
        $locomotive = (int) ($conteggi['Locomotive'] ?? 0);
        $automotrici = (int) ($conteggi['Automotrici'] ?? 0);
        $carrozze = $this->connessione->prepare(
            "SELECT COUNT(*) FROM prg1_COMPOSIZIONE comp
             JOIN prg1_MATERIALE_ROTABILE m ON m.Matricola = comp.MatricolaRotabile
             WHERE comp.CodConvoglio = :id AND m.Tipologia IN ('Carrozza', 'Bagagliaio')"
        );
        $carrozze->execute([':id' => $convoglioId]);
        if (
            !$conteggi || $locomotive > 1
            || ($locomotive === 1 && ($automotrici > 0 || (int) $carrozze->fetchColumn() < 1))
            || ($locomotive === 0 && $automotrici < 1)
        ) {
            throw new RuntimeException('Composizione non marciante: serve una locomotiva e almeno un veicolo passeggeri, oppure un’automotrice.');
        }
    }

    // Regola di continuità: il convoglio deve trovarsi fisicamente nella stazione di partenza.
    // Si parte dalla posizione registrata e, se esiste una corsa precedente già conclusa, dalla sua ultima fermata.
    private function verificaPosizioneConvoglio(int $convoglioId, ?int $idCorsaEscluso, int $origine, string $inizio): void
    {
        $posizione = $this->connessione->prepare('SELECT StazioneAttuale FROM prg1_CONVOGLIO WHERE CodConvoglio = :id');
        $posizione->execute([':id' => $convoglioId]);
        $stazioneAttesa = $posizione->fetchColumn();
        if ($stazioneAttesa === false || $stazioneAttesa === null) {
            throw new RuntimeException('La posizione attuale del convoglio non è registrata.');
        }

        $sqlPrecedente =
            "SELECT c.IdCorsa, MAX(p.OraFineImpegno) AS FineCorsa
             FROM prg1_CORSA c JOIN prg1_PERCORRENZA p ON p.IdCorsa = c.IdCorsa
             WHERE c.CodConvoglio = :convoglio AND c.StatoCorsa <> 'Soppressa'";
        $parametri = [':convoglio' => $convoglioId, ':inizio' => $inizio];
        if ($idCorsaEscluso !== null) {
            $sqlPrecedente .= ' AND c.IdCorsa <> :escluso';
            $parametri[':escluso'] = $idCorsaEscluso;
        }
        $sqlPrecedente .= ' GROUP BY c.IdCorsa HAVING MAX(p.OraFineImpegno) <= :inizio ORDER BY FineCorsa DESC LIMIT 1';
        $precedente = $this->connessione->prepare($sqlPrecedente);
        $precedente->execute($parametri);
        $idCorsaPrecedente = $precedente->fetchColumn();
        if ($idCorsaPrecedente !== false) {
            $fermate = $this->fermateCorsa((int) $idCorsaPrecedente);
            if ($fermate) {
                $stazioneAttesa = (int) $fermate[count($fermate) - 1]['IdStazione'];
            }
        }
        if ((int) $stazioneAttesa !== $origine) {
            throw new RuntimeException('Il convoglio non risulta fisicamente presente nella stazione di partenza.');
        }
    }

    // Regola di continuità (verso il futuro): la prossima corsa del convoglio deve partire
    // dalla stazione in cui questa corsa lo lascia.
    private function verificaProssimaPosizione(int $convoglioId, int $idCorsa, int $destinazione, string $fine): void
    {
        $successiva = $this->connessione->prepare(
            "SELECT c.IdCorsa, MIN(p.OraInizioImpegno) AS InizioCorsa
             FROM prg1_CORSA c JOIN prg1_PERCORRENZA p ON p.IdCorsa = c.IdCorsa
             WHERE c.CodConvoglio = :convoglio AND c.StatoCorsa = 'Programmata'
               AND c.IdCorsa <> :corsa
             GROUP BY c.IdCorsa
             HAVING MIN(p.OraInizioImpegno) >= :fine
             ORDER BY InizioCorsa LIMIT 1"
        );
        $successiva->execute([':convoglio' => $convoglioId, ':corsa' => $idCorsa, ':fine' => $fine]);
        $idCorsaSuccessiva = $successiva->fetchColumn();
        if ($idCorsaSuccessiva === false) {
            return;
        }
        $fermate = $this->fermateCorsa((int) $idCorsaSuccessiva);
        if ($fermate && (int) $fermate[0]['IdStazione'] !== $destinazione) {
            throw new RuntimeException('La corsa successiva assegnata al convoglio parte da una stazione diversa da quella di arrivo.');
        }
    }

    // Attende nella stazione corrente finché la sub-tratta è libera; un convoglio non può sovrapporre corse.
    private function prossimaPartenzaLibera(
        int $idCorsa,
        int $convoglioId,
        int $idSubTratta,
        DateTimeImmutable $arrivoStazione,
        int $minutiPercorrenza
    ): DateTimeImmutable {
        $partenza = $arrivoStazione;
        $conflittiTratta = $this->connessione->prepare(
            'SELECT p.OraFineImpegno FROM prg1_PERCORRENZA p JOIN prg1_CORSA c ON c.IdCorsa = p.IdCorsa
             WHERE p.IdSubTratta = :subtratta AND c.StatoCorsa <> \'Soppressa\'
               AND p.IdCorsa <> :corsa AND p.OraInizioImpegno < :fine AND p.OraFineImpegno > :inizio
             ORDER BY p.OraFineImpegno FOR UPDATE'
        );
        $convoglio = $this->connessione->prepare(
            'SELECT p.IdCorsa FROM prg1_PERCORRENZA p JOIN prg1_CORSA c ON c.IdCorsa = p.IdCorsa
             WHERE c.CodConvoglio = :convoglio AND c.StatoCorsa <> \'Soppressa\'
               AND p.IdCorsa <> :corsa AND p.OraInizioImpegno < :fine AND p.OraFineImpegno > :inizio
             LIMIT 1 FOR UPDATE'
        );
        while (true) {
            $fine = $partenza->modify('+' . $minutiPercorrenza . ' minutes');
            if ($fine->format('Y-m-d') !== $arrivoStazione->format('Y-m-d')) {
                throw new RuntimeException('La corsa supera la mezzanotte; scegli un orario di partenza precedente.');
            }
            $inizioSql = $partenza->format('Y-m-d H:i:s');
            $fineSql = $fine->format('Y-m-d H:i:s');
            $convoglio->execute([
                ':convoglio' => $convoglioId,
                ':corsa' => $idCorsa,
                ':inizio' => $arrivoStazione->format('Y-m-d H:i:s'),
                ':fine' => $fineSql,
            ]);
            if ($convoglio->fetchColumn() !== false) {
                throw new RuntimeException('Il convoglio è già assegnato a un’altra corsa in quell’orario.');
            }
            $conflittiTratta->execute([
                ':subtratta' => $idSubTratta,
                ':corsa' => $idCorsa,
                ':inizio' => $inizioSql,
                ':fine' => $fineSql,
            ]);
            $fineConflitto = null;
            foreach ($conflittiTratta->fetchAll(PDO::FETCH_COLUMN) as $fineOccupazione) {
                $istante = new DateTimeImmutable($fineOccupazione);
                if ($fineConflitto === null || $istante > $fineConflitto) {
                    $fineConflitto = $istante;
                }
            }
            if ($fineConflitto === null) {
                return $partenza;
            }
            $partenza = $fineConflitto;
        }
    }
}
