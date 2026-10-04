<?php
$headExtra = '<meta http-equiv="refresh" content="4;url=' . h($urlRitorno) . '">';
$testi = [
    'Confermata' => 'Pagamento completato',
    'Rimborsata' => 'Pagamento rimborsato',
    'Rifiutata' => 'Pagamento rifiutato',
];
?>
<section class="panel">
    <p class="tag"><?= $esito === 'OK' ? 'OK' : 'KO' ?></p>
    <h1><?= h($testi[$t['Stato']] ?? 'Esito') ?></h1>
    <p><?= h($t['Descrizione']) ?> · <strong><?= h(euro($t['Importo'])) ?></strong> a <?= h($t['NomeEsercente']) ?></p>
    <p>Tra pochi secondi tornerai al sito dell’esercente.</p>
    <a class="button" href="<?= h($urlRitorno) ?>">Torna al sito dell’esercente</a>
</section>
