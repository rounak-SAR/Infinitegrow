<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'settings.php';

$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'change_password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $con = $_POST['confirm_password'] ?? '';
        if (!password_verify($cur, $user['password_hash']) && $cur !== $user['plain_password']) { $error = 'Current password is incorrect'; }
        elseif (strlen($new) < 6) { $error = 'New password must be at least 6 characters'; }
        elseif ($new !== $con) { $error = 'Passwords do not match'; }
        else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET password_hash=?,plain_password=? WHERE id=?")->execute([$hash,$new,$user['id']]);
            $success = 'Password changed successfully!';
        }
    } elseif ($action === 'contact_admin') {
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if ($subject && $message) {
            $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)")
                ->execute([$user['full_name'] ?: $user['username'], $user['email'], $subject, $message]);
            $success = 'Message sent to admin successfully! We will get back to you soon.';
        } else {
            $error = 'Please fill out both subject and message.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Settings - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
<style>
.pw{max-width:700px;margin:0 auto;padding:24px 16px}
.pg-title{font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px}
.pg-sub{font-size:.88rem;color:var(--muted);margin-bottom:24px}
.form-card{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:24px;margin-bottom:20px}
.fc-title{font-size:1rem;font-weight:700;color:var(--text);margin-bottom:18px;display:flex;align-items:center;gap:8px}
.fgrp{margin-bottom:16px}
.fgrp label{display:block;font-size:.78rem;font-weight:700;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px}
.fgrp input{width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:.9rem;font-family:inherit;outline:none;transition:.2s;background:var(--bg);color:var(--text)}
.fgrp input:focus{border-color:#7C3AED;box-shadow:0 0 0 3px rgba(124,58,237,.1)}
.btn-save{width:100%;padding:14px;background:linear-gradient(90deg,#7C3AED,#22D3EE);border:none;color:#fff;border-radius:12px;font-weight:800;cursor:pointer;font-size:1rem;margin-top:8px;transition:.2s}
.btn-save:hover{opacity:.9}
.alert{padding:12px 16px;border-radius:10px;font-size:.85rem;font-weight:600;margin-bottom:16px}
.a-success{background:#f0fdf4;color:#15803d;border:1px solid #86efac}
.a-error{background:#fef2f2;color:#dc2626;border:1px solid #fca5a5}
.pref-row{display:flex;justify-content:space-between;align-items:center;padding:14px 0;border-bottom:1px solid var(--bg)}
.pref-row:last-child{border-bottom:none}
.pr-info h4{font-size:.9rem;font-weight:700;color:var(--text);margin-bottom:4px}
.pr-info p{font-size:.78rem;color:var(--muted)}
/* Toggle Switch */
.switch{position:relative;display:inline-block;width:44px;height:24px}
.switch input{opacity:0;width:0;height:0}
.slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background-color:#cbd5e1;transition:.4s;border-radius:24px}
.slider:before{position:absolute;content:"";height:18px;width:18px;left:3px;bottom:3px;background-color:white;transition:.4s;border-radius:50%}
input:checked + .slider{background-color:#7C3AED}
input:checked + .slider:before{transform:translateX(20px)}
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
<div class="pw">
<div class="pg-title">Settings & Security</div>
<div class="pg-sub">Manage your security credentials and platform preferences</div>

<?php if($success): ?><div class="alert a-success"><?= h($success) ?></div><?php endif; ?>
<?php if($error):   ?><div class="alert a-error"><?= h($error) ?></div><?php endif; ?>

<!-- CHANGE PASSWORD -->
<div class="form-card">
  <div class="fc-title">🔐 Change Password</div>
  <form method="POST">
    <input type="hidden" name="action" value="change_password">
    <div class="fgrp"><label>Current Password</label><input type="password" name="current_password" required></div>
    <div class="fgrp"><label>New Password</label><input type="password" name="new_password" minlength="6" required></div>
    <div class="fgrp"><label>Confirm New Password</label><input type="password" name="confirm_password" required></div>
    <button type="submit" class="btn-save">Update Password</button>
  </form>
</div>

<!-- CONTACT ADMIN -->
<div class="form-card">
  <div class="fc-title">✉️ Contact Administrator</div>
  <p style="font-size:0.85rem; color:var(--muted); margin-bottom:16px;">Having issues with your account or PAN verification? Send a direct message to the administration team.</p>
  <form method="POST">
    <input type="hidden" name="action" value="contact_admin">
    <div class="fgrp"><label>Subject</label><input type="text" name="subject" required placeholder="e.g. Help with PAN Verification"></div>
    <div class="fgrp">
      <label>Message</label>
      <textarea name="message" required placeholder="Describe your issue here..." style="width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:0.9rem;font-family:inherit;outline:none;background:var(--bg);color:var(--text);resize:vertical;min-height:100px;"></textarea>
    </div>
    <button type="submit" class="btn-save">Send Message</button>
  </form>
</div>


</div>
</div>
</main>
</div>
</body>
</html>







