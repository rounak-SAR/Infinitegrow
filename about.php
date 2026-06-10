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
  <title>About Us — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="assets/css/main.css">
  <style>
    .page-header { background: linear-gradient(135deg, #0a0a14 0%, #141428 100%); padding: 120px 20px 60px; text-align: center; color: #fff; }
    .page-header h1 { font-family: 'Poppins', sans-serif; font-size: 2.5rem; color: var(--gold); margin-bottom: 15px; }
    .page-content { max-width: 800px; margin: 60px auto; padding: 0 20px; font-size: 1.1rem; line-height: 1.8; color: var(--text); }
  </style>
</head>
<body class="landing-page">
<nav class="navbar">
  <div class="navbar-inner">
    <a href="index.php" class="navbar-brand" style="padding:0;"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="height:40px;"></a>
    <div class="navbar-nav">
      <a href="index.php" class="nav-link custom-nav-link">Home</a>
      <a href="contact.php" class="nav-link custom-nav-link">Contact</a>
      <a href="login.php" class="btn btn-login btn-sm" style="margin-right: 8px;">Login</a>
      <a href="register.php" class="btn btn-join-now btn-sm">Join Now</a>
    </div>
  </div>
</nav>

<div class="page-header">
  <h1>About <?= h($site_name) ?></h1>
  <p>Your trusted partner in structured binary investments.</p>
</div>

<div class="page-content">
  <p>Welcome to <strong><?= h($site_name) ?></strong>. We are a premier investment club dedicated to helping our members grow their wealth through a structured and transparent binary network system.</p>
  <br>
  <h2>Our Mission</h2>
  <p>Our mission is to democratize investment opportunities by providing a reliable platform where members can earn through direct referrals, binary matching bonuses, and daily ROI. We believe in transparency, security, and collective growth.</p>
  <br>
  <h2>Why Choose Us?</h2>
  <ul style="margin-left: 20px; margin-top: 10px;">
    <li>Secure and transparent transaction tracking</li>
    <li>Lucrative binary and direct referral commissions</li>
    <li>Automated daily profit distributions</li>
    <li>Instant withdrawal processing</li>
  </ul>
</div>

<footer class="footer" style="margin-top: 60px;">
  <div class="footer-bottom">
    © <?= date('Y') ?> <?= h($site_name) ?>. All rights reserved.
  </div>
</footer>
</body>
</html>
