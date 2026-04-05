
<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_SESSION['kaarnai_user'])) {
    header('Location: index.php');
    exit;
}

// or include your DB connection code here
// Example DB connection code (adjust as needed)
try {
    $pdo = new PDO("mysql:host=localhost;dbname=kaarnai_db;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("DB error: " . $e->getMessage());
}

// Fetch all officers
$stmt = $pdo->query("SELECT id, first_name, last_name, email, phone FROM users WHERE user_type = 'officer' ORDER BY first_name, last_name");
$officers = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Officer Society - Kaarnai</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<style>
  body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6f7; }
  .container { max-width: 800px; margin: 40px auto; }
  a.officer-link { cursor: pointer; }
</style>
</head>
<body>
<div class="container bg-white p-4 rounded shadow">
  <h2>Officer Society</h2>
  <?php if (empty($officers)): ?>
    <p>No officers found.</p>
  <?php else: ?>
    <table class="table table-striped table-bordered">
      <thead class="table-light">
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Phone</th>
          <th>Profile</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($officers as $officer): ?>
          <tr>
            <td><?= htmlspecialchars($officer['first_name'] . ' ' . $officer['last_name']) ?></td>
            <td><?= htmlspecialchars($officer['email']) ?></td>
            <td><?= htmlspecialchars($officer['phone']) ?></td>
            <td>
              <a class="btn btn-sm btn-primary" href="profile.php?id=<?= urlencode($officer['id']) ?>">View Profile</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <a href="officer_dashboard.php" class="btn btn-secondary mt-3">Back to Dashboard</a>
</div>
</body>
</html>






