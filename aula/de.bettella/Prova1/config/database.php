<?php
class Database
{
    private string $host;
    private string $nomeDatabase;
    private string $nomeUtente;
    private string $password;

    public function __construct()
    {
        $this->host = getenv('DB_HOST') ?: '127.0.0.1';
        $this->nomeDatabase = getenv('DB_NAME') ?: 'de_bettella';
        $this->nomeUtente = getenv('DB_USER') ?: 'de.bettella';
        $this->password = getenv('DB_PASSWORD') ?: '1De5IlMFmUc=';
    }

    public function ottieniConnessione(): PDO
    {
        return new PDO(
            "mysql:host={$this->host};dbname={$this->nomeDatabase};charset=utf8mb4",
            $this->nomeUtente,
            $this->password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    }
}