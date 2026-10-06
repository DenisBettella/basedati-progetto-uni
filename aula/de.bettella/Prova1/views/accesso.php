<h1><?= $modalita === 'login' ? 'Accedi' : 'Crea un account' ?></h1>
<div class="login-layout">
    <div class="panel narrow">
        <form method="post" action="?action=<?= $modalita === 'login' ? 'login' : 'registrati' ?>">
            <?= campo_csrf() ?>
            <?php if ($modalita === 'registrati'): ?>
                <div class="form-grid">
                    <div><label for="nome">Nome</label><input id="nome" name="nome" maxlength="50" autocomplete="given-name"
                            required></div>
                    <div><label for="cognome">Cognome</label><input id="cognome" name="cognome" maxlength="50"
                            autocomplete="family-name" required></div>
                </div>
            <?php endif; ?>
            <label for="email">Email</label><input id="email" type="email" name="email" maxlength="100"
                autocomplete="email" required>
            <label for="password">Password</label><input id="password" type="password" name="password" minlength="10"
                autocomplete="<?= $modalita === 'login' ? 'current-password' : 'new-password' ?>" required>
            <?php if ($modalita === 'registrati'): ?>
                <p class="muted">Usa almeno 10 caratteri. I nuovi account hanno il profilo cliente.</p><?php endif; ?>
            <p><button type="submit"><?= $modalita === 'login' ? 'Accedi' : 'Registrati' ?></button></p>
        </form>
    </div>
    <?php if ($modalita === 'login'): ?>
        <div class="panel narrow">
            <h2>Account dimostrativi</h2>
            <table>
                <thead>
                    <tr>
                        <th>Profilo</th>
                        <th>Email</th>
                        <th>Password</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Amministratore</td>
                        <td>admin@sft.local</td>
                        <td>password12</td>
                    </tr>
                    <tr>
                        <td>Esercizio</td>
                        <td>esercizio@sft.local</td>
                        <td>password12</td>
                    </tr>
                    <tr>
                        <td>Utente</td>
                        <td>utente@mail.local</td>
                        <td>password12</td>
                    </tr>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>