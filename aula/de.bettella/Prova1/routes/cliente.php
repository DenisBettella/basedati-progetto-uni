<?php
declare(strict_types=1);

// Area cliente: prenotazione, storico, modifica e annullamento dei biglietti.
// Restituisce true se l'azione richiesta appartiene a quest'area ed è stata gestita.
function route_cliente(string $azione, PDO $db, Corsa $corsaModel, Biglietto $bigliettoModel): bool
{
    switch ($azione) {
        case 'prenota':
            $idCorsa = intero_positivo($_GET['idCorsa'] ?? null, 'Corsa');
            $corsa = $corsaModel->dettaglioCorsa($idCorsa);
            if (!$corsa || $corsa['StatoCorsa'] !== 'Programmata' || $corsa['DataCorsa'] < date('Y-m-d')) {
                throw new RuntimeException('Questa corsa non è acquistabile.');
            }
            $fermate = $corsaModel->fermateCorsa($idCorsa);
            $partenza = isset($_GET['partenza']) && $_GET['partenza'] !== '' ? intero_positivo($_GET['partenza'], 'Partenza') : null;
            $arrivo = isset($_GET['arrivo']) && $_GET['arrivo'] !== '' ? intero_positivo($_GET['arrivo'], 'Arrivo') : null;
            $posti = [];
            $erroreDisponibilita = '';
            $kmPartenza = $kmArrivo = 0;
            if ($partenza && $arrivo) {
                try {
                    $posti = $corsaModel->postiDisponibili($idCorsa, $partenza, $arrivo);
                    foreach ($fermate as $fermata) {
                        if ((int) $fermata['IdStazione'] === $partenza) {
                            $kmPartenza = (float) $fermata['KmProgressivo'];
                        }
                        if ((int) $fermata['IdStazione'] === $arrivo) {
                            $kmArrivo = (float) $fermata['KmProgressivo'];
                        }
                    }
                } catch (RuntimeException $e) {
                    $erroreDisponibilita = $e->getMessage();
                }
            }
            mostra_vista('prenota', [
                'titolo' => 'Prenota un posto',
                'corsa' => $corsa,
                'fermate' => $fermate,
                'partenza' => $partenza,
                'arrivo' => $arrivo,
                'posti' => $posti,
                'kmPartenza' => $kmPartenza,
                'kmArrivo' => $kmArrivo,
                'erroreDisponibilita' => $erroreDisponibilita,
            ]);
            break;

        case 'acquista':
            richiedi_post();
            $utente = richiedi_ruolo('Cliente');
            [$matricola, $numeroPosto] = leggi_posto((string) ($_POST['posto'] ?? ''));
            $idBiglietto = $bigliettoModel->acquistaBiglietto(
                (int) $utente['IdUtente'],
                intero_positivo($_POST['idCorsa'] ?? null, 'Corsa'),
                intero_positivo($_POST['partenza'] ?? null, 'Stazione di partenza'),
                intero_positivo($_POST['arrivo'] ?? null, 'Stazione di arrivo'),
                $matricola,
                $numeroPosto
            );
            messaggio_flash('success', 'Prenotazione confermata. Biglietto #' . $idBiglietto . '.');
            reindirizza('?action=storico');

        case 'storico':
            $utente = richiedi_ruolo('Cliente');
            mostra_vista('storico', [
                'titolo' => 'Le mie prenotazioni',
                'biglietti' => $bigliettoModel->storicoBiglietti((int) $utente['IdUtente']),
            ]);
            break;

        case 'modifica':
            $utente = richiedi_ruolo('Cliente');
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                richiedi_post();
                [$matricola, $numeroPosto] = leggi_posto((string) ($_POST['posto'] ?? ''));
                $bigliettoModel->modificaBiglietto(
                    intero_positivo($_POST['id'] ?? null, 'Biglietto'),
                    (int) $utente['IdUtente'],
                    intero_positivo($_POST['corsa'] ?? null, 'Corsa'),
                    intero_positivo($_POST['partenza'] ?? null, 'Partenza'),
                    intero_positivo($_POST['arrivo'] ?? null, 'Arrivo'),
                    $matricola,
                    $numeroPosto
                );
                messaggio_flash('success', 'Prenotazione aggiornata.');
                reindirizza('?action=storico');
            }
            $biglietto = $bigliettoModel->bigliettoPerModifica(
                intero_positivo($_GET['id'] ?? null, 'Biglietto'),
                (int) $utente['IdUtente']
            );
            if (!$biglietto) {
                throw new RuntimeException('Biglietto non trovato o non modificabile.');
            }
            $corse = $corsaModel->corseFuture();
            $corsaSelezionata = isset($_GET['corsa']) ? intero_positivo($_GET['corsa'], 'Corsa') : (int) $biglietto['IdCorsa'];
            $partenzaSelezionata = isset($_GET['partenza']) ? intero_positivo($_GET['partenza'], 'Partenza') : (int) $biglietto['IdStazionePartenza'];
            $arrivoSelezionato = isset($_GET['arrivo']) ? intero_positivo($_GET['arrivo'], 'Arrivo') : (int) $biglietto['IdStazioneArrivo'];
            $posti = [];
            $erroreDisponibilita = '';
            try {
                $posti = $corsaModel->postiDisponibili($corsaSelezionata, $partenzaSelezionata, $arrivoSelezionato);
            } catch (RuntimeException $e) {
                $erroreDisponibilita = $e->getMessage();
            }
            mostra_vista('modifica', [
                'titolo' => 'Modifica prenotazione',
                'biglietto' => $biglietto,
                'corse' => $corse,
                'stazioni' => $corsaModel->elencoStazioni(),
                'corsaSelezionata' => $corsaSelezionata,
                'partenzaSelezionata' => $partenzaSelezionata,
                'arrivoSelezionato' => $arrivoSelezionato,
                'posti' => $posti,
                'erroreDisponibilita' => $erroreDisponibilita,
            ]);
            break;

        case 'annulla':
            richiedi_post();
            $utente = richiedi_ruolo('Cliente');
            $bigliettoModel->cancellaBiglietto(
                intero_positivo($_POST['id'] ?? null, 'Biglietto'),
                (int) $utente['IdUtente']
            );
            messaggio_flash('success', 'Biglietto annullato e posto liberato.');
            reindirizza('?action=storico');

        default:
            return false;
    }
    return true;
}
