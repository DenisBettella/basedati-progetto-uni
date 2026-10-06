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
<h2>Orario grafico del <?= h(formatta_data($dataViaggio)) ?></h2>
<p class="muted">Per ogni stazione sono indicati gli orari effettivi di arrivo e partenza. Le soste di attesa per l’incrocio sono visibili quando i due orari differiscono.</p>
<?php
$stazioniPerId = [];
foreach ($stazioni as $stazioneOrario) {
    $stazioniPerId[(int) $stazioneOrario['IdStazione']] = $stazioneOrario;
}
?>
<?php if ($diagrammaCorse): ?>
    <div class="panel timetable-panel">
        <table class="timetable">
            <caption class="sr-only">Orario dei treni programmati per <?= h(formatta_data($dataViaggio)) ?></caption>
            <thead>
                <tr>
                    <th class="timetable-station" rowspan="2" scope="col">Stazione</th>
                    <th class="timetable-distance" rowspan="2" scope="col">Km</th>
                    <?php foreach ($diagrammaCorse as $corsaDiagramma): ?>
                        <?php
                        $idStazioniCorsa = array_keys($corsaDiagramma['Fermate']);
                        $idPartenzaCorsa = (int) reset($idStazioniCorsa);
                        $idArrivoCorsa = (int) end($idStazioniCorsa);
                        $direzione = (float) $stazioniPerId[$idPartenzaCorsa]['KmProgressivo']
                            < (float) $stazioniPerId[$idArrivoCorsa]['KmProgressivo'] ? '→' : '←';
                        ?>
                        <th class="timetable-train" colspan="2" scope="colgroup">
                            <a href="?action=prenota&amp;idCorsa=<?= (int) $corsaDiagramma['IdCorsa'] ?>&amp;partenza=<?= $idPartenzaCorsa ?>&amp;arrivo=<?= $idArrivoCorsa ?>"
                                title="Prenota il viaggio completo">
                                Treno <?= (int) $corsaDiagramma['IdCorsa'] ?> <?= h($direzione) ?><br>
                                <span><?= h($corsaDiagramma['NomeConvoglio']) ?></span>
                            </a>
                        </th>
                    <?php endforeach; ?>
                </tr>
                <tr>
                    <?php foreach ($diagrammaCorse as $_): ?>
                        <th class="timetable-time" scope="col">Arrivo</th>
                        <th class="timetable-time" scope="col">Partenza</th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stazioni as $stazione): ?>
                    <tr>
                        <th class="timetable-station" scope="row"><?= h($stazione['NomeStazione']) ?></th>
                        <td class="timetable-distance"><?= number_format((float) $stazione['KmProgressivo'], 2, ',', '.') ?></td>
                        <?php foreach ($diagrammaCorse as $corsaDiagramma): ?>
                            <?php $fermata = $corsaDiagramma['Fermate'][(int) $stazione['IdStazione']] ?? null; ?>
                            <td class="timetable-time<?= $fermata && $fermata['Arrivo'] !== null && $fermata['Partenza'] !== null && $fermata['Arrivo'] !== $fermata['Partenza'] ? ' timetable-wait' : '' ?>">
                                <?= $fermata && $fermata['Arrivo'] !== null ? h(substr($fermata['Arrivo'], 0, 5)) : '—' ?>
                            </td>
                            <td class="timetable-time<?= $fermata && $fermata['Arrivo'] !== null && $fermata['Partenza'] !== null && $fermata['Arrivo'] !== $fermata['Partenza'] ? ' timetable-wait' : '' ?>">
                                <?= $fermata && $fermata['Partenza'] !== null ? h(substr($fermata['Partenza'], 0, 5)) : '—' ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted"><span class="timetable-legend-wait">Arrivo e partenza differenti</span>: sosta in stazione, ad esempio per attendere l’incrocio con un altro treno.</p>
<?php else: ?>
    <p class="notice">Non risultano treni programmati per questa data.</p>
<?php endif; ?>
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