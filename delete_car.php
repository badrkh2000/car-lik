<?php
header('Content-Type: application/json');

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'message' => 'Accès non autorisé']));
}

// Debug: Enregistrer les données reçues
file_put_contents('debug.log', date('Y-m-d H:i:s')." - ".file_get_contents('php://input')."\n", FILE_APPEND);

require 'db_config.php';

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('Données JSON invalides');
    }

    $bookingId = $input['id'] ?? null;
    
    if (!$bookingId) {
        throw new Exception('ID de réservation manquant');
    }

    $pdo = new PDO(
        "mysql:host={$DB_CONFIG['host']};dbname={$DB_CONFIG['dbname']};charset={$DB_CONFIG['charset']}", 
        $DB_CONFIG['username'], 
        $DB_CONFIG['password']
    );
    
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    $stmt->execute([$bookingId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Réservation supprimée']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Aucune réservation trouvée']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>