<?php
// ============================================================
// register.php — User Registration
// ============================================================
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

if (session_status() === PHP_SESSION_NONE) session_start();
redirect_if_user_logged_in();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$errors    = [];
$success_data = null;

// Auto-generate a guaranteed unique username suggestion (IG + 6 digits)
function generate_unique_username($pdo) {
    for ($i=0; $i<10; $i++) {
        $username = 'IG' . mt_rand(100000, 999999);
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if (!$stmt->fetch()) return $username;
    }
    return 'IG' . mt_rand(10000000, 99999999);
}
$suggested_username = generate_unique_username($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ── Sanitize inputs ──────────────────────────────────
    $ref_code    = strtoupper(trim($_POST['referral_code'] ?? ''));
    $username    = strtoupper(trim($_POST['username'] ?? ''));
    $full_name   = trim($_POST['full_name'] ?? '');
    $email       = strtolower(trim($_POST['email'] ?? ''));
    $country_code= trim($_POST['country_code'] ?? '+91');
    $mobile      = preg_replace('/\D/', '', trim($_POST['mobile'] ?? ''));
    $whatsapp    = preg_replace('/\D/', '', trim($_POST['whatsapp'] ?? ''));
    $address     = trim($_POST['address'] ?? '');
    $profession  = trim($_POST['profession'] ?? '');
    $dob         = trim($_POST['dob'] ?? '');

    // ── Validation ───────────────────────────────────────
    if (empty($dob)) $errors['dob'] = 'Date of birth is required.';
    if (empty($ref_code)) $errors['referral_code'] = 'Referral code is required.';

    if (empty($username)) $errors['username'] = 'Member ID (Username) is required.';
    elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) $errors['username'] = 'Member ID: 3–30 chars, letters/numbers/underscore only.';

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email is required.';

    if (empty($mobile) || !preg_match('/^\d{10}$/', $mobile)) $errors['mobile'] = 'Mobile number must be exactly 10 digits.';

    // Check uniqueness
    if (empty($errors['username'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) $errors['username'] = 'This Member ID is already taken. Try another.';
    }
    if (empty($errors['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors['email'] = 'Email already registered.';
    }

    // Validate referral code → find referrer
    $referrer = null;
    if (empty($errors['referral_code'])) {
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE referral_code = ? AND status = 'active'");
        $stmt->execute([$ref_code]);
        $referrer = $stmt->fetch();
        if (!$referrer) $errors['referral_code'] = 'Invalid or inactive referral code.';
    }

    // ── Process if valid ─────────────────────────────────
    if (empty($errors)) {
        $plain_pass   = generate_password(10);
        $hash         = password_hash($plain_pass, PASSWORD_BCRYPT, ['cost' => 12]);
        $my_ref_code  = generate_referral_code($pdo);
        $referrer_id  = (int)$referrer['id'];

        // Find binary slot under referrer (left-first BFS)
        $slot = find_binary_slot($pdo, $referrer_id);

        $stmt = $pdo->prepare("
            INSERT INTO users
                (username, full_name, email, mobile, country_code, whatsapp, address, profession, dob,
                 password_hash, plain_password, referral_code,
                 referred_by, parent_id, position, status)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'inactive')
        ");
        $stmt->execute([
            $username, $full_name, $email, $mobile, $country_code, $whatsapp, $address, $profession, $dob,
            $hash, $plain_pass, $my_ref_code,
            $referrer_id, $slot['parent_id'], $slot['position']
        ]);

        $new_user_id = (int)$pdo->lastInsertId();

        // Send activation email
        send_credentials_email($pdo, $email, $full_name ?: $username, $username, $plain_pass, $my_ref_code);

        // Show credentials popup
        $success_data = [
            'username' => $username,
            'password' => $plain_pass,
            'referral' => $my_ref_code,
            'email'    => $email,
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/icon.jpg">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register — <?= h($site_name) ?></title>
  <meta name="description" content="Join <?= h($site_name) ?> and start your investment journey today.">
  <link rel="stylesheet" href="assets/css/main.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css"/>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
  <style>
    /* intl-tel-input dark theme overrides */
    .iti { width: 100%; display: block; }
    .iti__flag-container { border-radius: 10px 0 0 10px; }
    .iti__selected-flag { background: rgba(255,255,255,0.06); padding: 0 14px; border-radius: 10px 0 0 10px; border: 1px solid rgba(255,255,255,0.12); border-right: none; }
    .iti__country-list { background: #1a1a2e; border: 1px solid #333; color: #fff; border-radius: 8px; max-width: 300px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
    .iti__country.iti__highlight { background: rgba(255,255,255,0.1); }
    .iti__divider { border-bottom: 1px solid #333; }
    .iti__dial-code { color: #aaa; }
    .phone-group input.form-control { padding-left: 80px !important; }

    /* Country code dropdown */
    .phone-group { display:flex; gap:8px; position:relative; }
    
    .username-hint { font-size:0.78rem; color:#aaa; margin-top:5px; display:flex; align-items:center; gap:6px; }
    .username-hint .regen-btn { 
      font-size:0.75rem; cursor:pointer; color:var(--gold); background:none; border:none; padding:0; text-decoration:underline;
    }
    .auto-info-box {
      display:flex; align-items:center; gap:12px;
      background: rgba(245,197,24,0.06);
      border: 1px solid rgba(245,197,24,0.2);
      border-radius: 10px;
      padding: 12px 16px;
      margin-bottom: 20px;
    }
    .auto-info-box .ai-icon { font-size:1.4rem; }
    .auto-info-box .ai-text { font-size:0.82rem; color:#bbb; line-height:1.4; }
    .auto-info-box .ai-text strong { color:var(--gold); }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="navbar-inner">
    <a href="index.php" class="navbar-brand" style="padding:0;"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="height:40px;"></a>
    <div class="navbar-nav">
      <a href="login.php" class="nav-link">Already have an account? Login</a>
    </div>
  </div>
</nav>

<!-- SUCCESS MODAL -->
<?php if ($success_data): ?>
<div class="modal-overlay show" id="successModal">
  <div class="modal-box" style="max-width:500px;">
    <div class="modal-icon">🎉</div>
    <h2 style="text-align:center;margin:10px 0 4px;">Account Created!</h2>
    <p style="text-align:center;color:#aaa;font-size:0.9rem;margin-bottom:20px;">Welcome to <?= h($site_name) ?>! Your login credentials are below.</p>

    <div style="background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);border-radius:12px;overflow:hidden;margin-bottom:16px;">
      <?php
      $creds = [
        ['🪪 Member ID', $success_data['username']],
        ['🔑 Password', $success_data['password']],
        ['📧 Email', $success_data['email']],
        ['🔗 Your Referral Code', $success_data['referral']],
      ];
      foreach ($creds as $i => [$lbl, $val]):
      ?>
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;padding:12px 16px;<?= $i > 0 ? 'border-top:1px solid rgba(255,255,255,0.07)' : '' ?>">
        <span style="color:#aaa;font-size:0.82rem;flex-shrink:0;"><?= $lbl ?></span>
        <span style="color:#fff;font-weight:700;font-size:0.95rem;letter-spacing:0.03em;word-break:break-all;text-align:right;" id="cred-<?= $i ?>"><?= h($val) ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="background:rgba(0,196,140,0.08);border:1px solid rgba(0,196,140,0.3);border-radius:10px;padding:12px 14px;margin-bottom:12px;">
      📧 <span style="font-size:0.85rem;color:#00c48c;"><strong>Check your email!</strong> An activation email with your credentials has been sent to <strong><?= h($success_data['email']) ?></strong>.</span>
    </div>

    <div style="background:rgba(245,197,24,0.08);border:1px solid rgba(245,197,24,0.25);border-radius:10px;padding:12px 14px;margin-bottom:20px;">
      ⚠️ <span style="font-size:0.82rem;color:#ccc;">Your account is <strong style="color:var(--gold)">inactive</strong> until you make your first deposit (₹500–₹5,000) to start earning.</span>
    </div>

    <div style="display:flex;gap:10px;">
      <button onclick="copyAll()" class="btn btn-outline" style="flex:1">📋 Copy All</button>
      <a href="login.php" class="btn btn-gold" style="flex:1;text-align:center;">🔐 Login Now</a>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="auth-page" style="align-items:flex-start; padding-top:30px;">
  <div style="width:100%; max-width:640px; margin:0 auto; padding: 0 16px 40px;">

    <div class="auth-box" style="max-width:640px;">
      <div class="auth-logo">
        <img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="max-height:60px;">
        <h1 class="auth-title" style="margin-top:14px;">Create Your Account</h1>
        <p class="auth-subtitle">Join <?= h($site_name) ?> and start growing your wealth</p>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">⚠️ Please fix the errors below before continuing.</div>
      <?php endif; ?>

      <form method="POST" id="regForm" novalidate>

        <!-- 1. REFERRAL CODE FIRST -->
        <div class="form-group">
          <label class="form-label">Referral / Introducer Code <span class="required">*</span></label>
          <div style="position:relative">
            <input type="text" name="referral_code" id="referral_code"
              class="form-control <?= isset($errors['referral_code']) ? 'is-invalid' : '' ?>"
              placeholder="e.g. IG-AB12CD" value="<?= h($_POST['referral_code'] ?? '') ?>"
              style="text-transform:uppercase;letter-spacing:2px" required>
            <span id="ref-indicator" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);font-size:0.9rem"></span>
          </div>
          <?php if (isset($errors['referral_code'])): ?>
            <div class="form-error">⚠ <?= h($errors['referral_code']) ?></div>
          <?php else: ?>
            <div class="form-hint">Ask your sponsor for their referral code. This is mandatory.</div>
          <?php endif; ?>
        </div>

        <!-- 2. MEMBER ID (Auto-generated, not editable) -->
        <div class="form-group">
          <label class="form-label">Member ID (Username) <span class="required">*</span></label>
          <input type="text" name="username" id="username"
            class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>"
            placeholder="e.g. IG3F9AB2" value="<?= h($_POST['username'] ?? $suggested_username) ?>"
            style="text-transform:uppercase;letter-spacing:2px;font-weight:700;background:rgba(0,0,0,0.2);cursor:not-allowed;" required readonly>
          <?php if (isset($errors['username'])): ?>
            <div class="form-error">⚠ <?= h($errors['username']) ?></div>
          <?php else: ?>
            <div class="username-hint">
              🎲 Auto-generated unique ID &nbsp;|&nbsp;
              <button type="button" class="regen-btn" onclick="regenId()">🔄 Generate New ID</button>
            </div>
          <?php endif; ?>
        </div>

        <div class="grid-2">
          <!-- Full Name -->
          <div class="form-group">
            <label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control"
              placeholder="e.g. John Smith" value="<?= h($_POST['full_name'] ?? '') ?>">
          </div>

          <!-- Email -->
          <div class="form-group">
            <label class="form-label">Email Address <span class="required">*</span></label>
            <input type="email" name="email" id="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
              placeholder="you@gmail.com" value="<?= h($_POST['email'] ?? '') ?>" required>
            <?php if (isset($errors['email'])): ?>
              <div class="form-error">⚠ <?= h($errors['email']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Mobile with Country Code -->
        <div class="form-group">
          <label class="form-label">Mobile Number <span class="required">*</span></label>
          <div class="phone-group">
            <input type="hidden" name="country_code" id="country_code_hidden" value="<?= h($_POST['country_code'] ?? '+91') ?>">
            <input type="tel" name="mobile" id="mobile"
              class="form-control <?= isset($errors['mobile']) ? 'is-invalid' : '' ?>"
              placeholder="10-digit mobile number" value="<?= h($_POST['mobile'] ?? '') ?>" 
              required style="flex:1;" maxlength="10" minlength="10" pattern="\d{10}"
              oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);">
          </div>
          <?php if (isset($errors['mobile'])): ?>
            <div class="form-error">⚠ <?= h($errors['mobile']) ?></div>
          <?php endif; ?>
        </div>

        <!-- WhatsApp Number -->
        <div class="form-group">
          <label class="form-label">WhatsApp Number <span style="color:#aaa;font-size:0.8rem;">(optional)</span></label>
          <div class="phone-group">
            <div style="display:flex;align-items:center;gap:6px;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.12);border-radius:10px;padding:12px 14px;width:130px;flex-shrink:0;cursor:pointer;" onclick="sameAsPhone()">
              <span style="font-size:1.1rem;">💬</span>
              <span style="font-size:0.75rem;color:#aaa;">Same as<br>mobile?</span>
            </div>
            <input type="tel" name="whatsapp" id="whatsapp"
              class="form-control" placeholder="10-digit WhatsApp number"
              value="<?= h($_POST['whatsapp'] ?? '') ?>" style="flex:1;"
              maxlength="10" pattern="\d{10}"
              oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 10);">
          </div>
          <div class="form-hint">Include country code if different from mobile. Click 💬 to copy mobile number.</div>
        </div>

        <div class="grid-2">
          <!-- Address -->
          <div class="form-group">
            <label class="form-label">Address</label>
            <input type="text" name="address" class="form-control"
              placeholder="City, State, Country" value="<?= h($_POST['address'] ?? '') ?>">
          </div>

          <!-- DOB -->
          <div class="form-group">
            <label class="form-label">Date of Birth <span class="required">*</span></label>
            <input type="date" name="dob" class="form-control <?= isset($errors['dob']) ? 'is-invalid' : '' ?>"
              value="<?= h($_POST['dob'] ?? '') ?>" required max="<?= date('Y-m-d') ?>">
            <?php if (isset($errors['dob'])): ?>
              <div class="form-error">⚠ <?= h($errors['dob']) ?></div>
            <?php endif; ?>
          </div>
        </div>

        <div class="grid-2">
          <!-- Profession -->
          <div class="form-group">
            <label class="form-label">Profession</label>
            <input type="text" name="profession" class="form-control"
              placeholder="e.g. Business, Service" value="<?= h($_POST['profession'] ?? '') ?>">
          </div>
          <div class="form-group"></div>
        </div>

        <!-- Auto-password notice (compact) -->
        <div class="auto-info-box">
          <div class="ai-icon">🔐</div>
          <div class="ai-text"><strong>Password is Auto-Generated</strong> — A secure password will be shown after registration and also sent to your email. Save it immediately.</div>
        </div>

        <button type="submit" class="btn btn-gold btn-block" id="submitBtn">
          🚀 Create My Account
        </button>

        <p style="text-align:center;margin-top:18px;font-size:0.88rem;color:var(--text-muted)">
          Already registered? <a href="login.php">Login here</a>
        </p>
      </form>
    </div>
  </div>
</div>

<script>
// Intl-tel-input initialization
const mobileInput = document.querySelector("#mobile");
const countryCodeHidden = document.querySelector("#country_code_hidden");
const iti = window.intlTelInput(mobileInput, {
  initialCountry: "in",
  separateDialCode: true,
  preferredCountries: ["in", "us", "gb", "ae", "sa"],
  utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"
});

// Update hidden input on change
mobileInput.addEventListener("countrychange", function() {
  countryCodeHidden.value = '+' + iti.getSelectedCountryData().dialCode;
});

// Referral code real-time validation
let refTimeout;
const refInput = document.getElementById('referral_code');
const refIndicator = document.getElementById('ref-indicator');
if (refInput) {
  refInput.addEventListener('input', function() {
    clearTimeout(refTimeout);
    refIndicator.textContent = '⏳';
    const val = this.value.trim().toUpperCase();
    if (val.length < 4) { refIndicator.textContent = ''; return; }
    refTimeout = setTimeout(() => {
      fetch('api/check_referral.php?code=' + encodeURIComponent(val))
        .then(r => r.json())
        .then(data => { refIndicator.textContent = data.valid ? '✅' : '❌'; })
        .catch(() => { refIndicator.textContent = ''; });
    }, 400);
  });
}

// Regenerate auto username ID
function regenId() {
  const btn = document.querySelector('.regen-btn');
  btn.textContent = '⏳ Generating...';
  fetch('api/generate_username.php')
    .then(r => r.json())
    .then(data => {
      document.getElementById('username').value = data.username;
      btn.textContent = '🔄 Generate New ID';
    })
    .catch(() => {
      const randomNum = Math.floor(100000 + Math.random() * 900000);
      document.getElementById('username').value = 'IG' + randomNum;
      btn.textContent = '🔄 Generate New ID';
    });
}

// Copy mobile to WhatsApp
function sameAsPhone() {
  const mobile = document.getElementById('mobile').value;
  document.getElementById('whatsapp').value = mobile;
}

// Submit loading state
document.getElementById('regForm')?.addEventListener('submit', function() {
  const btn = document.getElementById('submitBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Creating Account...';
});

// Copy all credentials
function copyAll() {
  const items = document.querySelectorAll('[id^="cred-"]');
  const labels = ['Member ID','Password','Email','Referral Code'];
  let text = '<?= h($site_name) ?> Credentials\n' + '='.repeat(30) + '\n';
  items.forEach((el, i) => { text += labels[i] + ': ' + el.textContent + '\n'; });
  navigator.clipboard.writeText(text).then(() => alert('✅ Credentials copied to clipboard!'));
}
</script>
</body>
</html>
