<h1>Backoffice di esercizio</h1>
<h2>Inventario materiale rotabile</h2>
<div class="panel"><table><thead><tr><th>Matricola</th><th>Tipo</th><th>Descrizione</th><th>Posti</th><th>Assegnazione</th></tr></thead><tbody>
<?php foreach ($inventario as $r): ?><tr><td><?= h($r['Matricola']) ?></td><td><?= h($r['Tipologia']) ?></td><td><?= h($r['Denominazione']) ?></td><td><?= (int) $r['PostiTotali'] ?></td><td><?= h($r['Convoglio'] ?? 'Disponibile') ?></td></tr><?php endforeach; ?>
</tbody></table></div>

<h2><?= $editConvoglio ? 'Modifica composizione' : 'Crea convoglio' ?></h2>
<div class="panel"><form method="post" action="?action=salva-convoglio">
    <?= csrf_field() ?>
    <?php if ($editConvoglio): ?><input type="hidden" name="id" value="<?= (int) $editConvoglio['CodConvoglio'] ?>"><?php endif; ?>
    <div class="form-grid">
        <div><label>Denominazione</label><input name="denominazione" maxlength="100" required value="<?= h($editConvoglio['Denominazione'] ?? '') ?>"></div>
        <div><label>Stazione in sosta</label><select name="stazione" required><?php foreach ($stazioni as $s): ?>
            <option value="<?= (int) $s['IdStazione'] ?>" <?= (int) ($editConvoglio['StazioneAttuale'] ?? 1) === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option>
        <?php endforeach; ?></select></div>
        <?php if ($editConvoglio): ?>
            <div><label>Stato operativo</label><select name="stato">
                <option value="InSosta" <?= $editConvoglio['Stato'] === 'InSosta' ? 'selected' : '' ?>>In sosta</option>
                <option value="InManutenzione" <?= $editConvoglio['Stato'] === 'InManutenzione' ? 'selected' : '' ?>>In manutenzione</option>
            </select></div>
        <?php endif; ?>
    </div>
    <label>Rotabili (seleziona almeno una motrice e un veicolo passeggeri)</label>
    <div class="grid"><?php foreach ($rotabiliDisponibili as $r): ?>
        <label class="card" style="font-weight:400"><input type="checkbox" name="rotabili[]" value="<?= h($r['Matricola']) ?>"
            <?= in_array($r['Matricola'], $rotabiliSelezionati, true) ? 'checked' : '' ?>>
            <?= h($r['Matricola']) ?> · <?= h($r['Tipologia']) ?> · <?= h($r['Denominazione']) ?> (<?= (int) $r['PostiTotali'] ?> posti)
        </label>
    <?php endforeach; ?></div>
    <p class="muted">La composizione viene ordinata con la motrice in testa. Le automotrici possono viaggiare isolate o con carrozze; i rotabili già assegnati ad altri convogli non sono selezionabili.</p>
    <p><button type="submit">Salva composizione</button><?php if ($editConvoglio): ?> <a class="button secondary" href="?action=esercizio">Annulla</a><?php endif; ?></p>
</form></div>
<h2>Convogli</h2>
<div class="panel"><table><thead><tr><th>Convoglio</th><th>Stato e posizione</th><th>Composizione</th><th>Azioni</th></tr></thead><tbody>
<?php foreach ($convogli as $c): ?><tr><td><?= h($c['Denominazione']) ?></td><td><?= h($c['Stato']) ?><br><?= h($c['NomeStazione'] ?? 'Posizione non indicata') ?></td><td><?= h($c['Composizione'] ?? 'Vuoto') ?></td>
    <td class="actions"><a class="button secondary" href="?action=esercizio&modificaConvoglio=<?= (int) $c['CodConvoglio'] ?>">Modifica</a>
    <form method="post" action="?action=elimina-convoglio" onsubmit="return confirm('Eliminare il convoglio?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['CodConvoglio'] ?>"><button class="danger">Elimina</button></form></td></tr><?php endforeach; ?>
</tbody></table></div>

