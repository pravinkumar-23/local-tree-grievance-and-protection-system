<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>KAARANAI: Tree Grievances and Redressal Portal</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<style>
:root {
  --primary-green: #2e7d32;
  --light-green: #4caf50;
  --dark-green: #1b5e20;
}
body {
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  background-color: #f5f5f5;
  color: #333;
}
.navbar {
  background-color: var(--primary-green);
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}
.navbar-brand {
  font-weight: bold;
  color: white !important;
}
.nav-link {
  color: rgba(255,255,255,0.9) !important;
  font-weight: 500;
}
.nav-link:hover {
  color: white !important;
}
.hero-section {
  background: linear-gradient(rgba(46,125,50,0.8), rgba(46,125,50,0.9)), url('https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?ixlib=rb-4.0.3&auto=format&fit=crop&w=2074&q=80');
  background-size: cover;
  background-position: center;
  color: white;
  padding: 100px 0;
  text-align: center;
}
.section-title {
  color: var(--dark-green);
  border-bottom: 2px solid var(--light-green);
  padding-bottom: 10px;
  margin-bottom: 30px;
}
.card {
  border: none;
  box-shadow: 0 4px 6px rgba(0,0,0,0.1);
  transition: transform 0.3s;
  margin-bottom: 20px;
}
.card:hover {
  transform: translateY(-5px);
}
.card-header {
  background-color: var(--primary-green);
  color: white;
  font-weight: bold;
}
.btn-primary {
  background-color: var(--primary-green);
  border-color: var(--primary-green);
}
.btn-primary:hover {
  background-color: var(--dark-green);
  border-color: var(--dark-green);
}
.btn-outline-primary {
  color: var(--primary-green);
  border-color: var(--primary-green);
}
.btn-outline-primary:hover {
  background-color: var(--primary-green);
  border-color: var(--primary-green);
}
.footer {
  background-color: var(--dark-green);
  color: white;
  padding: 40px 0;
  margin-top: 50px;
}
.footer h5 {
  margin-bottom: 1rem;
}
.footer p, .footer a {
  color: white;
  text-decoration: none;
}
.footer a:hover {
  text-decoration: underline;
}
</style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="#"><i class="fas fa-tree me-2"></i>KAARANAI</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <!-- Google Translate Widget -->
          <!-- Google Translate Widget -->
<div id="google_translate_element"></div>
        <li class="nav-item"><a class="nav-link active" href="#home">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
        <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Home Section -->
<section id="home" class="hero-section">
  <div class="container">
    <h1 class="display-4 fw-bold">KAARANAI: Tree Grievances and Redressal Portal</h1>
    <p class="lead mb-4">Protecting our green heritage, one tree at a time. Report tree-related issues and help preserve our environment.</p>
    <a href="#complaint" class="btn btn-light btn-lg me-2">Report an Issue</a>
    <a href="#track" class="btn btn-outline-light btn-lg">Track Complaint</a>
  </div>
</section>

<!-- About Section -->
 <section id="about" class="py-5">
        <div class="container">
            <h2 class="section-title">About KAARANAI</h2>
            <div class="row">
                <div class="col-md-6">
                    <p>KAARANAI is a citizen-centric platform designed to address tree-related grievances in urban and rural areas. Our mission is to create a green, sustainable environment by empowering citizens to report issues and ensuring timely resolution by authorities.</p>
                    <p>With increasing urbanization, trees face numerous threats - from illegal cutting to neglect. KAARANAI bridges the gap between concerned citizens and municipal authorities, ensuring that every tree gets the protection it deserves.</p>
                    <p>Our platform enables real-time tracking of complaints, transparency in the resolution process, and data-driven insights for better urban forestry management.</p>
                </div>
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Our Mission</h5>
                            <p class="card-text">To protect and preserve our urban forest by creating an efficient system for reporting and resolving tree-related issues, fostering community participation in environmental conservation.</p>
                            <h5 class="card-title mt-4">Our Vision</h5>
                            <p class="card-text">A world where every tree is valued, protected, and allowed to thrive, contributing to ecological balance and community well-being.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

   

<!-- ... your existing about content ... -->

<!-- Contact Section -->
<section id="contact" class="py-5 bg-light">

<!-- Footer -->
<footer class="footer">
  <div class="container">
    <div class="row">
      <div class="col-md-4">
        <h5><i class="fas fa-tree me-2"></i>KAARANAI</h5>
        <p>Protecting our green heritage, one tree at a time. Report tree-related issues and help preserve our environment.</p>
      </div>
      <div class="col-md-8">
        <h5>Contact Information</h5>
        <p><i class="fas fa-envelope me-2"></i> support@kaaranai.gov</p>
        <p><i class="fas fa-phone me-2"></i> +1 (555) 123-4567</p>
        <p><i class="fas fa-map-marker-alt me-2"></i> 123 Green Street, Eco City</p>
      </div>
    </div>
    <hr class="mt-4 mb-4" />
    <div class="row">
      <div class="col-md-6">
        <p>&copy; 2023 KAARANAI. All rights reserved.</p>
      </div>
      <div class="col-md-6 text-end">
        <a href="#" class="text-white text-decoration-none me-3">Privacy Policy</a>
        <a href="#" class="text-white text-decoration-none">Terms of Service</a>
      </div>
    </div>
  </div>
</footer>
</section>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const contactForm = document.getElementById('contactForm');
    contactForm.addEventListener('submit', function(e) {
      e.preventDefault();
      alert('Thank you for your message! We will get back to you soon.');
      contactForm.reset();
    });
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
