<?php
// admin.php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}








// Connexion à la base de données
$host = 'localhost';
$dbname = 'car_rental';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Échec de la connexion : " . $e->getMessage());
}

// Requête pour récupérer les réservations avec les informations des voitures et les prix
$stmt = $pdo->query("
    SELECT b.*, c.model, c.image, c.price_per_day, 
           DATEDIFF(b.end_date, b.start_date) AS rental_days,
           (DATEDIFF(b.end_date, b.start_date) * c.price_per_day) AS total_price
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    ORDER BY b.created_at DESC
");
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Requête pour récupérer les statistiques
$stats = [
    'total_cars' => $pdo->query("SELECT COUNT(*) FROM cars")->fetchColumn(),
    'available_cars' => $pdo->query("SELECT COUNT(*) FROM cars WHERE status = 'available'")->fetchColumn(),
    'total_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn(),
    'pending_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn(),
    'confirmed_bookings' => $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn(),
   'revenue' => $pdo->query("
    SELECT SUM(DATEDIFF(b.end_date, b.start_date) * c.price_per_day) 
    FROM bookings b 
    JOIN cars c ON b.car_id = c.id 
    WHERE b.status = 'confirmed'
    AND MONTH(b.start_date) = MONTH(CURRENT_DATE())
    AND YEAR(b.start_date) = YEAR(CURRENT_DATE())
")->fetchColumn()
];
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Tableau de bord administrateur</title>
    <link rel="stylesheet" href="admin.css" />
    <link rel="shortcut icon" href="images/Logo-removebg-preview.png" type="image/x-icon">
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
</head>
<body>
    <div class="sidebar">
        <div class="logo-details">
            <i class="bx bxl-c-plus-plus"></i>
            <span class="logo_name">CAR-LIK</span>
        </div>
        <ul class="nav-links">
            <li>
                <a href="admin.php" class="active">
                    <i class="bx bx-grid-alt"></i>
                    <span class="links_name">Tableau de bord</span>
                </a>
            </li>
            <li>
                <a href="cars_management.php">
                    <i class="bx bx-car"></i>
                    <span class="links_name">Gestion des voitures</span>
                </a>
            </li>
            <li>
                <a href="analytics.php">
                    <i class="bx bx-pie-chart-alt-2"></i>
                    <span class="links_name">Analyses</span>
                </a>
            </li>
            <li>
                <a href="messages_management.php">
                    <i class="bx bx-message"></i>
                    <span class="links_name">Messages</span>
                </a>
            </li>
            <li>
                <a href="admin_configuration.php">
                    <i class="bx bx-cog"></i>
                    <span class="links_name">Configuration</span>
                </a>
            </li>
            <li class="log_out">
                <a href="logout.php">
                    <i class="bx bx-log-out"></i>
                    <span class="links_name">Déconnexion</span>
                </a>
            </li>
        </ul>
    </div>
    <section class="home-section">
        <nav>
            <div class="sidebar-button">
                <i class="bx bx-menu sidebarBtn"></i>
                <a href="/index.html">
                    <img src="images/Logo-removebg-preview.png" alt="Logo" height="70" width="70">
                </a>
            </div>
            <div class="search-box">
                <input type="text" placeholder="Recherche...">
                <i class="bx bx-search"></i>
            </div>
            <div class="profile-details">
                <img src="img/p11rdw3l.png" alt="Profil">
                <span class="admin_name"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></span>
            </div>
        </nav>

        <div class="home-content">
            
            <div class="overview-boxes">
                <div class="box">
                    <div class="right-side">
                        <div class="box-topic">Voitures disponibles</div>
                        <div class="number"><?php echo $stats['available_cars']; ?></div>
                        <div class="indicator">
                            <i class="bx bx-up-arrow-alt"></i>
                            <span class="text">Total : <?php echo $stats['total_cars']; ?></span>
                        </div>
                    </div>
                    <i class='bx bxs-car cart'></i>
                </div>
                <div class="box">
                    <div class="right-side">
                        <div class="box-topic">Réservations totales</div>
                        <div class="number"><?php echo $stats['total_bookings']; ?></div>
                        <div class="indicator">
                            <i class="bx bx-up-arrow-alt"></i>
                            <span class="text">Confirmées : <?php echo $stats['confirmed_bookings']; ?></span>
                        </div>
                    </div>
                    <i class='bx bxs-car cart two'></i>
                </div>
                <div class="box">
                    <div class="right-side">
                        <div class="box-topic">Réservations en attente</div>
                        <div class="number"><?php echo $stats['pending_bookings']; ?></div>
                        <div class="indicator">
                            <i class="bx bx-up-arrow-alt"></i>
                            <span class="text">À traiter</span>
                        </div>
                    </div>
                    <i class='bx bx-time-five cart three'></i>
                </div>
                <div class="box">
                    <div class="right-side">
                        <div class="box-topic">Revenu mensuel</div>
                        <div class="number"><?php echo number_format($stats['revenue'] ?? 0, 2); ?> DH</div>
                        <div class="indicator">
                            <i class="bx bx-up-arrow-alt"></i>
                            <span class="text">Ce mois</span>
                        </div>
                    </div>
                    <i class='bx bx-dollar-circle cart four'></i>
                </div>
            </div>

            <h2 class="heading">Dernières réservations</h2>

            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Image | Modèle</th>
                        <th>Client</th>
                        <th>Téléphone</th>
                        <th>Dates</th>
                        <th>Prix</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <img src="<?php echo htmlspecialchars($booking['image']); ?>" alt="" class="vehicle-img">
                                <span><?php echo htmlspecialchars($booking['model']); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($booking['phone']); ?></td>
                        <td>
                            <?php echo date('d/m/Y', strtotime($booking['start_date'])); ?> - 
                            <?php echo date('d/m/Y', strtotime($booking['end_date'])); ?>
                            <br>(<?php echo $booking['rental_days']; ?> jours)
                        </td>
                        <td class="price-column"><?php echo number_format($booking['total_price'], 2); ?> DH</td>
                        <td class="status-<?php echo $booking['status']; ?>">
                            <?php echo htmlspecialchars($booking['status']); ?>
                        </td>
                        <td class="action-buttons">
                            <?php if($booking['status'] == 'pending'): ?>
                                <button class="btn btn-accept" onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'confirmed')">
                                    <i class='bx bx-check'></i> Accepter
                                </button>
                            <?php endif; ?>
                            
                            <a href="edit_booking.php?id=<?php echo $booking['id']; ?>" class="btn btn-edit">
                                <i class='bx bx-edit'></i> Modifier
                            </a>
                            
                            <button class="btn btn-delete" onclick="deleteBooking(<?php echo $booking['id']; ?>)">
                                <i class='bx bx-trash'></i> Supprimer
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <script>
        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".sidebarBtn");
        sidebarBtn.onclick = function () {
            sidebar.classList.toggle("active");
            if (sidebar.classList.contains("active")) {
                sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
            } else {
                sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
            }
        };

     function updateBookingStatus(id, status) {
    if (confirm(`Êtes-vous sûr de vouloir ${status === 'confirmed' ? 'accepter' : 'refuser'} cette réservation ?`)) {
        fetch('update_booking_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ id, status })
        })
        .then(async response => {
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                const text = await response.text();
                throw new Error(`Expected JSON but got: ${text.substring(0, 100)}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                throw new Error(data.message);
            }
        })
        .catch(error => {
            alert("Erreur: " + error.message);
            console.error('Error:', error);
        });
    }
}

   function deleteBooking(id) {
    if (confirm('Êtes-vous sûr de vouloir supprimer cette réservation ?')) {
        console.log('Envoi de la demande de suppression pour ID:', id);
        
        fetch('delete_car.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ id: id })
        })
        .then(response => {
            console.log('Réponse reçue:', response); // Debug
            if (!response.ok) {
                return response.text().then(text => { throw new Error(text) });
            }
            return response.json();
        })
        .then(data => {
            console.log('Données reçues:', data); // Debug
            if (data.success) {
                alert('Succès: ' + data.message);
                location.reload();
            } else {
                throw new Error(data.message || 'Erreur inconnue');
            }
        })
        .catch(error => {
            console.error('Erreur:', error); // Debug
            alert('Erreur lors de la suppression: ' + error.message);
        });
    }
}
    </script>
    
</body>
</html>