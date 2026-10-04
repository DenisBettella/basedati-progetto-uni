<h1>Scegli il posto</h1>
<p><strong><?= h($corsa['NomeConvoglio']) ?></strong> · <?= h(formatta_data($corsa['DataCorsa'])) ?></p>
<div class="panel">
    <form method="get" id="form-prenotazione">
        <input type="hidden" name="action" value="prenota">
        <input type="hidden" name="idCorsa" value="<?= (int) $corsa['IdCorsa'] ?>">
        <div class="form-grid">
            <div><label for="partenza">Stazione di partenza</label><select id="partenza" name="partenza" required>
                <option value="">Seleziona</option><?php foreach ($fermate as $f): ?>
                    <option value="<?= (int) $f['IdStazione'] ?>" <?= (string) $partenza === (string) $f['IdStazione'] ? 'selected' : '' ?>><?= h($f['NomeStazione']) ?></option>
                <?php endforeach; ?>
            </select></div>
            <div><label for="arrivo">Stazione di arrivo</label><select id="arrivo" name="arrivo" required>
                <option value="">Seleziona</option><?php foreach ($fermate as $f): ?>
                    <option value="<?= (int) $f['IdStazione'] ?>" <?= (string) $arrivo === (string) $f['IdStazione'] ? 'selected' : '' ?>><?= h($f['NomeStazione']) ?></option>
                <?php endforeach; ?>
            </select></div>
        </div>
        <p><button type="submit" class="secondary">Verifica posti</button></p>
    </form>
    <?php if ($erroreDisponibilita): ?><p class="notice error"><?= h($erroreDisponibilita) ?></p><?php endif; ?>
    <?php if ($partenza && $arrivo && !$erroreDisponibilita): ?>
        <?php $km = abs((float) $kmPartenza - (float) $kmArrivo); ?>
        <p>Tariffa calcolata: <strong><?= number_format($km * 5, 2, ',', '.') ?> €</strong> · <?= number_format($km, 2, ',', '.') ?> km (5,00 €/km).</p>
        <?php if (utente_corrente() && utente_corrente()['Ruolo'] === 'Cliente'): ?>
            <?php if ($posti): ?>
                <form method="post" action="?action=acquista">
                    <?= campo_csrf() ?>
                    <input type="hidden" name="idCorsa" value="<?= (int) $corsa['IdCorsa'] ?>">
                    <input type="hidden" name="partenza" value="<?= (int) $partenza ?>">
                    <input type="hidden" name="arrivo" value="<?= (int) $arrivo ?>">
                    <div class="form-grid">
                        <div><label for="posto">Posto disponibile</label><select id="posto" name="posto" required>
                            <?php foreach ($posti as $posto): ?><option value="<?= h($posto['MatricolaRotabile'] . '|' . $posto['NumeroPosto']) ?>"><?= h($posto['MatricolaRotabile']) ?> · Posto <?= (int) $posto['NumeroPosto'] ?></option><?php endforeach; ?>
                        </select></div>
                    </div>
                    <?php if (pagamento_abilitato()): ?>
                        <?php if (pagamento_paysteam()): ?>
                            <p class="notice">Dopo la conferma verrai portato su Pay Steam per autorizzare il pagamento. Il posto resta riservato per 30 minuti.</p>
                            <p><button type="submit">Prenota e paga con Pay Steam</button></p>
                        <?php else: ?>
                            <p class="notice">Pagamento dimostrativo: non viene effettuato alcun addebito reale.</p>
                            <p><button type="submit">Conferma prenotazione</button></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="notice error">Il gateway Pay Steam non è configurato: gli acquisti sono temporaneamente disabilitati.</p>
                    <?php endif; ?>
                </form>
            <?php else: ?><p class="notice">Non ci sono posti disponibili per l’intero percorso selezionato.</p><?php endif; ?>
        <?php elseif ($partenza && $arrivo): ?>
            <p><a class="button" href="?action=login">Accedi per prenotare</a></p>
        <?php endif; ?>
    <?php endif; ?>
</div>
<p class="muted">La prenotazione assegna lo stesso sedile per tutte le sub-tratte del percorso.</p>
<script>
    document.getElementById('form-prenotazione').addEventListener('change', function (evento) {
        if (
            (evento.target.name === 'partenza' || evento.target.name === 'arrivo')
            && this.elements.partenza.value
            && this.elements.arrivo.value
        ) {
            this.requestSubmit();
        }
    });
</script>
