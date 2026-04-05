<?php
// signup.php - Signup form with original styles and PHP backend processing

session_start();

$host = 'localhost';
$dbname = 'kaarnai_db';
$user = 'root';  // Update if needed
$pass = '';      // Update if needed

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
    $user_type = 'citizen'; // fixed user type as per your frontend
    $firstName = validate_input($_POST['firstName'] ?? '');
    $lastName = validate_input($_POST['lastName'] ?? '');
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $username = validate_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';
    $phone = validate_input($_POST['phone'] ?? '');

    if (!$firstName || strlen($firstName) < 2) $errors[] = 'First name must be at least 2 characters.';
    if (!$lastName || strlen($lastName) < 2) $errors[] = 'Last name must be at least 2 characters.';
    if (!$email) $errors[] = 'Valid email is required.';
    if (!$username || strlen($username) < 3) $errors[] = 'Username must be at least 3 characters.';
    if (strlen($password) < 8 || !preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password) || !preg_match('/[\d\W]/', $password)) {
        $errors[] = 'Password must have at least 8 chars, uppercase, lowercase, and number/special character.';
    }
    if ($password !== $confirmPassword) $errors[] = 'Passwords do not match.';
    if (!isset($_POST['agreeTerms'])) $errors[] = 'You must agree to the terms.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = :username OR email = :email");
        $stmt->execute(['username' => $username, 'email' => $email]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Username or email already exists.';
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone, user_type, created_at)
                VALUES (:username, :email, :password_hash, :first_name, :last_name, :phone, :user_type, NOW())");
            $stmt->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $phone,
                'user_type' => $user_type,
            ]);
            $success_msg = "Account created successfully! You can now <a href='login.php'>log in</a>.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Sign Up - KAARNAI: Tree Grievances and Redressal Portal</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;}
