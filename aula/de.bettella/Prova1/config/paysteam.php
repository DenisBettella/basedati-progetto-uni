<?php
declare(strict_types=1);

// Integrazione con Pay Steam (Prova2): le chiamate server-side usano cURL, il cliente viene portato al checkout dal browser.

function pagamento_modalita(): string
{
    return getenv('PAYMENT_MODE') ?: 'paysteam';
}

function pagamento_abilitato(): bool
{
    return in_array(pagamento_modalita(), ['demo', 'paysteam'], true);
}

function pagamento_paysteam(): bool
{
    return pagamento_modalita() === 'paysteam';
}

function paysteam_percorso(): string
{
    return rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/' . (getenv('P2_DIR') ?: 'Prova2') . '/';
}

// Indirizzo usato da questo server per chiamare Pay Steam.
function paysteam_url_server(): string
{
    return rtrim(getenv('PAYSTEAM_URL') ?: 'http://127.0.0.1' . paysteam_percorso(), '/') . '/';
}

// Indirizzo raggiungibile dal browser del cliente.
function paysteam_url_pubblico(): string
{
    $schema = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http';
    return $schema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . paysteam_percorso();
}

function paysteam_id_esercente(): int
{
    return (int) (getenv('PAYSTEAM_ID_ESERCENTE') ?: 1);
}

function paysteam_chiama(string $azione, array $dati): array
{
    $dati['idEsercente'] = paysteam_id_esercente();
    $ch = curl_init(paysteam_url_server() . 'index.php?action=' . $azione);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($dati),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $risposta = curl_exec($ch);
    curl_close($ch);
    $json = is_string($risposta) ? json_decode($risposta, true) : null;
    if (!is_array($json)) {
        throw new RuntimeException('Pay Steam non è raggiungibile. Riprova più tardi.');
    }
    if (($json['esito'] ?? 'OK') === 'KO') {
        throw new RuntimeException('Pay Steam: ' . ($json['errore'] ?? 'operazione rifiutata.'));
    }
    return $json;
}

// Registra il pagamento su Pay Steam e restituisce l'indirizzo di checkout a cui portare il cliente.
function paysteam_avvia_pagamento(string $codTransazione, string $descrizione, float $importo): string
{
    $base = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $percorsoApp = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/index.php';
    $risposta = paysteam_chiama('api', [
        'urlInviante' => $base . $percorsoApp,
        'urlRisposta' => $base . $percorsoApp . '?action=esito-pagamento',
        'idTransazione' => $codTransazione,
        'descrizione' => $descrizione,
        'prezzo' => number_format($importo, 2, '.', ''),
    ]);
    if (empty($risposta['token'])) {
        throw new RuntimeException('Risposta di Pay Steam non valida.');
    }
    return paysteam_url_pubblico() . 'index.php?action=checkout&token=' . $risposta['token'];
}

function paysteam_rimborsa(string $codTransazione): void
{
    paysteam_chiama('api-rimborso', ['idTransazione' => $codTransazione]);
}
