<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Corsa.php';
require_once __DIR__ . '/../models/Biglietto.php';

function positive_int($value, string $label): int
{
    $parsed = filter_var($value, FILTER_VALIDATE_INT);
    if ($parsed === false || $parsed < 1) {
        throw new RuntimeException($label . ' non valido.');
    }
    return $parsed;
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        throw new RuntimeException('Metodo non consentito.');
    }
    verify_csrf();
}

function one_of(array $data, string $key, array $values, string $label): string
{
    $value = $data[$key] ?? '';
    if (!is_string($value) || !in_array($value, $values, true)) {
        throw new RuntimeException($label . ' non valido.');
    }
    return $value;
}

function parse_seat(string $value): array
{
    $parts = explode('|', $value, 2);
    if (count($parts) !== 2 || !preg_match('/^[A-Za-z0-9 .-]{1,20}$/', $parts[0])) {
        throw new RuntimeException('Seleziona un posto valido.');
    }
    return [$parts[0], positive_int($parts[1], 'Numero posto')];
}

function render_error(Throwable $error): void
{
    $status = http_response_code();
    if ($status < 400) {
        $status = 400;
    }
    http_response_code($status);
    render('errore', ['title' => 'Errore · SFT', 'messaggio' => $error->getMessage(), 'codice' => $status]);
}

