
<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

function flash_set($key, $message) {
    $_SESSION[$key] = $message;
}
function flash_get($key) {
    if (isset($_SESSION[$key])) {
        $v = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $v;
    }
    return null;
}
function esc($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// Check user is logged in citizen
if (!isset($_SESSION['kaarnai_user']) || $_SESSION['kaarnai_user']['user_type'] !== 'citizen') {
    header("Location: index.php");
    exit;
}

// DB connection - adjust your credentials accordingly
$host = 'localhost';
$dbname = 'kaarnai_db';
$user = 'root';
$pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("DB Connection failed: " . $e->getMessage());
}

$user_id = $_SESSION['kaarnai_user']['id'];

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $grievance_id = $_POST['grievance_id'] ?? '';
    $feedback_text = trim($_POST['feedback_text'] ?? '');

    $errors = [];
    if (!$grievance_id || !ctype_digit($grievance_id)) $errors[] = "Invalid grievance selected.";
    if (!$feedback_text) $errors[] = "Feedback cannot be empty.";

    // Verify grievance belongs to user
    $stmtCheck = $pdo->prepare("SELECT id FROM grievances WHERE id = :gid AND user_id = :uid");
    $stmtCheck->execute(['gid' => $grievance_id, 'uid' => $user_id]);
    if (!$stmtCheck->fetch()) {
        $errors[] = "Invalid grievance selected or you don't have permission.";
    }

    if (empty($errors)) {
        // Insert feedback
        try {
            $stmt = $pdo->prepare("INSERT INTO feedback (grievance_id, user_id, feedback_text, created_at) VALUES (:grievance_id, :user_id, :feedback_text, NOW())");
            $stmt->execute([
                'grievance_id' => $grievance_id,
                'user_id' => $user_id,
                'feedback_text' => $feedback_text
            ]);
            flash_set('success_message', 'Your feedback has been submitted successfully.');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } catch (PDOException $e) {
            flash_set('error_message', 'Database error: ' . $e->getMessage());
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        }
    } else {
        flash_set('error_message', implode('<br>', $errors));
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch grievances for dropdown
$stmtGrievances = $pdo->prepare("SELECT id, grievance_type, created_at FROM grievances WHERE user_id = :user_id ORDER BY created_at DESC");
$stmtGrievances->execute(['user_id' => $user_id]);
$grievances = $stmtGrievances->fetchAll(PDO::FETCH_ASSOC);

$success = flash_get('success_message');
$error = flash_get('error_message');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Submit Feedback - KAARNAI</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
<style>
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f9fafb;
    color: #2c3e50;
    padding: 40px 15px;
  }
  .form-container {
    max-width: 700px;
    margin: 0 auto;
    background: #fff;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 6px 20px rgba(13,56,40,0.08);
  }
  .section-title {
    color: #2e7d32;
    font-weight: 700;
    margin-bottom: 25px;
    text-align:center;
    text-transform: uppercase;
  }
</style>
</head>
<body>
<div class="form-container">
  <h2 class="section-title">Submit Feedback for Your Grievance</h2>

  <?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      <?php echo $success; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      <?php echo $error; ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <form action="<?php echo esc($_SERVER['PHP_SELF']); ?>" method="POST" novalidate>
    <div class="mb-3">
      <label for="grievance_id" class="form-label">Select Grievance *</label>
      <select id="grievance_id" name="grievance_id" class="form-select" required>
        <option value="">-- Select Grievance --</option>
        <?php foreach ($grievances as $g): ?>
          <option value="<?= esc($g['id']); ?>">
            <?= esc(ucwords(str_replace('_', ' ', $g['grievance_type']))); ?> (<?= date('d M Y', strtotime($g['created_at'])); ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="mb-4">
      <label for="feedback_text" class="form-label">Your Feedback *</label>
      <textarea id="feedback_text" name="feedback_text" class="form-control" rows="5" required><?= esc($_POST['feedback_text'] ?? '') ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary">
      <i class="fas fa-paper-plane me-2"></i>Submit Feedback
    </button>
    <a href="citizen_dashboard.php" class="btn btn-outline-secondary ms-2">Back to Dashboard</a>
  </form>
</div>
<script type="text/javascript">
  function googleTranslateElementInit() {
    new google.translate.TranslateElement({pageLanguage: 'en'}, 'google_translate_element');
  }
</script>

<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
