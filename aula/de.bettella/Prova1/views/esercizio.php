<h1>Backoffice di esercizio</h1>
<h2>Inventario materiale rotabile</h2>
<div class="panel">
    <table>
        <thead>
            <tr>
                <th>Matricola</th>
                <th>Tipo</th>
                <th>Descrizione</th>
                <th>Posti</th>
                <th>Assegnazione</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inventario as $r): ?>
                <tr>
                    <td><?= h($r['Matricola']) ?></td>
                    <td><?= h($r['Tipologia']) ?></td>
                    <td><?= h($r['Denominazione']) ?></td>
                    <td><?= (int) $r['PostiTotali'] ?></td>
                    <td><?= h($r['Convoglio'] ?? 'Disponibile') ?></td>
                </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2 id="crea-convoglio"><?= $editConvoglio ? 'Modifica composizione' : 'Crea convoglio' ?></h2>
<div class="panel">
    <?php if (isset($_SESSION['messaggio_convoglio'])): ?>
        <div class="notice <?= h($_SESSION['messaggio_convoglio']['tipo']) ?>"
            role="<?= $_SESSION['messaggio_convoglio']['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= h($_SESSION['messaggio_convoglio']['testo']) ?></div>
        <?php unset($_SESSION['messaggio_convoglio']); ?>
    <?php endif; ?>
    <form method="post" action="?action=salva-convoglio">
        <?= campo_csrf() ?>
        <?php if ($editConvoglio): ?><input type="hidden" name="id"
                value="<?= (int) $editConvoglio['CodConvoglio'] ?>"><?php endif; ?>
        <div class="form-grid">
            <div><label>Denominazione</label><input name="denominazione" maxlength="100" required
                    value="<?= h($editConvoglio['Denominazione'] ?? '') ?>"></div>
            <div><label>Stazione in sosta</label><select name="stazione" required><?php foreach ($stazioni as $s): ?>
                        <option value="<?= (int) $s['IdStazione'] ?>" <?= (int) ($editConvoglio['StazioneAttuale'] ?? 1) === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <?php if ($editConvoglio): ?>
                <div><label>Stato operativo</label><select name="stato">
                        <option value="InSosta" <?= $editConvoglio['Stato'] === 'InSosta' ? 'selected' : '' ?>>In sosta
                        </option>
                        <option value="InManutenzione" <?= $editConvoglio['Stato'] === 'InManutenzione' ? 'selected' : '' ?>>In
                            manutenzione</option>
                    </select></div>
            <?php endif; ?>
        </div>
        <label>Rotabili (seleziona almeno una motrice e un veicolo passeggeri)</label>
        <?php if (count($rotabiliDisponibili) === 0): ?>
            <div class="notice error" role="alert">Non ci sono rotabili disponibili per comporre un convoglio.</div>
        <?php else: ?>
            <div class="grid"><?php foreach ($rotabiliDisponibili as $r): ?>
                    <label class="card checkbox-card"><input type="checkbox" name="rotabili[]" value="<?= h($r['Matricola']) ?>"
                            <?= in_array($r['Matricola'], $rotabiliSelezionati, true) ? 'checked' : '' ?>>
                        <?= h($r['Matricola']) ?> · <?= h($r['Tipologia']) ?> · <?= h($r['Denominazione']) ?>
                        (<?= (int) $r['PostiTotali'] ?> posti)
                    </label>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p class="muted">La composizione viene ordinata con la motrice in testa. Le automotrici possono viaggiare
            isolate o con carrozze; i rotabili già assegnati ad altri convogli non sono selezionabili.</p>
        <p><button type="submit" <?= count($rotabiliDisponibili) === 0 ? 'disabled' : '' ?>>Salva
                composizione</button><?php if ($editConvoglio): ?> <a class="button secondary"
                    href="?action=esercizio#crea-convoglio">Annulla</a><?php endif; ?></p>
    </form>
