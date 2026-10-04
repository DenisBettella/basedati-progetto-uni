<?php
$utente = utente_corrente();
$messaggi = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titolo ?? 'Pay Steam') ?></title>
    <link rel="icon" type="image/png" sizes="192x192" href="assets/favicon.png">
    <link rel="stylesheet" href="assets/style.css?v=2">
    <?= $headExtra ?? '' ?>
</head>
<body>
<header>
    <div class="header-top">
        <a class="brand" href="?action=home" aria-label="Pay Steam - pagina iniziale"><img src="assets/paysteam-logo.png" alt="Pay Steam"></a>
        <?php if ($utente): ?>
            <span><?= h(trim($utente['Nome'] . ' ' . $utente['Cognome'])) ?> (<?= h($utente['Ruolo']) ?>)</span>
            <form method="post" action="?action=logout" class="inline"><button class="secondary" type="submit">Esci</button></form>
        <?php else: ?>
            <nav class="account-nav" aria-label="Accesso">
                <a href="?action=login">Accedi</a>
                <a href="?action=registrati">Registrati</a>
            </nav>
        <?php endif; ?>
    </div>
    <nav aria-label="Navigazione principale">
        <a href="?action=home">Home</a>
        <a href="?action=condizioni">Condizioni</a>
        <?php if ($utente): ?><a href="?action=conto">Conto e movimenti</a><?php endif; ?>
        <?php if ($utente && $utente['Ruolo'] === 'Cliente'): ?><a href="?action=carte">Carte</a><?php endif; ?>
    </nav>
</header>
<main>
    <?php foreach ($messaggi as $messaggio): ?>
        <div class="notice <?= h($messaggio['tipo']) ?>"><?= h($messaggio['testo']) ?></div>
    <?php endforeach; ?>
    <?= $contenuto ?>
</main>
<footer>Pay Steam · pagamenti online per i servizi SFT.</footer>
</body>
</html>
