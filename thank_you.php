<?php
// thank_you.php

// Database connection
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

// Fetch booking details
$booking_id = $_GET['booking_id'];
$stmt = $pdo->prepare("SELECT b.*, c.model, c.image, c.price_per_day, 
                       DATEDIFF(b.end_date, b.start_date) AS rental_days,
                       (DATEDIFF(b.end_date, b.start_date) * c.price_per_day) AS total_price
                       FROM bookings b JOIN cars c ON b.car_id = c.id WHERE b.id = ?");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die("Booking not found");
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de Réservation</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f5f5f5;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .thank-you-container {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 40px;
            max-width: 600px;
            width: 100%;
            text-align: center;
        }
        .thank-you-container h1 {
            color: #2697ff;
            margin-bottom: 20px;
        }
        .thank-you-container p {
            margin-bottom: 15px;
            font-size: 16px;
        }
        .booking-details {
            margin-top: 30px;
            text-align: left;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }
        .booking-details h2 {
            color: #333;
            margin-bottom: 15px;
        }
        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }
        .detail-label {
            font-weight: bold;
            width: 150px;
        }
        .detail-value {
            flex: 1;
        }
        .car-image {
            width: 100%;
            max-width: 300px;
            border-radius: 10px;
            margin: 20px auto;
            display: block;
        }
        .price-highlight {
            font-size: 24px;
            color: #2e7d32;
            font-weight: bold;
            margin: 15px 0;
        }
        .btn-home, .btn-download {
            display: inline-block;
            margin-top: 30px;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s;
            margin-right: 10px;
        }
        .btn-home {
            background-color: #2697ff;
        }
        .btn-home:hover {
            background-color: #1a7acc;
        }
        .btn-download {
            background-color: #4CAF50;
        }
        .btn-download:hover {
            background-color: #388e3c;
        }
    </style>
</head>
<body>
    <div class="thank-you-container">
        <i class='bx bxs-check-circle' style="font-size: 60px; color: #4CAF50;"></i>
        <h1>Merci pour votre réservation!</h1>
        <p>Votre réservation a été confirmée avec succès. Voici les détails de votre commande:</p>
        
        <img src="<?php echo htmlspecialchars($booking['image']); ?>" alt="<?php echo htmlspecialchars($booking['model']); ?>" class="car-image">
        
        <div class="price-highlight">
            Total: <?php echo number_format($booking['total_price'], 2); ?> DH
        </div>
        
        <div class="booking-details">
            <h2>Détails de la Réservation</h2>
            
            <div class="detail-row">
                <div class="detail-label">Référence:</div>
                <div class="detail-value"><?php echo htmlspecialchars($booking['id']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Modèle:</div>
                <div class="detail-value"><?php echo htmlspecialchars($booking['model']); ?></div>
            </div>
            
            
            <div class="detail-row">
                <div class="detail-label">Nom Complet:</div>
                <div class="detail-value"><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Téléphone:</div>
                <div class="detail-value"><?php echo htmlspecialchars($booking['phone']); ?></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">Ville:</div>
                <div class="detail-value"><?php echo htmlspecialchars($booking['city']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Date de Départ:</div>
                <div class="detail-value"><?php echo date('d/m/Y H:i', strtotime($booking['start_date'])); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Date de Retour:</div>
                <div class="detail-value"><?php echo date('d/m/Y H:i', strtotime($booking['end_date'])); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Durée:</div>
                <div class="detail-value"><?php echo $booking['rental_days']; ?> jours</div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Prix/jour:</div>
                <div class="detail-value"><?php echo number_format($booking['price_per_day'], 2); ?> DH</div>
            </div>
            
            <div class="detail-row">
                <div class="detail-label">Lieu de Retour:</div>
                <div class="detail-value"><?php echo $booking['different_return_location'] ? 'Différent' : 'Même lieu'; ?></div>
            </div>
        </div>
        
        <p>Un email de confirmation vous a été envoyé avec les détails de votre réservation.</p>
        <a href="index.html" class="btn-home">Retour à l'Accueil</a>
        <a href="#" class="btn-download" onclick="downloadPDF()">Télécharger la Fiche</a>
    </div>

    <script>
        function downloadPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            // Set font and title
            doc.setFontSize(20);
            doc.text("Confirmation de Réservation", 20, 20);
            
            // Load car image
            const img = new Image();
            img.crossOrigin = "Anonymous"; // Handle CORS if image is from a different domain
            img.src = "<?php echo htmlspecialchars($booking['image']); ?>";
            
            img.onload = function() {
                // Add image to PDF (width: 100px, height: 60px, positioned at x: 20, y: 30)
                doc.addImage(img, 'JPEG', 20, 30, 100, 60);
                
                // Booking details
                doc.setFontSize(12);
                let y = 100; // Start below the image
                const details = [
                    `Référence: <?php echo htmlspecialchars($booking['id']); ?>`,
                    `Modèle: <?php echo htmlspecialchars($booking['model']); ?>`,
                    `Nom Complet: <?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?>`,
                    `Téléphone: <?php echo htmlspecialchars($booking['phone']); ?>`,
                    `Ville: <?php echo htmlspecialchars($booking['city']); ?>`,
                    `Date de Départ: <?php echo date('d/m/Y H:i', strtotime($booking['start_date'])); ?>`,
                    `Date de Retour: <?php echo date('d/m/Y H:i', strtotime($booking['end_date'])); ?>`,
                    `Durée: <?php echo $booking['rental_days']; ?> jours`,
                    `Prix/jour: <?php echo number_format($booking['price_per_day'], 2); ?> DH`,
                    `Total: <?php echo number_format($booking['total_price'], 2); ?> DH`,
                    `Lieu de Retour: <?php echo $booking['different_return_location'] ? 'Différent' : 'Même lieu'; ?>`
                ];

                details.forEach(detail => {
                    doc.text(detail, 20, y);
                    y += 10;
                });

                // Save the PDF
                doc.save(`Reservation_${<?php echo htmlspecialchars($booking['id']); ?>}.pdf`);
            };

            img.onerror = function() {
                // Fallback if image fails to load
                doc.setFontSize(12);
                doc.text("Image de la voiture non disponible", 20, 30);
                
                let y = 50;
                const details = [
                    `Référence: <?php echo htmlspecialchars($booking['id']); ?>`,
                    `Modèle: <?php echo htmlspecialchars($booking['model']); ?>`,
                    `Nom Complet: <?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?>`,
                    `Téléphone: <?php echo htmlspecialchars($booking['phone']); ?>`,
                    `Ville: <?php echo htmlspecialchars($booking['city']); ?>`,
                    `Date de Départ: <?php echo date('d/m/Y H:i', strtotime($booking['start_date'])); ?>`,
                    `Date de Retour: <?php echo date('d/m/Y H:i', strtotime($booking['end_date'])); ?>`,
                    `Durée: <?php echo $booking['rental_days']; ?> jours`,
                    `Prix/jour: <?php echo number_format($booking['price_per_day'], 2); ?> DH`,
                    `Total: <?php echo number_format($booking['total_price'], 2); ?> DH`,
                    `Lieu de Retour: <?php echo $booking['different_return_location'] ? 'Différent' : 'Même lieu'; ?>`
                ];

                details.forEach(detail => {
                    doc.text(detail, 20, y);
                    y += 10;
                });

                doc.save(`Reservation_${<?php echo htmlspecialchars($booking['id']); ?>}.pdf`);
            };
        }
    </script>
</body>
</html>