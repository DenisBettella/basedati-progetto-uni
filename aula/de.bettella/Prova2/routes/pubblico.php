<?php
declare(strict_types=1);

function route_pubblico(string $azione, Utente $utenti): bool
{
    switch ($azione) {
        case 'home':
            mostra_vista('home', ['titolo' => 'Pay Steam']);
            break;

        case 'condizioni':
            mostra_vista('condizioni', ['titolo' => 'Condizioni · Pay Steam']);
            break;

        case 'registrati':
        case 'login':
            $registrazione = $azione === 'registrati';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
                $password = (string) ($_POST['password'] ?? '');
                if (!$email || strlen($password) < ($registrazione ? 8 : 1)) {
                    throw new RuntimeException($registrazione
                        ? 'Inserisci un’email valida e una password di almeno 8 caratteri.'
                        : 'Credenziali non valide.');
                }
                if ($registrazione) {
                    $nome = trim((string) ($_POST['nome'] ?? ''));
                    $cognome = trim((string) ($_POST['cognome'] ?? ''));
                    $ruolo = $_POST['ruolo'] ?? '';
                    if (!in_array($ruolo, ['Cliente', 'Esercente'], true)) {
                        throw new RuntimeException('Scegli il tipo di account.');
                    }
                    if ($nome === '' || strlen($nome) > 80 || strlen($cognome) > 80 || ($ruolo === 'Cliente' && $cognome === '')) {
                        throw new RuntimeException('Nome e cognome sono obbligatori (massimo 80 caratteri). Per gli esercenti basta la ragione sociale.');
                    }
                    if (($_POST['condizioni'] ?? '') !== '1') {
                        throw new RuntimeException('Devi accettare le condizioni del servizio.');
                    }
                    $account = $utenti->registra($nome, $cognome, $email, $password, $ruolo);
                    messaggio_flash('success', 'Account creato. Sei già connesso.');
                } else {
                    $account = $utenti->autentica($email, $password);
                    messaggio_flash('success', 'Accesso effettuato.');
                }
                session_regenerate_id(true);
                $destinazione = $_SESSION['dopo_login'] ?? '?action=conto';
                $_SESSION['user'] = $account;
                unset($_SESSION['dopo_login']);
                reindirizza($destinazione);
            }
            mostra_vista('accesso', [
                'titolo' => $registrazione ? 'Registrazione' : 'Accesso',
                'modalita' => $registrazione ? 'registrati' : 'login',
            ]);
            break;

        case 'logout':
            richiedi_post();
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
            }
            session_destroy();
            reindirizza('?action=home');

        default:
            return false;
    }
    return true;
}