body{background-color:var(--light-bg);color:#333;line-height:1.6;}
.container{display:flex;min-height:100vh;}
.left-panel{flex:1;background:linear-gradient(rgba(46,125,50,0.8),rgba(27,94,32,0.9)),url('https://images.unsplash.com/photo-1473448912268-2022ce9509d8?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1200&q=80');background-size:cover;background-position:center;color:var(--white);padding:2rem;display:flex;flex-direction:column;justify-content:center;}
.logo{display:flex;align-items:center;margin-bottom:2rem;}
.logo i{font-size:2.5rem;margin-right:1rem;}
.logo h1{font-size:1.8rem;font-weight:600;}
.tagline{font-size:1.2rem;margin-bottom:2rem;font-weight:300;}
.features{margin-top:2rem;}
.feature{display:flex;align-items:center;margin-bottom:1.5rem;}
.feature i{font-size:1.5rem;margin-right:1rem;color:#a5d6a7;}
.right-panel{flex:1;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:2rem;overflow-y:auto;}
.signup-container{background-color:var(--white);border-radius:10px;box-shadow:0 5px 15px rgba(0,0,0,0.1);width:100%;max-width:500px;padding:2rem;}
.signup-header{text-align:center;margin-bottom:2rem;}
.signup-header h2{color:var(--primary-green);margin-bottom:0.5rem;}
.user-type-selector{display:flex;margin-bottom:1.5rem;border-radius:5px;overflow:hidden;border:1px solid #e0e0e0;}
.user-type{flex:1;text-align:center;padding:0.8rem;background-color:#f5f5f5;cursor:pointer;transition:all 0.3s ease;}
.user-type.active{background-color:var(--primary-green);color:var(--white);}
.user-type:hover:not(.active):not(.disabled){background-color:#e8f5e9;}
.user-type.disabled{opacity:0.65;pointer-events:none;cursor:default;color:#666;background-color:#f7f7f7;}
.form-group{margin-bottom:1.5rem;position:relative;}
.form-group label{display:block;margin-bottom:0.5rem;color:var(--gray);font-weight:500;}
.form-group input,.form-group select,.form-group textarea{width:100%;padding:0.8rem 1rem;border:1px solid #e0e0e0;border-radius:5px;font-size:1rem;transition:border 0.3s ease;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:var(--primary-green);outline:none;}
.form-group .error{color:var(--error);font-size:0.8rem;margin-top:0.3rem;display:none;}
.form-row{display:flex;gap:1rem;}
.form-row .form-group{flex:1;}
.password-strength{height:5px;background-color:#e0e0e0;border-radius:5px;margin-top:0.5rem;overflow:hidden;}
.password-strength-bar{height:100%;width:0%;transition:width 0.3s ease, background-color 0.3s ease;}
.password-requirements{font-size:0.8rem;color:var(--gray);margin-top:0.5rem;}
.signup-btn{width:100%;padding:0.8rem;background-color:var(--primary-green);color:var(--white);border:none;border-radius:5px;font-size:1rem;font-weight:600;cursor:pointer;transition:background-color 0.3s ease;margin-top:1rem;}
.signup-btn:hover{background-color:var(--dark-green);}
.signup-btn:disabled{background-color:#cccccc;cursor:not-allowed;}
.terms{display:flex;align-items:flex-start;margin-top:1rem;font-size:0.9rem;}
.terms input{margin-right:0.5rem;margin-top:0.2rem;}
.terms a{color:var(--primary-green);text-decoration:none;}
.terms a:hover{text-decoration:underline;}
.login-link{text-align:center;margin-top:1.5rem;font-size:0.9rem;}
.login-link a{color:var(--primary-green);text-decoration:none;font-weight:600;}
.login-link a:hover{text-decoration:underline;}
.message{padding:0.8rem;border-radius:5px;margin-bottom:1rem;text-align:center;display:none;}
.success{background-color:#e8f5e9;color:var(--primary-green);border:1px solid #c8e6c9;}
.error{background-color:#ffebee;color:#c62828;border:1px solid #ffcdd2;}
.officer-fields,.admin-fields{display:none;}
@media (max-width:768px){.container{flex-direction:column}.left-panel{padding:1.5rem}.right-panel{padding:1.5rem}.form-row{flex-direction:column;gap:0}}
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
        <p>Join our community to report tree-related issues and help preserve our environment.</p>
        <div class="features">
            <div class="feature"><i class="fas fa-leaf"></i><div><h3>Make a Difference</h3><p>Your reports help protect trees in your community</p></div></div>
            <div class="feature"><i class="fas fa-chart-line"></i><div><h3>Track Progress</h3><p>Monitor the status of your reported issues</p></div></div>
            <div class="feature"><i class="fas fa-award"></i><div><h3>Eco-Friendly Community</h3><p>Join thousands of citizens protecting nature</p></div></div>
        </div>
    </div>

    <div class="right-panel">
        <div class="signup-container">
            <div class="signup-header">
                <h2>Create Your KAARANAI Account</h2>
                <p>Join us in protecting our urban forest</p>
            </div>

            <?php if(!empty($errors)): ?>
                <div class="message error" style="display:block;">
                    <?php foreach($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php elseif($success_msg): ?>
                <div class="message success" style="display:block;"><?php echo $success_msg; ?></div>
            <?php endif; ?>

            <form id="signupForm" method="POST" autocomplete="off">
                <input type="hidden" name="user_type" id="user_type_hidden" value="citizen" />

                <div class="form-row">
                    <div class="form-group">
                        <label for="firstName">First Name</label>
                        <input type="text" id="firstName" name="firstName" required value="<?php echo htmlspecialchars($_POST['firstName'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="lastName">Last Name</label>
                        <input type="text" id="lastName" name="lastName" required value="<?php echo htmlspecialchars($_POST['lastName'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required value="<?php echo htmlspecialchars($_POST['username'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                    <div class="password-strength"><div class="password-strength-bar" id="passwordStrengthBar"></div></div>
                    <div class="password-requirements">Password must be at least 8 characters with uppercase, lowercase, number and special character</div>
                </div>

                <div class="form-group">
                    <label for="confirmPassword">Confirm Password</label>
                    <input type="password" id="confirmPassword" name="confirmPassword" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>

                <div class="terms">
                    <input type="checkbox" id="agreeTerms" name="agreeTerms" <?php if(isset($_POST['agreeTerms'])) echo 'checked'; ?> required>
                    <label for="agreeTerms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></label>
                </div>

                <button type="submit" class="signup-btn" id="signupBtn">Create Account</button>
            </form>

            <div class="login-link">
                <p>Already have an account? <a href="login.php">Log in here</a></p>
            </div>
        </div>
    </div>
</div>

<script>
const passwordInput = document.getElementById('password');
const passwordStrengthBar = document.getElementById('passwordStrengthBar');
passwordInput.addEventListener('input', function() {
    const password = this.value;
    let strength = 0;
    if (password.length >= 8) strength += 25;
    if (/[a-z]/.test(password)) strength += 25;
    if (/[A-Z]/.test(password)) strength += 25;
    if (/[0-9]/.test(password) || /[^A-Za-z0-9]/.test(password)) strength += 25;
    passwordStrengthBar.style.width = strength + '%';
    if (strength < 50) {
        passwordStrengthBar.style.backgroundColor = '#f44336';
    } else if (strength < 75) {
        passwordStrengthBar.style.backgroundColor = '#ff9800';
    } else {
        passwordStrengthBar.style.backgroundColor = '#4caf50';
    }
});
</script>
<script type="text/javascript">
  function googleTranslateElementInit() {
    new google.translate.TranslateElement({pageLanguage: 'en'}, 'google_translate_element');
  }
</script>

<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
</body>
</html>
