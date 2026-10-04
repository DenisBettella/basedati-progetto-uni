<?php
declare(strict_types=1);

// Nome di sessione dedicato: Prova1 e Prova2 stanno sullo stesso host e non devono condividere il cookie.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('paysteam_sid');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function h($valore): string
{
    return htmlspecialchars((string) $valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function utente_corrente(): ?array
{
    return $_SESSION['user'] ?? null;
}

function richiedi_accesso(): array
{
    $utente = utente_corrente();
    if (!$utente) {
        // Dopo il login si torna alla pagina richiesta (ad esempio il checkout).
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['dopo_login'] = '?' . ($_SERVER['QUERY_STRING'] ?? '');
        }
        messaggio_flash('error', 'Accedi per continuare.');
        reindirizza('?action=login');
    }
    return $utente;
}

function richiedi_ruolo(string $ruolo): array
{
    $utente = richiedi_accesso();
    if ($utente['Ruolo'] !== $ruolo) {
        http_response_code(403);
        throw new RuntimeException('Non hai i permessi per accedere a questa funzione.');
    }
    return $utente;
}

function messaggio_flash(string $tipo, string $messaggio): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'testo' => $messaggio];
}

function reindirizza(string $posizione): void
{
    header('Location: ' . $posizione, true, 303);
    exit;
}

function mostra_vista(string $vista, array $data = []): void
{
    $percorsoVista = __DIR__ . '/../views/' . $vista . '.php';
    if (!is_file($percorsoVista)) {
        throw new RuntimeException('Pagina non disponibile.');
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $percorsoVista;
    $contenuto = (string) ob_get_clean();
    require __DIR__ . '/../views/layout.php';
}

function euro($valore): string
{
    return number_format((float) $valore, 2, ',', '.') . ' €';
}

// Converte un importo testuale in centesimi (null se non valido o non positivo).
function importo_in_centesimi($valore): ?int
{
    $testo = trim(str_replace(',', '.', (string) $valore));
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $testo)) {
        return null;
    }
    $centesimi = (int) round(((float) $testo) * 100);
    return $centesimi > 0 ? $centesimi : null;
}

function centesimi_in_decimale(int $centesimi): string
{
    return number_format($centesimi / 100, 2, '.', '');
}

function in_centesimi(string $decimale): int
{
    return (int) round(((float) $decimale) * 100);
}
