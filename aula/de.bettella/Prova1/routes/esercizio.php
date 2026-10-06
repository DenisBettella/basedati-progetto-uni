<?php
declare(strict_types=1);

// Ufficio esercizio: convogli, corse e gestione delle richieste.
// Restituisce true se l'azione richiesta appartiene a quest'area ed è stata gestita.
function route_esercizio(string $azione, PDO $db, Corsa $corsaModel, Biglietto $bigliettoModel): bool
{
    switch ($azione) {
        case 'esercizio':
            richiedi_ruolo('OperatoreEsercizio');
            $convogli = $corsaModel->elencoConvogli();
            $inventario = $corsaModel->inventarioRotabili();
            $convoglioInModifica = null;
            $materialeSelezionato = [];
            if (isset($_GET['modificaConvoglio'])) {
                $convoglioId = intero_positivo($_GET['modificaConvoglio'], 'Convoglio');
                $istruzione = $db->prepare(
                    "SELECT * FROM prg1_CONVOGLIO WHERE CodConvoglio = :id AND NOT EXISTS (
                        SELECT 1 FROM prg1_CORSA c WHERE c.CodConvoglio = prg1_CONVOGLIO.CodConvoglio
                          AND c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
                    )"
                );
                $istruzione->execute([':id' => $convoglioId]);
                $convoglioInModifica = $istruzione->fetch();
                if (!$convoglioInModifica) {
                    $_SESSION['messaggio_convoglio'] = [
                        'tipo' => 'error',
                        'testo' => 'Convoglio inesistente o già assegnato a corse programmate.',
                    ];
                    reindirizza('?action=esercizio#crea-convoglio');
                }
                $materiale = $db->prepare('SELECT MatricolaRotabile FROM prg1_COMPOSIZIONE WHERE CodConvoglio = :id ORDER BY OrdineNelConvoglio');
                $materiale->execute([':id' => $convoglioId]);
                $materialeSelezionato = $materiale->fetchAll(PDO::FETCH_COLUMN);
            }
            $materialeDisponibile = $db->prepare(
                $convoglioInModifica
                ? 'SELECT m.* FROM prg1_MATERIALE_ROTABILE m WHERE NOT EXISTS (
                           SELECT 1 FROM prg1_COMPOSIZIONE comp WHERE comp.MatricolaRotabile = m.Matricola
                             AND comp.CodConvoglio <> :convoglio
                       ) ORDER BY m.Tipologia, m.Matricola'
                : 'SELECT m.* FROM prg1_MATERIALE_ROTABILE m WHERE NOT EXISTS (
                           SELECT 1 FROM prg1_COMPOSIZIONE comp WHERE comp.MatricolaRotabile = m.Matricola
                       ) ORDER BY m.Tipologia, m.Matricola'
            );
            $materialeDisponibile->execute($convoglioInModifica ? [':convoglio' => $convoglioInModifica['CodConvoglio']] : []);
            $corsaInModifica = null;
            if (isset($_GET['modificaCorsa'])) {
                $idCorsaInModifica = intero_positivo($_GET['modificaCorsa'], 'Corsa');
                $istruzione = $db->prepare(
                    "SELECT c.*, cv.Denominazione FROM prg1_CORSA c JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                     WHERE c.IdCorsa = :id AND c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
                       AND NOT EXISTS (SELECT 1 FROM prg1_BIGLIETTO b WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato')"
                );
                $istruzione->execute([':id' => $idCorsaInModifica]);
                $corsaInModifica = $istruzione->fetch();
                if (!$corsaInModifica) {
                    throw new RuntimeException('La corsa non esiste o ha già biglietti confermati.');
                }
                $fermate = $corsaModel->fermateCorsa($idCorsaInModifica);
                $corsaInModifica['IdPartenza'] = (int) $fermate[0]['IdStazione'];
                $corsaInModifica['IdArrivo'] = (int) $fermate[count($fermate) - 1]['IdStazione'];
                $corsaInModifica['OraPartenza'] = substr($fermate[0]['OraPartenzaPrevista'], 0, 5);
            }
            $righeCorse = $db->query(
                "SELECT c.IdCorsa, c.DataCorsa, cv.Denominazione AS NomeConvoglio,
                    MIN(f.OraPartenzaPrevista) AS OraPartenza, MAX(f.OraArrivoPrevista) AS OraArrivo,
                    CONCAT(
                        (SELECT s.NomeStazione FROM prg1_FERMATA f JOIN prg1_STAZIONE s ON s.IdStazione = f.IdStazione
                         WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata LIMIT 1),
                        ' → ',
                        (SELECT s.NomeStazione FROM prg1_FERMATA f JOIN prg1_STAZIONE s ON s.IdStazione = f.IdStazione
                         WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata DESC LIMIT 1)
                    ) AS Itinerario,
                    COUNT(DISTINCT b.IdBiglietto) AS Biglietti
                 FROM prg1_CORSA c JOIN prg1_CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                 JOIN prg1_FERMATA f ON f.IdCorsa = c.IdCorsa
                 LEFT JOIN prg1_BIGLIETTO b ON b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato'
                 WHERE c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
                 GROUP BY c.IdCorsa ORDER BY c.DataCorsa, OraPartenza"
            )->fetchAll();
            $richieste = $db->query(
                "SELECT r.*, u.Nome, u.Cognome, sp.NomeStazione AS NomePartenza, sa.NomeStazione AS NomeArrivo
                 FROM prg1_RICHIESTA_CORSA r JOIN prg1_UTENTE u ON u.IdUtente = r.IdUtente
                 JOIN prg1_STAZIONE sp ON sp.IdStazione = r.IdStazionePartenza
                 JOIN prg1_STAZIONE sa ON sa.IdStazione = r.IdStazioneArrivo
                 WHERE r.Stato = 'In attesa' ORDER BY r.DataRichiesta"
            )->fetchAll();
            mostra_vista('esercizio', [
                'titolo' => 'Backoffice di esercizio',
                'stazioni' => $corsaModel->elencoStazioni(),
                'inventario' => $inventario,
                'convogli' => $convogli,
                'rotabiliDisponibili' => $materialeDisponibile->fetchAll(),
                'rotabiliSelezionati' => array_values($materialeSelezionato),
                'editConvoglio' => $convoglioInModifica ?: null,
                'editCorsa' => $corsaInModifica ?: null,
                'corse' => $righeCorse,
                'richieste' => $richieste,
            ]);
            break;

        case 'salva-convoglio':
            richiedi_post();
            $utente = richiedi_ruolo('OperatoreEsercizio');
            $id = isset($_POST['id']) ? intero_positivo($_POST['id'], 'Convoglio') : null;
            $nome = trim((string) ($_POST['denominazione'] ?? ''));
            if ($nome === '' || strlen($nome) > 100) {
                throw new RuntimeException('Inserisci una denominazione (massimo 100 caratteri).');
            }
            $idStazione = intero_positivo($_POST['stazione'] ?? null, 'Stazione');
            $materiale = $_POST['rotabili'] ?? [];
            if (!is_array($materiale) || count($materiale) < 1 || count($materiale) > 13) {
                throw new RuntimeException('Seleziona i rotabili della composizione.');
            }
            $materiale = array_values(array_unique(array_map('strval', $materiale)));
            $segnaposto = implode(',', array_fill(0, count($materiale), '?'));
            $controllo = $db->prepare(
                "SELECT Matricola, Tipologia FROM prg1_MATERIALE_ROTABILE WHERE Matricola IN ($segnaposto)"
            );
            $controllo->execute($materiale);
            $tipi = $controllo->fetchAll();
            if (count($tipi) !== count($materiale)) {
                throw new RuntimeException('Uno o più rotabili selezionati non esistono.');
            }
            $locomotive = count(array_filter($tipi, static fn(array $r): bool => $r['Tipologia'] === 'Locomotiva'));
            $automotrices = count(array_filter($tipi, static fn(array $r): bool => $r['Tipologia'] === 'Automotrice'));
            $carrozze = count(array_filter($tipi, static fn(array $r): bool => in_array($r['Tipologia'], ['Carrozza', 'Bagagliaio'], true)));
            if (
                $locomotive > 1 || ($locomotive === 1 && ($automotrices > 0 || $carrozze < 1))
                || ($locomotive === 0 && $automotrices < 1)
            ) {
                throw new RuntimeException('Composizione non valida: serve una locomotiva e un veicolo passeggeri, oppure un’automotrice.');
            }
            $tipoPerMatricola = [];
            foreach ($tipi as $tipo) {
                $tipoPerMatricola[$tipo['Matricola']] = $tipo['Tipologia'];
            }
            usort($materiale, static function (string $a, string $b) use ($tipoPerMatricola): int {
                $priorita = static fn(string $tipo): int => in_array($tipo, ['Locomotiva', 'Automotrice'], true) ? 0 : 1;
                return $priorita($tipoPerMatricola[$a]) <=> $priorita($tipoPerMatricola[$b])
                    ?: strcmp($a, $b);
            });
            $db->beginTransaction();
            try {
                if ($id === null) {
                    $inserimento = $db->prepare(
                        "INSERT INTO prg1_CONVOGLIO (Denominazione, Stato, StazioneAttuale, IdUtenteCreatore)
                         VALUES (:denominazione, 'InSosta', :stazione, :utente)"
                    );
                    $inserimento->execute([':denominazione' => $nome, ':stazione' => $idStazione, ':utente' => $utente['IdUtente']]);
                    $id = (int) $db->lastInsertId();
                } else {
                    $controlloUso = $db->prepare(
                        "SELECT COUNT(*) FROM prg1_CORSA WHERE CodConvoglio = :id AND StatoCorsa = 'Programmata'
                         AND DataCorsa >= CURRENT_DATE"
                    );
                    $controlloUso->execute([':id' => $id]);
                    if ((int) $controlloUso->fetchColumn() > 0) {
                        throw new RuntimeException('Rimuovi o modifica prima le corse future assegnate al convoglio.');
                    }
                    $stato = uno_tra($_POST, 'stato', ['InSosta', 'InManutenzione'], 'Stato convoglio');
                    $db->prepare('UPDATE prg1_CONVOGLIO SET Denominazione = :denominazione, StazioneAttuale = :stazione, Stato = :stato WHERE CodConvoglio = :id')
                        ->execute([':denominazione' => $nome, ':stazione' => $idStazione, ':stato' => $stato, ':id' => $id]);
                    $db->prepare('DELETE FROM prg1_COMPOSIZIONE WHERE CodConvoglio = :id')->execute([':id' => $id]);
                }
                $inserisciComposizione = $db->prepare(
                    'INSERT INTO prg1_COMPOSIZIONE (CodConvoglio, MatricolaRotabile, OrdineNelConvoglio) VALUES (:id, :stock, :order)'
                );
                foreach ($materiale as $indice => $matricola) {
                    $inserisciComposizione->execute([':id' => $id, ':stock' => $matricola, ':order' => $indice + 1]);
                }
                $db->commit();
            } catch (Throwable $errore) {
                $db->rollBack();
                throw $errore;
            }
            $_SESSION['messaggio_convoglio'] = ['tipo' => 'success', 'testo' => 'Composizione del convoglio salvata.'];
            reindirizza('?action=esercizio#crea-convoglio');

        case 'elimina-convoglio':
            richiedi_post();
            richiedi_ruolo('OperatoreEsercizio');
            $id = intero_positivo($_POST['id'] ?? null, 'Convoglio');
            $elimina = $db->prepare(
                'DELETE FROM prg1_CONVOGLIO WHERE CodConvoglio = :id AND NOT EXISTS
                 (SELECT 1 FROM prg1_CORSA WHERE CodConvoglio = :id2)'
            );
            $elimina->execute([':id' => $id, ':id2' => $id]);
            if ($elimina->rowCount() !== 1) {
                throw new RuntimeException('Il convoglio non esiste o risulta già assegnato a una corsa.');
            }
            $_SESSION['messaggio_elenco_convogli'] = ['tipo' => 'success', 'testo' => 'Convoglio eliminato.'];
            reindirizza('?action=esercizio#convogli');

        case 'salva-corsa':
            richiedi_post();
            $utente = richiedi_ruolo('OperatoreEsercizio');
            $convoglioId = intero_positivo($_POST['convoglio'] ?? null, 'Convoglio');
            $data = normalizza_data(is_string($_POST['data'] ?? null) ? $_POST['data'] : '') ?? '';
            $ora = (string) ($_POST['ora'] ?? '');
            $da = intero_positivo($_POST['partenza'] ?? null, 'Partenza');
            $verso = intero_positivo($_POST['arrivo'] ?? null, 'Arrivo');
            if (isset($_POST['id']) && $_POST['id'] !== '') {
                $corsaModel->modificaCorsa(intero_positivo($_POST['id'], 'Corsa'), $convoglioId, (int) $utente['IdUtente'], $data, $ora, $da, $verso);
                $messaggioCorsa = 'Corsa aggiornata.';
            } else {
                $corsaModel->creaCorsa($convoglioId, (int) $utente['IdUtente'], $data, $ora, $da, $verso);
                $messaggioCorsa = 'Corsa pianificata.';
            }
            $_SESSION['messaggio_corsa'] = ['tipo' => 'success', 'testo' => $messaggioCorsa];
            reindirizza('?action=esercizio#pianifica-corsa');

        case 'elimina-corsa':
            richiedi_post();
            richiedi_ruolo('OperatoreEsercizio');
            $corsaModel->eliminaCorsa(intero_positivo($_POST['id'] ?? null, 'Corsa'));
            $_SESSION['messaggio_elenco_corse'] = ['tipo' => 'success', 'testo' => 'Corsa eliminata.'];
            reindirizza('?action=esercizio#corse-pianificate');

        case 'approva-richiesta':
            richiedi_post();
            richiedi_ruolo('OperatoreEsercizio');
            $idRichiesta = intero_positivo($_POST['id'] ?? null, 'Richiesta');
            $db->beginTransaction();
            try {
                $richiesta = $db->prepare(
                    "SELECT * FROM prg1_RICHIESTA_CORSA WHERE IdRichiesta = :id AND Stato = 'In attesa' FOR UPDATE"
                );
                $richiesta->execute([':id' => $idRichiesta]);
                $datiRichiesta = $richiesta->fetch();
                if (!$datiRichiesta) {
                    throw new RuntimeException('Richiesta non trovata o già evasa.');
                }
                $corsaModel->creaCorsa(
                    intero_positivo($_POST['convoglio'] ?? null, 'Convoglio'),
                    (int) utente_corrente()['IdUtente'],
                    $datiRichiesta['DataCorsa'],
                    substr($datiRichiesta['OraPartenza'], 0, 5),
                    (int) $datiRichiesta['IdStazionePartenza'],
                    (int) $datiRichiesta['IdStazioneArrivo']
                );
                $db->prepare("UPDATE prg1_RICHIESTA_CORSA SET Stato = 'Pianificata' WHERE IdRichiesta = :id")
                    ->execute([':id' => $idRichiesta]);
                $db->commit();
            } catch (Throwable $errore) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $errore;
            }
            $_SESSION['messaggio_richieste'] = ['tipo' => 'success', 'testo' => 'Richiesta pianificata.'];
            reindirizza('?action=esercizio#richieste-corse');

        case 'rifiuta-richiesta':
            richiedi_post();
            richiedi_ruolo('OperatoreEsercizio');
            $richiesta = $db->prepare(
                "UPDATE prg1_RICHIESTA_CORSA SET Stato = 'Rifiutata'
                 WHERE IdRichiesta = :id AND Stato = 'In attesa'"
            );
            $richiesta->execute([':id' => intero_positivo($_POST['id'] ?? null, 'Richiesta')]);
            if ($richiesta->rowCount() !== 1) {
                throw new RuntimeException('Richiesta non trovata o già evasa.');
            }
            $_SESSION['messaggio_richieste'] = ['tipo' => 'success', 'testo' => 'Richiesta rifiutata.'];
            reindirizza('?action=esercizio#richieste-corse');

        default:
            return false;
    }
    return true;
}
