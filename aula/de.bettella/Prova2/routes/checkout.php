<?php
declare(strict_types=1);

function token_richiesto(): string
{
    $token = $_GET['token'] ?? $_POST['token'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
        throw new RuntimeException('Transazione non valida.');
    }
    return $token;
}

function route_checkout(string $azione, Transazione $tr): bool
{
    switch ($azione) {
        case 'checkout':
            $token = token_richiesto();
            $utente = richiedi_ruolo('Cliente');
            $t = $tr->perToken($token);
            if ($t['Stato'] !== 'InAttesa') {
                reindirizza('?action=esito&token=' . $token);
            }
            $conto = $tr->conto((int) $utente['IdUtente']);
            mostra_vista('checkout', [
                'titolo' => 'Conferma pagamento · Pay Steam',
                't' => $t,
                'conto' => $conto,
                'carte' => $tr->carte((int) $utente['IdUtente']),
                'saldoSufficiente' => in_centesimi($conto['Saldo']) >= in_centesimi($t['Importo']),
            ]);
            break;

        case 'paga':
            $utente = richiedi_ruolo('Cliente');
            richiedi_post();
            $token = token_richiesto();
            $metodo = $_POST['metodo'] ?? '';
            $idCarta = null;
            if (is_string($metodo) && strpos($metodo, 'carta:') === 0) {
                $idCarta = (int) substr($metodo, 6);
                $metodo = 'Carta';
            } elseif ($metodo !== 'conto') {
                throw new RuntimeException('Scegli come pagare.');
            } else {
                $metodo = 'Conto';
            }
            try {
                $tr->paga($token, (int) $utente['IdUtente'], $metodo, $idCarta);
            } catch (RuntimeException $e) {
                messaggio_flash('error', $e->getMessage());
                reindirizza('?action=checkout&token=' . $token);
            }
            reindirizza('?action=esito&token=' . $token);

        case 'rifiuta':
            richiedi_ruolo('Cliente');
            richiedi_post();
            $token = token_richiesto();
            $tr->rifiuta($token);
            reindirizza('?action=esito&token=' . $token);

        case 'esito':
            $token = token_richiesto();
            $t = $tr->perToken($token);
            if ($t['Stato'] === 'InAttesa') {
                reindirizza('?action=checkout&token=' . $token);
            }
            $esito = in_array($t['Stato'], ['Confermata', 'Rimborsata'], true) ? 'OK' : 'KO';
            mostra_vista('esito', [
                'titolo' => 'Esito pagamento · Pay Steam',
                't' => $t,
                'esito' => $esito,
                // L'esito torna all'applicazione chiamante tramite redirect del browser.
                'urlRitorno' => url_con_parametri($t['UrlRisposta'], [
                    'urlInviante' => $t['UrlInviante'],
                    'idTransazione' => $t['IdTransazioneEsercente'],
                    'esito' => $esito,
                ]),
            ]);
            break;

        default:
            return false;
    }
    return true;
}
