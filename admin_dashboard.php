  <?php
  session_start();
  error_reporting(E_ALL);
  ini_set('display_errors', 1);

  // ----------------- DB CONFIG -----------------
  $host = 'localhost';
  $dbname = 'kaarnai_db';
  $user = 'root';
  $pass = '';

  // ----------------- DB CONNECT -----------------
  try {
      $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
      $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  } catch (Exception $e) {
      die("DB Connection failed: " . $e->getMessage());
  }

  // ----------------- AUTH: only admin -----------------
  if (!isset($_SESSION['kaarnai_user']) || $_SESSION['kaarnai_user']['user_type'] !== 'admin') {
      header("Location: index.php");
      exit;
  }

  // ----------------- LOGOUT HANDLER -----------------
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
      header("Location: index.php");
      exit;
  }

  // ----------------- UTIL -----------------
  function esc($s) {
      return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
  }

  // ----------------- DELETE HANDLER -----------------
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      // Delete Citizen
      if (isset($_POST['delete_citizen_id'])) {
          $id = (int)$_POST['delete_citizen_id'];
          $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id AND user_type = 'citizen' LIMIT 1");
          $stmt->execute([':id' => $id]);
          header("Location: ".$_SERVER['PHP_SELF']);
          exit;
      }
      // Delete Officer
      if (isset($_POST['delete_officer_id'])) {
          $id = (int)$_POST['delete_officer_id'];
          $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id AND user_type = 'officer' LIMIT 1");
          $stmt->execute([':id' => $id]);
          header("Location: ".$_SERVER['PHP_SELF']);
          exit;
      }
      // Delete Grievance
      if (isset($_POST['delete_grievance_id'])) {
          $id = (int)$_POST['delete_grievance_id'];
          $stmt = $pdo->prepare("DELETE FROM grievances WHERE id = :id LIMIT 1");
          $stmt->execute([':id' => $id]);
          header("Location: ".$_SERVER['PHP_SELF']);
          exit;
      }
  }

  // ----------------- ADD OFFICER -----------------
  $addOfficerSuccess = $addOfficerError = '';
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_officer'])) {
      $username = trim($_POST['username'] ?? '');
      $email = trim($_POST['email'] ?? '');
      $password = $_POST['password'] ?? '';
      $first_name = trim($_POST['first_name'] ?? '');
      $last_name = trim($_POST['last_name'] ?? '');
      $phone = trim($_POST['phone'] ?? '');
      $latitude = $_POST['latitude'] ?? null;
      $longitude = $_POST['longitude'] ?? null;

      $errs = [];
      if (!$username) $errs[] = "Username is required.";
      if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errs[] = "Valid email is required.";
      if (!$password || strlen($password) < 6) $errs[] = "Password is required and must be at least 6 characters.";
      if (!$first_name) $errs[] = "First name is required.";
      if (!$last_name) $errs[] = "Last name is required.";
      if (!$phone || !preg_match('/^[0-9]{10,15}$/', $phone)) $errs[] = "Valid phone number (10-15 digits) is required.";
      if ($latitude === null || $longitude === null) $errs[] = "Officer location must be selected on map.";

      $stmtCheck = $pdo->prepare("SELECT id FROM users WHERE username = :username OR email = :email LIMIT 1");
      $stmtCheck->execute(['username'=>$username, 'email'=>$email]);
      if ($stmtCheck->fetch()) $errs[] = "Username or Email already exists.";

      if (empty($errs)) {
          $password_hash = password_hash($password, PASSWORD_DEFAULT);
          $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, phone, user_type, latitude, longitude, created_at)
                                VALUES (:username, :email, :password_hash, :first_name, :last_name, :phone, 'officer', :latitude, :longitude, NOW())");
          try {
              $stmt->execute([
                  'username' => $username,
                  'email' => $email,
                  'password_hash' => $password_hash,
                  'first_name' => $first_name,
                  'last_name' => $last_name,
                  'phone' => $phone,
                  'latitude' => $latitude,
                  'longitude' => $longitude
              ]);
              $addOfficerSuccess = "New officer registered successfully.";
          } catch (PDOException $e) {
              $addOfficerError = "Database error: " . $e->getMessage();
          }
      } else {
          $addOfficerError = implode('<br>', $errs);
      }
  }

  // ----------------- SEARCH PARAMETERS -----------------
  $searchCitizen = trim($_GET['search_citizen'] ?? '');
  $searchOfficer = trim($_GET['search_officer'] ?? '');
  $searchGrievance = trim($_GET['search_grievance'] ?? '');

  // ----------------- FETCH CITIZENS -----------------
  $sqlCitizens = "SELECT id, username, email, first_name, last_name, phone, created_at FROM users WHERE user_type = 'citizen'";
  $paramsCitizens = [];
  if ($searchCitizen !== '') {
      $sqlCitizens .= " AND (username LIKE :sc OR email LIKE :sc OR first_name LIKE :sc OR last_name LIKE :sc OR phone LIKE :sc)";
      $paramsCitizens['sc'] = "%$searchCitizen%";
  }
  $sqlCitizens .= " ORDER BY created_at DESC LIMIT 100";
  $stmtCitizens = $pdo->prepare($sqlCitizens);
  $stmtCitizens->execute($paramsCitizens);
  $citizens = $stmtCitizens->fetchAll(PDO::FETCH_ASSOC);

  // ----------------- FETCH OFFICERS -----------------
  // FETCH OFFICERS with Completed Tasks count
  // ----------------- FETCH OFFICERS -----------------
  // FETCH OFFICERS with Completed Tasks count and coordinates
  $sqlOfficers = "SELECT u.id, u.username, u.email, u.first_name, u.last_name, u.phone, u.created_at,
                  u.latitude, u.longitude,
                  (SELECT COUNT(*) FROM grievances g WHERE g.assigned_officer = u.id AND g.status = 'Resolved') AS completed_tasks
                  FROM users u
                  WHERE u.user_type = 'officer'";

  $paramsOfficers = [];
  if ($searchOfficer !== '') {
      $sqlOfficers .= " AND (u.username LIKE :so OR u.email LIKE :so OR u.first_name LIKE :so OR u.last_name LIKE :so OR u.phone LIKE :so)";
      $paramsOfficers['so'] = "%$searchOfficer%";
  }
  $sqlOfficers .= " ORDER BY u.created_at DESC LIMIT 100";

  $stmtOfficers = $pdo->prepare($sqlOfficers);
  $stmtOfficers->execute($paramsOfficers);
  $officers = $stmtOfficers->fetchAll(PDO::FETCH_ASSOC);


  // ----------- OFFICER LOCATION MARKERS ARRAY FOR JS ----------
  $officerMarkers = [];
  foreach ($officers as $o) {
      // only include markers when both lat and lng are present and numeric
      if (isset($o['latitude']) && isset($o['longitude']) && $o['latitude'] !== '' && $o['longitude'] !== '') {
          $lat = floatval($o['latitude']);
          $lng = floatval($o['longitude']);
          // skip invalid coords
          if ($lat === 0 && $lng === 0) continue;

          $officerMarkers[] = [
              'name' => esc($o['first_name'] . ' ' . $o['last_name']),
              'username' => esc($o['username']),
              'phone' => esc($o['phone']),
              'lat' => $lat,
              'lng' => $lng
          ];
      }
  }
  $officerMarkersJson = json_encode($officerMarkers);


  // ----------- OFFICER LOCATION MARKERS ARRAY FOR JS ----------
  $officerMarkers = [];
  foreach ($officers as $o) {
      if (!empty($o['latitude']) && !empty($o['longitude'])) {
          $officerMarkers[] = [
              'name' => esc($o['first_name'] . ' ' . $o['last_name']),
              'username' => esc($o['username']),
              'phone' => esc($o['phone']),
              'lat' => floatval($o['latitude']),
              'lng' => floatval($o['longitude'])
          ];
      }
  }
  $officerMarkersJson = json_encode($officerMarkers);


  

  // ----------------- FETCH GRIEVANCES BY STATUS with Assigned Officer ID -----------------
  $baseGrievanceSQL = "SELECT g.id, g.full_name, g.grievance_type, g.urgency, g.created_at,
                      u.username AS citizen_username, g.assigned_officer
                      FROM grievances g
                      JOIN users u ON g.user_id = u.id
                      WHERE g.status = :status";

  $conditionGrievance = "";
  $paramsPending = ['status' => 'Pending'];
  $paramsInProcess = ['status' => 'In Process'];
  $paramsResolved = ['status' => 'Resolved'];

  if ($searchGrievance !== '') {
      $conditionGrievance = " AND (g.full_name LIKE :sg OR g.grievance_type LIKE :sg OR u.username LIKE :sg OR g.description LIKE :sg)";
      $paramsPending['sg'] = "%$searchGrievance%";
      $paramsInProcess['sg'] = "%$searchGrievance%";
      $paramsResolved['sg'] = "%$searchGrievance%";
  }

  // Pending
  $stmtPending = $pdo->prepare($baseGrievanceSQL . $conditionGrievance . " ORDER BY g.created_at DESC LIMIT 200");
  $stmtPending->execute($paramsPending);
  $grievancesPending = $stmtPending->fetchAll(PDO::FETCH_ASSOC);

  // In Process
  $stmtInProcess = $pdo->prepare($baseGrievanceSQL . $conditionGrievance . " ORDER BY g.created_at DESC LIMIT 200");
  $stmtInProcess->execute($paramsInProcess);
  $grievancesInProcess = $stmtInProcess->fetchAll(PDO::FETCH_ASSOC);

  // Resolved
  $stmtResolved = $pdo->prepare($baseGrievanceSQL . $conditionGrievance . " ORDER BY g.created_at DESC LIMIT 200");
  $stmtResolved->execute($paramsResolved);
  $grievancesResolved = $stmtResolved->fetchAll(PDO::FETCH_ASSOC);

  // ----------------- FETCH FEEDBACK -----------------
  $stmtFeedback = $pdo->prepare("SELECT f.id, f.feedback_text, f.created_at,
      u.username AS user_name, u.first_name, u.last_name,
      g.id AS grievance_id, g.assigned_officer, g.status AS grievance_status
      FROM feedback f
      LEFT JOIN users u ON f.user_id = u.id
      LEFT JOIN grievances g ON f.grievance_id = g.id
      ORDER BY f.created_at DESC LIMIT 100");
  $stmtFeedback->execute();
  $feedbackList = $stmtFeedback->fetchAll(PDO::FETCH_ASSOC);

  // ----------------- GRIEVANCES BY MONTH (last 12 months) -----------------
  $monthLabels = [];
  $monthKeys = [];
  $dt = new DateTime('first day of this month');
  for ($i = 11; $i >= 0; $i--) {
      $m = clone $dt;
      $m->modify("-{$i} months");
      $monthKeys[] = $m->format('Y-m');
      $monthLabels[] = $m->format('M Y');
  }
  $sqlMonth = "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt
              FROM grievances
              WHERE created_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 11 MONTH), '%Y-%m-01')
              GROUP BY ym";
  $stmtMonth = $pdo->prepare($sqlMonth);
  $stmtMonth->execute();
  $rowsMonth = $stmtMonth->fetchAll(PDO::FETCH_ASSOC);
  $countsMap = [];
  foreach ($rowsMonth as $r) {
      $countsMap[$r['ym']] = (int)$r['cnt'];
  }
  $monthData = [];
  foreach ($monthKeys as $k) {
      $monthData[] = isset($countsMap[$k]) ? $countsMap[$k] : 0;
  }
  $chartLabelsJson = json_encode($monthLabels);
  $chartDataJson = json_encode($monthData);
  ?>
  <!DOCTYPE html>
  <html lang="en">
  <head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin Dashboard - KAARANAI</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <style>
    body { background-color: #f9fafb; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    .section-title { color: #2e7d32; font-weight: 700; margin-bottom: 12px; }
    .search-input { max-width: 420px; display:inline-block; }
    .badge-status { padding: .35rem .6rem; border-radius: .35rem; font-size: .85rem; }
    .badge-pending { background:#ffc107; color:#212529; }
    .badge-inprocess { background:#0d6efd; color:#fff; }
    .badge-resolved { background:#198754; color:#fff; }
    .top-actions { display:flex; gap:10px; align-items:center; justify-content:flex-end; }
    canvas { width:100% !important; height:320px !important; }
    #officerMap, #officerLocationMap { min-height:300px; width:100%; border: 1px solid #ccc; margin-bottom: 10px; }
  </style>
  </head>
  <body>
  <div class="container mt-4">

    <div class="d-flex justify-content-between align-items-start mb-3">
      <div>
        <h1 class="mb-0">Admin Dashboard</h1>
        <small class="text-muted">Manage users & grievances</small>
      </div>
      <div class="top-actions">
        <a href="?action=logout" class="btn btn-outline-secondary"><i class="fas fa-sign-out-alt me-1"></i>Logout</a>
      </div>
    </div>

    <?php if ($addOfficerSuccess): ?>
      <div class="alert alert-success"><?= esc($addOfficerSuccess); ?></div>
    <?php endif; ?>
    <?php if ($addOfficerError): ?>
      <div class="alert alert-danger"><?= $addOfficerError; ?></div>
    <?php endif; ?>

    <!-- Add New Officer Form -->
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="section-title">Add New Officer</h3>
        <form method="POST" novalidate>
          <input type="hidden" name="add_officer" value="1" />
          <div class="row g-3">
            <div class="col-md-4">
              <input class="form-control" name="username" placeholder="Username" required>
            </div>
            <div class="col-md-4">
              <input class="form-control" type="email" name="email" placeholder="Email" required>
            </div>
            <div class="col-md-4">
              <input class="form-control" type="password" name="password" placeholder="Password" required minlength="6">
            </div>
            <div class="col-md-3">
              <input class="form-control" name="first_name" placeholder="First Name" required>
            </div>
            <div class="col-md-3">
              <input class="form-control" name="last_name" placeholder="Last Name" required>
            </div>
            <div class="col-md-4">
              <input class="form-control" name="phone" placeholder="Phone (10-15 digits)" pattern="[0-9]{10,15}" required>
            </div>
            <div class="col-md-12 mt-3">
              <label class="form-label mb-2">Select Officer Location:</label>
              <div id="officerMap"></div>
              <div class="row mt-2">
                <div class="col-md-6">
                  <input type="text" id="latitude" name="latitude" class="form-control" readonly placeholder="Latitude" required>
                </div>
                <div class="col-md-6">
                  <input type="text" id="longitude" name="longitude" class="form-control" readonly placeholder="Longitude" required>
                </div>
              </div>
            </div>
            <div class="col-12">
              <button class="btn btn-success" type="submit"><i class="fas fa-user-plus me-2"></i>Add Officer</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Citizens Section -->
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="section-title">Citizens</h3>
        <form method="GET" class="mb-3 d-flex gap-2">
          <input type="text" name="search_citizen" class="form-control search-input" placeholder="Search Citizens..." value="<?= esc($_GET['search_citizen'] ?? '') ?>">
          <button class="btn btn-primary" type="submit">Search</button>
        </form>
        <?php if (count($citizens) === 0): ?>
          <p>No citizens found.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped table-bordered mb-0">
              <thead class="table-success">
                <tr>
                  <th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Phone</th><th>Created At</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($citizens as $c): ?>
                  <tr>
                    <td><?= esc($c['id']) ?></td>
                    <td><?= esc($c['username']) ?></td>
                    <td><?= esc($c['email']) ?></td>
                    <td><?= esc($c['first_name'] . ' ' . $c['last_name']) ?></td>
                    <td><?= esc($c['phone']) ?></td>
                    <td><?= esc($c['created_at']) ?></td>
                    <td>
                      <form method="POST" onsubmit="return confirm('Delete this citizen?');" style="display:inline;">
                        <input type="hidden" name="delete_citizen_id" value="<?= esc($c['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Delete Citizen">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Officer Locations Map -->
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="section-title">Officers Location Map</h3>
        <div id="officerLocationMap" style="height:400px; width:100%; border:1px solid #ccc;"></div>
      </div>
    </div>

    <!-- Officers Section -->
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="section-title">Officers</h3>
        <form method="GET" class="mb-3 d-flex gap-2">
          <input type="text" name="search_officer" class="form-control search-input" placeholder="Search Officers..." value="<?= esc($_GET['search_officer'] ?? '') ?>">
          <button class="btn btn-primary" type="submit">Search</button>
        </form>
        <?php if (count($officers) === 0): ?>
          <p>No officers found.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-striped table-bordered mb-0">
            <thead class="table-info">
                  <tr>
                    <th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Phone</th><th>Completed Tasks</th><th>Created At</th><th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($officers as $o): ?>
                  <tr>
                    <td><?= esc($o['id']) ?></td>
                    <td><?= esc($o['username']) ?></td>
                    <td><?= esc($o['email']) ?></td>
                    <td><?= esc($o['first_name'] . ' ' . $o['last_name']) ?></td>
                    <td><?= esc($o['phone']) ?></td>
                    <td><?= esc($o['completed_tasks']) ?></td>
                    <td><?= esc($o['created_at']) ?></td>
                    <td>
                      <form method="POST" onsubmit="return confirm('Delete this officer?');" style="display:inline;">
                        <input type="hidden" name="delete_officer_id" value="<?= esc($o['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Delete Officer">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Grievances Section -->
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="section-title">Grievances</h3>
        <form method="GET" class="mb-3 d-flex gap-2">
          <input type="text" name="search_grievance" class="form-control search-input" placeholder="Search Grievances..." value="<?= esc($_GET['search_grievance'] ?? '') ?>">
          <button class="btn btn-primary" type="submit">Search</button>
        </form>
        <!-- Pending -->
        <h5 class="mt-3">Pending <span class="badge bg-warning text-dark"><?= count($grievancesPending) ?></span></h5>
        <?php if (count($grievancesPending) === 0): ?>
          <p class="small text-muted">No pending grievances.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="table-warning">
                <tr>
                  <th>ID</th><th>Citizen</th><th>Full Name</th><th>Issue Type</th><th>Urgency</th><th>Assigned Officer ID</th><th>Created At</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($grievancesPending as $g): ?>
                  <tr>
                    <td><?= esc($g['id']) ?></td>
                    <td><?= esc($g['citizen_username']) ?></td>
                    <td><?= esc($g['full_name']) ?></td>
                    <td><?= esc(ucwords(str_replace('_', ' ', $g['grievance_type']))) ?></td>
                    <td><?= esc(ucfirst($g['urgency'])) ?></td>
                    <td><?= esc($g['assigned_officer'] ?: '-') ?></td>
                    <td><?= esc($g['created_at']) ?></td>
                    <td>
                      <form method="POST" onsubmit="return confirm('Delete this grievance?');" style="display:inline;">
                        <input type="hidden" name="delete_grievance_id" value="<?= esc($g['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Delete Grievance">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
        <!-- In Process -->
        <h5 class="mt-4">In Process <span class="badge bg-primary"><?= count($grievancesInProcess) ?></span></h5>
        <?php if (count($grievancesInProcess) === 0): ?>
          <p class="small text-muted">No in-process grievances.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="table-primary">
                <tr>
                  <th>ID</th><th>Citizen</th><th>Full Name</th><th>Issue Type</th><th>Urgency</th><th>Assigned Officer ID</th><th>Created At</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($grievancesInProcess as $g): ?>
                  <tr>
                    <td><?= esc($g['id']) ?></td>
                    <td><?= esc($g['citizen_username']) ?></td>
                    <td><?= esc($g['full_name']) ?></td>
                    <td><?= esc(ucwords(str_replace('_', ' ', $g['grievance_type']))) ?></td>
                    <td><?= esc(ucfirst($g['urgency'])) ?></td>
                    <td><?= esc($g['assigned_officer'] ?: '-') ?></td>
                    <td><?= esc($g['created_at']) ?></td>
                    <td>
                      <form method="POST" onsubmit="return confirm('Delete this grievance?');" style="display:inline;">
                        <input type="hidden" name="delete_grievance_id" value="<?= esc($g['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Delete Grievance">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
        <!-- Resolved -->
        <h5 class="mt-4">Resolved <span class="badge bg-success"><?= count($grievancesResolved) ?></span></h5>
        <?php if (count($grievancesResolved) === 0): ?>
          <p class="small text-muted">No resolved grievances.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-hover">
              <thead class="table-success">
                <tr>
                  <th>ID</th><th>Citizen</th><th>Full Name</th><th>Issue Type</th><th>Urgency</th><th>Assigned Officer ID</th><th>Created At</th><th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($grievancesResolved as $g): ?>
                  <tr>
                    <td><?= esc($g['id']) ?></td>
                    <td><?= esc($g['citizen_username']) ?></td>
                    <td><?= esc($g['full_name']) ?></td>
                    <td><?= esc(ucwords(str_replace('_', ' ', $g['grievance_type']))) ?></td>
                    <td><?= esc(ucfirst($g['urgency'])) ?></td>
                    <td><?= esc($g['assigned_officer'] ?: '-') ?></td>
                    <td><?= esc($g['created_at']) ?></td>
                    <td>
                      <form method="POST" onsubmit="return confirm('Delete this grievance?');" style="display:inline;">
                        <input type="hidden" name="delete_grievance_id" value="<?= esc($g['id']) ?>">
                        <button type="submit" class="btn btn-danger btn-sm" title="Delete Grievance">
                          <i class="fas fa-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Feedback Section -->
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="section-title">Feedback</h3>
        <?php if(empty($feedbackList)): ?>
          <p>No feedback available.</p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-bordered table-striped">
              <thead class="table-light">
                <tr>
                  <th>ID</th>
                  <th>User</th>
                  <th>Grievance ID</th>
                  <th>Assigned Officer id</th>
                  <th>Grievance Status</th>
                  <th>Feedback</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach($feedbackList as $fb): ?>
                  <tr>
                    <td><?= esc($fb['id']) ?></td>
                    <td><?= esc(trim(($fb['first_name'] ?? '') . ' ' . ($fb['last_name'] ?? '')) ?: $fb['user_name']) ?></td>
                    <td><?= esc($fb['grievance_id']) ?></td>
                    <td><?= esc($fb['assigned_officer']) ?></td>
                    <td><?= esc($fb['grievance_status']) ?></td>
                    <td><?= esc($fb['feedback_text']) ?></td>
                    <td><?= esc($fb['created_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Grievance counts chart (last 12 months) -->
    <div class="card mb-4">
      <div class="card-body">
        <h3 class="section-title">Grievances — Last 12 Months</h3>
        <p class="small text-muted">Monthly count of grievances submitted (oldest → newest).</p>
        <div style="max-width:1000px;">
          <canvas id="grievanceChart" width="1000" height="320" aria-label="Bar chart showing grievances per month" role="img"></canvas>
        </div>
        <div class="mt-2 text-muted small">
          Total (12 months): <strong><?= array_sum($monthData) ?></strong>
          <?php
            $maxVal = max($monthData);
            $maxIndex = array_search($maxVal, $monthData);
            if ($maxVal > 0) {
                echo " • Highest month: <strong>" . esc($monthLabels[$maxIndex]) . " ({$maxVal})</strong>";
            }
          ?>
        </div>
      </div>
    </div>

  </div> <!-- container -->

  <!-- JS: chart.js + leaflet + bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script>
    // Leaflet map for new Officer registration
    document.addEventListener("DOMContentLoaded", function() {
      // Add Officer registration Map
      if(document.getElementById('officerMap')) {
        var map = L.map('officerMap').setView([11.0168, 76.9558], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors'}).addTo(map);

        var marker;
        function setMarker(lat, lng) {
          if (marker) map.removeLayer(marker);
          marker = L.marker([lat, lng]).addTo(map);
          document.getElementById('latitude').value = lat.toFixed(6);
          document.getElementById('longitude').value = lng.toFixed(6);
        }
        map.on('click', function(e) {
          setMarker(e.latlng.lat, e.latlng.lng);
        });
        setMarker(11.0168, 76.9558); // Default marker
      }

      // Officer Location Map below citizen list
      if(document.getElementById('officerLocationMap')) {
        var officers = <?= $officerMarkersJson ?>;
        var omap = L.map('officerLocationMap').setView([11.0168,76.9558], 7);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors'}).addTo(omap);

        officers.forEach(function(o) {
          var marker = L.marker([o.lat, o.lng]).addTo(omap);
          marker.bindPopup('<b>'+o.name+'</b><br>Username: '+o.username+'<br>Phone: '+o.phone);
        });

        // Adjust map bounds to fit all markers
        if (officers.length > 0) {
          var group = new L.featureGroup(officers.map(o => L.marker([o.lat, o.lng])));
          omap.fitBounds(group.getBounds().pad(0.2));
        }
      }

      // Chart.js grievances chart
      const labels = <?= $chartLabelsJson ?>;
      const data = <?= $chartDataJson ?>;
      const ctx = document.getElementById('grievanceChart').getContext('2d');
      if (window._kaarnaiGrievanceChart instanceof Chart) window._kaarnaiGrievanceChart.destroy();
      window._kaarnaiGrievanceChart = new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Grievances',
            data: data,
            borderRadius: 6,
            barPercentage: 0.6,
            categoryPercentage: 0.7
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: (ctx) => `${ctx.parsed.y} grievances`
              }
            }
          },
          scales: {
            x: { ticks: { maxRotation: 25, minRotation: 0 }, grid: { display: false }},
            y: { beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Count'}}
          }
        }
      });
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  </body>
  </html>
