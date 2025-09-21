<?php
// cars_management.php

// بدء الجلسة والتحقق من تسجيل الدخول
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

// معالجة إضافة سيارة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_car'])) {
    $model = $_POST['model'];
    $year = $_POST['year'];
    $type = $_POST['type'];
    $transmission = $_POST['transmission'];
    $fuel_type = $_POST['fuel_type'];
    $seats = $_POST['seats'];
    $price_per_day = $_POST['price_per_day'];
    $company_id = $_POST['company_id'];
    
    // معالجة رفع الصورة
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'voiture/';
        $image_name = basename($_FILES['image']['name']);
        $image = $upload_dir . $image_name;
        move_uploaded_file($_FILES['image']['tmp_name'], $image);
    }
    
    $stmt = $pdo->prepare("INSERT INTO cars (company_id, model, year, type, transmission, fuel_type, seats, price_per_day, image) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$company_id, $model, $year, $type, $transmission, $fuel_type, $seats, $price_per_day, $image]);
    
    header("Location: cars_management.php?success=1");
    exit();
}

// معالجة حذف سيارة
if (isset($_GET['delete_car'])) {
    $car_id = $_GET['delete_car'];
    $stmt = $pdo->prepare("DELETE FROM cars WHERE id = ?");
    $stmt->execute([$car_id]);
    
    header("Location: cars_management.php?success=2");
    exit();
}

// جلب جميع السيارات
$cars = $pdo->query("SELECT c.*, co.name as company_name FROM cars c JOIN companies co ON c.company_id = co.id")->fetchAll(PDO::FETCH_ASSOC);

// جلب جميع الشركات
$companies = $pdo->query("SELECT * FROM companies")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Voitures</title>
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <style>
        .form-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn-submit {
            background-color: #2697ff;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        .car-image {
            width: 100px;
            height: auto;
            border-radius: 5px;
        }
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .btn-edit {
            background-color: #FFC107;
            color: black;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
        }
        .btn-delete {
            background-color: #F44336;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
        }
        .success-message {
            background-color: #4CAF50;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="sidebar">
      <!-- نفس القائمة الجانبية كما في admin.php -->
      <?php include('admin_sidebar.php'); ?>
    </div>

    <section class="home-section">
        <nav>
            <!-- نفس شريط التنقل العلوي كما في admin.php -->
            <?php include('admin_navbar.php'); ?>
        </nav>

        <div class="home-content">
            <h2 class="heading">Gestion des Voitures</h2>

            <?php if(isset($_GET['success'])): ?>
                <div class="success-message">
                    <?php 
                    if($_GET['success'] == 1) {
                        echo "Voiture ajoutée avec succès!";
                    } elseif($_GET['success'] == 2) {
                        echo "Voiture supprimée avec succès!";
                    }
                    ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <h3>Ajouter une Nouvelle Voiture</h3>
                <form action="cars_management.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="company_id">Société</label>
                        <select name="company_id" id="company_id" required>
                            <?php foreach($companies as $company): ?>
                                <option value="<?php echo $company['id']; ?>"><?php echo htmlspecialchars($company['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="model">Modèle</label>
                        <input type="text" name="model" id="model" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="year">Année</label>
                        <input type="number" name="year" id="year" min="2000" max="2025" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="type">Type</label>
                        <input type="text" name="type" id="type" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="transmission">Transmission</label>
                        <select name="transmission" id="transmission" required>
                            <option value="Automatique">Automatique</option>
                            <option value="Manuelle">Manuelle</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="fuel_type">Type de Carburant</label>
                        <select name="fuel_type" id="fuel_type" required>
                            <option value="Diesel">Diesel</option>
                            <option value="Essence">Essence</option>
                            <option value="Hybride">Hybride</option>
                            <option value="Électrique">Électrique</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="seats">Nombre de Places</label>
                        <input type="number" name="seats" id="seats" min="2" max="9" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price_per_day">Prix par Jour (DH)</label>
                        <input type="number" name="price_per_day" id="price_per_day" min="100" step="50" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="image">Image</label>
                        <input type="file" name="image" id="image" accept="image/*" required>
                    </div>
                    
                    <button type="submit" name="add_car" class="btn-submit">Ajouter la Voiture</button>
                </form>
            </div>

            <h3>Liste des Voitures</h3>
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Modèle</th>
                        <th>Société</th>
                        <th>Année</th>
                        <th>Type</th>
                        <th>Prix/Jour</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($cars as $car): ?>
                    <tr>
                        <td><img src="<?php echo htmlspecialchars($car['image']); ?>" alt="<?php echo htmlspecialchars($car['model']); ?>" class="car-image"></td>
                        <td><?php echo htmlspecialchars($car['model']); ?></td>
                        <td><?php echo htmlspecialchars($car['company_name']); ?></td>
                        <td><?php echo htmlspecialchars($car['year']); ?></td>
                        <td><?php echo htmlspecialchars($car['type']); ?></td>
                        <td><?php echo number_format($car['price_per_day'], 2); ?> DH</td>
                        <td class="action-buttons">
                            <a href="edit_car.php?id=<?php echo $car['id']; ?>" class="btn-edit">
                                <i class='bx bx-edit'></i> Modifier
                            </a>
                            <a href="cars_management.php?delete_car=<?php echo $car['id']; ?>" class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette voiture?')">
                                <i class='bx bx-trash'></i> Supprimer
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <script>
        // نفس السكربت لإدارة القائمة الجانبية
        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".sidebarBtn");
        sidebarBtn.onclick = function () {
            sidebar.classList.toggle("active");
            if (sidebar.classList.contains("active")) {
                sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
            } else sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
        };
    </script>
</body>
</html>