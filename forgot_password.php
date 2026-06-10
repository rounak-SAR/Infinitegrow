<?php
// forgot_password.php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';

if (session_status() === PHP_SESSION_NONE) session_start();
redirect_if_user_logged_in();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Please enter a valid email address.';
        $msg_type = 'danger';
    } else {
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE email = ? AND status = 'active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?")
                ->execute([$token, $expires, $user['id']]);

            $reset_link = BASE_URL . "/reset_password.php?token=$token";
            
            if (send_password_reset_email($pdo, $email, $user['username'], $reset_link)) {
                $msg = 'A password reset link has been sent to your email address.';
                $msg_type = 'success';
            } else {
                $msg = 'SMTP/Mail not configured! (Local testing fallback): <br><br> <a href="'.$reset_link.'" style="color:#000;background:#F5C518;padding:5px 10px;border-radius:4px;text-decoration:none;font-weight:bold;">Click Here to Reset Password</a>';
                $msg_type = 'warning';
            }
        } else {
            // Generic message for security (or debug if testing)
            if ($_SERVER['HTTP_HOST'] === 'localhost') {
                $msg = 'DEBUG: Email does not exist in the database or user is inactive!';
                $msg_type = 'danger';
            } else {
                $msg = 'If the email exists, a password reset link has been sent.';
                $msg_type = 'success';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/icon.jpg">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Forgot Password — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-inner">
    <a href="index.php" class="navbar-brand" style="padding:0;"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="height:40px;"></a>
    <div class="navbar-nav">
      <a href="login.php" class="btn btn-outline btn-sm">Login</a>
    </div>
  </div>
</nav>

<div class="auth-page">
  <div class="auth-box">
    <div class="auth-logo"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="max-height:60px; margin-bottom:12px;"><h1 class="auth-title" style="margin-top:12px">Forgot Password</h1>
      <p class="auth-subtitle">Enter your email to receive a reset link</p>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $msg_type ?>"> <?= h($msg) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">Registered Email <span class="required">*</span></label>
        <input type="email" name="email" class="form-control"
          placeholder="Enter your email address" required>
      </div>
      <button type="submit" class="btn btn-gold btn-block">
        ✉️ Send Reset Link
      </button>
    </form>

    <p style="text-align:center;margin-top:20px;font-size:0.88rem;color:var(--text-muted)">
      Remember your password? <a href="login.php">Login here</a>
    </p>
  </div>
</div>
</body>
</html>
