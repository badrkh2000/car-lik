<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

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

// جلب بيانات الحجز
$booking_id = $_GET['id'];
$stmt = $pdo->prepare("
    SELECT b.*, c.model, c.price_per_day, 
           DATEDIFF(b.end_date, b.start_date) AS rental_days,
           (DATEDIFF(b.end_date, b.start_date) * c.price_per_day) AS total_price
    FROM bookings b
    JOIN cars c ON b.car_id = c.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found");
}

// معالجة تحديث الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $price_per_day = $_POST['price_per_day'];
    $status = $_POST['status'];
    
    try {
        $pdo->beginTransaction();
        
        // حساب المبلغ الجديد
        $rental_days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
        $total_price = $rental_days * $price_per_day;
        
        // تحديث الحجز
        $stmt = $pdo->prepare("
            UPDATE bookings 
            SET start_date = ?, end_date = ?, status = ?, total_price = ?
            WHERE id = ?
        ");
        $stmt->execute([$start_date, $end_date, $status, $total_price, $booking_id]);
        
        // تحديث سعر السيارة إذا تغير
        if ($booking['price_per_day'] != $price_per_day) {
            $stmt = $pdo->prepare("UPDATE cars SET price_per_day = ? WHERE id = ?");
            $stmt->execute([$price_per_day, $booking['car_id']]);
        }
        
        $pdo->commit();
        
        header("Location: admin.php?success=1");
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Erreur: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Réservation</title>
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
</head>
<style>
    /* Root Variables for Maintainability */
:root {
    --primary-color: #2697ff;
    --secondary-color: #2e7d32;
    --background-color: #f5f7fa;
    --card-background: #ffffff;
    --text-color: #333333;
    --border-color: #ddd;
    --error-color: #e53935;
    --shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    --transition: all 0.3s ease;
    --border-radius: 8px;
    --font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
}

/* Reset and Base Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: var(--font-family);
    background-color: var(--background-color);
    color: var(--text-color);
    line-height: 1.6;
    min-height: 100vh;
}

/* Home Section Layout */
.home-section {
    margin-left: 250px; /* Adjust based on sidebar width */
    padding: 20px;
    transition: margin-left 0.3s ease;
}

@media (max-width: 768px) {
    .home-section {
        margin-left: 0;
    }
}

/* Home Content */
.home-content {
    max-width: 1200px;
    margin: 0 auto;
}

.heading {
    font-size: 1.8rem;
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 20px;
    text-align: center;
}

/* Edit Container */
.edit-container {
    max-width: 800px;
    margin: 30px auto;
    padding: 30px;
    background: var(--card-background);
    border-radius: var(--border-radius);
    box-shadow: var(--shadow);
    transition: var(--transition);
}

.edit-container:hover {
    transform: translateY(-2px);
}

/* Form Group */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    font-size: 0.95rem;
    font-weight: 500;
    color: var(--text-color);
    margin-bottom: 8px;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid var(--border-color);
    border-radius: var(--border-radius);
    font-size: 1rem;
    background-color: #fafafa;
    transition: var(--transition);
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 3px rgba(38, 151, 255, 0.1);
}

.form-group input[readonly] {
    background-color: #f0f0f0;
    cursor: not-allowed;
}

/* Price Display */
.price-display {
    font-size: 1.1rem;
    font-weight: 500;
    color: var(--secondary-color);
    margin: 20px 0;
    padding: 10px;
    background-color: #e8f5e9;
    border-radius: var(--border-radius);
    text-align: center;
}

/* Button Styles */
.btn-submit {
    background-color: var(--primary-color);
    color: #ffffff;
    border: none;
    padding: 12px 24px;
    font-size: 1rem;
    font-weight: 500;
    border-radius: var(--border-radius);
    cursor: pointer;
    transition: var(--transition);
    display: inline-block;
}

.btn-submit:hover {
    background-color: #1e7de5;
    transform: translateY(-1px);
}

.btn-submit:active {
    transform: translateY(0);
}

/* Error Message */
.error-message {
    background-color: #ffebee;
    color: var(--error-color);
    padding: 12px;
    border-radius: var(--border-radius);
    margin-bottom: 20px;
    font-size: 0.95rem;
    text-align: center;
}

/* Responsive Design */
@media (max-width: 600px) {
    .edit-container {
        padding: 20px;
        margin: 20px;
    }

    .heading {
        font-size: 1.5rem;
    }

    .form-group input,
    .form-group select {
        padding: 10px;
    }

    .btn-submit {
        width: 100%;
        padding: 12px;
    }
}

/* Animation for Form Load */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.edit-container {
    animation: fadeIn 0.5s ease-out forwards;
}

/* Accessibility Enhancements */
:focus {
    outline: 3px solid var(--primary-color);
    outline-offset: 2px;
}

.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    border: 0;
}

/* Boxicons Integration */
.bx {
    font-size: 1.2rem;
    vertical-align: middle;
    margin-right: 5px;
}
    </style>
    <script>
        function calculatePrice() {
            const startDate = new Date(document.getElementById('start_date').value);
            const endDate = new Date(document.getElementById('end_date').value);
            const pricePerDay = parseFloat(document.getElementById('price_per_day').value);
            
            if (startDate && endDate && pricePerDay) {
                const diffTime = endDate - startDate;
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                const totalPrice = diffDays * pricePerDay;
                
                document.getElementById('rental_days').textContent = diffDays;
                document.getElementById('total_price').textContent = totalPrice.toFixed(2);
                document.getElementById('total_price_input').value = totalPrice;
            }
        }
    </script>
</head>
<body>
    <?php include('admin_sidebar.php'); ?>
    
    <section class="home-section">
        <?php include('admin_navbar.php'); ?>
        
        <div class="home-content">
            <h2 class="heading">Modifier Réservation #<?php echo $booking_id; ?></h2>
            
            <?php if(isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="edit-container">
                <form action="edit_booking.php?id=<?php echo $booking_id; ?>" method="POST">
                    <div class="form-group">
                        <label for="model">Modèle</label>
                        <input type="text" id="model" value="<?php echo htmlspecialchars($booking['model']); ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="start_date">Date de début</label>
                        <input type="datetime-local" id="start_date" name="start_date" 
                               value="<?php echo date('Y-m-d\TH:i', strtotime($booking['start_date'])); ?>"
                               onchange="calculatePrice()" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">Date de fin</label>
                        <input type="datetime-local" id="end_date" name="end_date" 
                               value="<?php echo date('Y-m-d\TH:i', strtotime($booking['end_date'])); ?>"
                               onchange="calculatePrice()" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price_per_day">Prix par jour (DH)</label>
                        <input type="number" id="price_per_day" name="price_per_day" 
                               value="<?php echo $booking['price_per_day']; ?>"
                               onchange="calculatePrice()" step="50" min="100" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Statut</label>
                        <select id="status" name="status" required>
                            <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>En attente</option>
                            <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmé</option>
                            <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Annulé</option>
                            <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Terminé</option>
                        </select>
                    </div>
                    
                    <div class="price-display">
                        Durée: <span id="rental_days"><?php echo $booking['rental_days']; ?></span> jours |
                        Total: <span id="total_price"><?php echo number_format($booking['total_price'], 2); ?></span> DH
                        <input type="hidden" id="total_price_input" name="total_price" value="<?php echo $booking['total_price']; ?>">
                    </div>
                    
                    <button type="submit" class="btn-submit">Enregistrer les modifications</button>
                </form>
            </div>
        </div>
    </section>
</body>
</html>