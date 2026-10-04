<?php
declare(strict_types=1);

function route_conto(string $azione, Transazione $tr): bool
{
    switch ($azione) {
        case 'conto':
            $utente = richiedi_accesso();
            $conto = $tr->conto((int) $utente['IdUtente']);
            mostra_vista('conto', [
                'titolo' => 'Il mio conto · Pay Steam',
                'conto' => $conto,
                'movimenti' => $tr->movimenti((int) $conto['IdConto']),
            ]);
            break;

        case 'carte':
            $utente = richiedi_ruolo('Cliente');
            mostra_vista('carte', ['titolo' => 'Le mie carte · Pay Steam', 'carte' => $tr->carte((int) $utente['IdUtente'])]);
            break;

        case 'aggiungi-carta':
            $utente = richiedi_ruolo('Cliente');
            richiedi_post();
            $tr->aggiungiCarta(
                (int) $utente['IdUtente'],
                trim((string) ($_POST['intestatario'] ?? '')),
                (string) ($_POST['numero'] ?? ''),
                trim((string) ($_POST['scadenza'] ?? ''))
            );
            messaggio_flash('success', 'Carta memorizzata.');
            reindirizza('?action=carte');

        case 'elimina-carta':
            $utente = richiedi_ruolo('Cliente');
            richiedi_post();
            $tr->eliminaCarta((int) $utente['IdUtente'], (int) ($_POST['idCarta'] ?? 0));
            messaggio_flash('success', 'Carta rimossa.');
            reindirizza('?action=carte');

        default:
            return false;
    }
    return true;
}
