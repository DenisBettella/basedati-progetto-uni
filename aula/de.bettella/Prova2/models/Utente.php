<?php
declare(strict_types=1);

class Utente
{
    public const SALDO_INIZIALE_CENTESIMI = 50000;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Crea utente e conto. I clienti partono con 500 €, gli esercenti con saldo zero.
    public function registra(string $nome, string $cognome, string $email, string $password, string $ruolo): array
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('INSERT INTO prg2_PS_UTENTE (Nome, Cognome, Email, Password, Ruolo) VALUES (?, ?, ?, ?, ?)')
                ->execute([$nome, $cognome, $email, password_hash($password, PASSWORD_DEFAULT), $ruolo]);
            $id = (int) $this->db->lastInsertId();
            $saldo = $ruolo === 'Cliente' ? self::SALDO_INIZIALE_CENTESIMI : 0;
            $this->db->prepare('INSERT INTO prg2_PS_CONTO (IdUtente, Saldo) VALUES (?, ?)')
                ->execute([$id, centesimi_in_decimale($saldo)]);
            if ($saldo > 0) {
                $this->db->prepare(
                    "INSERT INTO prg2_PS_MOVIMENTO (IdConto, Tipo, Metodo, Importo, SaldoDopo, Descrizione)
                     VALUES (?, 'Entrata', 'Conto', ?, ?, 'Credito iniziale di benvenuto')"
                )->execute([(int) $this->db->lastInsertId(), centesimi_in_decimale($saldo), centesimi_in_decimale($saldo)]);
            }
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            if ((string) $e->getCode() === '23000') {
                throw new RuntimeException('Esiste già un account con questo indirizzo email.');
            }
            throw $e;
        }
        return ['IdUtente' => $id, 'Nome' => $nome, 'Cognome' => $cognome, 'Email' => $email, 'Ruolo' => $ruolo];
    }

    public function autentica(string $email, string $password): array
    {
        $query = $this->db->prepare('SELECT IdUtente, Nome, Cognome, Email, Password, Ruolo FROM prg2_PS_UTENTE WHERE Email = ?');
        $query->execute([$email]);
        $account = $query->fetch();
        if (!$account || !password_verify($password, $account['Password'])) {
            throw new RuntimeException('Email o password non corretti.');
        }
        unset($account['Password']);
        return $account;
    }
}
