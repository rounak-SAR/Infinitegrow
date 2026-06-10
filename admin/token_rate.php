<?php
// admin/token_rate.php — Manage Crypto/Token Live Rate
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_name = trim($_POST['token_name'] ?? '');
    $token_rate = (float)($_POST['token_rate'] ?? 0);
    $token_sign = trim($_POST['token_sign'] ?? '$');
    
    if ($token_name && $token_rate > 0) {
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=?")
            ->execute(['live_token_name', $token_name, $token_name]);
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=?")
            ->execute(['live_token_rate', $token_rate, $token_rate]);
        $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=?")
            ->execute(['live_token_sign', $token_sign, $token_sign]);
            
        $msg = '✅ Live token rate updated successfully.';
    } else {
        $msg = '❌ Invalid input.';
    }
}

$token_name = get_setting($pdo, 'live_token_name', 'INF Token');
$token_rate = (float)get_setting($pdo, 'live_token_rate', '1.00');
$token_sign = get_setting($pdo, 'live_token_sign', '$');

$page_title = 'Live Token Rate';
$page_sub   = 'Set the internal conversion rate for crypto stakes';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Token Rate — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <?php if ($msg): ?>
        <div class="alert <?= str_starts_with($msg,'✅')?'alert-success':'alert-danger' ?>"><?= h($msg) ?></div>
      <?php endif; ?>

      <div class="card" style="max-width:500px">
        <div class="card-title"><span class="ct-icon">🪙</span> Update Platform Token Rate</div>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-bottom:20px">
          If your platform relies on an internal crypto token (like ATL or USDT equivalents), set its current USD value here. This value will reflect across the user dashboards.
        </p>

        <form method="POST">
          <div class="form-group">
            <label class="form-label">Token Name / Symbol</label>
            <input type="text" name="token_name" class="form-control" value="<?= h($token_name) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Currency Sign (e.g., $, ₹, €)</label>
            <input type="text" name="token_sign" class="form-control" value="<?= h($token_sign) ?>" required>
          </div>
          <div class="form-group">
            <label class="form-label">Current Rate</label>
            <div style="display:flex;align-items:center;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:var(--radius-sm)">
              <span style="padding:0 14px;color:var(--text-muted);font-weight:700"><?= h($token_sign) ?></span>
              <input type="number" step="0.0001" name="token_rate" class="form-control" value="<?= $token_rate ?>" style="border:none;background:transparent" required>
            </div>
          </div>
          <button type="submit" class="btn btn-gold btn-block">Update Live Rate</button>
        </form>
      </div>

    </div>
  </div>
</div>
</body>
</html>
