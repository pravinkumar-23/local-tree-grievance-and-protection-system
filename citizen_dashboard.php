<?php
session_start();

if (!isset($_SESSION['kaarnai_user']) || $_SESSION['kaarnai_user']['user_type'] !== 'citizen') {
    header("Location: index.php");
    exit;
}

$page = isset($_GET['page']) ? $_GET['page'] : 'home';
$valid_pages = ['home', 'grievance', 'track', 'feedback'];
if (!in_array($page, $valid_pages)) {
    $page = 'home';
}

function setActive($currentPage, $linkName) {
    return $currentPage === $linkName ? 'active' : '';
}

function flash_get($key) {
    if (isset($_SESSION[$key])) {
        $value = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $value;
    }
    return null;
}

$user = $_SESSION['kaarnai_user'];

$global_success = flash_get('success_message');
$global_error = flash_get('error_message');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>KAARNAI Citizen Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
:root{
    --primary-green: #2e7d32;
    --light-green: #4caf50;
    --dark-green: #123b14;
    --muted: #6b7280;
    --bg: #f7faf9;
    --card-radius: 12px;
}

/* Base */
*{box-sizing:border-box}
html { scroll-behavior: smooth; font-size: 16px; }
body {
    font-family: "Inter", "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    background-color: var(--bg);
    color: #0f1724;
    margin: 0;
    min-height: 100vh;
}

/* Topbar */
.topbar {
    position: sticky;
    top: 0;
    width: 100%;
    background: linear-gradient(135deg, var(--primary-green), var(--light-green));
    color: #fff;
    padding: 14px 20px;
    display:flex;
    align-items:center;
    gap:18px;
    justify-content:space-between;
    z-index:1050;
    box-shadow: 0 6px 18px rgba(16,78,20,0.12);
}
.topbar .left {
    display:flex;
    align-items:center;
    gap:12px;
}
.topbar .brand {
    font-weight:800;
    font-size:1.15rem;
    letter-spacing:0.4px;
}
.topbar .actions { display:flex; align-items:center; gap:12px; }

/* Sidebar */
.sidebar {
    position: fixed;
    top: 64px;
    left: 0;
    bottom: 0;
    width: 260px;
    background: #ffffff;
    border-right: 1px solid #e6edf1;
    padding: 28px 12px;
    overflow-y:auto;
    box-shadow: 6px 0 20px -12px rgba(0,0,0,0.06);
    z-index:100;
}
.sidebar .nav-link {
    display:flex;
    align-items:center;
    gap:12px;
    color:var(--primary-green);
    font-weight:700;
    padding:12px 18px;
    border-radius:10px;
    margin-bottom:10px;
    font-size:1.02rem;
    transition: all .16s ease;
    text-decoration:none;
}
.sidebar .nav-link i { width:20px; text-align:center; color:var(--light-green); }
.sidebar .nav-link:hover { background: rgba(76,175,80,0.12); transform: translateX(4px); color:var(--dark-green); }
.sidebar .nav-link.active { background: linear-gradient(90deg, rgba(46,125,50,0.12), rgba(76,175,80,0.06)); border-left:4px solid var(--light-green); color:var(--dark-green); }

/* Main content area */
#content-area {
    margin-left: 260px;
    padding: 42px 36px 120px;
    max-width: 1100px;
    transition: margin .2s ease;
}
.section-title {
    color: var(--dark-green);
    font-size: 2.1rem;
    margin-bottom: 18px;
    font-weight:800;
    letter-spacing:0.2px;
}

/* Card */
.card {
    background: #fff;
    border-radius: var(--card-radius);
    padding: 1.6rem;
    margin-bottom: 28px;
    box-shadow: 0 8px 30px rgba(12,45,12,0.04);
}
.card h4 { font-size:1.25rem; color:var(--primary-green); margin-bottom:8px; }

