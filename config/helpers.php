<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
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

function token_csrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function campo_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(token_csrf()) . '">';
}

function verifica_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(token_csrf(), $token)) {
        http_response_code(419);
        throw new RuntimeException('Sessione scaduta o richiesta non valida. Ricarica la pagina e riprova.');
    }
}

function utente_corrente(): ?array
{
    return $_SESSION['user'] ?? null;
}

function richiedi_accesso(): array
{
    $utente = utente_corrente();
    if (!$utente) {
        messaggio_flash('error', 'Accedi per continuare.');
        reindirizza('?action=login');
    }
    return $utente;
}

function richiedi_ruolo(string ...$ruoli): array
{
    $utente = richiedi_accesso();
    if (!in_array($utente['Ruolo'], $ruoli, true)) {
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
