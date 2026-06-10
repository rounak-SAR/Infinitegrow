<?php
// ============================================================
// index.php — Landing Page
// ============================================================
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$site_name    = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$site_tagline = get_setting($pdo, 'site_tagline', 'Grow Your Wealth Together');
$min_dep      = get_setting($pdo, 'min_deposit', '500');
$max_dep      = get_setting($pdo, 'max_deposit', '5000');

$hero_badge    = get_setting($pdo, 'hero_badge', 'UK based Investment Club . EST .2024');
$hero_title    = get_setting($pdo, 'hero_title', 'Multiply Your Wealth With <span class="highlight">Smart Binary</span> Investment');
$hero_subtitle = get_setting($pdo, 'hero_subtitle', 'Explore the world of stocks, crypto, and digital assets with confidence. Gain access to powerful investment opportunities, market analysis, and a growing network of investors focused on achieving their financial goals.');
$footer_text   = get_setting($pdo, 'footer_text', '© ' . date('Y') . ' InfiniteGrow Club — Investment Company UK. All rights reserved.');

$step1_title = get_setting($pdo, 'step1_title', 'Register');
$step1_desc  = get_setting($pdo, 'step1_desc', 'Sign up with a valid referral code.<br>Your auto-generated password is<br>shown instantly.');
$step2_title = get_setting($pdo, 'step2_title', 'Deposit');
$step2_desc  = get_setting($pdo, 'step2_desc', 'Transfer via UPI/bank transfer<br>and upload your screenshot.');
$step3_title = get_setting($pdo, 'step3_title', 'Build Your Team');
$step3_desc  = get_setting($pdo, 'step3_desc', 'Share your referral code. Earn<br>instantly when your referrals<br>invest.');
$step4_title = get_setting($pdo, 'step4_title', 'Earn Binary Bonus');
$step4_desc  = get_setting($pdo, 'step4_desc', 'When your left and right team<br>investments match 1:1, earn on<br>the matched amount.');

// Live stats
$total_users  = $pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$total_invest = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='approved'")->fetchColumn();
$total_comm   = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/icon.jpg">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($site_name) ?> — <?= h($site_tagline) ?></title>
  <meta name="description" content="<?= h($site_name) ?> is a premier UK investment club offering structured binary returns. Invest ₹500–₹5000 and earn through direct referrals and binary matching.">
  <link rel="stylesheet" href="assets/css/main.css">
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
</head>
<body class="landing-page">

<!-- NAVBAR -->
<nav class="navbar">
  <div class="navbar-inner">
    <a href="./" class="navbar-brand" style="padding:0;"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" class="custom-logo"></a>
    <div class="navbar-nav">
      <a href="#how-it-works" class="nav-link custom-nav-link">How It Works</a>
      <a href="#market-section" class="nav-link custom-nav-link">Earnings</a>
      <a href="about.php" class="nav-link custom-nav-link">About Us</a>
      <a href="contact.php" class="nav-link custom-nav-link">Contact</a>
      <a href="login.php"     class="btn btn-login btn-sm" style="margin-right: 8px;">Login</a>
      <a href="register.php"  class="btn btn-join-now btn-sm"><span>Join Now</span></a>
    </div>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>
  <div class="container">
    <div class="hero-content" style="max-width:660px" data-aos="fade-up">
      <div class="hero-badge custom-hero-badge" id="dyn_hero_badge">
        <?= h($hero_badge) ?>
      </div>
      <h1 id="dyn_hero_title" class="custom-hero-title">
        <?= $hero_title ?>
      </h1>
      <p class="lead" id="dyn_hero_subtitle">
        <?= h($hero_subtitle) ?>
      </p>
      <div class="hero-cta custom-hero-cta">
        <a href="register.php" class="btn btn-start-investing">🚀 Start Investing</a>
        <a href="login.php"    class="btn btn-login-dash"><span>Login To Dashboard</span></a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat">
          <div class="value" id="stat-users" data-target="<?= (int)$total_users ?>">0</div>
          <div class="label">Active Investors</div>
        </div>
        <div class="hero-stat">
          <div class="value" id="stat-invest" data-target="<?= (int)$total_invest ?>">0</div>
          <div class="label">Total Invested (₹)</div>
        </div>
        <div class="hero-stat">
          <div class="value" id="stat-comm" data-target="<?= (int)$total_comm ?>">0</div>
          <div class="label">Commissions Paid (₹)</div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/market_section.php'; ?>

