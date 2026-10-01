<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Orari - Società Ferroviaria Turistica</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 2rem; color: #333; }
        .table-container { margin-top: 2rem; overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; max-width: 1000px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background-color: #004b87; color: white; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .btn-prenota { background-color: #28a745; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; }
    </style>
</head>
<body>
    <h1>Ricerca Orari Treni Storici SFT</h1>
    
    <form method="GET" action="index.php">
        <input type="hidden" name="action" value="orari">
        <!-- In un'app reale qui ci sarebbero due <select> popolate dalla tabella STAZIONE -->
        <label>ID Stazione Partenza: 
            <input type="number" name="partenza" required value="<?= htmlspecialchars($_GET['partenza'] ?? '') ?>">
        </label>
        <label>ID Stazione Arrivo: 
            <input type="number" name="arrivo" required value="<?= htmlspecialchars($_GET['arrivo'] ?? '') ?>">
        </label>
        <label>Data di Viaggio: 
            <input type="date" name="data" required value="<?= htmlspecialchars($_GET['data'] ?? date('Y-m-d')) ?>">
        </label>
        <button type="submit">Cerca Soluzioni</button>
    </form>

    <div class="table-container">
        <?php if (!empty($risultati)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Convoglio</th>
                        <th>Ora Partenza</th>
                        <th>Ora Arrivo</th>
                        <th>Stato</th>
                        <th>Azione</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($risultati as $corsa): ?>
                        <tr>
                            <td><?= htmlspecialchars($corsa['NomeConvoglio']) ?></td>
                            <td><?= htmlspecialchars(substr($corsa['OraPartenzaPrevista'], 0, 5)) ?></td>
                            <td><?= htmlspecialchars(substr($corsa['OraArrivoPrevista'], 0, 5)) ?></td>
                            <td><?= htmlspecialchars($corsa['StatoCorsa']) ?></td>
                            <td>
                                <a href="index.php?action=acquista&idCorsa=<?= $corsa['IdCorsa'] ?>" class="btn-prenota">Seleziona Posto</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php elseif(isset($_GET['partenza'])): ?>
            <p>Nessuna corsa disponibile per i parametri selezionati.</p>
        <?php endif; ?>
    </div>
</body>
</html>