// Pagina del form a cui tornare dopo un errore di validazione in POST, con i parametri che lo precompilano.
function form_return_url(string $action, array $post): ?string
{
    $int = static function (string $key) use ($post): int {
        $value = filter_var($post[$key] ?? null, FILTER_VALIDATE_INT);
        return $value !== false && $value > 0 ? $value : 0;
    };
    switch ($action) {
        case 'acquista':
            return $int('idCorsa')
                ? '?action=prenota&idCorsa=' . $int('idCorsa') . '&partenza=' . $int('partenza') . '&arrivo=' . $int('arrivo')
                : '?action=orari';
        case 'modifica':
            return $int('id')
                ? '?action=modifica&id=' . $int('id') . '&corsa=' . $int('corsa') . '&partenza=' . $int('partenza') . '&arrivo=' . $int('arrivo')
                : '?action=storico';
        case 'login':
        case 'registrati':
            return '?action=' . $action;
        case 'richiesta-corsa':
        case 'sopprimi-corsa':
            return '?action=amministrazione';
        case 'annulla':
            return '?action=storico';
        case 'salva-convoglio':
            return '?action=esercizio' . ($int('id') ? '&modificaConvoglio=' . $int('id') : '');
        case 'salva-corsa':
            return '?action=esercizio' . ($int('id') ? '&modificaCorsa=' . $int('id') : '');
        case 'elimina-convoglio':
        case 'elimina-corsa':
        case 'approva-richiesta':
        case 'rifiuta-richiesta':
            return '?action=esercizio';
    }
    return null;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $corsaModel = new Corsa($db);
    $bigliettoModel = new Biglietto($db);
    $action = is_string($_GET['action'] ?? null) ? $_GET['action'] : 'home';

    switch ($action) {
        case 'home':
            render('home', ['title' => 'SFT · Viaggia lentamente']);
            break;

        case 'stazioni':
            render('stazioni', ['title' => 'La linea SFT', 'stazioni' => $corsaModel->getStazioni()]);
            break;

        case 'materiale':
            render('materiale', [
                'title' => 'Treni storici SFT',
                'inventario' => $corsaModel->getInventario(),
                'convogli' => $corsaModel->getConvogli(),
            ]);
            break;

        case 'orari':
            $data = is_string($_GET['data'] ?? null) ? $_GET['data'] : date('Y-m-d');
            $partenza = filter_var($_GET['partenza'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            $arrivo = filter_var($_GET['arrivo'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            $parsedData = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
            $errore = '';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data) || !$parsedData || $parsedData->format('Y-m-d') !== $data) {
                $errore = 'Seleziona una data valida.';
                $data = date('Y-m-d');
            } elseif (($partenza === null) !== ($arrivo === null)) {
                $errore = 'Seleziona sia la stazione di partenza sia quella di arrivo.';
            } elseif ($partenza !== null && $partenza === $arrivo) {
                $errore = 'Partenza e arrivo devono essere diversi.';
            }
            $ricercaEseguita = $errore === '' && $partenza !== null;
            render('orari', [
                'title' => 'Orari e biglietti',
                'stazioni' => $corsaModel->getStazioni(),
                'corse' => $ricercaEseguita ? $corsaModel->getOrariRicerca($partenza, $arrivo, $data) : [],
                'partenza' => $partenza,
                'arrivo' => $arrivo,
                'dataViaggio' => $data,
                'errore' => $errore,
                'ricercaEseguita' => $ricercaEseguita,
            ]);
            break;

        case 'registrati':
        case 'login':
            $isRegistration = $action === 'registrati';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                require_post();
                $email = filter_var(trim((string) ($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
                $password = (string) ($_POST['password'] ?? '');
                if (!$email || strlen($password) < ($isRegistration ? 10 : 1)) {
                    throw new RuntimeException($isRegistration
                        ? 'Inserisci un’email valida e una password di almeno 10 caratteri.'
                        : 'Credenziali non valide.');
                }
                if ($isRegistration) {
                    $nome = trim((string) ($_POST['nome'] ?? ''));
                    $cognome = trim((string) ($_POST['cognome'] ?? ''));
                    if ($nome === '' || $cognome === '' || strlen($nome) > 50 || strlen($cognome) > 50) {
                        throw new RuntimeException('Nome e cognome sono obbligatori (massimo 50 caratteri).');
                    }
                    $insert = $db->prepare(
                        "INSERT INTO UTENTE (Nome, Cognome, Email, Password, Ruolo)
                         VALUES (:nome, :cognome, :email, :password, 'Cliente')"
                    );
                    try {
                        $insert->execute([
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
                    flash('success', 'Account creato. Ora puoi accedere.');
                    redirect('?action=login');
                }
                $query = $db->prepare('SELECT IdUtente, Nome, Cognome, Email, Password, Ruolo FROM UTENTE WHERE Email = :email');
                $query->execute([':email' => $email]);
                $account = $query->fetch();
                if (!$account || !password_verify($password, $account['Password'])) {
                    throw new RuntimeException('Email o password non corretti.');
                }
                unset($account['Password']);
                session_regenerate_id(true);
                $_SESSION['user'] = $account;
                flash('success', 'Accesso effettuato.');
                redirect('?action=home');
            }
            render('accesso', [
                'title' => $isRegistration ? 'Registrazione' : 'Accesso',
                'modalita' => $isRegistration ? 'registrati' : 'login',
            ]);
            break;

        case 'logout':
            require_post();
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
            redirect('?action=home');

        case 'prenota':
            $runId = positive_int($_GET['idCorsa'] ?? null, 'Corsa');
            $run = $corsaModel->getCorsa($runId);
            if (!$run || $run['StatoCorsa'] !== 'Programmata' || $run['DataCorsa'] < date('Y-m-d')) {
                throw new RuntimeException('Questa corsa non è acquistabile.');
            }
            $stops = $corsaModel->getFermate($runId);
            $partenza = isset($_GET['partenza']) && $_GET['partenza'] !== '' ? positive_int($_GET['partenza'], 'Partenza') : null;
            $arrivo = isset($_GET['arrivo']) && $_GET['arrivo'] !== '' ? positive_int($_GET['arrivo'], 'Arrivo') : null;
            $posti = [];
            $erroreDisponibilita = '';
            $kmPartenza = $kmArrivo = 0;
            if ($partenza && $arrivo) {
                try {
                    $posti = $corsaModel->getPostiDisponibili($runId, $partenza, $arrivo);
                    foreach ($stops as $stop) {
                        if ((int) $stop['IdStazione'] === $partenza) {
                            $kmPartenza = (float) $stop['KmProgressivo'];
                        }
                        if ((int) $stop['IdStazione'] === $arrivo) {
                            $kmArrivo = (float) $stop['KmProgressivo'];
                        }
                    }
                } catch (RuntimeException $e) {
                    $erroreDisponibilita = $e->getMessage();
                }
            }
            render('prenota', [
                'title' => 'Prenota un posto',
                'corsa' => $run,
                'fermate' => $stops,
                'partenza' => $partenza,
                'arrivo' => $arrivo,
                'posti' => $posti,
                'kmPartenza' => $kmPartenza,
                'kmArrivo' => $kmArrivo,
                'erroreDisponibilita' => $erroreDisponibilita,
            ]);
            break;

        case 'acquista':
            require_post();
            $user = require_role('Cliente');
            [$matricola, $numeroPosto] = parse_seat((string) ($_POST['posto'] ?? ''));
            $ticketId = $bigliettoModel->acquistaBiglietto(
                (int) $user['IdUtente'],
                positive_int($_POST['idCorsa'] ?? null, 'Corsa'),
                positive_int($_POST['partenza'] ?? null, 'Stazione di partenza'),
                positive_int($_POST['arrivo'] ?? null, 'Stazione di arrivo'),
                $matricola,
                $numeroPosto
            );
            flash('success', 'Prenotazione confermata. Biglietto #' . $ticketId . '.');
            redirect('?action=storico');

        case 'storico':
            $user = require_role('Cliente');
            render('storico', [
                'title' => 'Le mie prenotazioni',
                'biglietti' => $bigliettoModel->getStorico((int) $user['IdUtente']),
            ]);
            break;

        case 'modifica':
            $user = require_role('Cliente');
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                require_post();
                [$matricola, $numeroPosto] = parse_seat((string) ($_POST['posto'] ?? ''));
                $bigliettoModel->modificaBiglietto(
                    positive_int($_POST['id'] ?? null, 'Biglietto'),
                    (int) $user['IdUtente'],
                    positive_int($_POST['corsa'] ?? null, 'Corsa'),
                    positive_int($_POST['partenza'] ?? null, 'Partenza'),
                    positive_int($_POST['arrivo'] ?? null, 'Arrivo'),
                    $matricola,
                    $numeroPosto
                );
                flash('success', 'Prenotazione aggiornata.');
                redirect('?action=storico');
            }
            $ticket = $bigliettoModel->getPerModifica(
                positive_int($_GET['id'] ?? null, 'Biglietto'),
                (int) $user['IdUtente']
            );
            if (!$ticket) {
                throw new RuntimeException('Biglietto non trovato o non modificabile.');
            }
            $runs = $corsaModel->getCorseFuture();
            $selectedRun = isset($_GET['corsa']) ? positive_int($_GET['corsa'], 'Corsa') : (int) $ticket['IdCorsa'];
            $selectedPartenza = isset($_GET['partenza']) ? positive_int($_GET['partenza'], 'Partenza') : (int) $ticket['IdStazionePartenza'];
            $selectedArrivo = isset($_GET['arrivo']) ? positive_int($_GET['arrivo'], 'Arrivo') : (int) $ticket['IdStazioneArrivo'];
            $posti = [];
            $erroreDisponibilita = '';
            try {
                $posti = $corsaModel->getPostiDisponibili($selectedRun, $selectedPartenza, $selectedArrivo);
            } catch (RuntimeException $e) {
                $erroreDisponibilita = $e->getMessage();
            }
            render('modifica', [
                'title' => 'Modifica prenotazione',
                'biglietto' => $ticket,
                'corse' => $runs,
                'stazioni' => $corsaModel->getStazioni(),
                'selectedCorsa' => $selectedRun,
                'selectedPartenza' => $selectedPartenza,
                'selectedArrivo' => $selectedArrivo,
                'posti' => $posti,
                'erroreDisponibilita' => $erroreDisponibilita,
            ]);
            break;

        case 'annulla':
            require_post();
            $user = require_role('Cliente');
            $bigliettoModel->cancellaBiglietto(
                positive_int($_POST['id'] ?? null, 'Biglietto'),
                (int) $user['IdUtente']
            );
            flash('success', 'Biglietto annullato e posto liberato.');
            redirect('?action=storico');

        case 'amministrazione':
            require_role('Amministratore');
            $periodFrom = is_string($_GET['dal'] ?? null) ? $_GET['dal'] : date('Y-m-01');
            $periodTo = is_string($_GET['al'] ?? null) ? $_GET['al'] : date('Y-m-t');
            foreach ([$periodFrom, $periodTo] as $periodDate) {
                $parsedPeriod = DateTimeImmutable::createFromFormat('!Y-m-d', $periodDate);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $periodDate)
                    || !$parsedPeriod || $parsedPeriod->format('Y-m-d') !== $periodDate) {
                    throw new RuntimeException('Seleziona un intervallo di date valido.');
                }
            }
            if ($periodFrom > $periodTo) {
                throw new RuntimeException('La data iniziale non può essere successiva alla data finale.');
            }
            $reportCorseQuery = $db->prepare(
                "SELECT c.IdCorsa, c.DataCorsa, c.StatoCorsa, cv.Denominazione AS NomeConvoglio,
                    CONCAT((SELECT s.NomeStazione FROM FERMATA f JOIN STAZIONE s ON s.IdStazione = f.IdStazione
                            WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata LIMIT 1),
                           ' → ',
                           (SELECT s.NomeStazione FROM FERMATA f JOIN STAZIONE s ON s.IdStazione = f.IdStazione
                            WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata DESC LIMIT 1)) AS Itinerario,
                    (SELECT COUNT(*) FROM BIGLIETTO b WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato') AS Biglietti,
                    (SELECT COALESCE(SUM(b.Importo), 0) FROM BIGLIETTO b
                     WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato') AS Ricavi,
                    (SELECT COALESCE(SUM(m.PostiTotali), 0) FROM COMPOSIZIONE cp
                     JOIN MATERIALE_ROTABILE m ON m.Matricola = cp.MatricolaRotabile
                     WHERE cp.CodConvoglio = c.CodConvoglio) AS PostiTotali,
                    (SELECT ABS(MAX(s.KmProgressivo) - MIN(s.KmProgressivo)) * 5
                     FROM FERMATA f JOIN STAZIONE s ON s.IdStazione = f.IdStazione
                     WHERE f.IdCorsa = c.IdCorsa) AS Costi,
                    (SELECT COALESCE(SUM(b.Importo), 0) FROM BIGLIETTO b
                     WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato')
                      - (SELECT ABS(MAX(s.KmProgressivo) - MIN(s.KmProgressivo)) * 5
                         FROM FERMATA f JOIN STAZIONE s ON s.IdStazione = f.IdStazione
                         WHERE f.IdCorsa = c.IdCorsa) AS Margine
                 FROM CORSA c JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                 WHERE c.DataCorsa BETWEEN :dal AND :al
                 ORDER BY c.DataCorsa DESC"
            );
            $reportCorseQuery->execute([':dal' => $periodFrom, ':al' => $periodTo]);
            $reportCorse = $reportCorseQuery->fetchAll();
            $riempimentoQuery = $db->prepare(
                "SELECT c.IdCorsa, c.DataCorsa, cv.Denominazione AS NomeConvoglio,
                    sp.NomeStazione AS Partenza, sa.NomeStazione AS Arrivo,
                    COUNT(DISTINCT CASE WHEN op.Stato = 'Confermato' THEN CONCAT(op.MatricolaRotabile, '-', op.NumeroPosto) END) AS Occupati,
                    (SELECT COALESCE(SUM(m.PostiTotali), 0) FROM COMPOSIZIONE cp
                     JOIN MATERIALE_ROTABILE m ON m.Matricola = cp.MatricolaRotabile
                     WHERE cp.CodConvoglio = c.CodConvoglio) AS Capienza
                 FROM PERCORRENZA p JOIN CORSA c ON c.IdCorsa = p.IdCorsa
                 JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                 JOIN SUB_TRATTA st ON st.IdSubTratta = p.IdSubTratta
                 JOIN STAZIONE sp ON sp.IdStazione = st.IdStazionePartenza
                 JOIN STAZIONE sa ON sa.IdStazione = st.IdStazioneArrivo
                 LEFT JOIN OCCUPAZIONE_POSTO op ON op.IdCorsa = p.IdCorsa AND op.IdSubTratta = p.IdSubTratta
                 WHERE c.DataCorsa BETWEEN :dal AND :al
                 GROUP BY c.IdCorsa, p.IdSubTratta ORDER BY c.DataCorsa DESC, p.OraInizioImpegno"
            );
            $riempimentoQuery->execute([':dal' => $periodFrom, ':al' => $periodTo]);
            $riempimento = $riempimentoQuery->fetchAll();
            $requests = $db->prepare(
                'SELECT r.*, sp.NomeStazione AS NomePartenza, sa.NomeStazione AS NomeArrivo
                 FROM RICHIESTA_CORSA r JOIN STAZIONE sp ON sp.IdStazione = r.IdStazionePartenza
                 JOIN STAZIONE sa ON sa.IdStazione = r.IdStazioneArrivo
                 WHERE r.IdUtente = :utente ORDER BY r.DataRichiesta DESC'
            );
            $requests->execute([':utente' => current_user()['IdUtente']]);
            render('amministrazione', [
                'title' => 'Backoffice amministrativo',
                'reportCorse' => $reportCorse,
                'riempimento' => $riempimento,
                'periodFrom' => $periodFrom,
                'periodTo' => $periodTo,
                'stazioni' => $corsaModel->getStazioni(),
                'richieste' => $requests->fetchAll(),
            ]);
            break;

        case 'richiesta-corsa':
            require_post();
            $user = require_role('Amministratore');
            $data = (string) ($_POST['data'] ?? '');
            $ora = (string) ($_POST['ora'] ?? '');
            $requestDate = DateTimeImmutable::createFromFormat('!Y-m-d', $data);
            $requestTime = DateTimeImmutable::createFromFormat('!H:i', $ora);
            if (!$requestDate || $requestDate->format('Y-m-d') !== $data || $requestDate < new DateTimeImmutable('today')
                || !$requestTime || $requestTime->format('H:i') !== $ora) {
                throw new RuntimeException('Data e ora della richiesta non valide.');
            }
            $partenza = positive_int($_POST['partenza'] ?? null, 'Partenza');
            $arrivo = positive_int($_POST['arrivo'] ?? null, 'Arrivo');
            if ($partenza === $arrivo) {
                throw new RuntimeException('Partenza e arrivo devono essere diversi.');
            }
            $insert = $db->prepare(
                "INSERT INTO RICHIESTA_CORSA
                 (IdUtente, DataCorsa, IdStazionePartenza, IdStazioneArrivo, OraPartenza)
                 VALUES (:utente, :data, :partenza, :arrivo, :ora)"
            );
            $insert->execute([
                ':utente' => $user['IdUtente'], ':data' => $data, ':partenza' => $partenza,
                ':arrivo' => $arrivo, ':ora' => $ora . ':00',
            ]);
            flash('success', 'Richiesta inviata all’ufficio esercizio.');
            redirect('?action=amministrazione');

        case 'sopprimi-corsa':
            require_post();
            require_role('Amministratore');
            $corsaModel->sopprimiCorsaVuota(positive_int($_POST['id'] ?? null, 'Corsa'));
            flash('success', 'Corsa vuota soppressa.');
            redirect('?action=amministrazione');

        case 'esercizio':
            require_role('OperatoreEsercizio');
            $convoys = $corsaModel->getConvogli();
            $inventory = $corsaModel->getInventario();
            $editingConvoy = null;
            $selectedRollingStock = [];
            if (isset($_GET['modificaConvoglio'])) {
                $convoyId = positive_int($_GET['modificaConvoglio'], 'Convoglio');
                $stmt = $db->prepare(
                    "SELECT * FROM CONVOGLIO WHERE CodConvoglio = :id AND NOT EXISTS (
                        SELECT 1 FROM CORSA c WHERE c.CodConvoglio = CONVOGLIO.CodConvoglio
                          AND c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
                    )"
                );
                $stmt->execute([':id' => $convoyId]);
                $editingConvoy = $stmt->fetch();
                if (!$editingConvoy) {
                    throw new RuntimeException('Convoglio inesistente o già assegnato a corse programmate.');
                }
                $stock = $db->prepare('SELECT MatricolaRotabile FROM COMPOSIZIONE WHERE CodConvoglio = :id ORDER BY OrdineNelConvoglio');
                $stock->execute([':id' => $convoyId]);
                $selectedRollingStock = $stock->fetchAll(PDO::FETCH_COLUMN);
            }
            $availableStock = $db->prepare(
                $editingConvoy
                    ? 'SELECT m.* FROM MATERIALE_ROTABILE m WHERE NOT EXISTS (
                           SELECT 1 FROM COMPOSIZIONE comp WHERE comp.MatricolaRotabile = m.Matricola
                             AND comp.CodConvoglio <> :convoglio
                       ) ORDER BY m.Tipologia, m.Matricola'
                    : 'SELECT m.* FROM MATERIALE_ROTABILE m WHERE NOT EXISTS (
                           SELECT 1 FROM COMPOSIZIONE comp WHERE comp.MatricolaRotabile = m.Matricola
                       ) ORDER BY m.Tipologia, m.Matricola'
            );
            $availableStock->execute($editingConvoy ? [':convoglio' => $editingConvoy['CodConvoglio']] : []);
            $editRun = null;
            if (isset($_GET['modificaCorsa'])) {
                $editRunId = positive_int($_GET['modificaCorsa'], 'Corsa');
                $stmt = $db->prepare(
                    "SELECT c.*, cv.Denominazione FROM CORSA c JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                     WHERE c.IdCorsa = :id AND c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
                       AND NOT EXISTS (SELECT 1 FROM BIGLIETTO b WHERE b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato')"
                );
                $stmt->execute([':id' => $editRunId]);
                $editRun = $stmt->fetch();
                if (!$editRun) {
                    throw new RuntimeException('La corsa non esiste o ha già biglietti confermati.');
                }
                $stops = $corsaModel->getFermate($editRunId);
                $editRun['IdPartenza'] = (int) $stops[0]['IdStazione'];
                $editRun['IdArrivo'] = (int) $stops[count($stops) - 1]['IdStazione'];
                $editRun['OraPartenza'] = substr($stops[0]['OraPartenzaPrevista'], 0, 5);
            }
            $runRows = $db->query(
                "SELECT c.IdCorsa, c.DataCorsa, cv.Denominazione AS NomeConvoglio,
                    MIN(f.OraPartenzaPrevista) AS OraPartenza, MAX(f.OraArrivoPrevista) AS OraArrivo,
                    CONCAT(
                        (SELECT s.NomeStazione FROM FERMATA f JOIN STAZIONE s ON s.IdStazione = f.IdStazione
                         WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata LIMIT 1),
                        ' → ',
                        (SELECT s.NomeStazione FROM FERMATA f JOIN STAZIONE s ON s.IdStazione = f.IdStazione
                         WHERE f.IdCorsa = c.IdCorsa ORDER BY f.OrdineFermata DESC LIMIT 1)
                    ) AS Itinerario,
                    COUNT(DISTINCT b.IdBiglietto) AS Biglietti
                 FROM CORSA c JOIN CONVOGLIO cv ON cv.CodConvoglio = c.CodConvoglio
                 JOIN FERMATA f ON f.IdCorsa = c.IdCorsa
                 LEFT JOIN BIGLIETTO b ON b.IdCorsa = c.IdCorsa AND b.StatoPagamento = 'Confermato'
                 WHERE c.StatoCorsa = 'Programmata' AND c.DataCorsa >= CURRENT_DATE
                 GROUP BY c.IdCorsa ORDER BY c.DataCorsa, OraPartenza"
            )->fetchAll();
            $requests = $db->query(
                "SELECT r.*, u.Nome, u.Cognome, sp.NomeStazione AS NomePartenza, sa.NomeStazione AS NomeArrivo
                 FROM RICHIESTA_CORSA r JOIN UTENTE u ON u.IdUtente = r.IdUtente
                 JOIN STAZIONE sp ON sp.IdStazione = r.IdStazionePartenza
                 JOIN STAZIONE sa ON sa.IdStazione = r.IdStazioneArrivo
                 WHERE r.Stato = 'In attesa' ORDER BY r.DataRichiesta"
            )->fetchAll();
            render('esercizio', [
                'title' => 'Backoffice di esercizio',
                'stazioni' => $corsaModel->getStazioni(),
                'inventario' => $inventory,
                'convogli' => $convoys,
                'rotabiliDisponibili' => $availableStock->fetchAll(),
                'rotabiliSelezionati' => array_values($selectedRollingStock),
                'editConvoglio' => $editingConvoy ?: null,
                'editCorsa' => $editRun ?: null,
                'corse' => $runRows,
                'richieste' => $requests,
            ]);
            break;

        case 'salva-convoglio':
            require_post();
            $user = require_role('OperatoreEsercizio');
            $id = isset($_POST['id']) ? positive_int($_POST['id'], 'Convoglio') : null;
            $name = trim((string) ($_POST['denominazione'] ?? ''));
            if ($name === '' || strlen($name) > 100) {
                throw new RuntimeException('Inserisci una denominazione (massimo 100 caratteri).');
            }
            $stationId = positive_int($_POST['stazione'] ?? null, 'Stazione');
            $stock = $_POST['rotabili'] ?? [];
            if (!is_array($stock) || count($stock) < 1 || count($stock) > 13) {
                throw new RuntimeException('Seleziona i rotabili della composizione.');
            }
            $stock = array_values(array_unique(array_map('strval', $stock)));
            $placeholders = implode(',', array_fill(0, count($stock), '?'));
            $check = $db->prepare(
                "SELECT Matricola, Tipologia FROM MATERIALE_ROTABILE WHERE Matricola IN ($placeholders)"
            );
            $check->execute($stock);
            $types = $check->fetchAll();
            if (count($types) !== count($stock)) {
                throw new RuntimeException('Uno o più rotabili selezionati non esistono.');
            }
            $locomotives = count(array_filter($types, static fn(array $r): bool => $r['Tipologia'] === 'Locomotiva'));
            $automotrices = count(array_filter($types, static fn(array $r): bool => $r['Tipologia'] === 'Automotrice'));
            $passengerCars = count(array_filter($types, static fn(array $r): bool => in_array($r['Tipologia'], ['Carrozza', 'Bagagliaio'], true)));
            if ($locomotives > 1 || ($locomotives === 1 && ($automotrices > 0 || $passengerCars < 1))
                || ($locomotives === 0 && $automotrices < 1)) {
                throw new RuntimeException('Composizione non valida: serve una locomotiva e un veicolo passeggeri, oppure un’automotrice.');
            }
            $typeByMatricola = [];
            foreach ($types as $type) {
                $typeByMatricola[$type['Matricola']] = $type['Tipologia'];
            }
            usort($stock, static function (string $a, string $b) use ($typeByMatricola): int {
                $rank = static fn(string $type): int => in_array($type, ['Locomotiva', 'Automotrice'], true) ? 0 : 1;
                return $rank($typeByMatricola[$a]) <=> $rank($typeByMatricola[$b])
                    ?: strcmp($a, $b);
            });
            $db->beginTransaction();
            try {
                if ($id === null) {
                    $insert = $db->prepare(
                        "INSERT INTO CONVOGLIO (Denominazione, Stato, StazioneAttuale, IdUtenteCreatore)
                         VALUES (:name, 'InSosta', :station, :user)"
                    );
                    $insert->execute([':name' => $name, ':station' => $stationId, ':user' => $user['IdUtente']]);
                    $id = (int) $db->lastInsertId();
                } else {
                    $guard = $db->prepare(
                        "SELECT COUNT(*) FROM CORSA WHERE CodConvoglio = :id AND StatoCorsa = 'Programmata'
                         AND DataCorsa >= CURRENT_DATE"
                    );
                    $guard->execute([':id' => $id]);
                    if ((int) $guard->fetchColumn() > 0) {
                        throw new RuntimeException('Rimuovi o modifica prima le corse future assegnate al convoglio.');
                    }
                    $state = one_of($_POST, 'stato', ['InSosta', 'InManutenzione'], 'Stato convoglio');
                    $db->prepare('UPDATE CONVOGLIO SET Denominazione = :name, StazioneAttuale = :station, Stato = :state WHERE CodConvoglio = :id')
                        ->execute([':name' => $name, ':station' => $stationId, ':state' => $state, ':id' => $id]);
                    $db->prepare('DELETE FROM COMPOSIZIONE WHERE CodConvoglio = :id')->execute([':id' => $id]);
                }
                $insertStock = $db->prepare(
                    'INSERT INTO COMPOSIZIONE (CodConvoglio, MatricolaRotabile, OrdineNelConvoglio) VALUES (:id, :stock, :order)'
                );
                foreach ($stock as $index => $matricola) {
                    $insertStock->execute([':id' => $id, ':stock' => $matricola, ':order' => $index + 1]);
                }
                $db->commit();
            } catch (Throwable $error) {
                $db->rollBack();
                throw $error;
            }
            flash('success', 'Composizione del convoglio salvata.');
            redirect('?action=esercizio');

        case 'elimina-convoglio':
            require_post();
            require_role('OperatoreEsercizio');
            $id = positive_int($_POST['id'] ?? null, 'Convoglio');
            $delete = $db->prepare(
                'DELETE FROM CONVOGLIO WHERE CodConvoglio = :id AND NOT EXISTS
                 (SELECT 1 FROM CORSA WHERE CodConvoglio = :id2)'
            );
            $delete->execute([':id' => $id, ':id2' => $id]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Il convoglio non esiste o risulta già assegnato a una corsa.');
            }
            flash('success', 'Convoglio eliminato.');
            redirect('?action=esercizio');

        case 'salva-corsa':
            require_post();
            $user = require_role('OperatoreEsercizio');
            $convoyId = positive_int($_POST['convoglio'] ?? null, 'Convoglio');
            $data = (string) ($_POST['data'] ?? '');
            $ora = (string) ($_POST['ora'] ?? '');
            $from = positive_int($_POST['partenza'] ?? null, 'Partenza');
            $to = positive_int($_POST['arrivo'] ?? null, 'Arrivo');
            if (isset($_POST['id']) && $_POST['id'] !== '') {
                $corsaModel->modificaCorsa(positive_int($_POST['id'], 'Corsa'), $convoyId, (int) $user['IdUtente'], $data, $ora, $from, $to);
                flash('success', 'Corsa aggiornata.');
            } else {
                $corsaModel->creaCorsa($convoyId, (int) $user['IdUtente'], $data, $ora, $from, $to);
                flash('success', 'Corsa pianificata.');
            }
            redirect('?action=esercizio');

        case 'elimina-corsa':
            require_post();
            require_role('OperatoreEsercizio');
            $corsaModel->eliminaCorsa(positive_int($_POST['id'] ?? null, 'Corsa'));
            flash('success', 'Corsa eliminata.');
            redirect('?action=esercizio');

        case 'approva-richiesta':
            require_post();
            require_role('OperatoreEsercizio');
            $requestId = positive_int($_POST['id'] ?? null, 'Richiesta');
            $db->beginTransaction();
            try {
                $request = $db->prepare(
                    "SELECT * FROM RICHIESTA_CORSA WHERE IdRichiesta = :id AND Stato = 'In attesa' FOR UPDATE"
                );
                $request->execute([':id' => $requestId]);
                $requestData = $request->fetch();
                if (!$requestData) {
                    throw new RuntimeException('Richiesta non trovata o già evasa.');
                }
                $corsaModel->creaCorsa(
                    positive_int($_POST['convoglio'] ?? null, 'Convoglio'),
                    (int) current_user()['IdUtente'],
                    $requestData['DataCorsa'],
                    substr($requestData['OraPartenza'], 0, 5),
                    (int) $requestData['IdStazionePartenza'],
                    (int) $requestData['IdStazioneArrivo']
                );
                $db->prepare("UPDATE RICHIESTA_CORSA SET Stato = 'Pianificata' WHERE IdRichiesta = :id")
                    ->execute([':id' => $requestId]);
                $db->commit();
            } catch (Throwable $error) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $error;
            }
            flash('success', 'Richiesta pianificata.');
            redirect('?action=esercizio');

        case 'rifiuta-richiesta':
            require_post();
            require_role('OperatoreEsercizio');
            $request = $db->prepare(
                "UPDATE RICHIESTA_CORSA SET Stato = 'Rifiutata'
                 WHERE IdRichiesta = :id AND Stato = 'In attesa'"
            );
            $request->execute([':id' => positive_int($_POST['id'] ?? null, 'Richiesta')]);
            if ($request->rowCount() !== 1) {
                throw new RuntimeException('Richiesta non trovata o già evasa.');
            }
            flash('success', 'Richiesta rifiutata.');
            redirect('?action=esercizio');

        default:
            http_response_code(404);
            throw new RuntimeException('Pagina non trovata.');
    }
} catch (Throwable $error) {
    if (!$error instanceof RuntimeException) {
        error_log((string) $error);
        http_response_code(500);
        $error = new RuntimeException('Si è verificato un errore interno. Riprova più tardi.');
    }
    // Errori di validazione dei form: si torna al form con messaggio e dati inseriti (esclusa la password).
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && http_response_code() < 400) {
        $returnUrl = form_return_url(is_string($_GET['action'] ?? null) ? $_GET['action'] : '', $_POST);
        if ($returnUrl !== null) {
            $old = $_POST;
            unset($old['password'], $old['_csrf']);
            $_SESSION['old_input'] = ['form' => $_GET['action'], 'data' => $old];
            flash('error', $error->getMessage());
            redirect($returnUrl);
        }
    }
    render_error($error);
}
