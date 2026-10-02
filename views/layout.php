<?php
$user = current_user();
$messages = $_SESSION['flash'] ?? [];
unset($_SESSION['flash']);
$oldInput = $_SESSION['old_input'] ?? null;
unset($_SESSION['old_input']);
?>
<!doctype html>
<html lang="it">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title ?? 'SFT - Ferrovia Turistica') ?></title>
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <style>
        /* Palette ripresa dal logo SFT: blu navy delle montagne/arco, blu lago, verde pino, oro del sole. */
        :root { color-scheme: light; --navy:#03335e; --navy-light:#0e5a86; --blue:#0e5a86; --gold:#e3a41c; --green:#205b32; --paper:#f7f4ec; --ink:#16222c; }
        * { box-sizing:border-box; }
        body { margin:0; font:16px/1.55 system-ui,-apple-system,"Segoe UI",sans-serif; color:var(--ink); background:var(--paper); }
        header { background:linear-gradient(120deg,var(--navy),#0a4876); color:white; padding:1rem max(1.25rem,calc((100vw - 1120px)/2)); border-bottom:3px solid var(--gold); }
        header a { color:white; text-decoration:none; }
        .brand { display:flex; align-items:center; gap:.6rem; font:700 1.25rem Georgia,serif; letter-spacing:.04em; }
        .brand img { height:2.4rem; width:auto; display:block; filter:drop-shadow(0 1px 2px rgba(0,0,0,.25)); }
        nav { display:flex; flex-wrap:wrap; gap:.9rem 1.2rem; align-items:center; margin-top:.7rem; }
        nav a:hover, nav button:hover { color:var(--gold); }
        nav form { margin:0; } nav button { color:white; border:0; background:none; font:inherit; cursor:pointer; padding:0; }
        main { max-width:1120px; margin:2rem auto; padding:0 1rem 3rem; }
        h1,h2,h3 { color:var(--navy); font-family:Georgia,serif; }
        h1 { font-size:clamp(2rem,4vw,3rem); line-height:1.1; }
        .hero { padding:2rem; background:linear-gradient(125deg,var(--navy),var(--blue)); color:white; border-radius:1rem; position:relative; overflow:hidden; border-bottom:4px solid var(--gold); }
        .hero::after { content:""; position:absolute; top:-40%; right:-10%; width:220px; height:220px; border-radius:50%; background:radial-gradient(circle, var(--gold) 0%, transparent 70%); opacity:.35; pointer-events:none; }
        .hero h1,.hero h2 { color:white; } .hero p { max-width:700px; }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(230px,1fr)); gap:1rem; }
        .card, .panel { background:white; border:1px solid #e1ddd3; border-top:3px solid var(--green); border-radius:.8rem; padding:1.2rem; box-shadow:0 5px 16px #1d29330b; }
        .panel { margin:1rem 0; overflow-x:auto; }
        a { color:var(--blue); } .button, button { display:inline-block; background:var(--blue); color:white; border:0; border-radius:.4rem; padding:.65rem 1rem; text-decoration:none; cursor:pointer; font:inherit; transition:filter .15s ease; }
        .button:hover, button:hover { filter:brightness(1.1); }
        .button.secondary, button.secondary { background:#59666f; } .button.danger, button.danger { background:#a13737; }
        .button.gold, button.gold { background:var(--gold); color:var(--navy); font-weight:700; }
        label { display:block; font-weight:600; margin:.65rem 0 .2rem; }
        input, select { width:100%; padding:.65rem; border:1px solid #b8c0c4; border-radius:.35rem; font:inherit; background:white; }
        input:focus, select:focus { outline:2px solid var(--gold); outline-offset:1px; }
        input[type=checkbox] { width:auto; }
        form.inline { display:inline; } form.inline button { padding:.3rem .6rem; }
        .form-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:.6rem 1rem; }
        table { border-collapse:collapse; width:100%; min-width:650px; }
        th,td { text-align:left; padding:.7rem; border-bottom:1px solid #e4e4df; vertical-align:top; }
        th { background:var(--navy); color:white; }
        .notice { padding:.85rem 1rem; margin:1rem 0; border-radius:.45rem; background:#e7f1f5; border-left:4px solid var(--blue); }
        .notice.error { background:#f8e8e5; color:#762b22; border-left-color:#a13737; } .notice.success { background:#e4f2e7; color:var(--green); border-left-color:var(--green); }
        .muted { color:#5e6a70; font-size:.92rem; } .tag { display:inline-block; border-radius:99px; padding:.15rem .6rem; background:var(--gold); color:var(--navy); font-weight:600; font-size:.84rem; }
        .actions { display:flex; flex-wrap:wrap; gap:.5rem; align-items:center; }
        footer { background:var(--navy); color:#cfe0ec; padding:2rem 1rem; text-align:center; border-top:3px solid var(--gold); }
        footer img { height:2rem; width:auto; vertical-align:middle; margin-right:.5rem; opacity:.95; }
        @media(max-width:600px) { header nav { gap:.7rem; } main { margin-top:1rem; } .hero { padding:1.3rem; } }
    </style>
</head>
<body>
<header>
    <a class="brand" href="?action=home"><img src="assets/logo-mark.png" alt="Logo SFT"> SFT · Società Ferroviaria Turistica</a>
    <nav aria-label="Navigazione principale">
        <a href="?action=stazioni">Linea e stazioni</a>
        <a href="?action=materiale">Treni storici</a>
        <a href="?action=orari">Orari e biglietti</a>
        <?php if ($user && $user['Ruolo'] === 'Cliente'): ?>
            <a href="?action=storico">Le mie prenotazioni</a>
        <?php endif; ?>
        <?php if ($user && $user['Ruolo'] === 'Amministratore'): ?>
            <a href="?action=amministrazione">Amministrazione</a>
        <?php endif; ?>
        <?php if ($user && $user['Ruolo'] === 'OperatoreEsercizio'): ?>
            <a href="?action=esercizio">Ufficio esercizio</a>
        <?php endif; ?>
        <?php if ($user): ?>
            <span><?= h($user['Nome']) ?> (<?= h($user['Ruolo']) ?>)</span>
            <form method="post" action="?action=logout" class="inline">
                <?= csrf_field() ?><button class="secondary" type="submit">Esci</button>
            </form>
        <?php else: ?>
            <a href="?action=login">Accedi</a><a href="?action=registrati">Registrati</a>
        <?php endif; ?>
    </nav>
</header>
<main>
    <?php foreach ($messages as $message): ?>
        <div class="notice <?= h($message['type']) ?>"><?= h($message['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
<?php if ($oldInput): ?>
<script>
// Ripristina i valori inseriti nel form che ha generato l'errore.
(function () {
    var old = <?= json_encode($oldInput['data'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    var form = document.querySelector('form[action="?action=<?= h($oldInput['form']) ?>"]');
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
<footer><img src="assets/logo-mark.png" alt="">Viaggia lentamente, scopri la linea SFT.</footer>
</body>
</html>
