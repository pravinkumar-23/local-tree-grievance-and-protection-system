<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// --- CONFIG ---
$dbHost = "localhost";
$dbUser = "root";
$dbPass = "";
$dbName = "kaarnai_db";

// --- DB CONNECTION ---
try {
    $pdo = new PDO("mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// --- Logout action ---
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header('Location: /index.php');
    exit;
}

// --- MOCK LOGIN (for testing) ---
// Replace with real auth system in production
if (!isset($_SESSION['kaarnai_user'])) {
    $_SESSION['kaarnai_user'] = [
        'id' => 1, // your officer user ID here
        'first_name' => 'John',
        'last_name'  => 'Doe',
        'email'      => 'john@example.com',
        'phone'      => '9876543210',
        'user_type'  => 'officer'
    ];
}

// --- API ROUTES ---
if (isset($_GET['api'])) {
    header("Content-Type: application/json; charset=utf-8");

    if (!isset($_SESSION['kaarnai_user']) || ($_SESSION['kaarnai_user']['user_type'] ?? '') !== 'officer') {
        http_response_code(401);
        echo json_encode(['error' => 'unauthorized']);
        exit;
    }

    // --- GRIEVANCES endpoint with dynamic radius based on time since created ---
if ($_GET['api'] === 'grievances') {
    $statusFilter = isset($_GET['status']) ? trim($_GET['status']) : null;
    $assignedFilter = isset($_GET['assigned_officer']) ? trim($_GET['assigned_officer']) : null;

    // ensure officer session exists
    $officerId = $_SESSION['kaarnai_user']['id'] ?? null;
    if (!$officerId) {
        http_response_code(401);
        echo json_encode(['error' => 'unauthorized']);
        exit;
    }

    // fetch officer coords
    $stmtOff = $pdo->prepare("SELECT latitude, longitude FROM users WHERE id = :id LIMIT 1");
    $stmtOff->execute([':id' => $officerId]);
    $off = $stmtOff->fetch();

    // if officer has no coordinates, you can decide fallback behavior:
    // -- here we'll return an empty list (safer), but you could instead return all grievances.
    if (!$off || $off['latitude'] === null || $off['longitude'] === null) {
        echo json_encode([]); // or return all grievances by removing this branch
        exit;
    }

    $offLat = (float)$off['latitude'];
    $offLng = (float)$off['longitude'];

    // base SQL: compute distance_km (Haversine) and minutes since created
    $sql = "SELECT g.*, u.first_name, u.last_name, u.email, u.phone,
        (6371 * acos(
            cos(radians(:off_lat)) * cos(radians(g.latitude)) *
            cos(radians(g.longitude) - radians(:off_lng)) +
            sin(radians(:off_lat)) * sin(radians(g.latitude))
        )) AS distance_km,
        TIMESTAMPDIFF(MINUTE, g.created_at, NOW()) AS mins_since
        FROM grievances g
        LEFT JOIN users u ON g.user_id = u.id
        WHERE g.latitude IS NOT NULL AND g.longitude IS NOT NULL";

    $conds = [];
    $params = [':off_lat' => $offLat, ':off_lng' => $offLng];

    // apply status filter if present
    if ($statusFilter !== null && $statusFilter !== '') {
        $conds[] = "g.status = :status";
        $params[':status'] = $statusFilter;
    }

    // apply assigned officer filter if present (keeps your previous logic)
    if ($assignedFilter !== null && $assignedFilter !== '') {
        if ($assignedFilter === 'me') {
            $conds[] = "g.assigned_officer = :assigned_officer";
            $params[':assigned_officer'] = $officerId;
        } elseif (is_numeric($assignedFilter)) {
            $conds[] = "g.assigned_officer = :assigned_officer";
            $params[':assigned_officer'] = (int)$assignedFilter;
        }
    }

    if (!empty($conds)) {
        $sql .= " AND " . implode(" AND ", $conds);
    }

    // Now filter by dynamic radius:
    //  - if mins_since < 5 -> radius 2 km
    //  - else -> radius 4 km
    // Use HAVING because distance_km and mins_since are calculated in SELECT
    $sql .= " HAVING distance_km <= (CASE WHEN mins_since < 5 THEN 2 ELSE 4 END)";

    // final ordering
    $sql .= " ORDER BY g.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $data = [];
    while ($r = $stmt->fetch()) {
        $data[] = [
            'id' => (int)$r['id'],
            'grievance_type' => $r['grievance_type'] ?? '',
            'description' => $r['description'] ?? '',
            'urgency' => $r['urgency'] ?? '',
            'status' => $r['status'] ?? '',
            'latitude' => $r['latitude'] !== null ? (float)$r['latitude'] : null,
            'longitude' => $r['longitude'] !== null ? (float)$r['longitude'] : null,
            'created_at' => $r['created_at'] ?? '',
            'updated_at' => $r['updated_at'] ?? null,
            'full_name' => trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
            'email' => $r['email'] ?? '',
            'phone' => $r['phone'] ?? '',
            'distance_km' => isset($r['distance_km']) ? (float) $r['distance_km'] : null,
            'mins_since' => isset($r['mins_since']) ? (int) $r['mins_since'] : null
        ];
    }

    echo json_encode($data);
    exit;
}


    // PROFILE endpoint
    if ($_GET['api'] === 'profile') {
    $userId = $_SESSION['kaarnai_user']['id'] ?? null;
    if (!$userId) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id, first_name, last_name, email, phone FROM users WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();

    // Use case-insensitive status check and ensure assigned_officer matches session user id
    $stmtCompleted = $pdo->prepare("
        SELECT COUNT(*) AS completed_count
        FROM grievances g
        WHERE LOWER(g.status) = 'resolved' AND g.assigned_officer = :id
    ");
    $stmtCompleted->execute([':id' => $userId]);
    $completed = $stmtCompleted->fetch();
    $completedCount = $completed ? (int)$completed['completed_count'] : 0;

    if (!$user) {
        $sess = $_SESSION['kaarnai_user'];
        echo json_encode([
            'name' => trim(($sess['first_name'] ?? '') . ' ' . ($sess['last_name'] ?? '')) ?: 'Officer',
            'email' => $sess['email'] ?? '',
            'phone' => $sess['phone'] ?? '',
            'completed_tasks' => $completedCount
        ]);
        exit;
    }

    echo json_encode([
        'name' => trim($user['first_name'] . ' ' . $user['last_name']),
        'email' => $user['email'],
        'phone' => $user['phone'],
        'completed_tasks' => $completedCount
    ]);
    exit;
}

// completed_grievances endpoint
if ($_GET['api'] === 'completed_grievances') {
    $userId = $_SESSION['kaarnai_user']['id'] ?? null;
    if (!$userId) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT id, grievance_type, description, urgency, updated_at, created_at 
        FROM grievances 
        WHERE LOWER(status) = 'resolved' AND assigned_officer = :userid
        ORDER BY updated_at DESC
    ");
    $stmt->execute([':userid' => $userId]);
    $tasks = $stmt->fetchAll();

    echo json_encode($tasks);
    exit;
}


    // change_password endpoint (expects form-data POST: current_password, new_password, confirm_password)
    if ($_GET['api'] === 'change_password') {
        // only allow POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }

        $userId = $_SESSION['kaarnai_user']['id'] ?? null;
        if (!$userId) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        // read POST fields (works for form-data)
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (trim($new) === '' || trim($current) === '' || trim($confirm) === '') {
            http_response_code(400);
            echo json_encode(['error' => 'Missing parameters']);
            exit;
        }

        if ($new !== $confirm) {
            http_response_code(400);
            echo json_encode(['error' => 'New password and confirm password do not match']);
            exit;
        }

        if (strlen($new) < 6) {
            http_response_code(400);
            echo json_encode(['error' => 'New password must be at least 6 characters']);
            exit;
        }

        // fetch current hash from users table
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();

        if (!$row || !isset($row['password'])) {
            http_response_code(500);
            echo json_encode(['error' => 'User password not found']);
            exit;
        }

        $hash = $row['password'];

        if (!password_verify($current, $hash)) {
            http_response_code(400);
            echo json_encode(['error' => 'Current password is incorrect']);
            exit;
        }

        // hash the new password and update
        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $upd = $pdo->prepare("UPDATE users SET password = :pwd WHERE id = :id");
        $upd->execute([':pwd' => $newHash, ':id' => $userId]);

        echo json_encode(['success' => true, 'message' => 'Password updated successfully']);
        exit;
    }

    echo json_encode(['error' => 'invalid api']);
    exit;
}

// --- PAGE ACCESS CHECK ---
if (!isset($_SESSION['kaarnai_user']) || $_SESSION['kaarnai_user']['user_type'] !== 'officer') {
    echo "<h2>Access Denied. Please log in as Officer.</h2>";
    exit;
}
$officerName = htmlspecialchars($_SESSION['kaarnai_user']['first_name'] . ' ' . $_SESSION['kaarnai_user']['last_name']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Kaaranai Officer Dashboard</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
<link href="https://unpkg.com/leaflet/dist/leaflet.css" rel="stylesheet" />
<style>
body { font-family: Segoe UI, sans-serif; background: #f5f6f7; }
.sidebar { width: 260px; position: fixed; top:0; left:0; height:100vh; background:#1b5e20; color:#fff; padding-bottom:20px; }
.sidebar a { display:block; padding:12px 20px; color:#dcdcdc; text-decoration:none; }
.sidebar a:hover, .sidebar a.active { background:rgba(255,255,255,0.1); color:#fff; }
.sidebar .muted { color: #cddcce; font-size:0.9rem; padding:0 20px 10px 20px; }
.sidebar .bottom-links { position:absolute; bottom:10px; left:0; right:0; }
.main { margin-left:260px; padding:20px; }
#map { height:400px; border-radius:8px; }
.section { display:none; }
.section.active { display:block; }
.user-badge { display:flex; align-items:center; gap:10px; }
.user-avatar { width:40px; height:40px; border-radius:50%; background:#4caf50; color:white; display:flex; align-items:center; justify-content:center; font-weight:700; }
#grievance-details { min-height:120px; }
.badge-status-pending { background:#ffc107; color:#212529; padding:4px 8px; border-radius:6px; }
.badge-status-inprocess { background:#0d6efd; color:#fff; padding:4px 8px; border-radius:6px; }
.badge-status-resolved { background:#198754; color:#fff; padding:4px 8px; border-radius:6px; }
</style>
</head>
<body>

<div class="sidebar">
  <h4 class="p-3"><i class="fa fa-tree me-2"></i>Kaaranai</h4>

  <a href="#" class="active" data-section="map"><i class="fa fa-map-marker-alt me-2"></i>Grievance Map</a>
  <a href="#" data-section="complaints"><i class="fa fa-list me-2"></i>Complaints</a>
  <a href="profile.php"><i class="fa fa-user me-2"></i>Profile</a>
  <a href="society.php"><i class="fa fa-users me-2"></i>Officer Society</a>
  <div class="muted"></div>
  <a href="assigned_tasks.php" style="display:block;padding:12px 20px;color:#f8f8f8;text-decoration:none;">
    <i class="fa fa-tasks me-2"></i>Assigned Tasks
  </a>

  <div class="bottom-links px-2">
    <a href="index.php" style="display:block;padding:12px 20px;color:#f8f8f8;text-decoration:none;">
      <i class="fa fa-sign-out-alt me-2"></i>Logout
    </a>
  </div>
</div>

<div class="main">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 id="pageTitle">Officer Dashboard</h4>
    <div class="user-badge">
      <div class="user-avatar"><?php echo strtoupper(substr($officerName,0,1)); ?></div>
      <div class="fw-bold"><?php echo $officerName; ?></div>
    </div>
  </div>

  <section id="map" class="section active">
    <h5>Grievance Map</h5>
    <div id="mapContainer" style="height:400px;"></div>
    <div id="grievance-details" class="mt-3 card p-3" style="display:none;"></div>
  </section>

  <section id="complaints" class="section">
    <h5>Complaints</h5>
    <div id="complaints-list" class="list-group"></div>
  </section>

  <section id="profile" class="section">
    <h5>Profile</h5>
    <div id="profile-info" class="card p-3">Loading...</div>
  </section>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
const navLinks = document.querySelectorAll('.sidebar a[data-section]');
const sections = document.querySelectorAll('.section');
const pageTitle = document.getElementById('pageTitle');

navLinks.forEach(l => {
  l.addEventListener('click', e => {
    e.preventDefault();
    navLinks.forEach(n => n.classList.remove('active'));
    l.classList.add('active');
    sections.forEach(s => s.classList.remove('active'));
    const target = l.dataset.section;
    const el = document.getElementById(target);
    if (el) el.classList.add('active');
    pageTitle.textContent = l.textContent.trim();
  });
});

const fetchOpts = { method: 'GET', headers: { 'Accept': 'application/json', 'Cache-Control': 'no-cache' }, credentials: 'include' };

function escapeHtml(s) {
  if (s === null || s === undefined) return '';
  return String(s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
}

function showBriefPanel(g) {
  const d = document.getElementById('grievance-details');
  d.style.display = 'block';

  let badgeClass = 'badge-status-pending';
  const st = (g.status || '').toLowerCase();
  if (st === 'inprocess' || st === 'in process') badgeClass = 'badge-status-inprocess';
  if (st === 'resolved') badgeClass = 'badge-status-resolved';

  d.innerHTML = `
    <div class="d-flex justify-content-between align-items-start">
      <div>
        <h6 class="mb-1">${escapeHtml(g.grievance_type)}</h6>
        <div class="${badgeClass}">${escapeHtml(g.status || '')}</div>
      </div>
      <div class="text-end small text-muted">${escapeHtml(g.created_at || '')}</div>
    </div>
    <p class="mt-2 mb-1">${escapeHtml(g.description)}</p>
    <p class="mb-1"><strong>Reported by:</strong> ${escapeHtml(g.full_name || g.email)} • ${escapeHtml(g.phone)}</p>
    <div class="mt-3 d-flex gap-2 justify-content-end">
      <a class="btn btn-sm btn-primary" href="grievance_details.php?id=${encodeURIComponent(g.id)}">Open Details</a>
      <a class="btn btn-sm btn-outline-primary" href="assigned_tasks.php?grievance_id=${encodeURIComponent(g.id)}">Assign Task</a>
    </div>
  `;
}

async function loadMap() {
  // Center map on Tamil Nadu by default
  const tnCenter = [11.1271, 78.6569];
  const tnZoom = 7;

  const map = L.map('mapContainer').setView(tnCenter, tnZoom);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors'
  }).addTo(map);

  try {
    const res = await fetch('?api=grievances&status=Pending', fetchOpts);
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    if (!Array.isArray(data)) throw new Error('Invalid JSON for grievances');

    // If no data, keep the Tamil Nadu view (already set above)
    if (data.length === 0) {
      // leave view at Tamil Nadu center/zoom
      map.setView(tnCenter, tnZoom);
    }

    data.forEach(g => {
      if (g.latitude && g.longitude) {
        const m = L.marker([g.latitude, g.longitude]).addTo(map);
        m.on('click', () => {
          window.location.href = 'grievance_details.php?id=' + encodeURIComponent(g.id);
        });
        m.bindPopup(`<strong>${escapeHtml(g.grievance_type)}</strong><br>${escapeHtml(g.created_at) || ''}<br><a href="grievance_details.php?id=${encodeURIComponent(g.id)}">Open details</a>`);
      }
    });
  } catch (err) {
    console.error('loadMap error:', err);
    const d = document.getElementById('grievance-details');
    d.style.display = 'block';
    d.innerHTML = '<div class="text-danger">Failed to load map data. Check console.</div>';
  }
}


async function loadComplaints() {
  try {
    const res = await fetch('?api=grievances&status=Pending', fetchOpts);
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    const list = document.getElementById('complaints-list');
    list.innerHTML = '';
    if (!Array.isArray(data) || data.length === 0) {
      list.innerHTML = '<div class="list-group-item small text-muted">No pending complaints found.</div>';
      return;
    }
    data.forEach(g => {
      const d = document.createElement('button');
      d.type = 'button';
      d.className = 'list-group-item list-group-item-action';
      const who = escapeHtml(g.full_name || g.email || 'Anonymous');
      const urgency = escapeHtml(g.urgency || '');
      const type = escapeHtml(g.grievance_type || 'Grievance');
      d.innerHTML = `<div class="d-flex justify-content-between">
        <div>${type} <small class="text-muted">[${urgency}]</small></div>
        <div class="small text-muted">${escapeHtml(g.created_at || '')}</div>
      </div>`;
      d.addEventListener('click', () => {
        window.location.href = 'grievance_details.php?id=' + encodeURIComponent(g.id);
      });
      list.appendChild(d);
    });
  } catch (err) {
    console.error('loadComplaints error:', err);
    document.getElementById('complaints-list').innerHTML = '<div class="text-danger small">Failed to load complaints.</div>';
  }
}

async function loadProfile() {
  try {
    const res = await fetch('?api=profile', fetchOpts);

    if (!res.ok) {
      if (res.status === 401) {
        document.getElementById('profile-info').textContent = 'Unauthorized — please log in.';
        return;
      }
      throw new Error('HTTP ' + res.status);
    }
    const p = await res.json();

    const name = p.name && p.name.trim() ? p.name : 'Officer';
    const email = p.email && p.email.trim() ? p.email : 'Not provided';
    const phone = p.phone && p.phone.toString().trim() ? p.phone : 'Not provided';
    const completed = p.completed_tasks !== undefined ? p.completed_tasks : 0;

    document.getElementById('profile-info').innerHTML =
      `<p><b>Name:</b> ${escapeHtml(name)}</p>
       <p><b>Email:</b> ${escapeHtml(email)}</p>
       <p><b>Phone:</b> ${escapeHtml(phone)}</p>
       <p><b>Completed Tasks:</b> ${completed}</p>`;

    const badge = document.querySelector('.user-avatar');
    if (badge && p.name) {
      const initials = p.name.split(' ').map(n => n[0] || '').join('').substring(0, 2).toUpperCase();
      badge.textContent = initials || badge.textContent;
    }
  } catch (err) {
    console.error('loadProfile error:', err);
    document.getElementById('profile-info').textContent = 'Failed to load profile. Check console.';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  loadMap();
  loadComplaints();
  loadProfile();
});
</script>

</body>
</html>
