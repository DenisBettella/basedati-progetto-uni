<h1>Materiale rotabile e convogli</h1>
<h2>Parco rotabili</h2>
<div class="panel">
    <table>
        <thead>
            <tr>
                <th>Matricola</th>
                <th>Tipo</th>
                <th>Descrizione</th>
                <th>Anno</th>
                <th>Posti</th>
                <th>Convoglio</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventario as $rotabile): ?>
                <tr>
                    <td><?= h($rotabile['Matricola']) ?></td>
                    <td><?= h($rotabile['Tipologia']) ?></td>
                    <td><?= h($rotabile['Denominazione']) ?></td>
                    <td><?= h($rotabile['AnnoCostruzione'] ?? '—') ?></td>
                    <td><?= (int) $rotabile['PostiTotali'] ?></td>
                    <td><?= h($rotabile['Convoglio'] ?? 'Disponibile') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<h2>Composizioni in servizio</h2>
<div class="grid"><?php foreach ($convogli as $convoglio): ?>
        <article class="card">
            <h3><?= h($convoglio['Denominazione']) ?></h3>
            <p><?= h($convoglio['Composizione'] ?? 'Composizione non ancora definita') ?></p>
            <p class="muted">Stato:
                <?= h($convoglio['Stato']) ?>    <?= $convoglio['NomeStazione'] ? ' · In sosta a ' . h($convoglio['NomeStazione']) : '' ?>
            </p>
        </article>
    <?php endforeach; ?>
</div>