<?php include __DIR__ . '/includes/market_history_section.php'; ?>



<!-- =====================================================
     HOW IT WORKS — title inside the dark Market History bg
     then seamlessly opens into white circles section
     ===================================================== -->
<style>
/* ── HOW IT WORKS title bar (sits on the dark purple bg) ── */
#hiw-title-bar {
  background: linear-gradient(359.84deg, #770280 -113.41%, #0D0D3B 98.5%);
  padding: 60px 20px 0;
  text-align: center;
}
#hiw-title-bar h2 {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(2rem, 4vw, 2.6rem);
  font-weight: 700;
  color: #fff;
  margin: 0;
  padding-bottom: 60px;
  line-height: 1.3;
}
#hiw-title-bar h2 span { color: #F5C518; display: inline-block; }

/* ── White section containing the circles ── */
.hiw-circles-wrap {
  background: #fff;
  padding: 70px 20px 100px;
  width: 100%;
  position: relative;
  z-index: 1;
}
.hiw-flex {
  display: flex;
  align-items: center;
  justify-content: center;
  flex-wrap: nowrap;
  gap: 0;
  overflow-x: auto;
  padding-bottom: 12px;
}
.hiw-circle-wrap {
  position: relative;
  display: flex;
  align-items: center;
  flex-shrink: 0;
}
.hiw-circle {
  width: 270px;
  height: 270px;
  border-radius: 50%;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  text-align: center;
  position: relative;
  overflow: hidden;
  padding: 20px 28px 55px;
  flex-shrink: 0;
  background: #f4f4f4; /* light grey outer */
  border: 1.5px solid #e0e0e0;
  color: #111;
  transition: all 0.4s ease;
}
.hiw-circle h3 {
  font-family: 'Poppins', sans-serif;
  font-size: 1.2rem;
  font-weight: 700;
  margin-bottom: 10px;
  color: #111;
  transition: all 0.4s ease;
}
.hiw-circle p {
  font-size: 0.82rem;
  line-height: 1.5;
  color: #555;
  transition: all 0.4s ease;
}

