<section class="panel">
    <h1>Le mie carte</h1>
    <?php if (!$carte): ?>
        <p class="muted">Nessuna carta memorizzata.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Carta</th><th>Intestatario</th><th>Scadenza</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($carte as $c): ?>
            <tr>
                <td><?= h($c['Circuito']) ?> •••• <?= h($c['Ultime4']) ?></td>
                <td><?= h($c['Intestatario']) ?></td>
                <td><?= h($c['Scadenza']) ?></td>
                <td><form method="post" action="?action=elimina-carta" class="inline"><input type="hidden" name="idCarta" value="<?= (int) $c['IdCarta'] ?>"><button class="secondary" type="submit">Rimuovi</button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<section class="panel narrow">
    <h2>Aggiungi una carta di credito</h2>
    <form method="post" action="?action=aggiungi-carta">
        <label for="intestatario">Intestatario</label><input id="intestatario" name="intestatario" placeholder="Nome e Cognome" maxlength="100" required>
        <label for="numero">Numero carta</label><input id="numero" name="numero" inputmode="numeric" maxlength="23" placeholder="da 13 a 19 cifre" autocomplete="off" required>
        <label for="scadenza">Scadenza (MM/AA)</label><input id="scadenza" name="scadenza" placeholder="MM/AA" maxlength="5" required>
        <p class="muted">Vengono salvati solo circuito, ultime 4 cifre e scadenza.</p>
        <p><button type="submit">Memorizza carta</button></p>
    </form>
</section>
