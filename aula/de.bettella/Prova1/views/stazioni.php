<h1>La linea e le stazioni</h1>
<p>Linea a binario unico bidirezionale, dal km 0,00 al km 54,68.</p>
<div class="panel">
    <table>
        <thead>
            <tr>
                <th>Ordine</th>
                <th>Stazione</th>
                <th>Km progressivo</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stazioni as $i => $stazione): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= h($stazione['NomeStazione']) ?></td>
                    <td><?= number_format((float) $stazione['KmProgressivo'], 2, ',', '.') ?> km</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>