/* Workflow / steps */
.workflow-grid {
    display:grid;
    grid-template-columns: repeat(2, 1fr);
    gap:18px;
}
.workflow-step {
    background: linear-gradient(180deg, #fff, #fbfffb);
    border-left: 6px solid var(--light-green);
    padding: 20px;
    border-radius:10px;
    box-shadow: 0 6px 18px rgba(12,35,12,0.04);
}
.workflow-step h5 { font-size:1.05rem; margin-bottom:8px; color:var(--dark-green); font-weight:800; }
.workflow-step p { margin:0; color:#21313a; line-height:1.55; font-size:1rem; }

/* Key features list */
.features {
    display:flex;
    gap:14px;
    flex-wrap:wrap;
}
.feature {
    flex: 1 1 220px;
    background: #fff;
    padding:14px;
    border-radius:10px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.04);
}
.feature h6 { margin:0 0 6px 0; color:var(--primary-green); font-weight:800; }
.feature p { margin:0; color:var(--muted); }

/* Recent actions table */
.recent-actions table { width:100%; border-collapse:collapse; }
.recent-actions th, .recent-actions td { padding:10px 12px; border-bottom:1px solid #eef3f5; text-align:left; font-size:0.98rem; }
.recent-actions th { color:var(--muted); font-weight:700; font-size:0.95rem; }

/* FAQ */
.faq-item { margin-bottom:10px; }
.faq-item summary { font-weight:700; cursor:pointer; margin-bottom:6px; font-size:1rem; color:var(--dark-green); }
.faq-item p { margin:0; color:var(--muted); }

/* Alerts global */
.message-global { max-width: 1100px; margin: 18px auto; font-size:1rem; }

/* Footer */
.footer {
    background: linear-gradient(90deg, var(--dark-green), #11421a);
    color: #e6f7ea;
    padding: 32px 18px;
    margin-top:40px;
}
.footer .container { display:flex; gap:20px; flex-wrap:wrap; align-items:flex-start; justify-content:space-between; }
.footer .col { flex: 1 1 260px; min-width:220px; }
.footer h5 { color:#e9ffef; margin-bottom:8px; }
.footer p, .footer a { color:#d7f1d7; text-decoration:none; }
.footer .social a { display:inline-block; margin-right:10px; padding:8px; border-radius:8px; background: rgba(255,255,255,0.03); color:#d7f1d7; text-decoration:none; }

/* Contact form small */
.contact-form input, .contact-form textarea {
    width:100%;
    padding:10px 12px;
    border-radius:8px;
    border:1px solid #e6f0ea;
    margin-bottom:10px;
    background:#fff;
}
.contact-form button { padding:10px 14px; border-radius:8px; border:none; background:var(--light-green); color:#082207; font-weight:700; }

/* Responsive */
@media (max-width: 1000px) {
    .workflow-grid { grid-template-columns: 1fr; }
    #content-area { margin-left: 0; padding: 24px 18px 100px; }
    .sidebar { position:static; width:100%; height:auto; border-right:none; box-shadow:none; padding:12px 10px; display:flex; overflow:auto; gap:8px; }
    .sidebar .nav-link { min-width:170px; flex:0 0 auto; margin-bottom:0; }
}
@media (max-width:600px) {
    .topbar { padding:12px; }
    .section-title { font-size:1.6rem; }
    .card { padding: 1rem; }
    .footer { padding: 18px; }
}
</style>
</head>
<body class="d-flex flex-column min-vh-100">

<!-- Topbar -->
<div class="topbar">
    <div class="left">
        <div class="brand"><i class="fas fa-seedling me-2"></i> KAARANAI</div>
        <div class="text-nowrap" style="font-weight:600; opacity:0.95;">Citizen Dashboard</div>
    </div>
    <div class="actions">
        <div id="google_translate_element"></div>
        <a class="nav-link text-white" href="#footer-contact" style="color:inherit; text-decoration:none;"><i class="fas fa-address-book me-1"></i> Contact</a>
        <div class="text-nowrap"><i class="fas fa-user-circle me-2"></i><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
        <a class="btn btn-light fw-semibold" href="index.php" style="border-radius:8px; padding:8px 14px;">Logout</a>
    </div>
</div>

<!-- Sidebar -->
<div class="sidebar">
    <nav class="nav flex-column">
        <a class="nav-link <?php echo setActive($page, 'grievance'); ?>" href="grievance.php"><i class="fas fa-file-alt"></i> Post Grievance</a>
        <a class="nav-link <?php echo setActive($page, 'track'); ?>" href="track_grievance.php"><i class="fas fa-search"></i> Track Grievance</a>
        <a class="nav-link <?php echo setActive($page, 'feedback'); ?>" href="feedback.php"><i class="fas fa-comment-dots"></i> Feedback</a>
    </nav>
</div>

<?php if ($global_success): ?>
  <div class="alert alert-success message-global" role="alert">
      <?php echo htmlspecialchars($global_success); ?>
  </div>
<?php endif; ?>

<?php if ($global_error): ?>
  <div class="alert alert-danger message-global" role="alert">
      <?php echo htmlspecialchars($global_error); ?>
  </div>
<?php endif; ?>

<!-- Main content -->
<div id="content-area" class="flex-grow-1">
<?php if ($page === 'home'): ?>
    <header class="mb-4">
        <h1 class="section-title">Welcome to KAARANAI — Protecting Our Trees, Together</h1>
        <p style="font-size:1.05rem; color:var(--muted); max-width:820px;">
            KAARANAI helps citizens report tree-related concerns quickly, track progress, and provide feedback. The system is built for transparency — you can see each step of the handling process and know who responded and when.
        </p>
    </header>

    <section class="card">
        <h4>About KAARANAI</h4>
        <p style="color:#374151; font-size:1rem; line-height:1.6;">
            This portal enables simple, guided submissions for tree grievances — such as illegal cutting, dangerous hanging branches, disease, or storm damage. Every report is routed to the right municipal team for assessment and action. We keep you informed at each key milestone.
        </p>
        <div style="margin-top:12px; display:flex; gap:12px; flex-wrap:wrap;">
            <a href="grievance.php" class="btn btn-primary">Post a Grievance</a>
            <a href="track_grievance.php" class="btn btn-outline-secondary" style="border-radius:8px; padding:8px 12px;">Track Status</a>
        </div>
    </section>

    <section class="card">
        <h4>Key Features</h4>
        <div class="features" style="margin-top:10px;">
            <div class="feature">
                <h6><i class="fas fa-bolt me-2"></i> Fast Submission</h6>
                <p>Quick forms + optional photo upload to capture the issue precisely.</p>
            </div>
            <div class="feature">
                <h6><i class="fas fa-route me-2"></i> Transparent Tracking</h6>
                <p>Follow your grievance through review, assignment, inspection, and resolution.</p>
            </div>
            <div class="feature">
                <h6><i class="fas fa-users me-2"></i> Assigned Officers</h6>
                <p>Each case is assigned to a responsible officer with timelines and notes.</p>
            </div>
            <div class="feature">
                <h6><i class="fas fa-comments me-2"></i> Feedback & Closeout</h6>
                <p>Provide feedback once the action is complete so we can keep improving.</p>
            </div>
        </div>
    </section>

    <section class="card">
        <h4>Workflow of Grievance Process</h4>
        <div class="workflow-grid" style="margin-top:12px;">
            <div class="workflow-step">
                <h5>1. Submission</h5>
                <p>Fill the grievance form with location, description, and photos. You will receive a unique grievance ID for reference.</p>
            </div>
            <div class="workflow-step">
                <h5>2. Initial Review</h5>
                <p>Officers perform a preliminary check to validate the request and assign priority based on safety impact and severity.</p>
            </div>
            <div class="workflow-step">
                <h5>3. Assignment</h5>
                <p>The case is routed to a local officer or team who will take responsibility for inspection and action.</p>
            </div>
            <div class="workflow-step">
                <h5>4. Inspection</h5>
                <p>An on-site inspection is scheduled. Findings and required actions are logged in the system for transparency.</p>
            </div>
            <div class="workflow-step">
                <h5>5. Action Taken</h5>
                <p>Depending on the inspection, actions such as pruning, treatment, or safe removal are carried out with due process.</p>
            </div>
            <div class="workflow-step">
                <h5>6. Updates & Communication</h5>
                <p>Status updates are posted to the grievance; you may receive SMS/email updates if enabled.</p>
            </div>
            <div class="workflow-step">
                <h5>7. Resolution & Feedback</h5>
                <p>Once resolved, please rate the outcome and share any comments — it helps improve service quality.</p>
            </div>
        </div>
    

    <section class="card">
        <h4>Frequently Asked Questions</h4>
        <div style="margin-top:10px;">
            <details class="faq-item">
                <summary>How long does it take to resolve a grievance?</summary>
                <p>Resolution time depends on priority and resources. Safety-critical issues receive immediate attention; others are scheduled based on workload. Typical updates arrive within 3–14 days.</p>
            </details>
            <details class="faq-item">
                <summary>Can I edit my submission after posting?</summary>
                <p>Yes — if you need to add photos or update details, open the grievance on the Track page and use the 'Add info' option. For security, some fields may be locked after officer assignment.</p>
            </details>
            <details class="faq-item">
                <summary>Who do I contact for urgent tree hazards?</summary>
                <p>Use the Post Grievance form and mark the request as 'High' priority, or call the municipal emergency line shown in the Contact section below.</p>
            </details>
        </div>
    </section>

<?php else:
    $page_file = __DIR__ . "/pages/{$page}.php";
    if (file_exists($page_file)) {
        include $page_file;
    } else {
        echo "<p>Page not found.</p>";
    }
endif;
?>
</div>

<!-- Footer -->
<footer id="footer-contact" class="footer">
  <div style="max-width:900px; margin:auto;">
    <h3 style="margin-bottom:10px; ;">Contact Us</h3>
    <p style="margin:5px 0;">Have questions or need support? We’d love to hear from you.</p>
    <p style="margin:5px 0;">📧 <a href="mailto:support@yourdomain.com" style=" text-decoration:none;">support@yourdomain.com</a></p>
    <p style="margin:5px 0;">📞 +91 98765 43210</p>
    <p style="margin:5px 0;">🏢 123 Innovation Street, Tech City, India</p>

</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script type="text/javascript">
  function googleTranslateElementInit() {
    new google.translate.TranslateElement({pageLanguage: 'en'}, 'google_translate_element');
  }
</script>

<script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>
</body>
</html>