/* Hover state (purple gradient) */
.hiw-circle:hover {
  background: linear-gradient(160deg, #7303B5 0%, #3A005F 55%, #180026 100%);
  box-shadow: 0 12px 48px rgba(115,3,181,0.35);
  border-color: transparent;
}
.hiw-circle:hover h3 {
  color: #fff;
  animation: contentZoomIn 0.5s ease-out;
}
.hiw-circle:hover p {
  color: #fff;
  animation: contentZoomIn 0.5s ease-out 0.1s backwards;
}

/* Content zoom-in animation */
@keyframes contentZoomIn {
  0% {
    opacity: 0;
    transform: scale(0.85);
  }
  100% {
    opacity: 1;
    transform: scale(1);
  }
}

/* ── Step badge arc at bottom of each circle ── */
.hiw-step-badge {
  position: absolute;
  bottom: 0; left: 0;
  width: 100%;
  height: 55px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Poppins', sans-serif;
  font-weight: 700;
  font-size: 1.2rem;
  z-index: 2;
  color: #333;
  transition: all 0.4s ease;
}
/* The arc "bump" that curves into circle via ellipse */
.hiw-step-badge::before {
  content: '';
  position: absolute;
  top: -1px; left: -15%; 
  width: 130%;
  height: 80px;
  border-radius: 50%;
  z-index: -1;
  background: #ffffff; /* white arc */
  transition: all 0.4s ease;
}

/* Hover state for step badge (hot pink gradient) */
.hiw-circle:hover .hiw-step-badge {
  color: #fff;
}
.hiw-circle:hover .hiw-step-badge::before {
  background: linear-gradient(180deg, #C9399A 0%, #FF4FD3 100%);
}

/* ── Arrow connector between circles ── */
.hiw-arrow {
  width: 46px; height: 46px;
  border-radius: 50%;
  background: linear-gradient(135deg, #1E86FF 0%, #C42FBD 100%);
  color: #fff;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.3rem;
  font-weight: 700;
  z-index: 3;
  flex-shrink: 0;
  margin: 0 -15px; /* Adjust negative margin since arrow is now independent flex item */
  box-shadow: 0 4px 18px rgba(196,47,189,0.4);
  position: relative;
}

@media (max-width: 1100px) {
  .hiw-flex { flex-direction: column; gap: 0; align-items: center; }
  .hiw-arrow { transform: rotate(90deg) !important; margin: -15px 0; }
}
@media (max-width: 640px) {
  .hiw-circle { width: 250px; height: 250px; }
  .hiw-circles-wrap { padding: 40px 15px 70px; }
}

/* ─────────────────────────────────────────
   WHY INFINITEGROWTHCLUB section (bg2.png)
   ───────────────────────────────────────── */
#why-igc-section {
  background: url('<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/bg2.png') center center / cover no-repeat;
  position: relative;
  padding: 100px 20px;
  overflow: hidden;
}
#why-igc-section::before {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(90deg, rgba(8,0,24,0.85) 0%, rgba(80,2,120,0.6) 50%, rgba(8,0,24,0.7) 100%);
  z-index: 1;
}
.why-igc-inner {
  position: relative; z-index: 2;
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 60px;
  align-items: center;
}

/* Left: single image */
.why-igc-media {
  display: flex;
  align-items: center;
  justify-content: center;
}
.why-img-main {
  width: 90%;
  max-width: 500px;
  border-radius: 20px;
  box-shadow: 0 16px 40px rgba(0,0,0,0.4);
}

/* Right: text content */
.why-igc-text h2 {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(2rem, 3.5vw, 3rem);
  font-weight: 700;
  color: #fff;
  line-height: 1.2;
  margin-bottom: 36px;
}
.why-igc-text h2 span { color: #F5C518; display: block; }
.why-feat-item {
  margin-bottom: 28px;
}
.why-feat-item h4 {
  font-family: 'Poppins', sans-serif;
  font-size: 1.05rem;
  font-weight: 700;
  color: #fff;
  margin-bottom: 6px;
}
.why-feat-item p {
  font-size: 0.87rem;
  color: rgba(255,255,255,0.72);
  line-height: 1.6;
  max-width: 440px;
}

@media (max-width: 900px) {
  .why-igc-inner { grid-template-columns: 1fr; gap: 40px; }
  .why-igc-media { height: 300px; }
}

/* ─────────────────────────────────────────
   TRADING SECTORS & RISK LEVELS
   ───────────────────────────────────────── */
#trading-sectors {
  background: #230847; /* Solid dark purple matching image */
  padding: 80px 20px 100px;
}
#trading-sectors h2 {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(1.8rem, 3vw, 2.6rem);
  font-weight: 700;
  color: #fff;
  text-align: center;
  margin-bottom: 56px;
}
.sectors-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  max-width: 1200px;
  margin: 0 auto;
}
.sector-card {
  border-radius: 12px;
  overflow: hidden;
  background: #f4f4f4; /* White/light-grey card */
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  display: flex;
  flex-direction: column;
}
.sector-card:hover {
  transform: translateY(-6px);
  box-shadow: 0 20px 60px rgba(0,0,0,0.4);
}
.sector-card-img {
  width: 100%;
  height: 220px;
  object-fit: cover;
  display: block;
}
.sector-card-body {
  padding: 24px 20px;
  flex-grow: 1;
}
.sector-card-list {
  list-style: none;
  padding: 0;
  margin: 0;
}
.sector-card-list li {
  font-size: 0.9rem;
  color: #444;
  line-height: 1.6;
  margin-bottom: 12px;
  position: relative;
  padding-left: 12px;
}
.sector-card-list li::before {
  content: '•';
  position: absolute;
  left: 0;
  color: #666;
}

