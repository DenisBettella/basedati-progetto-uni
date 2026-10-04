<h1><?= $modalita === 'login' ? 'Accedi' : 'Crea un account' ?></h1>
<div class="login-layout">
<div class="panel narrow">
    <form method="post" action="?action=<?= $modalita ?>">
        <?php if ($modalita === 'registrati'): ?>
            <label>Tipo di account</label>
            <label class="choice"><input type="radio" name="ruolo" value="Cliente" checked> Cliente (paga i suoi acquisti)</label>
            <label class="choice"><input type="radio" name="ruolo" value="Esercente"> Esercente (incassa pagamenti)</label>
            <div class="form-grid">
                <div><label for="nome">Nome / ragione sociale</label><input id="nome" name="nome" maxlength="80" required></div>
                <div><label for="cognome">Cognome <span class="muted">(solo clienti)</span></label><input id="cognome" name="cognome" maxlength="80"></div>
            </div>
        <?php endif; ?>
        <label for="email">Email</label><input id="email" type="email" name="email" maxlength="100" required>
        <label for="password">Password</label><input id="password" type="password" name="password" <?= $modalita === 'registrati' ? 'minlength="8"' : '' ?> required>
        <?php if ($modalita === 'registrati'): ?>
            <label class="choice"><input type="checkbox" name="condizioni" value="1" required> Ho letto e accetto le <a href="?action=condizioni" target="_blank">condizioni</a></label>
        <?php endif; ?>
        <p><button type="submit"><?= $modalita === 'login' ? 'Accedi' : 'Registrati' ?></button></p>
    </form>
</div>
<?php if ($modalita === 'login'): ?>
<div class="panel narrow">
    <h2>Account dimostrativi</h2>
    <table>
        <thead><tr><th>Profilo</th><th>Email</th><th>Password</th></tr></thead>
        <tbody>
            <tr><td>Cliente (500 €)</td><td>utente@paysteam.local</td><td>password12</td></tr>
            <tr><td>Esercente SFT</td><td>sft@paysteam.local</td><td>password12</td></tr>
        </tbody>
    </table>
</div>
<?php endif; ?>
</div>
