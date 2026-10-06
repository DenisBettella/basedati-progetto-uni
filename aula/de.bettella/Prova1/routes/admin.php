<?php
declare(strict_types=1);

// Area amministratore: report di occupazione e richieste di corse straordinarie.
// Restituisce true se l'azione richiesta appartiene a quest'area ed è stata gestita.
function route_admin(string $azione, PDO $db, Corsa $corsaModel, Biglietto $bigliettoModel): bool
{
    switch ($azione) {
        case 'amministrazione':
            richiedi_ruolo('Amministratore');
            $periodoDal = normalizza_data(is_string($_GET['dal'] ?? null) ? $_GET['dal'] : date('Y-m-01'));
            $periodoAl = normalizza_data(is_string($_GET['al'] ?? null) ? $_GET['al'] : date('Y-m-t'));
            if ($periodoDal === null || $periodoAl === null) {
                throw new RuntimeException('Seleziona un intervallo di date valido.');
            }
            foreach ([$periodoDal, $periodoAl] as $dataPeriodo) {
                $periodoInterpretato = DateTimeImmutable::createFromFormat('!Y-m-d', $dataPeriodo);
                if (
                    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataPeriodo)
                    || !$periodoInterpretato || $periodoInterpretato->format('Y-m-d') !== $dataPeriodo
                ) {
                    throw new RuntimeException('Seleziona un intervallo di date valido.');
                }
            }
            if ($periodoDal > $periodoAl) {
                throw new RuntimeException('La data iniziale non può essere successiva alla data finale.');
            }
            $reportCorseQuery = $db->prepare(
                "SELECT c.IdCorsa, c.DataCorsa, c.StatoCorsa, cv.Denominazione AS NomeConvoglio,
                    CONCAT((SELECT s.NomeStazione FROM prg1_FERMATA f JOIN prg1_STAZIONE s ON s.IdStazione = f.IdStazione
                            WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata LIMIT 1),
                           ' → ',
                           (SELECT s.NomeStazione FROM prg1_FERMATA f JOIN prg1_STAZIONE s ON s.IdStazione = f.IdStazione
                            WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata DESC LIMIT 1)) AS Itinerario,
                    (SELECT COUNT(*) FROM prg1_BIGLIETTO b WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato') AS Biglietti,
                    (SELECT COALESCE(SUM(b.Importo), 0) FROM prg1_BIGLIETTO b
                     WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato') AS Ricavi,
                    (SELECT COALESCE(SUM(m.PostiTotali), 0) FROM prg1_COMPOSIZIONE cp
                     JOIN prg1_MATERIALE_ROTABILE m ON m.Matricola = cp.MatricolaRotabile
                     WHERE cp.CodConvoglio = c.CodConvoglio) AS PostiTotali,
                    (SELECT ABS(MAX(s.KmProgressivo) - MIN(s.KmProgressivo)) * 5
                     FROM prg1_FERMATA f JOIN prg1_STAZIONE s ON s.IdStazione = f.IdStazione
                     WHERE f.IdCorsa = c.IdCorsa) AS Costi,
                    (SELECT COALESCE(SUM(b.Importo), 0) FROM prg1_BIGLIETTO b
                     WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato')
                      - (SELECT ABS(MAX(s.KmProgressivo) - MIN(s.KmProgressivo)) * 5
                         FROM prg1_FERMATA f JOIN prg1_STAZIONE s ON s.IdStazione = f.IdStazione
                         WHERE f.IdCorsa = c.IdCorsa) AS Margine
                 FROM prg1_CORSA c JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                 WHERE c.DataCorsa BETWEEN :dal AND :al
                 ORDER BY c.DataCorsa DESC"
            );
            $reportCorseQuery->execute([':dal' => $periodoDal, ':al' => $periodoAl]);
            $reportCorse = $reportCorseQuery->fetchAll();
            $riempimentoQuery = $db->prepare(
                "SELECT c.IdCorsa, c.DataCorsa, cv.Denominazione AS NomeConvoglio,
                    sp.NomeStazione AS Partenza, sa.NomeStazione AS Arrivo,
                    COUNT(DISTINCT CASE WHEN op.Stato IN ('Confermato', 'Prenotato') THEN CONCAT(op.MatricolaRotabile, '-', op.NumeroPosto) END) AS Occupati,
                    (SELECT COALESCE(SUM(m.PostiTotali), 0) FROM prg1_COMPOSIZIONE cp
                     JOIN prg1_MATERIALE_ROTABILE m ON m.Matricola = cp.MatricolaRotabile
                     WHERE cp.CodConvoglio = c.CodConvoglio) AS Capienza
                 FROM prg1_PERCORRENZA p JOIN prg1_CORSA c ON c.IdCorsa = p.IdCorsa
                 JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                 JOIN prg1_SUB_TRATTA st ON st.IdSubTratta = p.IdSubTratta
                 JOIN prg1_STAZIONE sp ON sp.IdStazione = st.IdStazionePartenza
                 JOIN prg1_STAZIONE sa ON sa.IdStazione = st.IdStazioneArrivo
                 LEFT JOIN prg1_OCCUPAZIONE_POSTO op ON op.IdCorsa = p.IdCorsa AND op.IdSubTratta = p.IdSubTratta
                 WHERE c.DataCorsa BETWEEN :dal AND :al
                 GROUP BY c.IdCorsa, p.IdSubTratta ORDER BY c.DataCorsa DESC, p.OraInizioImpegno"
            );
            $riempimentoQuery->execute([':dal' => $periodoDal, ':al' => $periodoAl]);
            $riempimento = $riempimentoQuery->fetchAll();
            $richieste = $db->prepare(
                'SELECT r.*, sp.NomeStazione AS NomePartenza, sa.NomeStazione AS NomeArrivo
                 FROM prg1_RICHIESTA_CORSA r JOIN prg1_STAZIONE sp ON sp.IdStazione = r.IdStazionePartenza
                 JOIN prg1_STAZIONE sa ON sa.IdStazione = r.IdStazioneArrivo
                 WHERE r.IdUtente = :utente ORDER BY r.DataRichiesta DESC'
            );
            $richieste->execute([':utente' => utente_corrente()['IdUtente']]);
            mostra_vista('amministrazione', [
                'titolo' => 'Backoffice amministrativo',
                'reportCorse' => $reportCorse,
                'riempimento' => $riempimento,
                'periodFrom' => $periodoDal,
                'periodTo' => $periodoAl,
                'stazioni' => $corsaModel->elencoStazioni(),
                'richieste' => $richieste->fetchAll(),
            ]);
            break;

        case 'richiesta-corsa':
            richiedi_post();
            $utente = richiedi_ruolo('Amministratore');
            $data = normalizza_data(is_string($_POST['data'] ?? null) ? $_POST['data'] : '') ?? '';
            $ora = (string) ($_POST['ora'] ?? '');
            $dataRichiesta = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
            $oraRichiesta = DateTimeImmutable::createFromFormat('!H:i', $ora);
            if (
                !$dataRichiesta || $dataRichiesta->format('Y-m-d') !== $data || $dataRichiesta < new DateTimeImmutable('today')
                || !$oraRichiesta || $oraRichiesta->format('H:i') !== $ora
            ) {
                throw new RuntimeException('Data e ora della richiesta non valide.');
            }
            $partenza = intero_positivo($_POST['partenza'] ?? null, 'Partenza');
            $arrivo = intero_positivo($_POST['arrivo'] ?? null, 'Arrivo');
            if ($partenza === $arrivo) {
                throw new RuntimeException('Partenza e arrivo devono essere diversi.');
            }
            $inserimento = $db->prepare(
                "INSERT INTO prg1_RICHIESTA_CORSA
                 (IdUtente, DataCorsa, IdStazionePartenza, IdStazioneArrivo, OraPartenza)
                 VALUES (:utente, :data, :partenza, :arrivo, :ora)"
            );
            $inserimento->execute([
                ':utente' => $utente['IdUtente'],
                ':data' => $data,
                ':partenza' => $partenza,
                ':arrivo' => $arrivo,
                ':ora' => $ora . ':00',
            ]);
            $_SESSION['messaggio_richiesta_corsa'] = ['tipo' => 'success', 'testo' => 'Richiesta inviata all’ufficio esercizio.'];
            reindirizza('?action=amministrazione#richiedi-corsa');

        case 'sopprimi-corsa':
            richiedi_post();
            richiedi_ruolo('Amministratore');
            $corsaModel->sopprimiCorsaVuota(intero_positivo($_POST['id'] ?? null, 'Corsa'));
            $_SESSION['messaggio_report_corse'] = ['tipo' => 'success', 'testo' => 'Corsa vuota soppressa.'];
            reindirizza('?action=amministrazione#report-corse');

        default:
            return false;
    }
    return true;
}
