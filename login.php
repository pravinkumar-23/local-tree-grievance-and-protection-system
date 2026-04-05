<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$dbname = 'kaarnai_db';
$user = 'root';
$pass = '';

$errors = [];
$success_msg = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $ex) {
    die("Database connection failed: " . $ex->getMessage());
}

function validate_input($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameOrEmail = validate_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$usernameOrEmail) $errors[] = 'Please enter your username or email.';
    if (!$password) $errors[] = 'Please enter your password.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :ue OR email = :ue LIMIT 1");
        $stmt->execute(['ue' => $usernameOrEmail]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['kaarnai_user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'user_type' => $user['user_type'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name']
            ];
            // Redirect according to user_type
            switch ($user['user_type']) {
                case 'citizen':
                    header("Location: citizen_dashboard.php");
                    break;
                case 'officer':
                    header("Location: officer_dashboard.php");
                    break;
                case 'admin':
                    header("Location: admin_dashboard.php");
                    break;
                default:
                    session_destroy();
                    header("Location: login.php");
                    break;
            }
            exit;
        } else {
            $errors[] = 'Invalid credentials or account does not exist.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Login - KAARNAI: Tree Grievances and Redressal Portal</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
<style>
:root {
    --primary-green: #2e7d32;
    --light-green: #4caf50;
    --dark-green: #1b5e20;
    --light-bg: #f1f8e9;
    --white: #ffffff;
    --gray: #757575;
    --error: #d32f2f;
}
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}
body {
    background-color: var(--light-bg);
    color: #333;
    line-height: 1.6;
}
.container {
    display: flex;
    min-height: 100vh;
}
.left-panel {
    flex: 1;
    background: linear-gradient(rgba(46, 125, 50, 0.8), rgba(27, 94, 32, 0.9)), url('https://images.unsplash.com/photo-1473448912268-2022ce9509d8?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80');
    background-size: cover;
    background-position: center;
    color: var(--white);
    padding: 2rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.logo {
    display: flex;
    align-items: center;
    margin-bottom: 2rem;
}
.logo i {
    font-size: 2.5rem;
    margin-right: 1rem;
}
.logo h1 {
    font-size: 1.8rem;
    font-weight: 600;
}
.tagline {
    font-size: 1.2rem;
    margin-bottom: 2rem;
    font-weight: 300;
}
.features {
    margin-top: 2rem;
}
.feature {
    display: flex;
    align-items: center;
    margin-bottom: 1.5rem;
}
.feature i {
    font-size: 1.5rem;
    margin-right: 1rem;
    color: #a5d6a7;
}
.right-panel {
    flex: 1;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 2rem;
}
.login-container {
    background-color: var(--white);
    border-radius: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    width: 100%;
    max-width: 450px;
    padding: 2rem;
}
.login-header {
    text-align: center;
    margin-bottom: 2rem;
}
.login-header h2 {
    color: var(--primary-green);
    margin-bottom: 0.5rem;
}
.form-group {
    margin-bottom: 1.5rem;
    position: relative;
}
.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    color: var(--gray);
    font-weight: 500;
}
.form-group input {
    width: 100%;
    padding: 0.8rem 1rem;
    border: 1px solid #e0e0e0;
    border-radius: 5px;
    font-size: 1rem;
    transition: border 0.3s ease;
}
.form-group input:focus {
    border-color: var(--primary-green);
    outline: none;
}
.login-btn {
    width: 100%;
    padding: 0.8rem;
    background-color: var(--primary-green);
    color: var(--white);
    border: none;
    border-radius: 5px;
    font-size: 1rem;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.3s ease;
}
.login-btn:hover {
    background-color: var(--dark-green);
}
.login-btn:disabled {
    background-color: #cccccc;
    cursor: not-allowed;
}
.error-message {
    background-color: #ffebee;
    color: #c62828;
    border: 1px solid #ffcdd2;
    padding: 10px;
    margin-bottom: 1rem;
    border-radius: 5px;
    text-align: center;
}
@media (max-width: 768px) {
    .container {
        flex-direction: column;
    }
    .left-panel, .right-panel {
        padding: 1.5rem;
    }
}
</style>
</head>
<body>
<div class="container">
    <div class="left-panel">
        <div class="logo">
            <i class="fas fa-tree"></i>
            <h1>KAARANAI</h1>
        </div>
        <p class="tagline">Protecting our green heritage, one tree at a time.</p>
        <div class="features">
            <div class="feature">
                <i class="fas fa-leaf"></i>
                <div><h3>Report Issues</h3><p>Easily report tree-related problems in your area</p></div>
            </div>
            <div class="feature">
                <i class="fas fa-chart-line"></i>
                <div><h3>Track Complaints</h3><p>Monitor the status of your reported issues</p></div>
            </div>
            <div class="feature">
                <i class="fas fa-users"></i>
                <div><h3>Community Driven</h3><p>Join citizens and authorities in preserving nature</p></div>
            </div>
        </div>
    </div>
    <div class="right-panel">
        <div class="login-container">
            <div class="login-header">
                <h2>Login to KAARANAI</h2>
                <p>Access your account to help protect our trees</p>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="error-message">
                    <?php foreach ($errors as $error): ?>
                        <p><?= $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" required value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="login-btn">Login</button>
            </form>
            <div class="register-link" style="text-align:center; margin-top: 1rem;">
                <p>Don't have an account? <a href="sign up.php" style="color: var(--primary-green); font-weight:600;">Create one here</a></p>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript">
  function googleTranslateElementInit() {
    new google.translate.TranslateElement({pageLanguage: 'en'}, 'google_translate_element');
  }
</script>

<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
</body>
</html>
