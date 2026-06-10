<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'profile.php';

$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $full_name   = trim($_POST['full_name'] ?? '');
        $mobile      = trim($_POST['mobile'] ?? '');
        $whatsapp    = trim($_POST['whatsapp'] ?? '');
        $address     = trim($_POST['address'] ?? '');
        $profession  = trim($_POST['profession'] ?? '');
        $dob         = trim($_POST['dob'] ?? '');
        $pdo->prepare("UPDATE users SET full_name=?,mobile=?,whatsapp=?,address=?,profession=?,dob=? WHERE id=?")
            ->execute([$full_name,$mobile,$whatsapp,$address,$profession,$dob,$user['id']]);
        $user = current_user($pdo);
        $success = 'Profile updated successfully!';
    }
    if ($action === 'verify_pan') {
        $pan = strtoupper(trim($_POST['pan_number'] ?? ''));
        if (preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]{1}$/', $pan)) {
            $pdo->prepare("UPDATE users SET pan_number=?, pan_status='pending' WHERE id=?")
                ->execute([$pan, $user['id']]);
            $user = current_user($pdo);
            $success = 'PAN submitted successfully. Pending Admin verification to activate your account.';
        } else {
            $error = 'Invalid PAN format. Must be 5 letters, 4 numbers, 1 letter (e.g. ABCDE1234F).';
        }
    }
    if ($action === 'cancel_pan') {
        $pdo->prepare("UPDATE users SET pan_status=NULL, pan_number=NULL WHERE id=?")->execute([$user['id']]);
        $user = current_user($pdo);
        $success = "PAN submission cancelled. You can now submit a new PAN number.";
    }
    if ($action === 'send_email_verify') {
        $new_email = trim($_POST['email'] ?? '');
        if (filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $vcode = bin2hex(random_bytes(16));
            $pdo->prepare("UPDATE users SET email=?, email_verified=0, email_vcode=? WHERE id=?")
                ->execute([$new_email, $vcode, $user['id']]);
            $user = current_user($pdo);
            
            $link = BASE_URL . "/user/verify_email.php?code=" . $vcode;
            
            require_once __DIR__ . '/../includes/mailer.php';
            if (send_verification_email($pdo, $new_email, $link)) {
                $success = "Verification link sent to $new_email! Please check your inbox.";
            } else {
                $error = "Failed to send email via SMTP.";
                $success = "Verification link generated (Local Fallback): <a href='$link' style='text-decoration:underline; font-weight:800; color:#15803d; margin-left:10px;'>[Click Here to Verify]</a>";
            }
        } else {
            $error = "Invalid email format.";
        }
    }
    if ($action === 'edit_email_request') {
        $pdo->prepare("UPDATE users SET email_verified=0 WHERE id=?")->execute([$user['id']]);
        $user = current_user($pdo);
        $success = "You can now update and re-verify your email address.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Profile - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
<style>
.pw{max-width:800px;margin:0 auto;padding:24px 16px}
.pg-title{font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px}
.pg-sub{font-size:.88rem;color:var(--muted);margin-bottom:24px}
.profile-hero{background:linear-gradient(135deg,#0F172A 0%,#1e3a5f 60%,#0F172A 100%);border-radius:20px;padding:28px;display:flex;align-items:center;gap:20px;margin-bottom:24px}
.ph-avatar{width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,#7C3AED,#22D3EE);display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:800;color:#fff;flex-shrink:0}
.ph-name{font-size:1.3rem;font-weight:800;margin-bottom:4px;color:#fff}
.ph-meta{font-size:.83rem;color:rgba(255,255,255,.7)}
.ph-ref{background:rgba(255,255,255,.1);border-radius:8px;padding:8px 14px;margin-top:10px;font-size:.8rem;display:inline-flex;align-items:center;gap:8px;color:#fff}
.ph-ref-code{font-family:monospace;font-weight:700;letter-spacing:1px}
.copy-btn{padding:4px 10px;background:rgba(255,255,255,.2);border:none;color:#fff;border-radius:6px;font-size:.72rem;font-weight:700;cursor:pointer}
.form-card{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:24px;margin-bottom:20px}
.fc-title{font-size:1rem;font-weight:700;color:var(--text);margin-bottom:18px;display:flex;align-items:center;gap:8px}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:600px){.form-grid{grid-template-columns:1fr}}
.fgrp{margin-bottom:0}
.fgrp label{display:block;font-size:.78rem;font-weight:700;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px}
.fgrp input,.fgrp textarea,.fgrp select{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:.9rem;font-family:inherit;outline:none;transition:.2s;background:var(--bg);color:var(--text)}
.fgrp input:focus,.fgrp textarea:focus{border-color:#7C3AED;box-shadow:0 0 0 3px rgba(124,58,237,.1)}
.fgrp input[readonly]{background:var(--bg2);color:var(--muted)}
.fgrp textarea{resize:vertical;min-height:80px}
.btn-save{padding:12px 28px;background:linear-gradient(90deg,#7C3AED,#22D3EE);border:none;color:#fff;border-radius:12px;font-weight:700;cursor:pointer;font-size:.9rem;margin-top:16px;transition:.2s}
.btn-save:hover{opacity:.9}
.alert{padding:12px 16px;border-radius:10px;font-size:.85rem;font-weight:600;margin-bottom:16px}
.a-success{background:#f0fdf4;color:#15803d;border:1px solid #86efac}
.a-error{background:#fef2f2;color:#dc2626;border:1px solid #fca5a5}
.info-row{display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid var(--bg)}
.info-row:last-child{border-bottom:none}
.ir-label{font-size:.8rem;color:var(--muted);font-weight:600}
.ir-val{font-size:.9rem;color:var(--text);font-weight:700}
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
<div class="pw">
<div class="pg-title">Profile</div>
<div class="pg-sub">Manage your personal details and referral information</div>

<?php if($success): ?><div class="alert a-success"><?= h($success) ?></div><?php endif; ?>
<?php if($error):   ?><div class="alert a-error"><?= h($error) ?></div><?php endif; ?>

<!-- PROFILE HERO -->
<div class="profile-hero">
  <div class="ph-avatar"><?= strtoupper(substr($user['username'],0,1)) ?></div>
  <div>
    <div class="ph-name"><?= h($user['full_name']??$user['username']) ?></div>
    <div class="ph-meta">@<?= h($user['username']) ?> &nbsp;|&nbsp; <?= h($user['email']) ?> &nbsp;|&nbsp; <?= ucfirst($user['status']) ?></div>
    <div class="ph-ref">
      Referral Code: <span class="ph-ref-code" id="refCode"><?= h($user['referral_code']) ?></span>
      <button class="copy-btn" onclick="navigator.clipboard.writeText('<?= h($user['referral_code']) ?>').then(()=>{this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',2e3)})">Copy</button>
    </div>
  </div>
</div>

<!-- ACCOUNT INFO -->
<div class="form-card">
  <div class="fc-title">📋 Account Information</div>
  <div class="info-row"><span class="ir-label">Member ID</span><span class="ir-val">#<?= $user['id'] ?></span></div>
  <div class="info-row"><span class="ir-label">Username</span><span class="ir-val">@<?= h($user['username']) ?></span></div>
  <div class="info-row"><span class="ir-label">Email</span><span class="ir-val"><?= h($user['email']) ?></span></div>
  <div class="info-row"><span class="ir-label">Wallet Balance</span><span class="ir-val" style="color:#16a34a">&#8377;<?= number_format((float)$user['wallet_balance'],2) ?></span></div>
  <div class="info-row"><span class="ir-label">Member Since</span><span class="ir-val"><?= date('d M Y',strtotime($user['created_at'])) ?></span></div>
  <div class="info-row"><span class="ir-label">Status</span><span class="ir-val" style="color:<?= $user['status']==='active'?'#16a34a':'#dc2626' ?>"><?= ucfirst($user['status']) ?></span></div>
</div>

<!-- PAN VERIFICATION -->
<div class="form-card">
  <div class="fc-title">🛡️ KYC / PAN Verification</div>
  <?php if($user['pan_status'] === 'verified'): ?>
    <div class="alert a-success" style="margin-bottom:0">✅ PAN Verified (<?= h($user['pan_number']) ?>) - Your account is fully active.</div>
  <?php elseif($user['pan_status'] === 'pending'): ?>
    <div class="alert" style="background:#fffbeb;color:#b45309;border:1px solid #fde68a;margin-bottom:14px">⏳ PAN Verification Pending for <strong><?= h($user['pan_number']) ?></strong>. Waiting for admin approval.</div>
    <form method="POST" style="margin:0" onsubmit="return confirm('Are you sure you want to cancel the pending PAN and re-submit?');">
      <input type="hidden" name="action" value="cancel_pan">
      <button type="submit" style="background:none; border:none; color:var(--blue); font-size:0.8rem; font-weight:700; cursor:pointer; text-decoration:underline;">Incorrect PAN? Cancel & Re-submit</button>
    </form>
  <?php else: ?>
    <p style="font-size:.83rem;color:var(--muted);margin-bottom:14px">Please verify your PAN card to activate your account and start trading.</p>
    <form method="POST" id="panForm" style="display:flex;gap:12px;align-items:flex-end">
      <input type="hidden" name="action" value="verify_pan">
      <div class="fgrp" style="flex:1">
        <label>PAN Number</label>
        <input type="text" name="pan_number" id="panInput" placeholder="ABCDE1234F" required maxlength="10" style="text-transform:uppercase">
      </div>
      <button type="button" class="btn-save" style="margin-top:0" id="btnVerifyPan">Verify</button>
    </form>
    <div id="panLoader" style="display:none; font-size:0.85rem; color:#f59e0b; margin-top:10px; font-weight:bold;">⏳ Fetching records from Income Tax Department...</div>
  <?php endif; ?>
</div>

<!-- EMAIL VERIFICATION -->
<div class="form-card">
  <div class="fc-title">✉️ Email Verification</div>
  <?php if($user['email_verified']): ?>
    <div class="alert a-success" style="margin-bottom:0; display:flex; justify-content:space-between; align-items:center;">
      <span>✅ Email Verified (<strong><?= h($user['email']) ?></strong>)</span>
      <form method="POST" style="margin:0;" onsubmit="return confirm('Do you want to change your email? This will require re-verification.');">
        <input type="hidden" name="action" value="edit_email_request">
        <button type="submit" style="background:none; border:none; color:var(--blue); font-size:0.8rem; font-weight:700; cursor:pointer; text-decoration:underline; padding:0;">Edit</button>
      </form>
    </div>
  <?php else: ?>
    <div class="alert a-error" style="margin-bottom:14px">❌ Email not verified. Please verify your email address to secure your account.</div>
    <form method="POST" style="display:flex;gap:12px;align-items:flex-end">
      <input type="hidden" name="action" value="send_email_verify">
      <div class="fgrp" style="flex:1">
        <label>Registered Email</label>
        <input type="email" name="email" value="<?= h($user['email']) ?>" required>
      </div>
      <button type="submit" class="btn-save" style="margin-top:0">Send Verification Link</button>
    </form>
  <?php endif; ?>
</div>

<!-- UPDATE PROFILE -->
<div class="form-card">
  <div class="fc-title">👤 Update Profile</div>
  <form method="POST">
    <input type="hidden" name="action" value="update_profile">
    <div class="form-grid">
      <div class="fgrp"><label>Full Name</label><input type="text" name="full_name" value="<?= h($user['full_name']??'') ?>" required></div>
      <div class="fgrp"><label>Mobile</label><input type="text" name="mobile" value="<?= h($user['mobile']??'') ?>"></div>
      <div class="fgrp"><label>WhatsApp</label><input type="text" name="whatsapp" value="<?= h($user['whatsapp']??'') ?>"></div>
      <div class="fgrp"><label>Date of Birth</label><input type="date" name="dob" value="<?= h($user['dob']??'') ?>" max="<?= date('Y-m-d') ?>"></div>
      <div class="fgrp"><label>Profession</label><input type="text" name="profession" value="<?= h($user['profession']??'') ?>"></div>
      <div class="fgrp" style="grid-column:1/-1"><label>Address</label><textarea name="address"><?= h($user['address']??'') ?></textarea></div>
    </div>
    <button type="submit" class="btn-save">Save Changes</button>
  </form>
</div>

<!-- REFERRAL LINK -->
<div class="form-card">
  <div class="fc-title">🔗 Your Referral Link</div>
  <p style="font-size:.83rem;color:var(--muted);margin-bottom:14px">Share your unique link to earn referral commissions when new members join and invest.</p>
  <div style="display:flex;align-items:center;gap:8px;background:var(--bg2);border:1.5px solid var(--border);border-radius:10px;padding:12px 14px">
    <span id="refLink" style="flex:1;font-size:.83rem;color:var(--text);word-break:break-all">http://localhost/Infinitegrow/register.php?ref=<?= h($user['referral_code']) ?></span>
    <button onclick="navigator.clipboard.writeText(document.getElementById('refLink').textContent).then(()=>{this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',2e3)})" style="padding:8px 16px;background:#0F172A;color:#fff;border:none;border-radius:8px;font-size:.78rem;font-weight:700;cursor:pointer;white-space:nowrap">Copy Link</button>
  </div>
</div>
</div>
</div>
</main>
</div>
<script>
function toggleSidebar(){
  var s=document.getElementById('appSidebar');
  if(window.innerWidth<=900){s.classList.toggle('open');}
  else{s.classList.toggle('collapsed');}
}

function toggleLight() {
    document.body.classList.toggle("light");
    localStorage.setItem("theme", document.body.classList.contains("light") ? "light" : "dark");
}
document.addEventListener("DOMContentLoaded", function() {
    if (localStorage.getItem("theme") === "light") {
        document.body.classList.add("light");
    }
});


// Simulated Auto Fetch PAN API Logic
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('btnVerifyPan');
    if(btn) {
        btn.addEventListener('click', function() {
            const panInput = document.getElementById('panInput').value.trim();
            const regex = /^[a-zA-Z]{5}[0-9]{4}[a-zA-Z]{1}$/;
            if(!regex.test(panInput)) {
                alert("Invalid PAN format! Please enter a valid PAN (e.g. ABCDE1234F).");
                return;
            }
            // Show loader
            document.getElementById('panLoader').style.display = 'block';
            btn.disabled = true;
            btn.textContent = 'Verifying...';
            
            // Simulate 2 second API delay
            setTimeout(() => {
                document.getElementById('panForm').submit();
            }, 2000);
        });
    }
});
</script>
</body>
</html>








