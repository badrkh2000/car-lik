<?php
require_once __DIR__ . '/db_config.php';

session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin_login.php");
    exit();
}

try {
    $config = include(__DIR__ . '/db_config.php');
    $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";
    $pdo = new PDO($dsn, $config['username'], $config['password'], $config['options']);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Échec de la connexion à la base de données : " . $e->getMessage());
}

try {
    // 1. الإحصائيات الأساسية
    $stats = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM cars) as total_cars,
            (SELECT COUNT(*) FROM cars WHERE status = 'available') as available_cars,
            (SELECT COUNT(*) FROM bookings) as total_bookings,
            (SELECT COUNT(*) FROM bookings WHERE status = 'pending') as pending_bookings,
            (SELECT COUNT(*) FROM bookings WHERE status = 'confirmed') as confirmed_bookings,
            (SELECT SUM(DATEDIFF(b.end_date, b.start_date) * c.price_per_day) 
             FROM bookings b 
             JOIN cars c ON b.car_id = c.id 
             WHERE b.status = 'confirmed') as total_revenue
    ")->fetch();

    // 2. السيارات الأكثر طلباً
    $popular_cars = $pdo->query("
        SELECT c.model, COUNT(b.id) as bookings_count, c.image, c.price_per_day
        FROM bookings b
        JOIN cars c ON b.car_id = c.id
        WHERE b.status = 'confirmed'
        GROUP BY c.model
        ORDER BY bookings_count DESC
        LIMIT 30
    ")->fetchAll();

    // 3. الإيرادات الشهرية
    $revenue_by_month = $pdo->query("
        SELECT 
            DATE_FORMAT(b.start_date, '%Y-%m') as month,
            SUM(DATEDIFF(b.end_date, b.start_date) * c.price_per_day) as revenue
        FROM bookings b
        JOIN cars c ON b.car_id = c.id
        WHERE b.status = 'confirmed'
        GROUP BY DATE_FORMAT(b.start_date, '%Y-%m')
        ORDER BY month
    ")->fetchAll();

    // 4. حالة الحجوزات
    $booking_status_stats = $pdo->query("
        SELECT 
            status, 
            COUNT(*) as count,
            ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM bookings), 1) as percentage
        FROM bookings
        GROUP BY status
    ")->fetchAll();

    // 5. الحجوزات حسب المدينة
    $bookings_by_city = $pdo->query("
        SELECT city, COUNT(*) as count
        FROM bookings
        WHERE city IS NOT NULL AND status = 'confirmed'
        GROUP BY city
        ORDER BY count DESC
        LIMIT 30
    ")->fetchAll();

    // 6. الحجوزات اليومية (إضافة جديدة)
    $daily_bookings = $pdo->query("
        SELECT 
            DATE(start_date) as day,
            COUNT(*) as count,
            SUM(DATEDIFF(end_date, start_date) * c.price_per_day) as revenue
        FROM bookings b
        JOIN cars c ON b.car_id = c.id
        WHERE b.status = 'confirmed'
        AND start_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(start_date)
        ORDER BY day
    ")->fetchAll();

} catch (Exception $e) {
    die("Erreur dans les requêtes d'analyse : " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Analyses et statistiques</title>
    <link href="https://unpkg.com/boxicons@2.0.1/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <link rel="shortcut icon" href="images/logo.jpg" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>

    :root {
        --primary-color: #4361ee;
        --secondary-color: #3f37c9;
        --accent-color: #4895ef;
        --light-color: #f8f9fa;
        --dark-color: #212529;
        --success-color: #4cc9f0;
        --warning-color: #f8961e;
        --danger-color: #f72585;
        --sidebar-width: 240px;
        --header-height: 70px;
        --transition-speed: 0.3s;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    
    /* تصميم بطاقات التحليلات */
    .analytics-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 25px;
        margin-top: 20px;
    }

    .analytics-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .analytics-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }

    .analytics-card h3 {
        font-size: 1.2rem;
        color: var(--dark-color);
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        font-weight: 600;
    }

    .analytics-card.full-width {
        grid-column: 1 / -1;
    }

    /* تصميم قائمة السيارات الشعبية */
    .popular-cars-list {
        max-height: 400px;
        overflow-y: auto;
        padding-right: 10px;
    }

    .popular-car {
        display: flex;
        align-items: center;
        padding: 12px 0;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        transition: background 0.3s ease;
    }

    .popular-car:last-child {
        border-bottom: none;
    }

    .popular-car:hover {
        background: rgba(0, 0, 0, 0.02);
    }

    .popular-car img {
        width: 80px;
        height: 50px;
        object-fit: cover;
        border-radius: 6px;
        margin-right: 15px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .car-info {
        flex: 1;
    }

    .car-info div:first-child {
        font-weight: 500;
        color: var(--dark-color);
    }

    .car-stats {
        font-size: 0.85rem;
        color: var(--accent-color);
        font-weight: 600;
    }

    /* تصميم الرسوم البيانية */
    .chart-container {
        position: relative;
        height: 250px;
        width: 100%;
        margin-top: 15px;
    }

    /* تصميم متجاوب */
    @media (max-width: 992px) {
        .analytics-container {
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        }
    }

    @media (max-width: 768px) {
        .sidebar {
            width: 80px;
        }
        
        .sidebar .logo_name,
        .sidebar .nav-links li a .links_name {
            opacity: 0;
            pointer-events: none;
        }
        
        .sidebar.active {
            width: var(--sidebar-width);
        }
        
        .sidebar.active .logo_name,
        .sidebar.active .nav-links li a .links_name {
            opacity: 1;
            pointer-events: auto;
        }
        
        .home-section {
            left: 80px;
            width: calc(100% - 80px);
        }
        
        .sidebar.active ~ .home-section {
            left: var(--sidebar-width);
            width: calc(100% - var(--sidebar-width));
        }
        
        .home-section nav .search-box {
            display: none;
        }
    }

    @media (max-width: 576px) {
        .analytics-container {
            grid-template-columns: 1fr;
        }
        
        .home-section nav .profile-details .admin_name {
            display: none;
        }
    }

    /* تأثيرات إضافية */
    .popular-car {
        animation: fadeIn 0.5s ease forwards;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    /* شريط التمرير المخصص */
    .popular-cars-list::-webkit-scrollbar {
        width: 5px;
    }

    .popular-cars-list::-webkit-scrollbar-track {
        background: rgba(0, 0, 0, 0.05);
        border-radius: 10px;
    }

    .popular-cars-list::-webkit-scrollbar-thumb {
        background: rgba(0, 0, 0, 0.1);
        border-radius: 10px;
    }

    .popular-cars-list::-webkit-scrollbar-thumb:hover {
        background: rgba(0, 0, 0, 0.2);
    }
   
        .chart-container-large {
            height: 350px;
            margin-top: 20px;
        }
        
        .chart-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 10px;
            text-align: center;
        }
        
        .chart-note {
            font-size: 0.8rem;
            color: #666;
            text-align: center;
            margin-top: 10px;
        }
    </style>
</head>
<body>
     <div class="sidebar">
        <div class="logo-details">
            <i class="bx bxl-c-plus-plus"></i>
            <span class="logo_name">CAR-LIK</span>
        </div>
        <ul class="nav-links">
            <li>
                <a href="admin.php" >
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
                <a href="analytics.php" class="active">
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
                    <img src="images/logo.jpg" alt="Logo" height="70" width="70">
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


               <div class="analytics-card full-width">
                    <h3>Activité quotidienne des réservations (30 derniers jours)</h3>
                    <div class="chart-container-large">
                        <canvas id="dailyBookingsChart"></canvas>
                    </div>
                    <div class="chart-note">
                        Ce graphique montre le nombre de réservations confirmées et les revenus générés par jour.
                    </div>
                </div>

                <div class="analytics-card">
                    <h3>Voitures les plus demandées</h3>
                    <div class="popular-cars-list">
                        <?php foreach($popular_cars as $car): ?>
                        <div class="popular-car">
                            <img src="<?php echo htmlspecialchars($car['image']); ?>" alt="<?php echo htmlspecialchars($car['model']); ?>">
                            <div class="car-info">
                                <div><?php echo htmlspecialchars($car['model']); ?></div>
                                <div class="car-stats"><?php echo $car['bookings_count']; ?> réservations</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="analytics-card">
                    <h3>Statut des réservations</h3>
                    <div class="chart-container">
                        <canvas id="bookingStatusChart"></canvas>
                    </div>
                </div>

                <div class="analytics-card">
                    <h3>Réservations par ville</h3>
                    <div class="chart-container">
                        <canvas id="bookingsByCityChart"></canvas>
                    </div>
                </div>

                <div class="analytics-card full-width">
                    <h3>Revenus mensuels</h3>
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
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

        // Graphique الحجوزات اليومية (إضافة جديدة)
        const dailyBookingsData = <?php echo json_encode(array_column($daily_bookings, 'count')); ?>;
        const dailyRevenueData = <?php echo json_encode(array_column($daily_bookings, 'revenue')); ?>;
        const dailyLabels = <?php echo json_encode(array_map(function($item) { 
            return date('d M', strtotime($item['day'])); 
        }, $daily_bookings)); ?>;
        
        if (dailyBookingsData.length > 0) {
            const dailyCtx = document.getElementById('dailyBookingsChart').getContext('2d');
            new Chart(dailyCtx, {
                type: 'bar',
                data: {
                    labels: dailyLabels,
                    datasets: [
                        {
                            label: 'Nombre de réservations',
                            data: dailyBookingsData,
                            backgroundColor: 'rgba(54, 162, 235, 0.7)',
                            yAxisID: 'y'
                        },
                        {
                            label: 'Revenus (DH)',
                            data: dailyRevenueData,
                            backgroundColor: 'rgba(0, 0, 0, 0.7)',
                            type: 'line',
                            borderColor: 'gold',
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Nombre de réservations'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Revenus (DH)'
                            },
                            grid: {
                                drawOnChartArea: false
                            }
                        }
                    }
                }
            });
        } else {
            document.getElementById('dailyBookingsChart').parentElement.innerHTML = 
                "<p>Aucune donnée disponible pour les réservations quotidiennes.</p>";
        }

        // بقية الرسوم البيانية كما هي...
        const bookingStatusData = <?php echo json_encode(array_column($booking_status_stats, 'count')); ?>;
        const bookingStatusLabels = <?php echo json_encode(array_column($booking_status_stats, 'status')); ?>;
        if (bookingStatusData.length > 0) {
            const bookingStatusCtx = document.getElementById('bookingStatusChart').getContext('2d');
            new Chart(bookingStatusCtx, {
                type: 'doughnut',
                data: {
                    labels: bookingStatusLabels,
                    datasets: [{
                        data: bookingStatusData,
                        backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0'],
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }

        const bookingsByCityData = <?php echo json_encode(array_column($bookings_by_city, 'count')); ?>;
        const bookingsByCityLabels = <?php echo json_encode(array_column($bookings_by_city, 'city')); ?>;
        if (bookingsByCityData.length > 0) {
            const bookingsByCityCtx = document.getElementById('bookingsByCityChart').getContext('2d');
            new Chart(bookingsByCityCtx, {
                type: 'bar',
                data: {
                    labels: bookingsByCityLabels,
                    datasets: [{
                        label: 'Nombre de réservations',
                        data: bookingsByCityData,
                        backgroundColor: '#36A2EB',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }

        const revenueData = <?php echo json_encode(array_column($revenue_by_month, 'revenue')); ?>;
        const revenueLabels = <?php echo json_encode(array_column($revenue_by_month, 'month')); ?>;
        if (revenueData.length > 0) {
            const revenueCtx = document.getElementById('revenueChart').getContext('2d');
            new Chart(revenueCtx, {
                type: 'line',
                data: {
                    labels: revenueLabels,
                    datasets: [{
                        label: 'Revenus (DH)',
                        data: revenueData,
                        backgroundColor: 'rgba(54, 162, 235, 0.2)',
                        borderColor: 'rgb(0, 0, 0)',
                        borderWidth: 2,
                        pointBackgroundColor: 'rgba(54, 162, 235, 1)',
                        pointRadius: 5,
                        pointHoverRadius: 7
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { beginAtZero: true }
                    }
                }
            });
        }
    </script>
</body>
</html>