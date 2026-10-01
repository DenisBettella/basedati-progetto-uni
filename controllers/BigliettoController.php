<?php
class BigliettoController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function effettuaAcquisto() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Simulazione acquisizione payload dalla richiesta POST
            $idUtente = $_POST['idUtente'] ?? 1; // In produzione si ricava dalla sessione (JWT/Auth)
            $idCorsa = filter_input(INPUT_POST, 'idCorsa', FILTER_VALIDATE_INT);
            $importo = filter_input(INPUT_POST, 'importo', FILTER_VALIDATE_FLOAT);
            $subTratte = json_decode($_POST['subTratte'], true); // Array di ID delle sub-tratte percorse
            $matricolaRotabile = $_POST['matricola'];
            $numeroPosto = filter_input(INPUT_POST, 'posto', FILTER_VALIDATE_INT);

            $bigliettoModel = new Biglietto($this->db);
            $idBiglietto = $bigliettoModel->acquistaBiglietto(
                $idUtente, $idCorsa, $importo, $subTratte, $matricolaRotabile, $numeroPosto
            );

            if ($idBiglietto) {
                // Ritorna JSON per il frontend (es. React/Vue o fetch JS)
                http_response_code(201);
                echo json_encode([
                    "status" => "success", 
                    "message" => "Acquisto completato", 
                    "idBiglietto" => $idBiglietto
                ]);
            } else {
                http_response_code(409); // Conflict: Risorsa (posto) già occupata
                echo json_encode([
                    "status" => "error", 
                    "message" => "Il posto selezionato non è più disponibile per l'intera tratta."
                ]);
            }
        } else {
            // Se richiesta GET, carica la vista del checkout
            require_once '../views/booking/checkout.php';
        }
    }
}
?>