<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/icon.jpg">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Contact Us — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="assets/css/main.css">
  <style>
    .page-header { background: linear-gradient(135deg, #0a0a14 0%, #141428 100%); padding: 120px 20px 60px; text-align: center; color: #fff; }
    .page-header h1 { font-family: 'Poppins', sans-serif; font-size: 2.5rem; color: var(--gold); margin-bottom: 15px; }
    .page-content { max-width: 600px; margin: 60px auto; padding: 40px; background: var(--navy-card); border-radius: 12px; border: 1px solid var(--border); box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
    .form-group { margin-bottom: 20px; }
    .form-label { display: block; color: var(--text-muted); margin-bottom: 8px; font-size: 0.9rem; }
    .form-control { width: 100%; padding: 12px; background: rgba(0,0,0,0.2); border: 1px solid var(--border); border-radius: 8px; color: #fff; }
    .btn-submit { width: 100%; background: linear-gradient(135deg, var(--gold), #d4a017); color: #000; padding: 14px; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 1rem; }
  </style>
</head>
<body class="landing-page">
<nav class="navbar">
  <div class="navbar-inner">
    <a href="index.php" class="navbar-brand" style="padding:0;"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="height:40px;"></a>
    <div class="navbar-nav">
      <a href="index.php" class="nav-link custom-nav-link">Home</a>
      <a href="about.php" class="nav-link custom-nav-link">About Us</a>
      <a href="login.php" class="btn btn-login btn-sm" style="margin-right: 8px;">Login</a>
      <a href="register.php" class="btn btn-join-now btn-sm">Join Now</a>
    </div>
  </div>
</nav>

<div class="page-header">
  <h1>Contact Us</h1>
  <p>We're here to help you grow.</p>
</div>

<div class="page-content">
  <form id="contactForm" onsubmit="submitContact(event)">
    <div class="form-group">
      <label class="form-label">First Name</label>
      <input type="text" name="first_name" class="form-control" required>
    </div>
    <div class="form-group">
      <label class="form-label">Last Name</label>
      <input type="text" name="last_name" class="form-control" required>
    </div>
    <div class="form-group">
      <label class="form-label">Email Address</label>
      <input type="email" name="email" class="form-control" required>
    </div>
    <div class="form-group">
      <label class="form-label">Message</label>
      <textarea name="message" class="form-control" rows="5" required></textarea>
    </div>
    <button type="submit" class="btn-submit">Send Message</button>
  </form>
  <div id="contactResponse" style="margin-top:20px; text-align:center;"></div>
</div>

<footer class="footer" style="margin-top: 60px;">
  <div class="footer-bottom">
    © <?= date('Y') ?> <?= h($site_name) ?>. All rights reserved.
  </div>
</footer>

<script>
function submitContact(e) {
  e.preventDefault();
  const form = document.getElementById('contactForm');
  const fd = new FormData(form);
  const respDiv = document.getElementById('contactResponse');
  respDiv.innerHTML = '<span style="color:var(--gold)">Sending...</span>';
  
  fetch('api/contact.php', { method: 'POST', body: fd })
    .then(res => res.json())
    .then(data => {
      if(data.status === 'success') {
        respDiv.innerHTML = '<span style="color:var(--emerald)">' + data.message + '</span>';
        form.reset();
      } else {
        respDiv.innerHTML = '<span style="color:var(--red)">' + data.message + '</span>';
      }
    })
    .catch(err => {
      respDiv.innerHTML = '<span style="color:var(--red)">An error occurred.</span>';
    });
}
</script>
</body>
</html>
