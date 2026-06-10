<?php
// ============================================================
// login.php — User Login
// ============================================================
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
redirect_if_user_logged_in();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['user_name'] = $user['full_name'] ?: $user['username'];

            // Clear plain password after first login
            if (!$user['first_login_done']) {
                $pdo->prepare("UPDATE users SET plain_password = NULL, first_login_done = 1 WHERE id = ?")
                    ->execute([$user['id']]);
            }

            header('Location: ' . BASE_URL . '/user/dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$msg_map = [
    'login_required' => 'Please login to access that page.',
    'session_expired' => 'Your session has expired. Please login again.',
];
$flash_msg = $msg_map[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/icon.jpg">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="assets/css/main.css">
</head>
<body>
<nav class="navbar">
  <div class="navbar-inner">
    <a href="index.php" class="navbar-brand" style="padding:0;"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="height:40px;"></a>
    <div class="navbar-nav">
      <a href="register.php" class="btn btn-gold btn-sm">Join Now</a>
    </div>
  </div>
</nav>

<div class="auth-page">
  <div class="auth-box">
    <div class="auth-logo"><img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/logo.png" alt="Logo" style="max-height:60px; margin-bottom:12px;"><h1 class="auth-title" style="margin-top:12px">Welcome Back</h1>
      <p class="auth-subtitle">Login to your <?= h($site_name) ?> account</p>
    </div>

    <?php if ($flash_msg): ?>
      <div class="alert alert-warning">⚠ <?= h($flash_msg) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-danger">❌ <?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <div class="form-group">
        <label class="form-label">Username or Email <span class="required">*</span></label>
        <input type="text" name="username" id="username" class="form-control"
          placeholder="Enter your username or email"
          value="<?= h($_POST['username'] ?? '') ?>" required autocomplete="username">
      </div>
      <div class="form-group">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <label class="form-label" style="margin:0">Password <span class="required">*</span></label>
          <a href="forgot_password.php" style="font-size:0.8rem;color:var(--gold)">Forgot Password?</a>
        </div>
        <div style="position:relative;margin-top:6px">
          <input type="password" name="password" id="password" class="form-control"
            placeholder="Enter your password" required autocomplete="current-password" style="padding-right:50px">
          <button type="button" onclick="togglePwd()" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1rem" id="eyeBtn">👁</button>
        </div>
      </div>
      <button type="submit" class="btn btn-gold btn-block" id="loginBtn">
        🔐 Login
      </button>
    </form>

    <p style="text-align:center;margin-top:20px;font-size:0.88rem;color:var(--text-muted)">
      Don't have an account? <a href="register.php">Register here</a>
    </p>

  </div>
</div>

<script>
function togglePwd() {
  const pwd = document.getElementById('password');
  const btn = document.getElementById('eyeBtn');
  if (pwd.type === 'password') { pwd.type = 'text'; btn.textContent = '🙈'; }
  else { pwd.type = 'password'; btn.textContent = '👁'; }
}
document.getElementById('loginForm')?.addEventListener('submit', function() {
  const btn = document.getElementById('loginBtn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Logging in...';
});
</script>
</body>
</html>
