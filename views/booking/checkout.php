<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Acquisto Biglietto - SFT</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 2rem; color: #333; }
        .form-container { max-width: 400px; padding: 20px; border: 1px solid #ddd; border-radius: 8px; background: #f9f9f9; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="number"] { width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        button { background-color: #28a745; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; }
        button:hover { background-color: #218838; }
        .success { color: #155724; background-color: #d4edda; padding: 10px; border-radius: 4px; margin-top: 15px; }
        .error { color: #721c24; background-color: #f8d7da; padding: 10px; border-radius: 4px; margin-top: 15px; }
    </style>
</head>
<body>
    <h1>Prenota il tuo posto</h1>
    <p>Stai completando l'acquisto per la corsa ID: <strong><?= htmlspecialchars($_GET['idCorsa'] ?? 'N/D') ?></strong></p>

    <div class="form-container">
        <form id="formAcquisto">
            <input type="hidden" name="idCorsa" value="<?= htmlspecialchars($_GET['idCorsa'] ?? '') ?>">
            
            <!-- Simulazione della selezione delle sub-tratte: in produzione verrebbero calcolate in base a stazione di partenza e arrivo -->
            <input type="hidden" name="subTratte" value="[1,2,3,4]">
            
            <div class="form-group">
                <label>Importo Calcolato (€):</label>
                <input type="number" step="0.01" name="importo" value="15.00" readonly>
            </div>
            
            <div class="form-group">
                <label>Carrozza (Matricola):</label>
                <input type="text" name="matricola" value="C6" required placeholder="Es. C6">
            </div>
            
            <div class="form-group">
                <label>Numero Posto:</label>
                <input type="number" name="posto" value="12" required min="1">
            </div>

            <button type="submit">Paga e Conferma Acquisto</button>
        </form>
        <div id="risultato"></div>
    </div>
    
    <br>
    <a href="index.php?action=orari">← Torna alla ricerca orari</a>

    <script>
        document.getElementById('formAcquisto').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const risultatoDiv = document.getElementById('risultato');
            const submitBtn = e.target.querySelector('button');
            
            submitBtn.disabled = true;
            submitBtn.innerText = 'Elaborazione...';
            risultatoDiv.innerHTML = '';
            
            try {
                const response = await fetch('index.php?action=acquista', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (response.ok) {
                    risultatoDiv.innerHTML = `<div class="success">${result.message}.<br>ID Transazione: <strong>${result.idBiglietto}</strong></div>`;
                    e.target.reset(); // Svuota il form dopo il successo
                } else {
                    risultatoDiv.innerHTML = `<div class="error">${result.message}</div>`;
                }
            } catch (error) {
                risultatoDiv.innerHTML = `<div class="error">Errore di comunicazione col server. Riprovare.</div>`;
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerText = 'Paga e Conferma Acquisto';
            }
        });
    </script>
</body>
</html>