/* ─────────────────────────────────────────
   CONTACT US
   ───────────────────────────────────────── */
#contact-section {
  background: #230847;
  padding: 60px 20px 100px;
  border-top: 1px solid rgba(255,255,255,0.05);
}
.contact-inner {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 80px;
}
.contact-left h2 {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(2rem, 4vw, 3rem);
  font-weight: 700;
  color: #fff;
  margin-bottom: 24px;
  position: relative;
  display: inline-block;
}
.contact-left h2::after {
  content: '';
  position: absolute;
  left: 0;
  bottom: -6px;
  width: 55%;
  height: 2px;
  background: #F5C518;
}
.contact-left h2 span { color: #F5C518; }
.contact-left p {
  color: rgba(255,255,255,0.8);
  font-size: 0.95rem;
  line-height: 1.6;
  max-width: 450px;
  margin-bottom: 40px;
}
.contact-form .form-row {
  display: flex;
  gap: 20px;
  margin-bottom: 20px;
}
.contact-form .form-group {
  flex: 1;
  display: flex;
  flex-direction: column;
}
.contact-form label {
  font-size: 0.8rem;
  color: rgba(255,255,255,0.7);
  margin-bottom: 6px;
}
.contact-form input, .contact-form textarea {
  background: transparent;
  border: 1px solid rgba(255,255,255,0.2);
  border-radius: 6px;
  padding: 14px;
  color: #fff;
  font-family: inherit;
  font-size: 1rem;
}
.contact-form input:focus, .contact-form textarea:focus {
  outline: none;
  border-color: rgba(255,255,255,0.5);
}
.contact-form textarea {
  min-height: 140px;
  resize: vertical;
}
.contact-btn {
  background: transparent;
  border: 1px solid rgba(255,255,255,0.3);
  color: #fff;
  padding: 16px 32px;
  font-family: 'Poppins', sans-serif;
  font-weight: 600;
  font-size: 1rem;
  border-radius: 6px;
  cursor: pointer;
  width: 100%;
  margin-top: 10px;
  transition: all 0.3s ease;
}
.contact-btn:hover {
  background: rgba(255,255,255,0.05);
  border-color: rgba(255,255,255,0.5);
}

.contact-right {
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 30px;
  padding-left: 20px;
}
.contact-info-item label {
  font-size: 0.85rem;
  color: rgba(255,255,255,0.6);
  margin-bottom: 4px;
  display: block;
}
.contact-info-item p {
  font-size: 1.15rem;
  color: #fff;
  line-height: 1.4;
  margin: 0;
  letter-spacing: 0.02em;
}

/* ─────────────────────────────────────────
   FOOTER
   ───────────────────────────────────────── */
.new-footer {
  background: #0E0D13;
  padding: 60px 20px 30px;
  border-top: 3px solid #1E86FF; /* Blue top border as shown in design */
}
.footer-inner {
  max-width: 1200px;
  margin: 0 auto;
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1.5fr;
  gap: 40px;
  margin-bottom: 60px;
}
.footer-col-1 .footer-logo {
  max-width: 180px;
  margin-bottom: 20px;
}
.footer-col-1 p {
  color: rgba(255,255,255,0.7);
  font-size: 0.85rem;
  line-height: 1.6;
  max-width: 280px;
}
.footer-col h4 {
  font-family: 'Poppins', sans-serif;
  font-size: 1rem;
  font-weight: 600;
  color: #fff;
  margin-bottom: 20px;
}
.footer-links {
  list-style: none;
  padding: 0;
  margin: 0;
}
.footer-links li {
  margin-bottom: 12px;
}
.footer-links a, .footer-links span {
  color: rgba(255,255,255,0.6);
  text-decoration: none;
  font-size: 0.8rem;
  transition: color 0.3s;
}
.footer-links a:hover {
  color: #fff;
}
.footer-bottom {
  max-width: 1200px;
  margin: 0 auto;
  padding-top: 24px;
  border-top: 1px solid rgba(255,255,255,0.1);
  text-align: left;
  font-size: 0.8rem;
  color: rgba(255,255,255,0.5);
}

@media (max-width: 900px) {
  .sectors-grid, .contact-inner { grid-template-columns: 1fr; gap: 40px; }
  .footer-inner { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 600px) {
  .contact-form .form-row { flex-direction: column; gap: 20px; }
  .footer-inner { grid-template-columns: 1fr; text-align: center; }
  .footer-col-1 .footer-logo { margin: 0 auto 20px auto; display: block; }
  .footer-col-1 p { margin: 0 auto; }
  .footer-bottom { text-align: center; }
}
</style>

<!-- ───── HOW IT WORKS: title on dark bg ───── -->
<div id="hiw-title-bar" data-aos="fade-up">
  <h2>How <span>InfiniteGrowthClub</span> works</h2>
</div>

<!-- ───── HOW IT WORKS: circles on white bg ───── -->
<section id="how-it-works" class="hiw-circles-wrap">
  <div class="hiw-flex">

    <!-- Step 1 -->
    <div class="hiw-circle-wrap" data-aos="fade-up" data-aos-delay="100">
      <div class="hiw-circle">
        <h3 id="dyn_step1_title"><?= h($step1_title) ?></h3>
        <p id="dyn_step1_desc"><?= $step1_desc ?></p>
        <div class="hiw-step-badge">Step 1</div>
      </div>
    </div>
    <div class="hiw-arrow" data-aos="fade-up" data-aos-delay="150">&#8594;</div>

    <!-- Step 2 -->
    <div class="hiw-circle-wrap" data-aos="fade-up" data-aos-delay="200">
      <div class="hiw-circle">
        <h3 id="dyn_step2_title"><?= h($step2_title) ?></h3>
        <p id="dyn_step2_desc"><?= $step2_desc ?></p>
        <div class="hiw-step-badge">Step 2</div>
      </div>
    </div>
    <div class="hiw-arrow" data-aos="fade-up" data-aos-delay="250">&#8594;</div>

    <!-- Step 3 -->
    <div class="hiw-circle-wrap" data-aos="fade-up" data-aos-delay="300">
      <div class="hiw-circle">
        <h3 id="dyn_step3_title"><?= h($step3_title) ?></h3>
        <p id="dyn_step3_desc"><?= $step3_desc ?></p>
        <div class="hiw-step-badge">Step 3</div>
      </div>
    </div>
    <div class="hiw-arrow" data-aos="fade-up" data-aos-delay="350">&#8594;</div>

    <!-- Step 4 -->
    <div class="hiw-circle-wrap" data-aos="fade-up" data-aos-delay="400">
      <div class="hiw-circle">
        <h3 id="dyn_step4_title"><?= h($step4_title) ?></h3>
        <p id="dyn_step4_desc"><?= $step4_desc ?></p>
        <div class="hiw-step-badge">Step 4</div>
      </div>
    </div>

  </div>
</section>

<!-- ───── WHY INFINITEGROWTHCLUB (bg2.png) ───── -->
<section id="why-igc-section">
  <div class="why-igc-inner">

    <!-- Left single image -->
    <div class="why-igc-media" data-aos="fade-right">
      <img class="why-img-main" src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/bg2.png" alt="Trading Analysis">
    </div>

    <!-- Right text -->
    <div class="why-igc-text" data-aos="fade-left">
      <h2>Why<span>InfiniteGrowthClub ?</span></h2>

      <div class="why-feat-item">
        <h4>Up to 30% monthly return</h4>
        <p>Earn consistent profits every month with returns as high as 30%, depending on your package and hash power.</p>
      </div>
      <div class="why-feat-item">
        <h4>Automated bot Trading</h4>
        <p>Our intelligent trading bots operate 24/7 across multiple sectors — analyzing markets, executing trades, and maximizing your earnings without manual effort.</p>
      </div>
      <div class="why-feat-item">
        <h4>Diversified &amp; Secure</h4>
        <p>We prioritize your safety. With investments spread across Forex, Crypto, Stocks, and Games, risk is balanced while opportunities multiply. Your funds are protected by multi-layered security protocols.</p>
      </div>
    </div>

  </div>
</section>

<!-- ───── TRADING SECTORS & RISK LEVELS ───── -->
<section id="trading-sectors">
  <h2 data-aos="fade-up">Trading Sectors &amp; Risk Levels</h2>
  <div class="sectors-grid">

    <div class="sector-card" data-aos="fade-up" data-aos-delay="100">
      <img class="sector-card-img" src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/bg3.png" alt="Stock Markets">
      <div class="sector-card-body">
        <ul class="sector-card-list">
          <li>1. Trades in top global stock markets</li>
          <li>2. Stable, low-volatility income</li>
          <li>3. Ideal for steady growth</li>
        </ul>
      </div>
    </div>

    <div class="sector-card" data-aos="fade-up" data-aos-delay="200">
      <img class="sector-card-img" src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/bg4.png" alt="Crypto Markets">
      <div class="sector-card-body">
        <ul class="sector-card-list">
          <li>1. Engages in major cryptocurrencies like BTC, ETH, etc.</li>
          <li>2. High potential during market swings</li>
          <li>3. Bot-driven trades to reduce emotional bias</li>
        </ul>
      </div>
    </div>

    <div class="sector-card" data-aos="fade-up" data-aos-delay="300">
      <img class="sector-card-img" src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/bg5.png" alt="Currency Pairs">
      <div class="sector-card-body">
        <ul class="sector-card-list">
          <li>1. Trades in major currency pairs</li>
          <li>2. Highly liquid and low-spread market</li>
          <li>3. Consistent daily trades for steady income</li>
        </ul>
      </div>
    </div>

  </div>
</section>

<!-- ───── CONTACT US ───── -->
<section id="contact-section">
  <div class="contact-inner">
    
    <div class="contact-left" data-aos="fade-right">
      <h2>Contact <span>Us</span></h2>
      <p>Our team of experts is ready to answer your questions and help you get started with Bitcoin mining.</p>
      
      <form class="contact-form" id="main-contact-form" action="#" method="POST">
        <div class="form-row">
          <div class="form-group">
            <label>First Name</label>
            <input type="text" name="first_name" required>
          </div>
          <div class="form-group">
            <label>Last Name</label>
            <input type="text" name="last_name" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Message</label>
            <textarea name="message" required></textarea>
          </div>
        </div>
        <div id="contact-response" style="margin-bottom:15px; font-weight:bold; display:none;"></div>
        <button type="submit" class="contact-btn">SEND MESSAGE</button>
      </form>
      <script>
      document.getElementById('main-contact-form').addEventListener('submit', function(e) {
          e.preventDefault();
          const fd = new FormData(this);
          const responseDiv = document.getElementById('contact-response');
          
          fetch('api/contact.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                responseDiv.style.display = 'block';
                responseDiv.style.color = data.status === 'success' ? '#00c48c' : '#ff4466';
                responseDiv.innerHTML = data.message;
                if(data.status === 'success') this.reset();
            })
            .catch(() => {
                responseDiv.style.display = 'block';
                responseDiv.style.color = '#ff4466';
                responseDiv.innerHTML = 'An error occurred. Please try again later.';
            });
      });
      </script>
    </div>

    <div class="contact-right" data-aos="fade-left">
      <div class="contact-info-item">
        <label>Phone / WhatsApp</label>
        <p>+44 7454 256299</p>
      </div>
      <div class="contact-info-item">
        <label>Email</label>
        <p>support@euro20.world</p>
      </div>
      <div class="contact-info-item">
        <label>Office</label>
        <p>27 Old Gloucester Street<br>London, WC1N 3AX, UK</p>
      </div>
    </div>

  </div>
</section>

<!-- ───── NEW FOOTER ───── -->
<footer class="new-footer">
  <div class="footer-inner" data-aos="fade-up">
    
    <div class="footer-col-1">
      <img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" class="footer-logo">
      <p>At the forefront of the cryptocurrency revolution, specializing in state-of-the-art Bitcoin mining with cutting-edge technology.</p>
    </div>

    <div class="footer-col">
      <h4>What we offer</h4>
      <ul class="footer-links">
        <li><a href="#">Home</a></li>
        <li><a href="#">About Us</a></li>
        <li><a href="#">Events</a></li>
        <li><a href="#">What we do</a></li>
        <li><a href="#">Contact</a></li>
      </ul>
    </div>

    <div class="footer-col">
      <h4>What we offer</h4>
      <ul class="footer-links">
        <li><a href="#">Home</a></li>
        <li><a href="#">About Us</a></li>
        <li><a href="#">Events</a></li>
        <li><a href="#">What we do</a></li>
        <li><a href="#">Contact</a></li>
      </ul>
    </div>

    <div class="footer-col">
      <h4>Contact Us</h4>
      <ul class="footer-links">
        <li><span>983-456-7892</span></li>
        <li><span>support@deendari.com</span></li>
      </ul>
    </div>

  </div>
  <div class="footer-bottom">
    &copy; <?= date('Y') ?> <?= h($site_name) ?>. All rights reserved.
  </div>
</footer>

<script>
// Animated counter
function animateCount(el) {
  const target = parseInt(el.dataset.target) || 0;
  if (target === 0) { el.textContent = '0'; return; }
  let start = 0;
  const dur = 1800;
  const step = Math.ceil(target / (dur / 16));
  const timer = setInterval(() => {
    start = Math.min(start + step, target);
    el.textContent = start.toLocaleString('en-IN');
    if (start >= target) clearInterval(timer);
  }, 16);
}
document.querySelectorAll('[id^="stat-"]').forEach(el => {
  const obs = new IntersectionObserver(entries => {
    entries.forEach(e => { if (e.isIntersecting) { animateCount(el); obs.disconnect(); } });
  }, { threshold: 0.5 });
  obs.observe(el);
});
  // Fetch dynamic content from API
  fetch('api/frontend_data.php')
    .then(res => res.json())
    .then(res => {
      if(res.status === 'success') {
        const d = res.data;
        if(d.hero_badge) document.getElementById('dyn_hero_badge').innerHTML = d.hero_badge;
        if(d.hero_title) document.getElementById('dyn_hero_title').innerHTML = d.hero_title;
        // if(d.hero_subtitle) document.getElementById('dyn_hero_subtitle').innerHTML = d.hero_subtitle;
        if(d.step1_title) document.getElementById('dyn_step1_title').innerHTML = d.step1_title;
        if(d.step1_desc) document.getElementById('dyn_step1_desc').innerHTML = d.step1_desc;
        if(d.step2_title) document.getElementById('dyn_step2_title').innerHTML = d.step2_title;
        if(d.step2_desc) document.getElementById('dyn_step2_desc').innerHTML = d.step2_desc;
        if(d.step3_title) document.getElementById('dyn_step3_title').innerHTML = d.step3_title;
        if(d.step3_desc) document.getElementById('dyn_step3_desc').innerHTML = d.step3_desc;
        if(d.step4_title) document.getElementById('dyn_step4_title').innerHTML = d.step4_title;
        if(d.step4_desc) document.getElementById('dyn_step4_desc').innerHTML = d.step4_desc;
        if(d.footer_text) document.getElementById('dyn_footer_text').innerHTML = d.footer_text;
      }
    })
    .catch(err => console.error('Error fetching frontend data:', err));
</script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
  AOS.init({
    duration: 800,
    once: true,
    offset: 50
  });

  // Navbar scroll effect
  window.addEventListener('scroll', () => {
    const nav = document.querySelector('.navbar');
    if(nav) {
      const scrollPos = window.scrollY || document.documentElement.scrollTop;
      if(scrollPos > 40) nav.classList.add('scrolled');
      else nav.classList.remove('scrolled');
    }
  });
</script>
</body>
</html>

