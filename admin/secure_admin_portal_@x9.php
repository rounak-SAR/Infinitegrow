<?php
// ============================================================
// admin/index.php — Admin Login
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
redirect_if_admin_logged_in();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_user'] = $admin['username'];
        $_SESSION['admin_name'] = $admin['full_name'] ?: $admin['username'];
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Invalid admin credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    body { display:flex; align-items:center; justify-content:center; min-height:100vh; }
    .admin-login-box {
      background: var(--navy-card);
      border: 1px solid var(--border);
      border-top: 3px solid var(--gold);
      border-radius: var(--radius);
      padding: 40px;
      width: 100%;
      max-width: 420px;
      box-shadow: 0 30px 80px rgba(0,0,0,0.5);
    }
    .login-logo { text-align:center; margin-bottom:28px; }
    .login-logo img {
      max-height:55px; 
      margin-bottom:12px;
      background: rgba(255, 255, 255, 0.85);
      padding: 6px 16px;
      border-radius: 8px;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }
    .login-logo h1 { font-family:'Poppins',sans-serif; font-size:1.4rem; font-weight:700; }
    .login-logo p { color:var(--text-muted); font-size:0.85rem; margin-top:4px; }
    .admin-badge {
      display:inline-flex; align-items:center; gap:6px;
      background:var(--gold-soft); border:1px solid var(--gold-border);
      color:var(--gold); font-size:0.72rem; font-weight:700;
      padding:4px 12px; border-radius:20px; margin-bottom:20px;
      letter-spacing:0.06em; text-transform:uppercase;
    }
  </style>
</head>
<body>
<div class="admin-login-box">
  <div class="login-logo">
    <img src="<?= BASE_URL ?>/logo.png" alt="<?= h($site_name) ?>" onerror="this.style.display='none'">
    <h1><?= h($site_name) ?></h1>
    <p>Administration Panel</p>
  </div>
  <div style="text-align:center;margin-bottom:24px">
    <span class="admin-badge">🛡️ Secure Admin Access</span>
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger">❌ <?= h($error) ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label class="form-label">Admin Username</label>
      <input type="text" name="username" class="form-control" placeholder="Enter admin username" required autocomplete="username">
    </div>
    <div class="form-group">
      <label class="form-label">Password</label>
      <div style="position:relative">
        <input type="password" name="password" id="admin_password" class="form-control" placeholder="Enter password" required autocomplete="current-password" style="padding-right:40px">
        <button type="button" onclick="toggleAdminPwd()" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:1.1rem" id="eyeBtn">👁</button>
      </div>
    </div>
    <button type="submit" class="btn btn-gold btn-block" style="margin-top:8px">
      🔐 Login to Admin Panel
    </button>
  </form>

  <script>
    function toggleAdminPwd() {
      const pwd = document.getElementById('admin_password');
      const btn = document.getElementById('eyeBtn');
      if (pwd.type === 'password') {
        pwd.type = 'text';
        btn.textContent = '👁‍🗨';
      } else {
        pwd.type = 'password';
        btn.textContent = '👁';
      }
    }
  </script>

  <p style="text-align:center;margin-top:20px;font-size:0.8rem;color:var(--text-dim)">
    <a href="../index.php" style="color:var(--text-muted)">← Back to Main Site</a>
  </p>
</div>
</body>
</html>
