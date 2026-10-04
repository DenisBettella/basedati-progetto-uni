<?php
declare(strict_types=1);

// Verifica se una sessione PHP è già attiva, altrimenti imposta i parametri di sicurezza per i cookie di sessione
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Converte i caratteri speciali in entità HTML
function h($valore): string
{
    return htmlspecialchars((string) $valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function normalizza_data(string $valore): ?string
{
    $formati = [
        ['!d-m-Y', '/^\d{2}-\d{2}-\d{4}$/'],
        ['!Y-m-d', '/^\d{4}-\d{2}-\d{2}$/'],
    ];
    foreach ($formati as [$formato, $espressione]) {
        if (!preg_match($espressione, $valore)) {
            continue;
        }
        $data = DateTimeImmutable::createFromFormat($formato, $valore);
        if ($data && $data->format(substr($formato, 1)) === $valore) {
            return $data->format('Y-m-d');
        }
    }
    return null;
}

function formatta_data(string $valore): string
{
    if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?:[ T](\d{2}:\d{2})(?::\d{2})?)?$/', $valore, $parti)) {
        throw new RuntimeException('Data non valida.');
    }
    $iso = normalizza_data($parti[1]);
    if ($iso === null) {
        throw new RuntimeException('Data non valida.');
    }
    $formattata = DateTimeImmutable::createFromFormat('!Y-m-d', $iso)->format('d-m-Y');
    return isset($parti[2]) ? $formattata . ' ' . $parti[2] : $formattata;
}

// Controlla se nella sessione corrente esiste già un token CSRF (Cross-Site Request Forgery)
function token_csrf(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Restituisce una stringa HTML contenente il token nascosto
function campo_csrf(): string
{
    return '<input type="hidden" name="_csrf" value="' . h(token_csrf()) . '">';
}

// Valida il token CSRF inviato tramite richiesta POST
function verifica_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(token_csrf(), $token)) {
        http_response_code(419);
        throw new RuntimeException('Sessione scaduta o richiesta non valida. Ricarica la pagina e riprova.');
    }
}

// Restituisce i dati dell'utente attualmente autenticato prelevandoli dalla sessione
function utente_corrente(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Verifica se l'utente è loggato altrienti propone login
function richiedi_accesso(): array
{
    $utente = utente_corrente();
    if (!$utente) {
        messaggio_flash('error', 'Accedi per continuare.');
        reindirizza('?action=login');
    }
    return $utente;
}

// Verifica ruolo utente connesso per permessi
function richiedi_ruolo(string ...$ruoli): array
{
    $utente = richiedi_accesso();
    if (!in_array($utente['Ruolo'], $ruoli, true)) {
        http_response_code(403);
        throw new RuntimeException('Non hai i permessi per accedere a questa funzione.');
    }
    return $utente;
}

// Gestione messaggi temporanei di avviso/errore
function messaggio_flash(string $tipo, string $messaggio): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'testo' => $messaggio];
}

// Cambio pagina con interruzione processo attivo
function reindirizza(string $posizione): void
{
    header('Location: ' . $posizione, true, 303);
    exit;
}

// Gestione dinamica per visualizzazione pagine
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
