<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Ensure user is logged in as officer
if (!isset($_SESSION['kaarnai_user']) || ($_SESSION['kaarnai_user']['user_type'] ?? '') !== 'officer') {
    header('Location: index.php');
    exit;
}

$officerName = htmlspecialchars($_SESSION['kaarnai_user']['first_name'] . ' ' . $_SESSION['kaarnai_user']['last_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Officer Profile - Kaarnai</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />

<style>
  body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f6f7; }
  .container { max-width: 800px; margin: 40px auto; }
  .user-avatar { width: 80px; height: 80px; border-radius: 50%; background: #4caf50; color: white; font-weight: 700; display: flex; justify-content: center; align-items: center; font-size: 2rem; margin-bottom: 20px; }
  .profile-info p { font-size: 1.1rem; }
  table { margin-top: 20px; }
  th, td { vertical-align: middle !important; }
  .loading { color: #6c757d; }
  .err { color: #c92a2a; }
</style>
</head>
<body>
<div class="container bg-white p-4 rounded shadow">

  <div class="d-flex flex-column align-items-center">
    <div class="user-avatar" id="avatar"><?php echo strtoupper(substr($officerName, 0, 1)); ?></div>
    <h2 id="profile-name"><?php echo $officerName; ?></h2>
  </div>

  <div class="profile-info mt-4">
    <p><strong>Email:</strong> <span id="profile-email" class="loading">Loading...</span></p>
    <p><strong>Phone:</strong> <span id="profile-phone" class="loading">Loading...</span></p>
    <p><strong>Completed Tasks:</strong> <span id="profile-completed" class="loading">Loading...</span></p>
    
  </div>

  <!-- Completed Tasks Details Table -->
  <h4 class="mt-5">Completed Tasks Details</h4>
  <div id="completed-tasks-container">
    <p class="loading">Loading completed tasks details...</p>
  </div>

  <div class="mt-4">
    <a href="officer_dashboard.php" class="btn btn-success"><i class="fa fa-arrow-left me-2"></i>Back to Dashboard</a>
    <a href="index.php?action=logout" class="btn btn-outline-danger"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
  </div>

</div>


<!-- bootstrap bundle (needed for modal) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* helpers */
function escapeHtml(s) {
  if (s === null || s === undefined) return '';
  return String(s).replace(/[&<>"']/g, m => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

/* load profile and completed tasks */
async function loadProfile() {
  const emailEl = document.getElementById('profile-email');
  const phoneEl = document.getElementById('profile-phone');
  const completedEl = document.getElementById('profile-completed');

  try {
    const res = await fetch('officer_dashboard.php?api=profile', {
      credentials: 'include',
      headers: { 'Accept': 'application/json' }
    });

    if (res.status === 401) {
      // not authorized -> redirect to login
      window.location.href = 'index.php';
      return;
    }

    if (!res.ok) throw new Error('Profile fetch failed: ' + res.status);

    let p;
    try {
      p = await res.json();
    } catch (err) {
      throw new Error('Invalid JSON from profile endpoint');
    }

    document.getElementById('profile-name').textContent = p.name || document.getElementById('profile-name').textContent;
    emailEl.textContent = p.email || 'Not provided';
    phoneEl.textContent = p.phone || 'Not provided';
    if (typeof p.completed_tasks === 'number') completedEl.textContent = p.completed_tasks;

    // avatar
    const avatar = document.getElementById('avatar');
    if (p.name) {
      const initials = p.name.split(' ').map(n => n[0] || '').join('').substring(0, 2).toUpperCase();
      avatar.textContent = initials || avatar.textContent;
    }

  } catch (err) {
    console.error('Error loading profile:', err);
    emailEl.textContent = 'Error loading profile';
    phoneEl.textContent = '-';
    completedEl.textContent = '-';
  }
}

/* load completed tasks: try filtered endpoint then fallback to assigned_officer=me (never fetch all resolved) */
async function loadCompletedTasksDetails() {
  const container = document.getElementById('completed-tasks-container');
  const completedEl = document.getElementById('profile-completed');
  container.innerHTML = '<p class="loading">Loading completed tasks details...</p>';

  try {
    // 1) Preferred: endpoint that filters by session user (server-side)
    let res = await fetch('officer_dashboard.php?api=completed_grievances', {
      credentials: 'include',
      headers: { 'Accept': 'application/json' }
    });

    if (res.ok) {
      const tasks = await res.json().catch(() => null);
      if (Array.isArray(tasks) && tasks.length > 0) {
        renderTasksTable(tasks);
        completedEl.textContent = tasks.length;
        return;
      }
      // if empty -> continue to next step
    } else {
      console.warn('completed_grievances returned', res.status);
    }

    // 2) Strong fallback: ask grievances API but explicitly request assigned_officer=me
    res = await fetch('officer_dashboard.php?api=grievances&status=Resolved&assigned_officer=me', {
      credentials: 'include',
      headers: { 'Accept': 'application/json' }
    });

    if (res.status === 401) {
      window.location.href = 'index.php';
      return;
    }

    if (!res.ok) {
      console.warn('grievances (filtered) returned', res.status);
      throw new Error('Failed to fetch resolved grievances filtered by officer');
    }

    const filtered = await res.json().catch(() => null);
    if (Array.isArray(filtered) && filtered.length > 0) {
      renderTasksTable(filtered);
      completedEl.textContent = filtered.length;
      return;
    }

    // 3) Nothing returned from either filtered endpoint — show friendly message
    container.innerHTML = '<p class="text-muted">No completed tasks assigned to you were found.</p>';
    completedEl.textContent = '0';

  } catch (err) {
    console.error('Error loading completed tasks details (filtered):', err);
    container.innerHTML = '<p class="err">Failed to load completed tasks details.</p>';
    completedEl.textContent = '0';
  }
}

/* render table */
function renderTasksTable(tasks) {
  const container = document.getElementById('completed-tasks-container');
  if (!Array.isArray(tasks) || tasks.length === 0) {
    container.innerHTML = '<p class="text-muted">No completed tasks to show.</p>';
    return;
  }

  let html = `<div class="table-responsive"><table class="table table-bordered table-striped">
    <thead class="table-success">
      <tr>
        <th>ID</th>
        <th>Grievance Type</th>
        <th>Description</th>
        <th>Urgency</th>
        <th>Resolved At</th>
        <th>Details</th>
      </tr>
    </thead>
    <tbody>`;

  tasks.forEach(task => {
    const resolvedAt = task.updated_at || task.created_at || '';
    const desc = (task.description || '').length > 140 ? (task.description.slice(0, 137) + '...') : (task.description || '');
    html += `<tr>
      <td>${escapeHtml(task.id)}</td>
      <td>${escapeHtml(task.grievance_type)}</td>
      <td>${escapeHtml(desc)}</td>
      <td>${escapeHtml(task.urgency || '')}</td>
      <td>${escapeHtml(resolvedAt)}</td>
      <td><a href="grievance_details.php?id=${encodeURIComponent(task.id)}" class="btn btn-sm btn-primary">View</a></td>
    </tr>`;
  });

  html += '</tbody></table></div>';
  container.innerHTML = html;
}

/* handle change password submission
   Important: parse JSON even if res.ok is false, then show server message.
*/


/* wire everything on DOM ready */
document.addEventListener('DOMContentLoaded', () => {
  loadProfile();
  loadCompletedTasksDetails();

  const changeForm = document.getElementById('changePasswordForm');
  if (changeForm) changeForm.addEventListener('submit', handleChangePasswordSubmit);
});
</script>

</body>
</html>