<h2><?= $editCorsa ? 'Modifica corsa' : 'Pianifica una corsa' ?></h2>
<div class="panel"><form method="post" action="?action=salva-corsa">
    <?= csrf_field() ?>
    <?php if ($editCorsa): ?><input type="hidden" name="id" value="<?= (int) $editCorsa['IdCorsa'] ?>"><?php endif; ?>
    <div class="form-grid">
        <div><label>Data</label><input type="date" name="data" min="<?= h(date('Y-m-d')) ?>" required value="<?= h($editCorsa['DataCorsa'] ?? '') ?>"></div>
        <div><label>Ora di partenza</label><input type="time" name="ora" required value="<?= h($editCorsa['OraPartenza'] ?? '') ?>"></div>
        <div><label>Convoglio</label><select name="convoglio" required><?php foreach ($convogli as $c): ?>
            <option value="<?= (int) $c['CodConvoglio'] ?>" <?= (int) ($editCorsa['CodConvoglio'] ?? 0) === (int) $c['CodConvoglio'] ? 'selected' : '' ?>><?= h($c['Denominazione']) ?></option>
        <?php endforeach; ?></select></div>
        <div><label>Da</label><select name="partenza" required><?php foreach ($stazioni as $s): ?>
            <option value="<?= (int) $s['IdStazione'] ?>" <?= (int) ($editCorsa['IdPartenza'] ?? 0) === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option>
        <?php endforeach; ?></select></div>
        <div><label>A</label><select name="arrivo" required><?php foreach ($stazioni as $s): ?>
            <option value="<?= (int) $s['IdStazione'] ?>" <?= (int) ($editCorsa['IdArrivo'] ?? 0) === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option>
        <?php endforeach; ?></select></div>
    </div>
    <p class="muted">Il sistema calcola automaticamente gli orari intermedi a 50 km/h e rifiuta conflitti sul binario unico o sul convoglio.</p>
    <p><button type="submit"><?= $editCorsa ? 'Salva variazioni' : 'Pianifica corsa' ?></button><?php if ($editCorsa): ?> <a class="button secondary" href="?action=esercizio">Annulla</a><?php endif; ?></p>
</form></div>
<h2>Corse pianificate</h2>
<div class="panel"><table><thead><tr><th>Servizio</th><th>Convoglio</th><th>Orario</th><th>Vendite</th><th>Azioni</th></tr></thead><tbody>
<?php foreach ($corse as $c): ?><tr><td>#<?= (int) $c['IdCorsa'] ?> · <?= h($c['DataCorsa']) ?><br><?= h($c['Itinerario']) ?></td><td><?= h($c['NomeConvoglio']) ?></td><td><?= h($c['OraPartenza']) ?>–<?= h($c['OraArrivo']) ?></td><td><?= (int) $c['Biglietti'] ?> biglietti</td>
    <td class="actions"><a class="button secondary" href="?action=esercizio&modificaCorsa=<?= (int) $c['IdCorsa'] ?>">Modifica</a>
    <?php if ((int) $c['Biglietti'] === 0): ?><form method="post" action="?action=elimina-corsa" onsubmit="return confirm('Eliminare la corsa?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['IdCorsa'] ?>"><button class="danger">Elimina</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>

<h2>Richieste di corse straordinarie</h2>
<div class="panel"><table><thead><tr><th>Servizio</th><th>Richiedente</th><th>Stato</th><th>Pianificazione</th></tr></thead><tbody>
<?php foreach ($richieste as $r): ?><tr><td><?= h($r['DataCorsa']) ?> · <?= h($r['OraPartenza']) ?><br><?= h($r['NomePartenza']) ?> → <?= h($r['NomeArrivo']) ?></td><td><?= h($r['Nome']) ?> <?= h($r['Cognome']) ?></td><td><?= h($r['Stato']) ?></td>
    <td><?php if ($r['Stato'] === 'In attesa'): ?><form method="post" action="?action=approva-richiesta">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['IdRichiesta'] ?>">
        <label>Convoglio</label><select name="convoglio" required><?php foreach ($convogli as $c): ?><option value="<?= (int) $c['CodConvoglio'] ?>"><?= h($c['Denominazione']) ?></option><?php endforeach; ?></select>
        <button type="submit">Pianifica</button>
    </form>
    <form method="post" action="?action=rifiuta-richiesta">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['IdRichiesta'] ?>">
        <button class="danger" type="submit">Rifiuta</button>
    </form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
