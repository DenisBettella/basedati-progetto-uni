<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Test Ambiente PHP e MariaDB</title>
    <style>
        body { font-family: sans-serif; margin: 40px; background-color: #f4f4f9; color: #333; }
        .card { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>

    <div class="card">
        <h2>Informazioni PHP</h2>
        <p>Versione PHP corrente: <strong><?php echo phpversion(); ?></strong></p>
    </div>

    <div class="card">
        <h2>Test Connessione MariaDB (Docker)</h2>
        <?php
        // Sostituisci '127.0.0.1' con il nome del servizio docker del database: 'db'
        $host = 'db'; 
        $user = 'root';
        $password = 'rootpassword';
        
        // Tentativo di connessione tramite mysqli
        $conn = @new mysqli($host, $user, $password);

        if ($conn->connect_error) {
            echo '<p class="error">Connessione fallita: ' . htmlspecialchars($conn->connect_error) . '</p>';
        } else {
            echo '<p class="success">Connessione a MariaDB riuscita con successo!</p>';
            echo '<p>Informazioni sul server: ' . htmlspecialchars($conn->server_info) . '</p>';
            $conn->close();
        }
        ?>
    </div>

</body>
</html>