<?php
declare(strict_types=1);

// Funzioni di supporto per la lettura e la validazione delle richieste
// Controlla che il numero sia un intero positivo
function intero_positivo($valore, string $etichetta): int
{
    $interpretato = filter_var($valore, FILTER_VALIDATE_INT);
    if ($interpretato === false || $interpretato < 1) {
        throw new RuntimeException($etichetta . ' non valido.');
    }
    return $interpretato;
}

// Controlla che chiamata sia POST (e non GET ad esempio)
function richiedi_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new RuntimeException('Metodo non consentito.');
    }
    verifica_csrf();
}

// Verifica che il dato inserito faccia parte di un range di possibilità definito
function uno_tra(array $data, string $chiave, array $valori, string $etichetta): string
{
    $valore = $data[$chiave] ?? '';
    if (!is_string($valore) || !in_array($valore, $valori, true)) {
        throw new RuntimeException($etichetta . ' non valido.');
    }
    return $valore;
}

// Data una stringa "" separa fila e numero posto
function leggi_posto(string $valore): array
{
    $parti = explode('|', $valore, 2);
    if (count($parti) !== 2 || !preg_match('/^[A-Za-z0-9 .-]{1,20}$/', $parti[0])) {
        throw new RuntimeException('Seleziona un posto valido.');
    }
    return [$parti[0], intero_positivo($parti[1], 'Numero posto')];
}

// Gestione centralizzata errori
function mostra_errore(Throwable $errore): void
{
    $codiceHttp = http_response_code();
    if ($codiceHttp < 400) {
        $codiceHttp = 400;
    }
    http_response_code($codiceHttp);
    mostra_vista('errore', ['titolo' => 'Errore · SFT', 'messaggio' => $errore->getMessage(), 'codice' => $codiceHttp]);
}

// Pagina del form a cui tornare dopo un errore di validazione in POST, con i parametri che lo precompilano.
function url_ritorno_form(string $azione, array $datiPost): ?string
{
    $intero = static function (string $chiave) use ($datiPost): int {
        $valore = filter_var($datiPost[$chiave] ?? null, FILTER_VALIDATE_INT);
        return $valore !== false && $valore > 0 ? $valore : 0;
    };
    switch ($azione) {
        case 'acquista':
            return $intero('idCorsa')
                ? '?action=prenota&idCorsa=' . $intero('idCorsa') . '&partenza=' . $intero('partenza') . '&arrivo=' . $intero('arrivo')
                : '?action=orari';
        case 'modifica':
            return $intero('id')
                ? '?action=modifica&id=' . $intero('id') . '&corsa=' . $intero('corsa') . '&partenza=' . $intero('partenza') . '&arrivo=' . $intero('arrivo')
                : '?action=storico';
        case 'login':
        case 'registrati':
            return '?action=' . $azione;
        case 'richiesta-corsa':
            return '?action=amministrazione#richiedi-corsa';
        case 'sopprimi-corsa':
            return '?action=amministrazione#report-corse';
        case 'annulla':
            return '?action=storico';
        case 'salva-convoglio':
            return '?action=esercizio' . ($intero('id') ? '&modificaConvoglio=' . $intero('id') : '') . '#crea-convoglio';
        case 'salva-corsa':
            return '?action=esercizio' . ($intero('id') ? '&modificaCorsa=' . $intero('id') : '') . '#pianifica-corsa';
        case 'elimina-corsa':
            return '?action=esercizio#corse-pianificate';
        case 'elimina-convoglio':
            return '?action=esercizio#convogli';
        case 'approva-richiesta':
        case 'rifiuta-richiesta':
            return '?action=esercizio#richieste-corse';
    }
    return null;
}
