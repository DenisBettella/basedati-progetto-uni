<?php
class OrariController {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function mostraOrari() {
        $stazionePartenza = filter_input(INPUT_GET, 'partenza', FILTER_VALIDATE_INT);
        $stazioneArrivo = filter_input(INPUT_GET, 'arrivo', FILTER_VALIDATE_INT);
        $dataViaggio = $_GET['data'] ?? date('Y-m-d');
        
        $risultati = [];
        
        if ($stazionePartenza && $stazioneArrivo) {
            require_once '../models/Corsa.php';
            $corsaModel = new Corsa($this->db);
            $risultati = $corsaModel->getOrariRicerca($stazionePartenza, $stazioneArrivo, $dataViaggio);
        }

        // Importa la vista passandole le variabili $risultati, $stazionePartenza, ecc.
        require_once '../views/booking/orari.php';
    }
}
?>