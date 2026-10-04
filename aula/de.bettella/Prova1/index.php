<?php
declare(strict_types=1);

require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/request.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/paysteam.php';
require_once __DIR__ . '/models/Corsa.php';
require_once __DIR__ . '/models/Biglietto.php';
require_once __DIR__ . '/routes/pubblico.php';
require_once __DIR__ . '/routes/cliente.php';
require_once __DIR__ . '/routes/admin.php';
require_once __DIR__ . '/routes/esercizio.php';

// Front controller: ogni area del sito ha il proprio file in routes/.
try {
    $db = (new Database())->ottieniConnessione();
    $corsaModel = new Corsa($db);
    $bigliettoModel = new Biglietto($db);
    if (pagamento_paysteam()) {
        $bigliettoModel->rilasciaPrenotazioniScadute();
    }
    $azione = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'home';

    $gestita = route_pubblico($azione, $db, $corsaModel, $bigliettoModel)
        || route_cliente($azione, $db, $corsaModel, $bigliettoModel)
        || route_admin($azione, $db, $corsaModel, $bigliettoModel)
        || route_esercizio($azione, $db, $corsaModel, $bigliettoModel);
    if (!$gestita) {
        http_response_code(404);
        throw new RuntimeException('Pagina non trovata.');
    }
} catch (Throwable $errore) {
    if (!$errore instanceof RuntimeException) {
        error_log((string) $errore);
        http_response_code(500);
        $errore = new RuntimeException('Si è verificato un errore interno. Riprova più tardi.');
    }
    // Gli errori del modulo convogli tornano alla sezione anche quando hanno un codice HTTP di errore.
    $azionePost = is_string($_GET['action'] ?? null) ? $_GET['action'] : '';
    $utentePost = utente_corrente();
    $erroreNelModuloConvogli = $azionePost === 'salva-convoglio'
        && ($utentePost['Ruolo'] ?? null) === 'OperatoreEsercizio';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
        && (http_response_code() < 400 || $erroreNelModuloConvogli)) {
        $urlRitorno = url_ritorno_form($azionePost, $_POST);
        if ($urlRitorno !== null) {
            $datiPrecedenti = $_POST;
            unset($datiPrecedenti['password'], $datiPrecedenti['_csrf']);
            $_SESSION['dati_precedenti'] = ['form' => $azionePost, 'data' => $datiPrecedenti];
            if (in_array($azionePost, ['salva-corsa', 'salva-convoglio', 'elimina-corsa', 'elimina-convoglio', 'approva-richiesta', 'rifiuta-richiesta', 'richiesta-corsa', 'sopprimi-corsa'], true)) {
                $sezione = ['salva-corsa' => 'corsa', 'salva-convoglio' => 'convoglio', 'elimina-corsa' => 'elenco_corse', 'elimina-convoglio' => 'elenco_convogli', 'approva-richiesta' => 'richieste', 'rifiuta-richiesta' => 'richieste', 'richiesta-corsa' => 'richiesta_corsa', 'sopprimi-corsa' => 'report_corse'][$azionePost];
                $_SESSION['messaggio_' . $sezione] = ['tipo' => 'error', 'testo' => $errore->getMessage()];
            } else {
                messaggio_flash('error', $errore->getMessage());
            }
            reindirizza($urlRitorno);
        }
    }
    mostra_errore($errore);
}
