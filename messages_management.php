<?php
// messages_management.php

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

// معالجة الموافقة على الرسالة
if (isset($_GET['approve'])) {
    $message_id = $_GET['approve'];
    $stmt = $pdo->prepare("UPDATE messages SET status = 'approved' WHERE id = ?");
    $stmt->execute([$message_id]);
    header("Location: messages_management.php");
    exit();
}

// معالجة رفض الرسالة
if (isset($_GET['reject'])) {
    $message_id = $_GET['reject'];
    $stmt = $pdo->prepare("UPDATE messages SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$message_id]);
    header("Location: messages_management.php");
    exit();
}

// معالجة حذف الرسالة
if (isset($_GET['delete'])) {
    $message_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
    $stmt->execute([$message_id]);
    header("Location: messages_management.php");
    exit();
}

// جلب جميع الرسائل
$messages = $pdo->query("SELECT * FROM messages ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Messages</title>
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
    <style>
        .message-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .message-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .message-name {
            font-weight: bold;
            font-size: 18px;
        }
        .message-phone {
            color: #666;
        }
        .message-date {
            color: #999;
            font-size: 14px;
        }
        .message-content {
            margin: 15px 0;
            line-height: 1.6;
        }
        .message-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .status-pending {
            background-color: #FFC107;
            color: black;
        }
        .status-approved {
            background-color: #4CAF50;
            color: white;
        }
        .status-rejected {
            background-color: #F44336;
            color: white;
        }
        .message-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        .btn-approve {
            background-color: #4CAF50;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-reject {
            background-color: #F44336;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-delete {
            background-color: #607D8B;
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            text-decoration: none;
            border: none;
            cursor: pointer;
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
            <h2 class="heading">Gestion des Messages</h2>

            <?php foreach($messages as $message): ?>
            <div class="message-card">
                <div class="message-header">
                    <div>
                        <span class="message-name"><?php echo htmlspecialchars($message['name']); ?></span>
                        <span class="message-phone"><?php echo htmlspecialchars($message['phone']); ?></span>
                    </div>
                    <div>
                        <span class="message-date"><?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?></span>
                        <span class="message-status status-<?php echo $message['status']; ?>">
                            <?php echo htmlspecialchars($message['status']); ?>
                        </span>
                    </div>
                </div>
                <div class="message-content">
                    <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                </div>
                <div class="message-actions">
                    <?php if($message['status'] == 'pending'): ?>
                        <a href="messages_management.php?approve=<?php echo $message['id']; ?>" class="btn-approve">
                            <i class='bx bx-check'></i> Approuver
                        </a>
                        <a href="messages_management.php?reject=<?php echo $message['id']; ?>" class="btn-reject">
                            <i class='bx bx-x'></i> Rejeter
                        </a>
                    <?php endif; ?>
                    <a href="messages_management.php?delete=<?php echo $message['id']; ?>" class="btn-delete" onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce message?')">
                        <i class='bx bx-trash'></i> Supprimer
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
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