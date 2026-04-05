<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

function flash_set($key, $message) { $_SESSION[$key] = $message; }
function flash_get($key) {
    if (isset($_SESSION[$key])) { $v = $_SESSION[$key]; unset($_SESSION[$key]); return $v; } return null;
}
function esc($s) { return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8'); }

// Database connection
$host = 'localhost';
$dbname = 'kaarnai_db';
$user = 'root';
$pass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (Exception $e) {
    die("DB Connection failed: " . $e->getMessage());
}

// Ensure logged-in user ID is available
$user_id = $_SESSION['kaarnai_user']['id'] ?? null;
if (!$user_id) {
    die("Unauthorized access.");
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $grievanceType = $_POST['grievanceType'] ?? '';
    $latitude = $_POST['latitude'] ?? '';
    $longitude = $_POST['longitude'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $urgency = $_POST['urgency'] ?? '';
    $capturedImage = $_POST['capturedImage'] ?? '';

    // required: full name
    if (!$fullName) $errors[] = "Full Name is required.";

    // email OPTIONAL, but if provided must be valid
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "If provided, Email must be valid.";

    // phone OPTIONAL, but if provided must be 10 digits
    if ($phone && !preg_match('/^[0-9]{10}$/', $phone)) $errors[] = "If provided, Phone must be a valid 10-digit number.";

    if (!$grievanceType) $errors[] = "Please select grievance type.";
    if (!$latitude || !$longitude) $errors[] = "Please select a location on the map.";

    // description is now OPTIONAL — removed required check

    if (!$urgency) $errors[] = "Please select urgency level.";

    // require at least one evidence source (upload or capture)
    $hasUploadedFiles = !empty($_FILES['photos']['name'][0]);
    if (!$hasUploadedFiles && !$capturedImage) {
        $errors[] = "Please upload a photo or capture a photo with location overlay.";
    }

    // Handle regular file uploads
    $uploadedFiles = [];
    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

    if (!empty($_FILES['photos']['name'][0])) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (count(array_filter($_FILES['photos']['name'])) > 5) {
            $errors[] = "Maximum 5 images allowed.";
        } else {
            for ($i = 0; $i < count($_FILES['photos']['name']); $i++) {
                if (empty($_FILES['photos']['name'][$i])) continue;
                $fileTmp = $_FILES['photos']['tmp_name'][$i];
                $fileName = basename($_FILES['photos']['name'][$i]);
                $fileSize = $_FILES['photos']['size'][$i];
                $fileType = $_FILES['photos']['type'][$i];

                if (!in_array($fileType, $allowedTypes)) {
                    $errors[] = "File {$fileName} is not a supported image type.";
                    continue;
                }
                if ($fileSize > 2 * 1024 * 1024) {
                    $errors[] = "File {$fileName} exceeds 2MB size limit.";
                    continue;
                }
                // safe name
                $ext = pathinfo($fileName, PATHINFO_EXTENSION) ?: 'jpg';
                $safeName = time() . '_' . bin2hex(random_bytes(5)) . '.' . preg_replace('/[^a-zA-Z0-9]/', '', $ext);
                $targetFile = $uploadDir . $safeName;
                if (move_uploaded_file($fileTmp, $targetFile)) {
                    $uploadedFiles[] = $safeName;
                } else {
                    $errors[] = "Failed to upload {$fileName}.";
                }
            }
        }
    }

    // Save the captured image (base64) into uploads and add to uploadedFiles so it appears in photos column
    $savedImageName = null;
    if ($capturedImage) {
        if (preg_match('/^data:image\/(\w+);base64,/', $capturedImage, $type)) {
            $imageData = substr($capturedImage, strpos($capturedImage, ',') + 1);
            $imageType = strtolower($type[1]); // png, jpeg, etc.
            // normalize typedefs
            if ($imageType === 'jpeg') $imageType = 'jpg';
            if (!in_array($imageType, ['jpg', 'png', 'gif', 'webp'])) {
                $errors[] = "Captured image must be jpg, png, gif or webp format.";
            } else {
                $imageData = base64_decode($imageData);
                if ($imageData === false) {
                    $errors[] = "Failed to decode captured image data.";
                } else {
                    $savedImageName = time() . '_captured_' . bin2hex(random_bytes(5)) . '.' . $imageType;
                    $filePath = $uploadDir . $savedImageName;
                    if (file_put_contents($filePath, $imageData) === false) {
                        $errors[] = "Failed to save captured image.";
                    } else {
                        // push into uploadedFiles so photos column includes it
                        $uploadedFiles[] = $savedImageName;
                    }
                }
            }
        } else {
            $errors[] = "Invalid captured image format.";
        }
    }

    if (empty($errors)) {
        try {
            // photos column: comma-separated filenames (regular uploads + captured image saved above)
            $photosStr = !empty($uploadedFiles) ? implode(',', $uploadedFiles) : null;

            $stmt = $pdo->prepare("INSERT INTO grievances 
                (user_id, full_name, email, phone, grievance_type, latitude, longitude, description, urgency, photos, assigned_officer, created_at) 
                VALUES (:user_id, :full_name, :email, :phone, :grievance_type, :latitude, :longitude, :description, :urgency, :photos, NULL, NOW())");

            $stmt->execute([
                'user_id' => $user_id,
                'full_name' => $fullName,
                'email'   => $email !== '' ? $email : '',
                'phone'         => $phone !== '' ? $phone : '',
                'grievance_type'=> $grievanceType,
                'latitude'      => $latitude,
                'longitude'     => $longitude,
                'description'   => $description !== '' ? $description : '',
                'urgency' => $urgency,
                'photos' => $photosStr
            ]);

            flash_set('success_message', 'Your grievance has been submitted successfully!');
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$success = flash_get('success_message');
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Report Tree Grievance with Camera and Location Overlay</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
<link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet" />
<style>
  :root { --k-deep:#0b3d2e; --k-mid:#1f6f52; --k-accent:#2ecc71; --k-bg:#f4fbf7; --muted:#6b7d73; --shadow:0 6px 20px rgba(13,56,40,0.08); }
  body { background: linear-gradient(180deg, var(--k-bg) 0%, #ecf9f2 100%); font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, Arial; color: var(--k-deep); padding: 28px 12px; }
  .page-wrapper { min-height: 100vh; display: flex; justify-content: center; align-items: flex-start; padding-top: 28px; padding-bottom: 28px; }
  .form-section { background: #ffffff; border-radius: 14px; padding: 30px; box-shadow: var(--shadow); border: 1px solid rgba(31,111,82,0.08); width: 100%; max-width: 900px; }
  #map{ height:320px; border-radius:10px; border:1px solid rgba(31,111,82,0.12); box-shadow:0 6px 18px rgba(31,111,82,0.06); margin-bottom:10px; }
  input[type=file].form-control { border:1px dashed rgba(31,111,82,0.25); background:linear-gradient(90deg, rgba(46,204,113,0.08), transparent); }
  #preview { width:100%; max-width:640px; border-radius:10px; border:1px solid #ccc; background:#000; }
  #canvas { display:none; }
</style>
</head>
<body>
<div class="page-wrapper">
  <div class="form-section">
    <h2 class="section-title text-center">Report Tree Grievance</h2>
    <p class="text-center text-muted">Help us protect the green cover by reporting tree-related issues</p>

    <?php if ($success): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        <h5><i class="fas fa-check-circle me-2"></i>Success!</h5>
        <?= $success ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <?php if ($errors): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <h5><i class="fas fa-exclamation-triangle me-2"></i>Error!</h5>
        <?= implode('<br>', array_map('esc', $errors)) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <form id="grievanceForm" action="<?= esc($_SERVER['PHP_SELF']); ?>" method="POST" enctype="multipart/form-data" novalidate>
      <div class="mb-4">
        <h5 class="mb-3"><i class="fas fa-user me-2"></i>Personal Information</h5>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Full Name *</label>
            <input type="text" id="fullName" name="fullName" class="form-control" required value="<?= esc($_POST['fullName'] ?? '') ?>">
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Email Address</label>
            <!-- Email is OPTIONAL -->
            <input type="email" id="email" name="email" class="form-control" value="<?= esc($_POST['email'] ?? '') ?>">
          </div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Phone Number</label>
            <!-- Phone is OPTIONAL -->
            <input type="tel" id="phone" name="phone" class="form-control" placeholder="10-digit mobile" value="<?= esc($_POST['phone'] ?? '') ?>">
          </div>
        </div>
      </div>

      <div class="mb-4">
        <h5 class="mb-3"><i class="fas fa-tree me-2"></i>Grievance Details</h5>
        <div class="mb-3">
          <label class="form-label">Type of Issue *</label>
          <select id="grievanceType" name="grievanceType" class="form-select" required>
            <option value="">Select Issue Type</option>
            <option value="illegal_cutting" <?= (($_POST['grievanceType'] ?? '') === 'illegal_cutting') ? 'selected' : '' ?>>Illegal Tree Cutting</option>
            <option value="disease" <?= (($_POST['grievanceType'] ?? '') === 'disease') ? 'selected' : '' ?>>Tree Disease/Infestation</option>
            <option value="overgrown" <?= (($_POST['grievanceType'] ?? '') === 'overgrown') ? 'selected' : '' ?>>Overgrown/Branches Blocking</option>
            <option value="fallen_tree" <?= (($_POST['grievanceType'] ?? '') === 'fallen_tree') ? 'selected' : '' ?>>Fallen Tree</option>
            <option value="damaged_tree" <?= (($_POST['grievanceType'] ?? '') === 'damaged_tree') ? 'selected' : '' ?>>Damaged Tree</option>
            <option value="new_plantation" <?= (($_POST['grievanceType'] ?? '') === 'new_plantation') ? 'selected' : '' ?>>Request for New Plantation</option>
            <option value="other" <?= (($_POST['grievanceType'] ?? '') === 'other') ? 'selected' : '' ?>>Other</option>
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">Location (select on map) *</label>
          <div id="map"></div>
          <div class="d-flex align-items-center gap-2 mb-2">
            <button type="button" id="btnLocate" class="btn btn-sm btn-outline-primary">
              <i class="fas fa-location-arrow me-1"></i>Use my location
            </button>
            <small class="form-text">Map tries to auto-detect your location (requires HTTPS). Drag the marker or click the map to adjust.</small>
          </div>
          <input type="hidden" id="latitude" name="latitude" value="<?= esc($_POST['latitude'] ?? '') ?>" required>
          <input type="hidden" id="longitude" name="longitude" value="<?= esc($_POST['longitude'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
          <label for="description" class="form-label">Detailed Description</label>
          <!-- Description is OPTIONAL: removed required attribute -->
          <textarea id="description" name="description" class="form-control" rows="4" placeholder="Please describe the issue in detail..."><?= esc($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
          <label for="urgency" class="form-label">Urgency Level *</label>
          <select id="urgency" name="urgency" class="form-select" required>
            <option value="low" <?= (($_POST['urgency'] ?? '') === 'low') ? 'selected' : '' ?>>Low - Can be addressed in routine</option>
            <option value="medium" <?= (($_POST['urgency'] ?? '') === 'medium') ? 'selected' : '' ?>>Medium - Needs attention within a week</option>
            <option value="high" <?= (($_POST['urgency'] ?? '') === 'high') ? 'selected' : '' ?>>High - Requires immediate attention</option>
            <option value="emergency" <?= (($_POST['urgency'] ?? '') === 'emergency') ? 'selected' : '' ?>>Emergency - Critical situation</option>
          </select>
        </div>
      </div>

      <div class="mb-4">
        <h5 class="mb-3"><i class="fas fa-camera me-2"></i>Evidence</h5>

        <div class="mb-3">
          <label for="photos" class="form-label">Upload Photos (must be geotag, max 5)</label>
          <input type="file" id="photos" name="photos[]" class="form-control" accept="image/*" multiple>
          <div class="form-text">You can upload multiple photos (Max 5 images, 2MB each)</div>
        </div>

        <div class="mb-3">
          <label>Capture Photo with Location</label>
          <div class="mb-2">
            <button type="button" id="openCameraBtn" class="btn btn-outline-primary">Open Camera</button>
            <button type="button" id="closeCameraBtn" class="btn btn-secondary d-none">Close Camera</button>
            <button type="button" id="captureBtn" class="btn btn-primary ms-2" disabled>Capture Photo with Location</button>
            <div class="form-text mt-2">Click <strong>Open Camera</strong> to start camera. Location will be stamped on the image corner.</div>
          </div>

          <video id="preview" autoplay muted playsinline style="display:none; width:100%; max-width:640px; border-radius:8px; border:1px solid #ddd; background:#000;"></video>
          <canvas id="canvas"></canvas>

          <!-- Removed required attribute so camera is NOT mandatory -->
          <input type="hidden" id="capturedImage" name="capturedImage">
          <input type="hidden" id="geotag_latitude" name="geotag_latitude">
          <input type="hidden" id="geotag_longitude" name="geotag_longitude">
        </div>
      </div>

      <div class="d-grid gap-2">
        <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-paper-plane me-2"></i>Submit Grievance</button>
        <a href="citizen_dashboard.php" class="btn btn-outline-primary btn-lg"><i class="fas fa-home me-2"></i>Back to Home</a>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  // Map setup (same as before)
  var defaultCenter = [20.5937, 78.9629];
  var map = L.map('map').setView(defaultCenter, 5);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap contributors'
  }).addTo(map);

  var marker = null;
  function updateInputs(lat, lng) {
    var latEl = document.getElementById('latitude');
    var lngEl = document.getElementById('longitude');
    if (latEl) latEl.value = Number(lat).toFixed(6);
    if (lngEl) lngEl.value = Number(lng).toFixed(6);
  }

  map.on('click', function(e) {
    if (!marker) {
      marker = L.marker(e.latlng, {draggable: true}).addTo(map);
      marker.on('dragend', function(e) {
        var pos = e.target.getLatLng();
        updateInputs(pos.lat, pos.lng);
      });
    } else {
      marker.setLatLng(e.latlng);
    }
    updateInputs(e.latlng.lat, e.latlng.lng);
  });

  map.locate({setView: true, maxZoom: 16});
  map.on('locationfound', function(e) {
    if (!marker) {
      marker = L.marker(e.latlng, {draggable: true}).addTo(map);
      marker.on('dragend', function(e) {
        var pos = e.target.getLatLng();
        updateInputs(pos.lat, pos.lng);
      });
    } else {
      marker.setLatLng(e.latlng);
    }
    updateInputs(e.latlng.lat, e.latlng.lng);
  });
  map.on('locationerror', function() {
    updateInputs(defaultCenter[0], defaultCenter[1]);
  });

  var btnLocate = document.getElementById('btnLocate');
  if (btnLocate) {
    btnLocate.addEventListener('click', function() {
      var self = this;
      self.disabled = true;
      self.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Locating...';
      if (!navigator.geolocation) {
        alert('Geolocation is not supported by your browser.');
        self.disabled = false;
        self.innerHTML = '<i class="fas fa-location-arrow me-1"></i>Use my location';
        return;
      }
      navigator.geolocation.getCurrentPosition(function(pos) {
        map.setView([pos.coords.latitude, pos.coords.longitude], 16);
        if (!marker) {
          marker = L.marker([pos.coords.latitude, pos.coords.longitude], {draggable: true}).addTo(map);
          marker.on('dragend', function(e) {
            var pos = e.target.getLatLng();
            updateInputs(pos.lat, pos.lng);
          });
        } else {
          marker.setLatLng([pos.coords.latitude, pos.coords.longitude]);
        }
        updateInputs(pos.coords.latitude, pos.coords.longitude);
        self.disabled = false;
        self.innerHTML = '<i class="fas fa-location-arrow me-1"></i>Use my location';
      }, function() {
        alert('Unable to retrieve your location.');
        self.disabled = false;
        self.innerHTML = '<i class="fas fa-location-arrow me-1"></i>Use my location';
      });
    });
  }

  // Form validation for phone and photos
  var form = document.getElementById('grievanceForm');
  form.addEventListener('submit', function(e) {
    var phone = (document.getElementById('phone') || {}).value || '';
    var phoneRegex = /^[0-9]{10}$/;
    // Only validate phone if user entered something
    if (phone.trim().length > 0 && !phoneRegex.test(phone.trim())) {
      e.preventDefault();
      alert('Please enter a valid 10-digit phone number if you provided one.');
      return;
    }
    var lat = (document.getElementById('latitude') || {}).value || '';
    var lng = (document.getElementById('longitude') || {}).value || '';
    if (!lat || !lng) {
      e.preventDefault();
      alert('Please select a location on the map.');
      return;
    }
    var photos = document.getElementById('photos');
    if (photos && photos.files.length > 0) {
      if (photos.files.length > 5) { e.preventDefault(); alert('Maximum 5 images allowed.'); return; }
      for (var i = 0; i < photos.files.length; i++) {
        if (photos.files[i].size > 2 * 1024 * 1024) { e.preventDefault(); alert('Each image must be less than 2MB.'); return; }
      }
    }
    var capturedImg = document.getElementById('capturedImage');
    if ((!photos || photos.files.length === 0) && !capturedImg.value) {
      e.preventDefault();
      alert('Please upload a photo or capture a photo with location overlay.');
      return;
    }

  });

  // Camera controls - start only when user clicks Open Camera
  const openCameraBtn = document.getElementById('openCameraBtn');
  const closeCameraBtn = document.getElementById('closeCameraBtn');
  const captureBtn = document.getElementById('captureBtn');
  const preview = document.getElementById('preview');
  const canvas = document.getElementById('canvas');
  const capturedImageInput = document.getElementById('capturedImage');
  const geoLatInput = document.getElementById('geotag_latitude');
  const geoLngInput = document.getElementById('geotag_longitude');

  let stream = null;
  let lastKnownLat = null, lastKnownLng = null;

  // start camera when user clicks
  openCameraBtn.addEventListener('click', async function() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      alert('Camera API not supported in this browser.');
      return;
    }
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
      preview.srcObject = stream;
      preview.style.display = 'block';
      openCameraBtn.classList.add('d-none');
      closeCameraBtn.classList.remove('d-none');
      captureBtn.disabled = false;
      // update location when camera opens
      updateCurrentLocation();
    } catch (err) {
      alert('Could not access camera: ' + err.message);
    }
  });

  closeCameraBtn.addEventListener('click', function() {
    if (stream) {
      stream.getTracks().forEach(t => t.stop());
      stream = null;
    }
    preview.style.display = 'none';
    openCameraBtn.classList.remove('d-none');
    closeCameraBtn.classList.add('d-none');
    captureBtn.disabled = true;
  });

  function updateCurrentLocation() {
    if (!navigator.geolocation) {
      lastKnownLat = null;
      lastKnownLng = null;
      return;
    }
    navigator.geolocation.getCurrentPosition(function(pos) {
      lastKnownLat = pos.coords.latitude.toFixed(6);
      lastKnownLng = pos.coords.longitude.toFixed(6);
      geoLatInput.value = lastKnownLat;
      geoLngInput.value = lastKnownLng;
    }, function() {
      // ignore failures here; user will be prompted again when capturing
      lastKnownLat = null;
      lastKnownLng = null;
    }, { enableHighAccuracy: true, timeout: 8000 });
  }

  // Capture event: draw video into canvas and overlay geotag at bottom-right corner,
  // then encode to base64 and set hidden input.
  captureBtn.addEventListener('click', async function() {
    // refresh location before capture
    await new Promise((res) => {
      if (!navigator.geolocation) { res(); return; }
      navigator.geolocation.getCurrentPosition(function(pos) {
        lastKnownLat = pos.coords.latitude.toFixed(6);
        lastKnownLng = pos.coords.longitude.toFixed(6);
        geoLatInput.value = lastKnownLat;
        geoLngInput.value = lastKnownLng;
        res();
      }, function() { res(); }, { enableHighAccuracy: true, timeout: 8000 });
    });

    if (!lastKnownLat || !lastKnownLng) {
      if (!confirm('Location not available at capture time. Continue and save image without a location stamp?')) {
        return;
      }
    }

    // ensure preview has dimensions
    const vw = preview.videoWidth || 1280;
    const vh = preview.videoHeight || 720;
    canvas.width = vw;
    canvas.height = vh;
    const ctx = canvas.getContext('2d');

    // draw image
    ctx.drawImage(preview, 0, 0, vw, vh);

    // prepare geotext
    const text = (lastKnownLat && lastKnownLng) ? `Lat: ${lastKnownLat}  Lng: ${lastKnownLng}` : 'Location: unavailable';
    const timestamp = new Date().toLocaleString();

    // draw semi-transparent label box in bottom-right
    ctx.font = `${Math.round(Math.max(14, vw * 0.02))}px Arial`;
    ctx.textBaseline = 'bottom';
    const padding = 8;
    const textLine1 = text;
    const textLine2 = timestamp;
    const metrics1 = ctx.measureText(textLine1);
    const metrics2 = ctx.measureText(textLine2);
    const boxWidth = Math.max(metrics1.width, metrics2.width) + padding * 2;
    const boxHeight = (Math.round(vw * 0.02) + 6) * 2 + padding;
    // position bottom-right with margin
    const margin = 12;
    const boxX = vw - boxWidth - margin;
    const boxY = vh - boxHeight - margin;

    // draw rounded rectangle background
    ctx.fillStyle = 'rgba(0,0,0,0.45)';
    const r = 6;
    roundRect(ctx, boxX, boxY, boxWidth, boxHeight, r, true, false);

    // draw text in white
    ctx.fillStyle = 'rgba(255,255,255,0.95)';
    ctx.fillText(textLine1, boxX + padding, boxY + (boxHeight / 2) - 6 + (Math.round(vw * 0.02) / 2));
    ctx.fillText(textLine2, boxX + padding, boxY + boxHeight - padding);

    // convert to base64 (png)
    const dataUrl = canvas.toDataURL('image/png', 0.9);
    capturedImageInput.value = dataUrl;

    // stop camera automatically after capture (optional)
    if (stream) {
      stream.getTracks().forEach(t => t.stop());
      stream = null;
      preview.style.display = 'none';
      openCameraBtn.classList.remove('d-none');
      closeCameraBtn.classList.add('d-none');
      captureBtn.disabled = true;
    }

    alert('Photo captured with location overlay. Now submit the form to save.');
  });

  // helper: rounded rect
  function roundRect(ctx, x, y, width, height, radius, fill, stroke) {
    if (typeof stroke === 'undefined') { stroke = true; }
    if (typeof radius === 'undefined') { radius = 5; }
    if (typeof radius === 'number') { radius = {tl: radius, tr: radius, br: radius, bl: radius}; }
    else { var defaultRadius = {tl: 0, tr: 0, br: 0, bl: 0}; for (var side in defaultRadius) radius[side] = radius[side] || defaultRadius[side]; }
    ctx.beginPath();
    ctx.moveTo(x + radius.tl, y);
    ctx.lineTo(x + width - radius.tr, y);
    ctx.quadraticCurveTo(x + width, y, x + width, y + radius.tr);
    ctx.lineTo(x + width, y + height - radius.br);
    ctx.quadraticCurveTo(x + width, y + height, x + width - radius.br, y + height);
    ctx.lineTo(x + radius.bl, y + height);
    ctx.quadraticCurveTo(x, y + height, x, y + height - radius.bl);
    ctx.lineTo(x, y + radius.tl);
    ctx.quadraticCurveTo(x, y, x + radius.tl, y);
    ctx.closePath();
    if (fill) ctx.fill();
    if (stroke) ctx.stroke();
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
