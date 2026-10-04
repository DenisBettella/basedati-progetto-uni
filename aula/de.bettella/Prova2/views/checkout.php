<h1>Conferma il pagamento</h1>
<section class="summary">
    <p class="muted">Stai pagando a</p>
    <p><strong><?= h($t['NomeEsercente']) ?></strong></p>
    <p><?= h($t['Descrizione']) ?></p>
    <p class="price"><?= h(euro($t['Importo'])) ?></p>
</section>
<section class="panel">
    <form method="post" action="?action=paga">
        <input type="hidden" name="token" value="<?= h($t['Token']) ?>">
        <h2>Come vuoi pagare?</h2>
        <label class="choice">
            <input type="radio" name="metodo" value="conto" <?= $saldoSufficiente ? 'checked' : 'disabled' ?>>
            Conto Pay Steam · saldo <?= h(euro($conto['Saldo'])) ?><?= $saldoSufficiente ? '' : ' (insufficiente)' ?>
        </label>
        <?php foreach ($carte as $i => $c): ?>
            <label class="choice">
                <input type="radio" name="metodo" value="carta:<?= (int) $c['IdCarta'] ?>" <?= (!$saldoSufficiente && $i === 0) ? 'checked' : '' ?>>
                <?= h($c['Circuito']) ?> •••• <?= h($c['Ultime4']) ?> · <?= h($c['Intestatario']) ?>
            </label>
        <?php endforeach; ?>
        <?php if (!$carte): ?><p class="muted">Nessuna carta memorizzata. <a href="?action=carte">Aggiungine una</a>.</p><?php endif; ?>
        <div class="actions">
            <button type="submit">Accetta e paga <?= h(euro($t['Importo'])) ?></button>
            <button class="secondary" type="submit" formaction="?action=rifiuta" formnovalidate>Rifiuta</button>
        </div>
    </form>
</section>
