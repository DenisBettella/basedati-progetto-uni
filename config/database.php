<?php
class Database {
    private string $host;
    private string $nomeDatabase;
    private string $nomeUtente;
    private string $password;

    public function __construct()
    {
        $this->host = getenv('DB_HOST') ?: '127.0.0.1';
        $this->nomeDatabase = getenv('DB_NAME') ?: 'sft_db';
        $this->nomeUtente = getenv('DB_USER') ?: 'root';
        $this->password = getenv('DB_PASSWORD') ?: '';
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