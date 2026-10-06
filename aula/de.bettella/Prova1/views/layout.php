<?php
$utente = utente_corrente();
$messaggi = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$datiPrecedenti = $_SESSION['dati_precedenti'] ?? null;
unset($_SESSION['dati_precedenti']);
?>
<!doctype html>
<html lang="it">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titolo ?? 'SFT - Ferrovia Turistica') ?></title>
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <header>
        <div class="header-top">
            <a class="brand" href="?action=home"><img class="hero-logo" src="assets/logo-mark.png" alt="Logo SFT"> SFT ·
                Società Ferroviaria Turistica</a>
            <?php if ($utente): ?>
                <span><?= h($utente['Nome']) ?> (<?= h($utente['Ruolo']) ?>)</span>
                <form method="post" action="?action=logout" class="inline">
                    <?= campo_csrf() ?><button class="secondary" type="submit">Esci</button>
                </form>
            <?php else: ?>
                <nav class="account-nav" aria-label="Accesso">
                    <a href="?action=login">Accedi</a>
                    <a href="?action=registrati">Registrati</a>
                </nav>
            <?php endif; ?>
        </div>
        <nav aria-label="Navigazione principale">
            <a href="?action=stazioni">Linea e stazioni</a>
            <a href="?action=materiale">Treni storici</a>
            <a href="?action=orari">Orari e biglietti</a>
            <?php if ($utente && $utente['Ruolo'] === 'Cliente'): ?>
                <a href="?action=storico">Le mie prenotazioni</a>
            <?php endif; ?>
            <?php if ($utente && $utente['Ruolo'] === 'Amministratore'): ?>
                <a href="?action=amministrazione">Amministrazione</a>
            <?php endif; ?>
            <?php if ($utente && $utente['Ruolo'] === 'OperatoreEsercizio'): ?>
                <a href="?action=esercizio">Ufficio esercizio</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <?php foreach ($messaggi as $messaggio): ?>
            <div class="notice <?= h($messaggio['tipo']) ?>"><?= h($messaggio['testo']) ?></div>
        <?php endforeach; ?>
        <?= $contenuto ?>
    </main>
    <?php if ($datiPrecedenti): ?>
        <script>
            // Ripristina i valori inseriti nel form che ha generato l'errore.
            (function () {
                var old = <?= json_encode($datiPrecedenti['data'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
                var form = document.querySelector('form[action="?action=<?= h($datiPrecedenti['form']) ?>"]');
                if (!form) return;
                Object.keys(old).forEach(function (name) {
                    var value = old[name];
                    var fields = form.querySelectorAll('[name="' + name + '"]');
                    Array.prototype.forEach.call(fields, function (field) {
                        if (field.type === 'checkbox' || field.type === 'radio') {
                            field.checked = Array.isArray(value) ? value.indexOf(field.value) !== -1 : field.value === value;
                        } else if (field.type !== 'hidden' && typeof value === 'string') {
                            field.value = value;
                        }
                    });
                });
            })();
        </script>
    <?php endif; ?>
    <footer><img class="hero-logo" src="assets/logo-mark.png" alt="">Viaggia lentamente, scopri la linea SFT.</footer>
</body>

</html>