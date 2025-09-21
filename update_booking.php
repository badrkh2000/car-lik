<?php
header('Content-Type: application/json');

// ... (الاتصال بقاعدة البيانات كما في السابق) ...
$host = 'localhost';
$dbname = 'car_rental';
$username = 'root';
$password = '';
$booking_id = $_POST['id'];
$status = $_POST['status'];

try {
    $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->execute([$status, $booking_id]);
    
    echo json_encode(['success' => true, 'message' => 'Booking status updated successfully']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>