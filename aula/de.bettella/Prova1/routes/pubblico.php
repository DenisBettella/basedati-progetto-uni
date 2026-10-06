<?php
declare(strict_types=1);

// Pagine pubbliche: home, linea, treni, ricerca orari, accesso e registrazione.
// Restituisce true se l'azione richiesta appartiene a quest'area ed è stata gestita.
function route_pubblico(string $azione, PDO $db, Corsa $corsaModel, Biglietto $bigliettoModel): bool
{
    switch ($azione) {
        case 'home':
            mostra_vista('home', ['titolo' => 'SFT · Viaggia lentamente']);
            break;

        case 'stazioni':
            mostra_vista('stazioni', ['titolo' => 'La linea SFT', 'stazioni' => $corsaModel->elencoStazioni()]);
            break;

        case 'materiale':
            mostra_vista('materiale', [
                'titolo' => 'Treni storici SFT',
                'inventario' => $corsaModel->inventarioRotabili(),
                'convogli' => $corsaModel->elencoConvogli(),
            ]);
            break;

        case 'orari':
            $dataInserita = is_string($_GET['data'] ?? null) ? $_GET['data'] : date('Y-m-d');
            $data = normalizza_data($dataInserita);
            $partenza = filter_var($_GET['partenza'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            $arrivo = filter_var($_GET['arrivo'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            $errore = '';
            if ($data === null) {
                $errore = 'Seleziona una data valida.';
                $data = date('Y-m-d');
            } elseif (($partenza === null) !== ($arrivo === null)) {
                $errore = 'Seleziona sia la stazione di partenza sia quella di arrivo.';
            } elseif ($partenza !== null && $partenza === $arrivo) {
                $errore = 'Partenza e arrivo devono essere diversi.';
            }
            $ricercaEseguita = $errore === '' && $partenza !== null;
            mostra_vista('orari', [
                'titolo' => 'Orari e biglietti',
                'stazioni' => $corsaModel->elencoStazioni(),
                'diagrammaCorse' => $corsaModel->diagrammaOrario($data),
                'corse' => $ricercaEseguita ? $corsaModel->cercaOrari($partenza, $arrivo, $data) : [],
                'corseFuture' => $corsaModel->corseFuture(),
                'partenza' => $partenza,
                'arrivo' => $arrivo,
                'dataViaggio' => $data,
                'errore' => $errore,
                'ricercaEseguita' => $ricercaEseguita,
            ]);
            break;

        case 'registrati':
        case 'login':
            $registrazione = $azione === 'registrati';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                richiedi_post();
                $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
                $password = (string) ($_POST['password'] ?? '');
                if (!$email || strlen($password) < ($registrazione ? 10 : 1)) {
                    throw new RuntimeException($registrazione
                        ? 'Inserisci un’email valida e una password di almeno 10 caratteri.'
                        : 'Credenziali non valide.');
                }
                if ($registrazione) {
                    $nome = trim((string) ($_POST['nome'] ?? ''));
                    $cognome = trim((string) ($_POST['cognome'] ?? ''));
                    if ($nome === '' || $cognome === '' || strlen($nome) > 50 || strlen($cognome) > 50) {
                        throw new RuntimeException('Nome e cognome sono obbligatori (massimo 50 caratteri).');
                    }
                    $inserimento = $db->prepare(
                        "INSERT INTO prg1_UTENTE (Nome, Cognome, Email, Password, Ruolo)
                         VALUES (:nome, :cognome, :email, :password, 'Cliente')"
                    );
                    try {
                        $inserimento->execute([
                            ':nome' => $nome,
                            ':cognome' => $cognome,
                            ':email' => $email,
                            ':password' => password_hash($password, PASSWORD_DEFAULT),
                        ]);
                    } catch (PDOException $e) {
                        if ((string) $e->getCode() === '23000') {
                            throw new RuntimeException('Esiste già un account con questo indirizzo email.');
                        }
                        throw $e;
                    }
                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'IdUtente' => (int) $db->lastInsertId(),
                        'Nome' => $nome,
                        'Cognome' => $cognome,
                        'Email' => $email,
                        'Ruolo' => 'Cliente',
                    ];
                    messaggio_flash('success', 'Account creato. Sei già connesso.');
                    reindirizza('?action=home');
                }
                $query = $db->prepare('SELECT IdUtente, Nome, Cognome, Email, Password, Ruolo FROM prg1_UTENTE WHERE Email = :email');
                $query->execute([':email' => $email]);
                $account = $query->fetch();
                if (!$account || !password_verify($password, $account['Password'])) {
                    throw new RuntimeException('Email o password non corretti.');
                }
                unset($account['Password']);
                session_regenerate_id(true);
                $_SESSION['user'] = $account;
                messaggio_flash('success', 'Accesso effettuato.');
                reindirizza('?action=home');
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
                $parametri = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $parametri['path'], $parametri['domain'], $parametri['secure'], $parametri['httponly']);
            }
            session_destroy();
            reindirizza('?action=home');

        default:
            return false;
    }
    return true;
}
