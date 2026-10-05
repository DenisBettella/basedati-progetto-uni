<?php
declare(strict_types=1);

class Transazione
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // ---------- Conto, movimenti, carte ----------

    public function conto(int $idUtente): array
    {
        $q = $this->db->prepare('SELECT IdConto, Saldo FROM prg2_PS_CONTO WHERE IdUtente = ?');
        $q->execute([$idUtente]);
        $conto = $q->fetch();
        if (!$conto) {
            throw new RuntimeException('Conto non trovato.');
        }
        return $conto;
    }

    public function movimenti(int $idConto): array
    {
        $q = $this->db->prepare(
            'SELECT Tipo, Metodo, Importo, SaldoDopo, Descrizione, DataMovimento
             FROM prg2_PS_MOVIMENTO WHERE IdConto = ? ORDER BY IdMovimento DESC LIMIT 200'
        );
        $q->execute([$idConto]);
        return $q->fetchAll();
    }

    public function carte(int $idUtente): array
    {
        $q = $this->db->prepare('SELECT IdCarta, Intestatario, Circuito, Ultime4, Scadenza FROM prg2_PS_CARTA WHERE IdUtente = ? ORDER BY IdCarta');
        $q->execute([$idUtente]);
        return $q->fetchAll();
    }

    // Si memorizzano solo circuito, ultime 4 cifre e scadenza: numero completo e CVV non vengono salvati.
    public function aggiungiCarta(int $idUtente, string $intestatario, string $numero, string $scadenza): void
    {
        $numero = preg_replace('/[\s-]/', '', $numero);
        if (!preg_match('/^\d{13,19}$/', $numero)) {
            throw new RuntimeException('Numero di carta non valido.');
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $scadenza, $m)) {
            throw new RuntimeException('Scadenza non valida (formato MM/AA).');
        }
        if ($intestatario === '' || strlen($intestatario) > 100) {
            throw new RuntimeException('Intestatario obbligatorio (massimo 100 caratteri).');
        }
        $circuito = $numero[0] === '4' ? 'Visa' : ($numero[0] === '5' ? 'Mastercard' : 'Carta');
        $this->db->prepare('INSERT INTO prg2_PS_CARTA (IdUtente, Intestatario, Circuito, Ultime4, Scadenza) VALUES (?, ?, ?, ?, ?)')
            ->execute([$idUtente, $intestatario, $circuito, substr($numero, -4), $scadenza]);
    }

    public function eliminaCarta(int $idUtente, int $idCarta): void
    {
        $this->db->prepare('DELETE FROM prg2_PS_CARTA WHERE IdCarta = ? AND IdUtente = ?')->execute([$idCarta, $idUtente]);
    }

    // ---------- Transazioni ----------

    public function perToken(string $token): array
    {
        $q = $this->db->prepare(
            "SELECT t.*, CONCAT(e.Nome, ' ', e.Cognome) AS NomeEsercente
             FROM prg2_PS_TRANSAZIONE t JOIN prg2_PS_UTENTE e ON e.IdUtente = t.IdEsercente WHERE t.Token = ?"
        );
        $q->execute([$token]);
        $t = $q->fetch();
        if (!$t) {
            throw new RuntimeException('Transazione non trovata.');
        }
        $t['NomeEsercente'] = trim($t['NomeEsercente']);
        return $t;
    }

    // Registra la richiesta dell'applicazione chiamante. Ripetere la stessa richiesta restituisce la stessa transazione.
    public function crea(array $d): array
    {
        $esercente = $this->db->prepare("SELECT IdUtente FROM prg2_PS_UTENTE WHERE IdUtente = ? AND Ruolo = 'Esercente'");
        $esercente->execute([$d['idEsercente']]);
        if (!$esercente->fetch()) {
            throw new RuntimeException('Esercente sconosciuto.');
        }
        $esistente = $this->db->prepare('SELECT * FROM prg2_PS_TRANSAZIONE WHERE IdEsercente = ? AND IdTransazioneEsercente = ?');
        $esistente->execute([$d['idEsercente'], $d['idTransazione']]);
        if ($riga = $esistente->fetch()) {
            return $riga;
        }
        $token = bin2hex(random_bytes(16));
        $this->db->prepare(
            'INSERT INTO prg2_PS_TRANSAZIONE (Token, IdEsercente, IdTransazioneEsercente, Descrizione, Importo, UrlInviante, UrlRisposta)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$token, $d['idEsercente'], $d['idTransazione'], $d['descrizione'], $d['prezzo'], $d['urlInviante'], $d['urlRisposta']]);
        return $this->perToken($token);
    }

    // Esecuzione atomica del pagamento: addebito, accredito e movimenti avvengono insieme o non avvengono.
    public function paga(string $token, int $idPagante, string $metodo, ?int $idCarta): void
    {
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT * FROM prg2_PS_TRANSAZIONE WHERE Token = ? FOR UPDATE');
            $q->execute([$token]);
            $t = $q->fetch();
            if (!$t || $t['Stato'] !== 'InAttesa') {
                throw new RuntimeException('Questa transazione non è più in attesa di pagamento.');
            }
            if ((int) $t['IdEsercente'] === $idPagante) {
                throw new RuntimeException('Non puoi pagare te stesso.');
            }
            if ($metodo === 'Carta') {
                $c = $this->db->prepare('SELECT IdCarta FROM prg2_PS_CARTA WHERE IdCarta = ? AND IdUtente = ?');
                $c->execute([$idCarta, $idPagante]);
                if (!$c->fetch()) {
                    throw new RuntimeException('Carta non valida.');
                }
            } else {
                $idCarta = null;
            }
            $conti = $this->db->prepare('SELECT IdConto, IdUtente, Saldo FROM prg2_PS_CONTO WHERE IdUtente IN (?, ?) ORDER BY IdConto FOR UPDATE');
            $conti->execute([$idPagante, (int) $t['IdEsercente']]);
            $perUtente = [];
            foreach ($conti->fetchAll() as $riga) {
                $perUtente[(int) $riga['IdUtente']] = $riga;
            }
            $contoPagante = $perUtente[$idPagante];
            $contoEsercente = $perUtente[(int) $t['IdEsercente']];
            $importo = in_centesimi($t['Importo']);
            $saldoPagante = in_centesimi($contoPagante['Saldo']);
            if ($metodo === 'Conto') {
                if ($saldoPagante < $importo) {
                    throw new RuntimeException('Saldo insufficiente. Scegli una carta oppure rifiuta il pagamento.');
                }
                $saldoPagante -= $importo;
                $this->db->prepare('UPDATE prg2_PS_CONTO SET Saldo = ? WHERE IdConto = ?')
                    ->execute([centesimi_in_decimale($saldoPagante), $contoPagante['IdConto']]);
            }
            $saldoEsercente = in_centesimi($contoEsercente['Saldo']) + $importo;
            $this->db->prepare('UPDATE prg2_PS_CONTO SET Saldo = ? WHERE IdConto = ?')
                ->execute([centesimi_in_decimale($saldoEsercente), $contoEsercente['IdConto']]);

            $this->movimento((int) $contoPagante['IdConto'], (int) $t['IdTransazione'], 'Uscita', $metodo, $t['Importo'], centesimi_in_decimale($saldoPagante), $t['Descrizione']);
            $this->movimento((int) $contoEsercente['IdConto'], (int) $t['IdTransazione'], 'Entrata', 'Conto', $t['Importo'], centesimi_in_decimale($saldoEsercente), $t['Descrizione']);

            $this->db->prepare("UPDATE prg2_PS_TRANSAZIONE SET Stato = 'Confermata', IdPagante = ?, Metodo = ?, IdCarta = ?, DataEsito = NOW() WHERE IdTransazione = ?")
                ->execute([$idPagante, $metodo, $idCarta, $t['IdTransazione']]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function rifiuta(string $token): void
    {
        $this->db->prepare("UPDATE prg2_PS_TRANSAZIONE SET Stato = 'Rifiutata', DataEsito = NOW() WHERE Token = ? AND Stato = 'InAttesa'")
            ->execute([$token]);
    }

    // Rimborso totale richiesto dall'esercente: inverte i movimenti della transazione confermata.
    public function rimborsa(int $idEsercente, string $idTransazioneEsercente): void
    {
        $this->db->beginTransaction();
        try {
            $q = $this->db->prepare('SELECT * FROM prg2_PS_TRANSAZIONE WHERE IdEsercente = ? AND IdTransazioneEsercente = ? FOR UPDATE');
            $q->execute([$idEsercente, $idTransazioneEsercente]);
            $t = $q->fetch();
            if (!$t) {
                throw new RuntimeException('Transazione non trovata.');
            }
            if ($t['Stato'] === 'Rimborsata') {
                $this->db->commit();
                return;
            }
            if ($t['Stato'] !== 'Confermata') {
                throw new RuntimeException('Solo le transazioni pagate possono essere rimborsate.');
            }
            $conti = $this->db->prepare('SELECT IdConto, IdUtente, Saldo FROM prg2_PS_CONTO WHERE IdUtente IN (?, ?) ORDER BY IdConto FOR UPDATE');
            $conti->execute([(int) $t['IdPagante'], $idEsercente]);
            $perUtente = [];
            foreach ($conti->fetchAll() as $riga) {
                $perUtente[(int) $riga['IdUtente']] = $riga;
            }
            $importo = in_centesimi($t['Importo']);
            $contoEsercente = $perUtente[$idEsercente];
            $contoPagante = $perUtente[(int) $t['IdPagante']];
            $saldoEsercente = in_centesimi($contoEsercente['Saldo']) - $importo;
            if ($saldoEsercente < 0) {
                throw new RuntimeException('Saldo dell\'esercente insufficiente per il rimborso.');
            }
            $saldoPagante = in_centesimi($contoPagante['Saldo']);
            if ($t['Metodo'] === 'Conto') {
                $saldoPagante += $importo;
                $this->db->prepare('UPDATE prg2_PS_CONTO SET Saldo = ? WHERE IdConto = ?')
                    ->execute([centesimi_in_decimale($saldoPagante), $contoPagante['IdConto']]);
            }
            $this->db->prepare('UPDATE prg2_PS_CONTO SET Saldo = ? WHERE IdConto = ?')
                ->execute([centesimi_in_decimale($saldoEsercente), $contoEsercente['IdConto']]);
            $descrizione = 'Rimborso: ' . $t['Descrizione'];
            $this->movimento((int) $contoPagante['IdConto'], (int) $t['IdTransazione'], 'Entrata', $t['Metodo'], $t['Importo'], centesimi_in_decimale($saldoPagante), $descrizione);
            $this->movimento((int) $contoEsercente['IdConto'], (int) $t['IdTransazione'], 'Uscita', 'Conto', $t['Importo'], centesimi_in_decimale($saldoEsercente), $descrizione);
            $this->db->prepare("UPDATE prg2_PS_TRANSAZIONE SET Stato = 'Rimborsata', DataEsito = NOW() WHERE IdTransazione = ?")
                ->execute([$t['IdTransazione']]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function movimento(int $idConto, int $idTransazione, string $tipo, string $metodo, string $importo, string $saldoDopo, string $descrizione): void
    {
        $this->db->prepare(
            'INSERT INTO prg2_PS_MOVIMENTO (IdConto, IdTransazione, Tipo, Metodo, Importo, SaldoDopo, Descrizione) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$idConto, $idTransazione, $tipo, $metodo, $importo, $saldoDopo, $descrizione]);
    }
}
