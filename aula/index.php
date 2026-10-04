<?php
// Mostra tutti gli errori sul browser per aiutarti nel debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<!DOCTYPE html>
<html lang='it'>
<head>
    <meta charset='UTF-8'>
    <title>Test Server PHP</title>
    <style>
        body { font-family: sans-serif; line-height: 1.6; max-width: 600px; margin: 40px auto; padding: 20px; background: #f4f4f9; color: #333; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        h1 { color: #2c3e50; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        .success { color: #27ae60; font-weight: bold; }
        .info { background: #e8f4fd; padding: 10px; border-left: 4px solid #3498db; margin: 10px 0; }
    </style>
</head>
<body>
    <div class='card'>
        <h1>Esito del Test PHP</h1>
        <p class='success'>✅ Se vedi questa pagina, PHP funziona correttamente sul server!</p>
        
        <div class='info'>
            <strong>Versione PHP del server:</strong> " . PHP_VERSION . "
        </div>";

        // Verifica se l'estensione PDO (usata per i database) è attiva
        echo "<p><strong>Verifica Database:</strong> ";
        if (extension_loaded('pdo_mysql')) {
            echo "<span class='success'>Disponibile (PDO MySQL è attivo)</span>";
        } else {
            echo "<span style='color: #c0392b;'>Non disponibile (Manca PDO MySQL)</span>";
        }
        echo "</p>";

echo "  <p style='margin-top:20px; font-size: 0.9em; color: #7f8c8d;'>Percorso assoluto del file: " . __FILE__ . "</p>
    </div>
</body>
</html>";