</div>
<h2 id="convogli">Convogli</h2>
<div class="panel">
    <?php if (isset($_SESSION['messaggio_elenco_convogli'])): ?>
        <div class="notice <?= h($_SESSION['messaggio_elenco_convogli']['tipo']) ?>"
            role="<?= $_SESSION['messaggio_elenco_convogli']['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= h($_SESSION['messaggio_elenco_convogli']['testo']) ?></div>
        <?php unset($_SESSION['messaggio_elenco_convogli']); ?>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>Convoglio</th>
                <th>Stato e posizione</th>
                <th>Composizione</th>
                <th>Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($convogli as $c): ?>
                <tr>
                    <td><?= h($c['Denominazione']) ?></td>
                    <td><?= h($c['Stato']) ?><br><?= h($c['NomeStazione'] ?? 'Posizione non indicata') ?></td>
                    <td><?= h($c['Composizione'] ?? 'Vuoto') ?></td>
                    <td class="actions"><a class="button secondary"
                            href="?action=esercizio&modificaConvoglio=<?= (int) $c['CodConvoglio'] ?>#crea-convoglio">Modifica</a>
                        <form method="post" action="?action=elimina-convoglio"
                            onsubmit="return confirm('Eliminare il convoglio?')"><?= campo_csrf() ?><input type="hidden"
                                name="id" value="<?= (int) $c['CodConvoglio'] ?>"><button class="danger">Elimina</button>
                        </form>
                    </td>
                </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2 id="pianifica-corsa"><?= $editCorsa ? 'Modifica corsa' : 'Pianifica una corsa' ?></h2>
