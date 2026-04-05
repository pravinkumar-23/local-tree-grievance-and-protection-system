
<?php
// assigned_tasks.php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['kaarnai_user']) || ($_SESSION['kaarnai_user']['user_type'] ?? '') !== 'officer') {
    header("Location: login.php");
    exit;
}

$officer_id = $_SESSION['kaarnai_user']['id'];

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'kaarnai_db';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",$dbUser,$dbPass,[
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("DB connection failed: ".$e->getMessage());
}

// Handle POST status update to Resolved
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_id'])) {
    $resolveId = (int) $_POST['resolve_id'];
    $stmt = $pdo->prepare("UPDATE grievances SET status = 'Resolved' WHERE id = ? AND assigned_officer = ?");
    $stmt->execute([$resolveId, $officer_id]);
    header("Location: assigned_tasks.php");
    exit;
}

// Fetch assigned grievances
$stmt = $pdo->prepare("SELECT * FROM grievances WHERE assigned_officer = ? ORDER BY created_at DESC");
$stmt->execute([$officer_id]);
$tasks = $stmt->fetchAll();

$officerName = htmlspecialchars($_SESSION['kaarnai_user']['first_name'].' '.$_SESSION['kaarnai_user']['last_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Assigned Tasks - KAARNAI</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
<style>
body {
  font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif;
  background: #f5f6f7;
}
.container {
  margin-top: 30px;
}
.task-card {
  margin-bottom: 15px;
}
</style>
</head>
<body>
<div class="container">
  <h3>Assigned Tasks for <?php echo $officerName; ?></h3>
  <a href="officer_dashboard.php" class="btn btn-outline-secondary mb-3"><i class="fa fa-arrow-left"></i> Back to Dashboard</a>

  <?php if (empty($tasks)): ?>
    <p>No assigned grievances found.</p>
  <?php endif; ?>

  <?php foreach ($tasks as $task): ?>
    <div class="card task-card">
      <div class="card-body">
        <h5 class="card-title"><?php echo htmlspecialchars($task['grievance_type']); ?></h5>
        <p class="card-text"><?php echo nl2br(htmlspecialchars($task['description'])); ?></p>
        <p><b>Urgency:</b> <?php echo htmlspecialchars($task['urgency']); ?></p>
        <p><b>Status:</b> <?php echo htmlspecialchars($task['status']); ?></p>
        <form method="post" onsubmit="return confirm('Mark this grievance as Resolved?');">
          <input type="hidden" name="resolve_id" value="<?php echo (int)$task['id']; ?>">
          <?php if (strtolower($task['status']) !== 'resolved'): ?>
          <button type="submit" class="btn btn-success btn-sm">Mark as Resolved</button>
          <?php else: ?>
            <span class="badge bg-success">Resolved</span>
          <?php endif; ?>
          <a href="grievance_details.php?id=<?php echo (int)$task['id']; ?>" class="btn btn-primary btn-sm ms-2">View Details</a>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
</body>
</html>
