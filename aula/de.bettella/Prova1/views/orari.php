<h1>Orari e ricerca corse</h1>
<div class="panel">
    <form method="get">
        <input type="hidden" name="action" value="orari">
        <div class="form-grid">
            <div><label for="data">Data di viaggio</label><input id="data" type="date" name="data" required
                    value="<?= h($dataViaggio) ?>"></div>
            <div><label for="partenza">Da</label><select id="partenza" name="partenza" required>
                    <option value="">Seleziona una stazione</option>
                    <?php foreach ($stazioni as $s): ?>
                        <option value="<?= (int) $s['IdStazione'] ?>" <?= (string) $partenza === (string) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option><?php endforeach; ?>
                </select></div>
            <div><label for="arrivo">A</label><select id="arrivo" name="arrivo" required>
                    <option value="">Seleziona una stazione</option>
                    <?php foreach ($stazioni as $s): ?>
                        <option value="<?= (int) $s['IdStazione'] ?>" <?= (string) $arrivo === (string) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option><?php endforeach; ?>
                </select></div>
        </div>
        <p><button type="submit">Cerca corse</button></p>
    </form>
    <?php if ($errore): ?>
        <p class="notice error"><?= h($errore) ?></p><?php endif; ?>
</div>
<?php if ($ricercaEseguita): ?>
    <?php if ($corse): ?>
        <div class="panel">
            <table>
                <thead>
                    <tr>
                        <th>Convoglio</th>
                        <th>Data</th>
                        <th>Partenza</th>
                        <th>Arrivo</th>
                        <th>Durata</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($corse as $corsa): ?>
                        <?php $durata = (strtotime($corsa['OraArrivoPrevista']) - strtotime($corsa['OraPartenzaPrevista'])) / 60; ?>
                        <tr>
                            <td><?= h($corsa['NomeConvoglio']) ?></td>
                            <td><?= h(formatta_data($corsa['DataCorsa'])) ?></td>
                            <td><?= h($corsa['StazionePartenza']) ?> · <?= h(substr($corsa['OraPartenzaPrevista'], 0, 5)) ?></td>
                            <td><?= h($corsa['StazioneArrivo']) ?> · <?= h(substr($corsa['OraArrivoPrevista'], 0, 5)) ?></td>
                            <td><?= max(0, (int) $durata) ?> min</td>
                            <td><a class="button"
                                    href="?action=prenota&idCorsa=<?= (int) $corsa['IdCorsa'] ?>&partenza=<?= (int) $partenza ?>&arrivo=<?= (int) $arrivo ?>">Scegli
                                    posto</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div><?php else: ?>
        <p class="notice">Non risultano corse acquistabili per la tratta e la data selezionate.</p>
    <?php endif; ?>
<?php elseif ($corseFuture): ?>
    <h2>Tutte le corse disponibili</h2>
    <div class="panel">
        <table>
            <thead>
                <tr>
                    <th>Convoglio</th>
                    <th>Data</th>
                    <th>Partenza</th>
                    <th>Arrivo</th>
                    <th>Durata</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($corseFuture as $corsa): ?>
                    <tr>
                        <td><?= h($corsa['NomeConvoglio']) ?></td>
                        <td><?= h(formatta_data($corsa['DataCorsa'])) ?></td>
                        <td><?= h($corsa['StazionePartenza']) ?> · <?= h(substr($corsa['OraPartenzaPrevista'], 0, 5)) ?></td>
                        <td><?= h($corsa['StazioneArrivo']) ?> · <?= h(substr($corsa['OraArrivoPrevista'], 0, 5)) ?></td>
                        <td><?= h((new DateTime($corsa['OraPartenzaPrevista']))->diff(new DateTime($corsa['OraArrivoPrevista']))->format('%H:%I')) ?>
                        </td>
                        <td><a class="button"
                                href="?action=prenota&idCorsa=<?= (int) $corsa['IdCorsa'] ?>&amp;partenza=<?= (int) $corsa['IdStazionePartenza'] ?>&amp;arrivo=<?= (int) $corsa['IdStazioneArrivo'] ?>">Scegli
                                posto</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php elseif (!$ricercaEseguita): ?>
    <p class="notice">Al momento non risultano corse programmate.</p>
<?php endif; ?>