<div class="panel">
    <?php if (isset($_SESSION['messaggio_corsa'])): ?>
        <div class="notice <?= h($_SESSION['messaggio_corsa']['tipo']) ?>" role="status">
            <?= h($_SESSION['messaggio_corsa']['testo']) ?></div>
        <?php unset($_SESSION['messaggio_corsa']); ?>
    <?php endif; ?>
    <form method="post" action="?action=salva-corsa">
        <?= campo_csrf() ?>
        <?php if ($editCorsa): ?><input type="hidden" name="id"
                value="<?= (int) $editCorsa['IdCorsa'] ?>"><?php endif; ?>
        <div class="form-grid">
            <div><label>Data</label><input type="date" name="data" required
                    value="<?= h($editCorsa['DataCorsa'] ?? '') ?>"></div>
            <div><label>Ora di partenza</label><input type="time" name="ora" required
                    value="<?= h($editCorsa['OraPartenza'] ?? '') ?>"></div>
            <div><label>Convoglio</label><select name="convoglio" required><?php foreach ($convogli as $c): ?>
                        <option value="<?= (int) $c['CodConvoglio'] ?>" <?= (int) ($editCorsa['CodConvoglio'] ?? 0) === (int) $c['CodConvoglio'] ? 'selected' : '' ?>><?= h($c['Denominazione']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label>Da</label><select name="partenza" required><?php foreach ($stazioni as $s): ?>
                        <option value="<?= (int) $s['IdStazione'] ?>" <?= (int) ($editCorsa['IdPartenza'] ?? 0) === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div><label>A</label><select name="arrivo" required><?php foreach ($stazioni as $s): ?>
                        <option value="<?= (int) $s['IdStazione'] ?>" <?= (int) ($editCorsa['IdArrivo'] ?? 0) === (int) $s['IdStazione'] ? 'selected' : '' ?>><?= h($s['NomeStazione']) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <p class="muted">Il sistema calcola gli orari a 50 km/h e, se una sub-tratta è occupata, fa attendere il
            convoglio nella stazione fino al passaggio dell’altro treno. L’attesa aggiorna gli orari delle fermate
            successive; i conflitti di convoglio restano vietati.</p>
        <p><button
                type="submit"><?= $editCorsa ? 'Salva variazioni' : 'Pianifica corsa' ?></button><?php if ($editCorsa): ?>
                <a class="button secondary" href="?action=esercizio#pianifica-corsa">Annulla</a><?php endif; ?></p>
    </form>
</div>
<h2 id="corse-pianificate">Corse pianificate</h2>
<div class="panel">
    <?php if (isset($_SESSION['messaggio_elenco_corse'])): ?>
        <div class="notice <?= h($_SESSION['messaggio_elenco_corse']['tipo']) ?>"
            role="<?= $_SESSION['messaggio_elenco_corse']['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= h($_SESSION['messaggio_elenco_corse']['testo']) ?></div>
        <?php unset($_SESSION['messaggio_elenco_corse']); ?>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>Servizio</th>
                <th>Convoglio</th>
                <th>Orario</th>
                <th>Durata</th>
                <th>Vendite</th>
                <th>Azioni</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($corse as $c): ?>
                <tr>
                    <td>#<?= (int) $c['IdCorsa'] ?> · <?= h(formatta_data($c['DataCorsa'])) ?><br><?= h($c['Itinerario']) ?></td>
                    <td><?= h($c['NomeConvoglio']) ?></td>
                    <td><?= h($c['OraPartenza']) ?>–<?= h($c['OraArrivo']) ?></td>
                    <td><?= h((new DateTime($c['OraPartenza']))->diff(new DateTime($c['OraArrivo']))->format('%H:%I')) ?></td>
                    <td><?= (int) $c['Biglietti'] ?> biglietti</td>
                    <td class="actions"><a class="button secondary"
                            href="?action=esercizio&modificaCorsa=<?= (int) $c['IdCorsa'] ?>#pianifica-corsa">Modifica</a>
                        <?php if ((int) $c['Biglietti'] === 0): ?>
                            <form method="post" action="?action=elimina-corsa" onsubmit="return confirm('Eliminare la corsa?')">
                                <?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $c['IdCorsa'] ?>"><button
                                    class="danger">Elimina</button></form><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<h2 id="richieste-corse">Richieste di corse straordinarie</h2>
<div class="panel">
    <?php if (isset($_SESSION['messaggio_richieste'])): ?>
        <div class="notice <?= h($_SESSION['messaggio_richieste']['tipo']) ?>"
            role="<?= $_SESSION['messaggio_richieste']['tipo'] === 'error' ? 'alert' : 'status' ?>">
            <?= h($_SESSION['messaggio_richieste']['testo']) ?></div>
        <?php unset($_SESSION['messaggio_richieste']); ?>
    <?php endif; ?>
    <table>
        <thead>
            <tr>
                <th>Servizio</th>
                <th>Richiedente</th>
                <th>Stato</th>
                <th>Pianificazione</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($richieste as $r): ?>
                <tr>
                    <td><?= h(formatta_data($r['DataCorsa'])) ?> ·
                        <?= h($r['OraPartenza']) ?><br><?= h($r['NomePartenza']) ?> → <?= h($r['NomeArrivo']) ?></td>
                    <td><?= h($r['Nome']) ?>     <?= h($r['Cognome']) ?></td>
                    <td><?= h($r['Stato']) ?></td>
                    <td><?php if ($r['Stato'] === 'In attesa'): ?>
                            <form method="post" action="?action=approva-richiesta">
                                <?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $r['IdRichiesta'] ?>">
                                <label>Convoglio</label><select name="convoglio" required><?php foreach ($convogli as $c): ?>
                                        <option value="<?= (int) $c['CodConvoglio'] ?>"><?= h($c['Denominazione']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Pianifica</button>
                            </form>
                            <form method="post" action="?action=rifiuta-richiesta">
                                <?= campo_csrf() ?><input type="hidden" name="id" value="<?= (int) $r['IdRichiesta'] ?>">
                                <button class="danger" type="submit">Rifiuta</button>
                            </form><?php else: ?>—<?php endif; ?>
                    </td>
                </tr><?php endforeach; ?>
        </tbody>
    </table>
</div>