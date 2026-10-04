<?php
declare(strict_types=1);

// Profilo M2M: richieste di pagamento e rimborso dall'applicazione dell'esercente.
function leggi_parametri_api(): array
{
    $corpo = (string) file_get_contents('php://input');
    if ($corpo !== '' && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'json') !== false) {
        $json = json_decode($corpo, true);
        if (!is_array($json)) {
            throw new RuntimeException('Corpo JSON non valido.');
        }
        return $json;
    }
    return $_POST;
}

function parametro_api(array $d, string $chiave, int $max = 500): string
{
    $v = $d[$chiave] ?? '';
    if (!is_scalar($v) || trim((string) $v) === '' || strlen((string) $v) > $max) {
        throw new RuntimeException('Parametro mancante o non valido: ' . $chiave . '.');
    }
    return trim((string) $v);
}

function route_api(string $azione, Transazione $tr): bool
{
    if ($azione !== 'api' && $azione !== 'api-rimborso') {
        return false;
    }
    richiedi_post();
    $d = leggi_parametri_api();
    header('Content-Type: application/json; charset=utf-8');

    $idEsercente = filter_var($d['idEsercente'] ?? null, FILTER_VALIDATE_INT);
    if ($idEsercente === false || $idEsercente < 1) {
        throw new RuntimeException('Parametro mancante o non valido: idEsercente.');
    }
    $idTransazione = parametro_api($d, 'idTransazione', 80);

    if ($azione === 'api-rimborso') {
        $tr->rimborsa($idEsercente, $idTransazione);
        echo json_encode(['idTransazione' => $idTransazione, 'esito' => 'OK']);
        return true;
    }

    $centesimi = importo_in_centesimi($d['prezzo'] ?? '');
    if ($centesimi === null) {
        throw new RuntimeException('Parametro mancante o non valido: prezzo.');
    }
    $t = $tr->crea([
        'idEsercente' => $idEsercente,
        'idTransazione' => $idTransazione,
        'descrizione' => parametro_api($d, 'descrizione', 255),
        'prezzo' => centesimi_in_decimale($centesimi),
        'urlInviante' => parametro_api($d, 'urlInviante'),
        'urlRisposta' => parametro_api($d, 'urlRisposta'),
    ]);
    http_response_code(201);
    echo json_encode([
        'idTransazione' => $idTransazione,
        'token' => $t['Token'],
        'stato' => $t['Stato'],
        'checkout' => '?action=checkout&token=' . $t['Token'],
    ]);
    return true;
}
