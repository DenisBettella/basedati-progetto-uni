<h1>Backoffice amministrativo</h1>
<h2>Occupazione e redditività</h2>
<div class="panel">
    <form method="get">
        <input type="hidden" name="action" value="amministrazione">
        <div class="form-grid">
            <div><label for="dal">Dal</label><input id="dal" type="date" name="dal" required
                    value="<?= h($periodFrom) ?>"></div>
            <div><label for="al">Al</label><input id="al" type="date" name="al" required value="<?= h($periodTo) ?>">
            </div>
        </div>
        <p><button type="submit">Aggiorna periodo</button></p>
    </form>
</div>
<div class="panel" id="report-corse">
    <?php if (isset($_SESSION['messaggio_report_corse'])): ?>
        <div class="notice <?= h($_SESSION['messaggio_report_corse']['tipo']) ?>"
            role="<?= $_SESSION['messaggio_report_corse']['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= h($_SESSION['messaggio_report_corse']['testo']) ?></div>
        <?php unset($_SESSION['messaggio_report_corse']); ?>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>Corsa</th>
                <th>Itinerario</th>
                <th>Posti venduti / capienza</th>
                <th>Ricavi</th>
                <th>Costi stimati</th>
                <th>Margine</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reportCorse as $r): ?>
                <tr>
                    <td>#<?= (int) $r['IdCorsa'] ?> ·
                        <?= h(formatta_data($r['DataCorsa'])) ?><br><?= h($r['NomeConvoglio']) ?><br><span
                            class="tag"><?= h($r['StatoCorsa']) ?></span></td>
                    <td><?= h($r['Itinerario']) ?></td>
                    <td><?= (int) $r['Biglietti'] ?> biglietti · <?= (int) $r['PostiTotali'] ?> posti disponibili</td>
                    <td><?= number_format((float) $r['Ricavi'], 2, ',', '.') ?> €</td>
                    <td><?= number_format((float) $r['Costi'], 2, ',', '.') ?> €</td>
                    <td><strong><?= number_format((float) $r['Margine'], 2, ',', '.') ?> €</strong></td>
                    <td><?php if ($r['StatoCorsa'] === 'Programmata' && $r['DataCorsa'] >= date('Y-m-d') && (int) $r['Biglietti'] === 0): ?>
                            <form method="post" action="?action=sopprimi-corsa"
                                onsubmit="return confirm('Sopprimere questa corsa vuota?')">
                                <?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $r['IdCorsa'] ?>"><button
                                    class="danger">Sopprimi</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<h2>Riempimento per sub-tratta</h2>
<div class="panel">
    <table>
        <thead>
            <tr>
                <th>Corsa</th>
                <th>Sub-tratta</th>
                <th>Posti occupati</th>
                <th>Capienza convoglio</th>
                <th>Riempimento</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($riempimento as $r): ?>
                <tr>
                    <td>#<?= (int) $r['IdCorsa'] ?> · <?= h(formatta_data($r['DataCorsa'])) ?> ·
                        <?= h($r['NomeConvoglio']) ?></td>
                    <td><?= h($r['Partenza']) ?> → <?= h($r['Arrivo']) ?></td>
                    <td><?= (int) $r['Occupati'] ?></td>
                    <td><?= (int) $r['Capienza'] ?></td>
                    <td><?= $r['Capienza'] ? number_format(100 * (int) $r['Occupati'] / (int) $r['Capienza'], 1, ',', '.') . '%' : '—' ?>
                    </td>
                </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>
<h2 id="richiedi-corsa">Richiedi una corsa straordinaria</h2>
<div class="panel">
    <?php if (isset($_SESSION['messaggio_richiesta_corsa'])): ?>
        <div class="notice <?= h($_SESSION['messaggio_richiesta_corsa']['tipo']) ?>"
            role="<?= $_SESSION['messaggio_richiesta_corsa']['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= h($_SESSION['messaggio_richiesta_corsa']['testo']) ?></div>
        <?php unset($_SESSION['messaggio_richiesta_corsa']); ?>
    <?php endif; ?>
    <form method="post" action="?action=richiesta-corsa">
        <?= campo_csrf() ?>
        <div class="form-grid">
            <div><label>Data</label><input type="date" name="data" required></div>
            <div><label>Ora di partenza</label><input type="time" name="ora" required></div>
            <div><label>Da</label><select name="partenza" required><?php foreach ($stazioni as $s): ?>
                        <option value="<?= (int) $s['IdStazione'] ?>"><?= h($s['NomeStazione']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label>A</label><select name="arrivo" required><?php foreach ($stazioni as $s): ?>
                        <option value="<?= (int) $s['IdStazione'] ?>"><?= h($s['NomeStazione']) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <p><button type="submit">Invia richiesta</button></p>
    </form>
</div>
<h2>Richieste inviate</h2>
<div class="panel">
    <table>
        <thead>
            <tr>
                <th>Data richiesta</th>
                <th>Servizio richiesto</th>
                <th>Stato</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($richieste as $r): ?>
                <tr>
                    <td><?= h(formatta_data($r['DataRichiesta'])) ?></td>
                    <td><?= h(formatta_data($r['DataCorsa'])) ?> · <?= h($r['OraPartenza']) ?> ·
                        <?= h($r['NomePartenza']) ?> → <?= h($r['NomeArrivo']) ?></td>
                    <td><?= h($r['Stato']) ?></td>
                </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>