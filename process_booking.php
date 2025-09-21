<?php
// process_booking.php

// الاتصال بقاعدة البيانات
$host = 'localhost';
$dbname = 'car_rental';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// جمع بيانات النموذج
$car_model = $_POST['type_vehicule'];
$first_name = $_POST['nom'];
$last_name = $_POST['prenom'];
$phone = $_POST['telephone'];
$city=$_POST['city'];
$start_date = $_POST['date_depart'];
$end_date = $_POST['date_retour'];
$different_location = isset($_POST['lieu_different']) ? 1 : 0;

// الحصول على car_id من اسم الموديل
$stmt = $pdo->prepare("SELECT id FROM cars WHERE model = ? LIMIT 1");
$stmt->execute([$car_model]);
$car = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$car) {
    // تسجيل الخطأ للتصحيح
    error_log("Car model not found: " . $car_model);
    
    // يمكنك إعادة التوجيه إلى صفحة الخطأ أو عرض رسالة
    header("Location: error_page.php?message=Car model not found: " . urlencode($car_model));
    exit();
}

$car_id = $car['id'];

// إدراج الحجز في قاعدة البيانات
$stmt = $pdo->prepare("INSERT INTO bookings (car_id, first_name, last_name, phone,city, start_date, end_date, different_return_location) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$stmt->execute([$car_id, $first_name, $last_name, $phone, $city, $start_date, $end_date, $different_location]);

// إعادة توجيه إلى صفحة الشكر
header("Location: thank_you.php?booking_id=" . $pdo->lastInsertId());
exit();
?>