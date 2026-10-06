<h1>Le mie prenotazioni</h1>
<?php if (!$biglietti): ?>
    <p>Non hai ancora prenotazioni.</p><?php else: ?>
    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Biglietto</th>
                    <th>Viaggio</th>
                    <th>Convoglio</th>
                    <th>Posto</th>
                    <th>Importo</th>
                    <th>Stato</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($biglietti as $b): ?>
                    <tr>
                        <td>#<?= (int) $b['IdBiglietto'] ?><br><span
                                class="muted"><?= h(formatta_data($b['DataEmissione'])) ?></span></td>
                        <td><?= h(formatta_data($b['DataCorsa'])) ?><br><?= h($b['StazionePartenza']) ?> →
                            <?= h($b['StazioneArrivo']) ?></td>
                        <td><?= h($b['NomeConvoglio']) ?></td>
                        <td><?= $b['MatricolaRotabile'] ? h($b['MatricolaRotabile']) . ' · ' . (int) $b['NumeroPosto'] : '—' ?>
                        </td>
                        <td><?= number_format((float) $b['Importo'], 2, ',', '.') ?> €</td>
                        <td><?= h($b['StatoPagamento']) ?></td>
                        <td><?php if ($b['StatoPagamento'] === 'Confermato' && $b['DataCorsa'] >= date('Y-m-d')): ?>
                                <div class="actions"><a class="button secondary"
                                        href="?action=modifica&id=<?= (int) $b['IdBiglietto'] ?>">Modifica</a>
                                    <form method="post" action="?action=annulla" class="inline"
                                        onsubmit="return confirm('Annullare il biglietto e liberare il posto?')">
                                        <?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $b['IdBiglietto'] ?>">
                                        <button class="danger" type="submit">Annulla</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div><?php endif; ?>