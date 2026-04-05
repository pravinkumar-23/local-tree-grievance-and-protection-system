
<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

function esc($s) {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

// Check if citizen user logged in
if (!isset($_SESSION['kaarnai_user']) || $_SESSION['kaarnai_user']['user_type'] !== 'citizen') {
    header("Location: index.php");
    exit;
}

// Database connection - adjust as needed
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

// Get logged in user's ID
$user_id = $_SESSION['kaarnai_user']['id']; 

// Fetch grievances submitted by this user
$stmt = $pdo->prepare("SELECT * FROM grievances WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->execute(['user_id' => $user_id]);
$grievances = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Track Grievances - KAARNAI Citizen</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
  body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f9fafb;
    color: #2c3e50;
  }
  h2 {
    color: #2e7d32;
    margin-top: 20px;
    margin-bottom: 30px;
    font-weight: 700;
  }
  .table thead {
    background-color: #2e7d32;
    color: #fff;
  }
  .table-hover tbody tr:hover {
    background-color: #e8f5e9;
  }
</style>
</head>
<body>
<div class="container">
  <a href="citizen_dashboard.php" class="btn btn-secondary my-3">
    <i class="fas fa-arrow-left"></i> Back
  </a>
  <h2>Your Submitted Grievances</h2>
  <?php if (count($grievances) === 0): ?>
    <p>You have not submitted any grievances yet.</p>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
       <!-- ...table header... -->
<thead>
  <tr>
    <th>#</th>
    <th>Type of Issue</th>
    <th>Description</th>
    <th>Urgency</th>
    <th>Photos</th>
    <th>Location (Lat, Lng)</th>
    <th>Status</th>
    <th>Submitted At</th>
  </tr>
</thead>
<tbody>
  <?php foreach ($grievances as $index => $g): ?>
    <tr>
      <td><?= $index + 1 ?></td>
      <td><?= esc(ucwords(str_replace('_', ' ', $g['grievance_type']))) ?></td>
      <td><?= nl2br(esc($g['description'])) ?></td>
      <td><?= esc(ucfirst($g['urgency'])) ?></td>
      <td>
        <?php 
          if ($g['photos']) {
            $photos = explode(',', $g['photos']);
            foreach ($photos as $photo) {
              echo '<a href="uploads/' . esc($photo) . '" target="_blank" class="me-2"><i class="fas fa-image"></i></a>';
            }
          } else {
            echo 'No';
          }
        ?>
      </td>
      <td><?= esc($g['latitude']) ?>, <?= esc($g['longitude']) ?></td>
      <td>
        <?= esc(ucfirst($g['status'])) ?>
      </td>
      <td><?= date('d M Y, H:i', strtotime($g['created_at'])) ?></td>
    </tr>
  <?php endforeach; ?>
</tbody>

      </table>
    </div>
  <?php endif; ?>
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
