<?php $esercente = $utente['Ruolo'] === 'Esercente'; ?>
<section class="panel">
    <h1>Il mio conto</h1>
    <p class="muted">Saldo disponibile</p>
    <p class="balance"><?= h(euro($conto['Saldo'])) ?></p>
    <?php if ($esercente): ?>
        <p>Il tuo identificativo esercente: <strong><?= (int) $utente['IdUtente'] ?></strong> (da usare come <code>idEsercente</code> nelle chiamate API).</p>
    <?php else: ?>
        <p><a class="button secondary" href="?action=carte">Gestisci le carte</a></p>
    <?php endif; ?>
</section>
<section class="panel">
    <h2>Movimenti</h2>
    <?php if (!$movimenti): ?>
        <p class="muted">Nessun movimento.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Data</th><th>Descrizione</th><th>Metodo</th><th>Importo</th><th>Saldo dopo</th></tr></thead>
        <tbody>
        <?php foreach ($movimenti as $m): ?>
            <tr>
                <td><?= h(date('d-m-Y H:i', strtotime($m['DataMovimento']))) ?></td>
                <td><?= h($m['Descrizione']) ?></td>
                <td><?= h($m['Metodo']) ?></td>
                <td class="<?= $m['Tipo'] === 'Entrata' ? 'amount-in' : 'amount-out' ?>"><?= $m['Tipo'] === 'Entrata' ? '+' : '−' ?><?= h(euro($m['Importo'])) ?></td>
                <td><?= h(euro($m['SaldoDopo'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
