<section class="hero">
    <p class="tag">Ferrovia storica · 54,68 km · 10 stazioni</p>
    <h1>Un viaggio d’altri tempi.</h1>
    <p>Scopri la linea turistica SFT, consulta le corse e prenota il tuo posto a sedere a bordo dei convogli storici.</p>
    <a class="button" href="?action=orari">Cerca una corsa</a>
</section>
<section class="grid" style="margin-top:1.2rem">
    <article class="card"><h2>La linea</h2><p>Dieci stazioni tra Torre Spaventa e Villa San Felice, lungo un itinerario di 54,68 km.</p><a href="?action=stazioni">Scopri le stazioni →</a></article>
    <article class="card"><h2>Treni storici</h2><p>Locomotive a vapore, carrozze d’epoca e automotrici compongono il parco rotabili SFT.</p><a href="?action=materiale">Esplora il parco →</a></article>
    <article class="card"><h2>Orari e biglietti</h2><p>Cerca una data e una tratta, scegli il tuo posto e acquista online.</p><a href="?action=orari">Consulta le corse →</a></article>
</section>
<?php if (getenv('PAYMENT_MODE') === 'demo'): ?>
    <p class="notice">Ambiente dimostrativo: gli acquisti registrano una transazione di prova e non addebitano pagamenti reali.</p>
<?php endif; ?>
