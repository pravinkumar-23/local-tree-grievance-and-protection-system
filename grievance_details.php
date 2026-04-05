<?php
// grievance_details.php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'kaarnai_db';

try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("DB connection failed: " . $e->getMessage());
}

if (!isset($_SESSION['kaarnai_user']) || ($_SESSION['kaarnai_user']['user_type'] ?? '') !== 'officer') {
    header('Location: login.php');
    exit;
}
$officerId = $_SESSION['kaarnai_user']['id'] ?? null;

if (!isset($_GET['id'])) {
    echo "Invalid request: missing id.";
    exit;
}
$id = (int) $_GET['id'];
if ($id <= 0) {
    echo "Invalid grievance id.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept'])) {
    // Update status to 'In Process' and assign logged-in officer id
    $stmt = $pdo->prepare("UPDATE grievances SET status = 'In Process', assigned_officer = :officer_id WHERE id = :id");
    $stmt->execute([':officer_id' => $officerId, ':id' => $id]);
    header("Location: officer_dashboard.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM grievances WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$grievance = $stmt->fetch();
if (!$grievance) {
    echo "Grievance not found.";
    exit;
}

function status_badge_class($s) {
    $s_l = strtolower($s);
    if ($s_l === 'pending') return 'bg-warning text-dark';
    if ($s_l === 'in process' || $s_l === 'inprocess') return 'bg-primary';
    if ($s_l === 'resolved') return 'bg-success';
    return 'bg-secondary';
}

// prepare location values for JS (null if missing or invalid)
$lat = null;
$lng = null;
if (isset($grievance['latitude']) && is_numeric($grievance['latitude'])) {
    $lat = (float)$grievance['latitude'];
}
if (isset($grievance['longitude']) && is_numeric($grievance['longitude'])) {
    $lng = (float)$grievance['longitude'];
}

// prepare some JS-friendly fields
$js_grievance_type = json_encode($grievance['grievance_type'] ?? '');
$js_created_at = json_encode($grievance['created_at'] ?? '');
$js_id = json_encode($grievance['id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Grievance Details - KAARNAI</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" >
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" >
  <link href="https://unpkg.com/leaflet/dist/leaflet.css" rel="stylesheet" />
  <style> 
    body { font-family: Segoe UI, Tahoma, sans-serif; background:#f6f7f9; }
    .card { margin-top: 32px; }
    img.grievance-photo {
      max-width: 120px;
      max-height: 90px;
      border-radius: 4px;
      border: 1px solid #ccc;
      margin-right: 8px;
      margin-bottom: 8px;
      display: inline-block;
    }
    #map { width:100%; height:320px; border-radius:8px; margin-bottom:12px; }
    .meta-row { display:flex; gap:12px; flex-wrap:wrap; }
    .meta-row .meta { min-width:160px; }
  </style>
</head>
<body>
<div class="container">
  <div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="mb-0"><i class="fa fa-info-circle me-2"></i>Grievance Details</h5>
      <a href="officer_dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left me-1"></i>Back to Dashboard</a>
    </div>
    <div class="card-body">
      <h6 class="text-muted">Grievance Information</h6>

      <div class="meta-row mb-3">
        <div class="meta"><strong>Type:</strong> <?php echo htmlspecialchars($grievance['grievance_type'] ?? '—'); ?></div>
        <div class="meta"><strong>Urgency:</strong> <?php echo htmlspecialchars($grievance['urgency'] ?? '—'); ?></div>
        <div class="meta"><strong>Reported at:</strong> <?php echo htmlspecialchars($grievance['created_at'] ?? '—'); ?></div>
        <div class="meta"><strong>Status:</strong>
          <span class="badge <?php echo status_badge_class($grievance['status'] ?? ''); ?>">
            <?php echo htmlspecialchars($grievance['status'] ?? ''); ?>
          </span>
        </div>
      </div>

      <p><strong>Description:</strong><br><?php echo nl2br(htmlspecialchars($grievance['description'] ?? '—')); ?></p>
      
      <p><strong>Photos:</strong><br>
      <?php 
        if (!empty($grievance['photos'])) {
          $photos = explode(',', $grievance['photos']);
          foreach ($photos as $photo) {
              $photoEsc = htmlspecialchars(trim($photo));
              if ($photoEsc === '') continue;
              $url = 'uploads/' . $photoEsc;
              echo '<a href="' . $url . '" target="_blank" rel="noopener noreferrer">';
              echo '<img src="' . $url . '" alt="Grievance Photo" class="grievance-photo">';
              echo '</a>';
          }
        } else {
          echo 'No photos submitted.';
        }
      ?>
      </p>

      <hr>

      <h6 class="text-muted">Location</h6>
      <?php if ($lat !== null && $lng !== null): ?>
        <div id="map" role="img" aria-label="Grievance location map"></div>
        <p class="small text-muted">Latitude: <?php echo htmlspecialchars($lat); ?> • Longitude: <?php echo htmlspecialchars($lng); ?></p>
        <p><a href="https://www.google.com/maps/search/?api=1&query=<?php echo rawurlencode($lat . ',' . $lng); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary">
          <i class="fa fa-external-link-alt me-1"></i>Open in Google Maps
        </a></p>
      <?php else: ?>
        <p class="text-muted">Location coordinates not available for this grievance.</p>
      <?php endif; ?>

      <hr>

      <div class="d-flex justify-content-end gap-2">
        <?php if (strtolower(trim($grievance['status'] ?? '')) !== 'in process'): ?>
          <form method="post" onsubmit="return confirm('Accept this grievance and mark as In Process?');" style="display:inline;">
            <button type="submit" name="accept" class="btn btn-primary">
              <i class="fa fa-check me-1"></i>Accept (Mark In Process)
            </button>
          </form>
        <?php else: ?>
          <button class="btn btn-secondary" disabled><i class="fa fa-check me-1"></i>Already In Process</button>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
(function(){
  const lat = <?php echo ($lat === null) ? 'null' : json_encode($lat); ?>;
  const lng = <?php echo ($lng === null) ? 'null' : json_encode($lng); ?>;
  const gType = <?php echo $js_grievance_type; ?>;
  const createdAt = <?php echo $js_created_at; ?>;
  const gid = <?php echo $js_id; ?>;

  if (lat !== null && lng !== null) {
    // initialize Leaflet map
    const map = L.map('map', { scrollWheelZoom: false }).setView([lat, lng], 15);

    // tiles
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap contributors',
      maxZoom: 19
    }).addTo(map);

    // marker
    const marker = L.marker([lat, lng]).addTo(map);

    // popup content (escape simple by creating text nodes)
    const popupHtml = `<div style="font-weight:700; margin-bottom:6px;">${escapeHtml(gType || 'Grievance')}</div>
                       <div style="font-size:0.9rem; color:#444;">${escapeHtml(createdAt || '')}</div>
                       <div style="margin-top:6px;"><a href="grievance_details.php?id=${encodeURIComponent(gid)}">View details</a></div>`;
    marker.bindPopup(popupHtml);

    // open popup immediately for convenience
    marker.openPopup();
  }

  // small client-side escape helper used for popup text
  function escapeHtml(s) {
    if (!s && s !== 0) return '';
    return String(s).replace(/[&<>"']/g, function(m){
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]);
    });
  }
})();
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>
