<?php
session_start();

// إذا كان المستخدم مسجلاً بالفعل، توجيهه إلى لوحة التحكم
if (isset($_SESSION['admin_logged_in'])) {
    header("Location: admin.php");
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

$error = '';

// معالجة تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        header("Location: admin.php");
        exit();
    } else {
        $error = "Nom d'utilisateur ou mot de passe incorrect!";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Connexion Admin</title>
  <style>
    body {
      margin: 0;
      padding: 0;
      height: 100vh;
      font-family: sans-serif;
      background-size: cover;
      background-repeat: no-repeat;
      background-position: center;
      overflow: hidden;
    }

    @media screen and (max-width: 600px) {
      body {
        background-size: cover;
        background-attachment: fixed;
      }
    }

    #particles-js {
      height: 100%;
    }

    .login-container {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 450px;
  min-height: 280px;
  background: #fafafa;
  background: linear-gradient(186deg, rgba(250, 250, 250, 1) 0%, rgba(171, 213, 255, 0.774) 35%, rgba(125, 231, 255, 0.701) 66%, rgba(20, 20, 20, 0.518) 100%);
  border-radius: 10px;
  padding: 50px;
  box-sizing: border-box;
}



    .logo {
      margin: 0 auto;
      display: block;
      margin-bottom: 20px;
      justify-content: center;
    }
    .user {
  margin: 0 auto;
  display: block;
  margin-bottom: 20px;
}



    h3 {
      margin: 0;
      padding: 0 0 20px;
      color: #59238F;
      text-align: center;
      font-size: 20px;
    }

    .login-container input {
      width: 100%;
      margin-bottom: 20px;
      
    }

    .login-container input[type="text"],
    .login-container input[type="password"] {
      border: none;
      border-bottom: 2px solid #262626;
      outline: none;
      height: 40px;
      color: #050505;
      background: transparent;
      font-size: 18px;
      padding-left: 20px;
      box-sizing: border-box;
    }

    

    .login-container input[type="text"]:focus,
    .login-container input[type="password"]:focus {
      border-bottom: 2px solid #42F3FA;
    }

    .form-group {
      position: relative;
    }

    .form-group label {
      position: absolute;
      top: -18px;
      left: 20px;
      font-size: 16px;
      color: #262626;
    }

    .login-container button[type="submit"] {
      border: none;
      outline: none;
      height: 40px;
      font-size: 16px;
      background: #59238F;
      color: #fff;
      border-radius: 20px;
      cursor: pointer;
      width: 100%;
    }

    .btn-login {
      color: #ffffff;
      font-size: 14px;
      font-weight: bold;
      text-decoration: none;
      text-align: center;
      display: block;
    }

    .btn-login:hover {
      color: #00ffff;
    }

    .error-message {
      color: #f44336;
      margin-bottom: 20px;
    }

    .blur-bg {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url(images/back-andix.PNG) no-repeat center center / cover;
      filter: blur(10px);
      z-index: -1;
    }
    .login-container a{
          color: #ffffff;
          font-size: 14px;
          font-weight: bold;
          text-decoration: none;
          text-align: center;
          display: block;
          }
          a:hover{
            color: #00ffff;
            }
        
  </style>
</head>
<body>
  <div class="blur-bg"></div>
  <div class="login-container">
    <div class="logo">
      <img class="user" src="images/Logo-removebg-preview.png" height="150px" width="200px" alt="CAR-LIK Logo">

    </div>
    

    <h3>Connexion Admin</h3>

    <?php if($error): ?>
      <div class="error-message"><?php echo $error; ?></div>
    <?php endif; ?>

    <form action="admin_login.php" method="POST">
      <div class="form-group">
        <label for="username">Nom d'utilisateur</label>
        <input type="text" id="username" name="username" required>
      </div>

      <div class="form-group">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required>
      </div>

      <button type="submit" class="btn-login">Se Connecter</button>
    </form><br>

  </div>
</body>
</html>