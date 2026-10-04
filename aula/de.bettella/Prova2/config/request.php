<?php
declare(strict_types=1);

function richiedi_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new RuntimeException('Metodo non consentito.');
    }
}

function mostra_errore(Throwable $errore): void
{
    $codiceHttp = http_response_code();
    if ($codiceHttp < 400) {
        $codiceHttp = 400;
    }
    http_response_code($codiceHttp);
    mostra_vista('errore', ['titolo' => 'Errore · Pay Steam', 'messaggio' => $errore->getMessage(), 'codice' => $codiceHttp]);
}

// Aggiunge parametri a un URL che può già contenere una query string.
function url_con_parametri(string $url, array $parametri): string
{
    return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($parametri);
}
