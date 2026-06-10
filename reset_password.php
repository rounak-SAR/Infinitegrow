<?php
// reset_password.php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
redirect_if_user_logged_in();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';
$msg_type = '';
$token = $_GET['token'] ?? '';
$valid_token = false;
$user_id = null;

if (!empty($token)) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW() AND status = 'active'");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    if ($user) {
        $valid_token = true;
        $user_id = $user['id'];
    } else {
        $msg = 'Invalid or expired password reset link.';
        $msg_type = 'danger';
    }
} else {
    $msg = 'No reset token provided.';
    $msg_type = 'danger';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid_token) {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $msg = 'Password must be at least 6 characters.';
        $msg_type = 'danger';
    } elseif ($password !== $confirm) {
        $msg = 'Passwords do not match.';
        $msg_type = 'danger';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?")
            ->execute([$hash, $user_id]);
        
        header("Location: login.php?msg=" . urlencode("Password has been reset successfully. You can now login."));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/icon.jpg">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reset Password — <?= h($site_name) ?></title>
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
    <div class="auth-logo"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="max-height:60px; margin-bottom:12px;"><h1 class="auth-title" style="margin-top:12px">Reset Password</h1>
      <p class="auth-subtitle">Create a new password for your account</p>
    </div>

    <?php if ($msg): ?>
      <div class="alert alert-<?= $msg_type ?>"> <?= h($msg) ?></div>
    <?php endif; ?>

    <?php if ($valid_token): ?>
    <form method="POST">
      <div class="form-group">
        <label class="form-label">New Password <span class="required">*</span></label>
        <input type="password" name="password" class="form-control" placeholder="Min 6 characters" required>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm New Password <span class="required">*</span></label>
        <input type="password" name="confirm_password" class="form-control" placeholder="Type password again" required>
      </div>
      <button type="submit" class="btn btn-gold btn-block">
        🔐 Reset Password
      </button>
    </form>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
