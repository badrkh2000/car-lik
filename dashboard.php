<?php
session_start();
require 'config/db.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Récupérer les informations de l'utilisateur
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Récupérer les réservations de l'utilisateur
$stmt = $pdo->prepare("
    SELECT r.*, v.modele, v.image_principale, e.nom as entreprise_nom 
    FROM reservations r
    JOIN voitures v ON r.voiture_id = v.id
    JOIN entreprises e ON v.entreprise_id = e.id
    WHERE r.client_id = ?
    ORDER BY r.date_depart DESC
");
$stmt->execute([$user_id]);
$reservations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord - CAR-LIK</title>
    <link href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }
        body {
            background: #f5f5f5;
        }
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .header h1 {
            color: #333;
        }
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }
        .logout-btn {
            background: #ff4757;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .logout-btn:hover {
            background: #ff6b81;
        }
        .welcome-message {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        }
        .welcome-message h2 {
            color: #333;
            margin-bottom: 10px;
        }
        .reservations-title {
            margin-bottom: 20px;
            color: #333;
        }
        .reservations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        .reservation-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s;
        }
        .reservation-card:hover {
            transform: translateY(-5px);
        }
        .reservation-image {
            height: 200px;
            overflow: hidden;
        }
        .reservation-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .reservation-details {
            padding: 20px;
        }
        .reservation-details h3 {
            margin-bottom: 10px;
            color: #333;
        }
        .reservation-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
        }
        .reservation-info div {
            flex: 1;
        }
        .reservation-info p {
            margin-bottom: 5px;
            color: #666;
            font-size: 14px;
        }
        .reservation-info strong {
            color: #333;
        }
        .reservation-status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-en_attente {
            background: #ffeaa7;
            color: #e17055;
        }
        .status-confirmee {
            background: #55efc4;
            color: #00b894;
        }
        .status-annulee {
            background: #ff7675;
            color: #d63031;
        }
        .status-terminee {
            background: #a29bfe;
            color: #6c5ce7;
        }
        .no-reservations {
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
        }
        .no-reservations p {
            color: #666;
            margin-bottom: 20px;
        }
        .book-btn {
            background: #2697ff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            display: inline-block;
        }
        .book-btn:hover {
            background: #1a7cdd;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Tableau de bord</h1>
            <div class="user-info">
                <span><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></span>
                <img src="img/p11rdw3l.png" alt="Profile">
                <a href="logout.php" class="logout-btn">Déconnexion</a>
            </div>
        </div>
        
        <div class="welcome-message">
            <h2>Bienvenue, <?php echo htmlspecialchars($user['prenom']); ?>!</h2>
            <p>Gérez vos réservations de voitures et consultez vos informations personnelles.</p>
        </div>
        
        <h2 class="reservations-title">Vos réservations</h2>
        
        <?php if (count($reservations) > 0): ?>
            <div class="reservations-grid">
                <?php foreach ($reservations as $reservation): ?>
                    <div class="reservation-card">
                        <div class="reservation-image">
                            <img src="<?php echo htmlspecialchars($reservation['image_principale']); ?>" alt="<?php echo htmlspecialchars($reservation['modele']); ?>">
                        </div>
                        <div class="reservation-details">
                            <h3><?php echo htmlspecialchars($reservation['modele']); ?></h3>
                            <div class="reservation-info">
                                <div>
                                    <p>Entreprise</p>
                                    <strong><?php echo htmlspecialchars($reservation['entreprise_nom']); ?></strong>
                                </div>
                                <div>
                                    <p>Statut</p>
                                    <span class="reservation-status status-<?php echo htmlspecialchars($reservation['statut']); ?>">
                                        <?php 
                                        $statut = str_replace('_', ' ', $reservation['statut']);
                                        echo ucfirst($statut); 
                                        ?>
                                    </span>
                                   
                            </div>
                            <div class="reservation-info">
                                <div>
                                    <p>Date de départ</p>
                                    <strong><?php echo date('d/m/Y H:i', strtotime($reservation['date_depart'])); ?></strong>
                                </div>
                                <div>
                                    <p>Date de retour</p>
                                    <strong><?php echo date('d/m/Y H:i', strtotime($reservation['date_retour'])); ?></strong>
                                </div>
                            </div>
                            <div class="reservation-info"><p>Ville</p>
                                    <strong><?php echo htmlspecialchars($reservation['ville']); ?></strong>
                                </div>
                            <div class="reservation-info">
                                <div>
                                    </div>
                                    <p>Prix total</p>
                                    <strong><?php echo number_format($reservation['montant_total'], 2); ?> DH</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-reservations">
                <p>Vous n'avez aucune réservation pour le moment.</p>
                <a href="index.html" class="book-btn">Réserver une voiture</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>