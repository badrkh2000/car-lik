<?php
// admin_configuration.php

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

// معالجة إضافة مشرف جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_admin'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO admins (username, password, full_name, email) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $password, $full_name, $email]);
        
        header("Location: admin_configuration.php?success=1");
        exit();
    } catch (PDOException $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}

// معالجة حذف مشرف
if (isset($_GET['delete_admin'])) {
    $admin_id = $_GET['delete_admin'];
    
    // منع حذف المشرف الحالي
    if ($admin_id == $_SESSION['admin_id']) {
        $error = "Vous ne pouvez pas supprimer votre propre compte!";
    } else {
        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
        $stmt->execute([$admin_id]);
        
        header("Location: admin_configuration.php?success=2");
        exit();
    }
}

// جلب جميع المشرفين
$admins = $pdo->query("SELECT * FROM admins")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Configuration des Admins</title>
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
        input {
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
        .admin-list {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .admin-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        .admin-info {
            flex: 1;
        }
        .admin-name {
            font-weight: bold;
        }
        .admin-username {
            color: #666;
        }
        .admin-actions {
            display: flex;
            gap: 10px;
        }
        .btn-delete {
            background-color: #F44336;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
        }
        .error-message {
            background-color: #F44336;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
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
            <h2 class="heading">Configuration des Admins</h2>

            <?php if(isset($error)): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if(isset($_GET['success'])): ?>
                <div class="success-message">
                    <?php 
                    if($_GET['success'] == 1) {
                        echo "Nouvel admin ajouté avec succès!";
                    } elseif($_GET['success'] == 2) {
                        echo "Admin supprimé avec succès!";
                    }
                    ?>
                </div>
            <?php endif; ?>

            <div class="form-container">
                <h3>Ajouter un Nouvel Admin</h3>
                <form action="admin_configuration.php" method="POST">
                    <div class="form-group">
                        <label for="username">Nom d'utilisateur</label>
                        <input type="text" name="username" id="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Mot de passe</label>
                        <input type="password" name="password" id="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="full_name">Nom Complet</label>
                        <input type="text" name="full_name" id="full_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" name="email" id="email" required>
                    </div>
                    
                    <button type="submit" name="add_admin" class="btn-submit">Ajouter Admin</button>
                </form>
            </div>

            <div class="admin-list">
                <h3>Liste des Admins</h3>
                
                <?php foreach($admins as $admin): ?>
                <div class="admin-item">
                    <div class="admin-info">
                        <div class="admin-name"><?php echo htmlspecialchars($admin['full_name']); ?></div>
                        <div class="admin-username"><?php echo htmlspecialchars($admin['username']); ?></div>
                        <div><?php echo htmlspecialchars($admin['email']); ?></div>
                    </div>
                    <div class="admin-actions">
                        <?php if($admin['id'] != $_SESSION['admin_id']): ?>
                            <a href="admin_configuration.php?delete_admin=<?php echo $admin['id']; ?>" class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet admin?')">
                                <i class='bx bx-trash'></i> Supprimer
                            </a>
                        <?php else: ?>
                            <span>(Vous)</span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <script>
        // إدارة القائمة الجانبية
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