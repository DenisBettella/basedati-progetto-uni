<h1>Modifica prenotazione #<?= (int) $biglietto['IdBiglietto'] ?></h1>
<p>Seleziona una nuova corsa, tratta e posto. L’importo viene ricalcolato in base ai chilometri.</p>
<div class="panel">
    <form method="get">
        <input type="hidden" name="action" value="modifica">
        <input type="hidden" name="id" value="<?= (int) $biglietto['IdBiglietto'] ?>">
        <div class="form-grid">
            <div><label for="corsa">Corsa</label><select id="corsa" name="corsa" required>
                <?php foreach ($corse as $c): ?><option value="<?= (int) $c['IdCorsa'] ?>" <?= (int) $selectedCorsa === (int) $c['IdCorsa'] ? 'selected' : '' ?>><?= h($c['DataCorsa']) ?> · <?= h($c['NomeConvoglio']) ?> · <?= h($c['OraPartenzaPrevista']) ?>–<?= h($c['OraArrivoPrevista']) ?></option><?php endforeach; ?>
            </select></div>
            <div><label for="partenza">Da</label><select id="partenza" name="partenza" required>
                <?php foreach ($stazioni as $s): ?><option value="<?= (int) $s['IdStazione'] ?>" <?= (int) $selectedPartenza === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option><?php endforeach; ?>
            </select></div>
            <div><label for="arrivo">A</label><select id="arrivo" name="arrivo" required>
                <?php foreach ($stazioni as $s): ?><option value="<?= (int) $s['IdStazione'] ?>" <?= (int) $selectedArrivo === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option><?php endforeach; ?>
            </select></div>
        </div>
        <p><button class="secondary" type="submit">Aggiorna posti disponibili</button></p>
    </form>
    <?php if ($erroreDisponibilita): ?><p class="notice error"><?= h($erroreDisponibilita) ?></p><?php endif; ?>
    <?php if (!$erroreDisponibilita && $posti): ?>
    <form method="post" action="?action=modifica">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $biglietto['IdBiglietto'] ?>">
        <input type="hidden" name="corsa" value="<?= (int) $selectedCorsa ?>">
        <input type="hidden" name="partenza" value="<?= (int) $selectedPartenza ?>">
        <input type="hidden" name="arrivo" value="<?= (int) $selectedArrivo ?>">
        <label for="posto">Posto</label><select id="posto" name="posto" required>
            <?php foreach ($posti as $p): ?><option value="<?= h($p['MatricolaRotabile'] . '|' . $p['NumeroPosto']) ?>"><?= h($p['MatricolaRotabile']) ?> · Posto <?= (int) $p['NumeroPosto'] ?><?= $selectedCorsa === (int) $biglietto['IdCorsa'] && $p['MatricolaRotabile'] === $biglietto['MatricolaRotabile'] && (int) $p['NumeroPosto'] === (int) $biglietto['NumeroPosto'] ? ' · attuale' : '' ?></option><?php endforeach; ?>
        </select>
        <p><button type="submit">Salva modifica</button> <a class="button secondary" href="?action=storico">Torna allo storico</a></p>
    </form>
    <?php elseif (!$erroreDisponibilita && $selectedCorsa): ?><p class="notice">Nessun posto disponibile per questa tratta.</p><?php endif; ?>
</div>
