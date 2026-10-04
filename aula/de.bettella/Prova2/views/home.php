<section class="panel">
    <img class="home-logo" src="assets/paysteam-logo.jpg" alt="Logo Pay Steam">
    <h1>Pagamenti semplici, viaggi più leggeri</h1>
    <p>Il modo semplice e rapido per pagare i biglietti della Società Ferroviaria Turistica.</p>
    <p>Quando acquisti su un sito che usa Pay Steam vieni portato qui, controlli il riepilogo con l’importo e confermi tu stesso il pagamento.</p>
    <div class="actions">
        <?php if (!utente_corrente()): ?>
            <a class="button" href="?action=registrati">Registrati</a>
            <a class="button secondary" href="?action=login">Accedi</a>
        <?php else: ?>
            <a class="button" href="?action=conto">Vai al mio conto</a>
        <?php endif; ?>
        <a class="button secondary" href="?action=condizioni">Leggi le condizioni</a>
    </div>
</section>
<section class="panel">
    <h2>Per gli esercenti</h2>
    <p>Registra un account <strong>Esercente</strong>: troverai il tuo identificativo nella pagina del conto. La tua applicazione invia una richiesta di pagamento e riceve l’esito.</p>
    <p><strong>Richiesta di pagamento</strong>: <code>POST ?action=api</code> (form o JSON) con <code>urlInviante, urlRisposta, idEsercente, idTransazione, descrizione, prezzo</code>. La risposta contiene il <code>token</code> e l’indirizzo <code>checkout</code> a cui portare il cliente.</p>
    <p><strong>Esito</strong>: al termine il browser del cliente torna a <code>urlRisposta</code> con i parametri <code>urlInviante, idTransazione, esito</code> (<code>OK</code> o <code>KO</code>).</p>
    <p><strong>Rimborso</strong>: <code>POST ?action=api-rimborso</code> con <code>idEsercente, idTransazione</code>.</p>
</section>
