<?php
declare(strict_types=1);

require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/config/request.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/Utente.php';
require_once __DIR__ . '/models/Transazione.php';
require_once __DIR__ . '/routes/pubblico.php';
require_once __DIR__ . '/routes/conto.php';
require_once __DIR__ . '/routes/checkout.php';
require_once __DIR__ . '/routes/api.php';

// Front controller di Pay Steam.
$azione = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'home';
$percorsoApi = in_array($azione, ['api', 'api-rimborso'], true);

try {
    $db = (new Database())->ottieniConnessione();
    $utenteModel = new Utente($db);
    $transazioneModel = new Transazione($db);

    $gestita = route_api($azione, $transazioneModel)
        || route_pubblico($azione, $utenteModel)
        || route_conto($azione, $transazioneModel)
        || route_checkout($azione, $transazioneModel);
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
    if ($percorsoApi) {
        if (http_response_code() < 400) {
            http_response_code(400);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['esito' => 'KO', 'errore' => $errore->getMessage()], JSON_UNESCAPED_UNICODE);
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && http_response_code() < 400
        && in_array($azione, ['login', 'registrati', 'aggiungi-carta'], true)) {
        messaggio_flash('error', $errore->getMessage());
        reindirizza($azione === 'aggiungi-carta' ? '?action=carte' : '?action=' . $azione);
    } else {
        mostra_errore($errore);
    }
}
