<?php
// admin/salary_status.php — Auto-display commission earners with toggle
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name    = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$pending_deps = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds  = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$msg = '';

// Handle status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user'])) {
    $uid  = (int)$_POST['toggle_user'];
    $curr = $_POST['curr_status'] ?? 'active';
    $new  = $curr === 'active' ? 'inactive' : 'active';
    $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$new, $uid]);
    $msg = '✅ Member salary status updated.';
}

// Fetch ALL users who have earned commissions — auto-generated from the commissions table
// This mirrors Avenexture: "salary status" = list of members + their earned income + active/inactive toggle
$members = $pdo->query("
    SELECT 
        u.id,
        u.username,
        u.full_name,
        u.referral_code,
        u.status,
        u.total_invested,
        u.wallet_balance,
        COALESCE(SUM(c.amount), 0) AS total_commission,
        COUNT(DISTINCT c.id) AS commission_count
    FROM users u
    LEFT JOIN commissions c ON c.user_id = u.id
    GROUP BY u.id
    ORDER BY total_commission DESC, u.id DESC
")->fetchAll();

$page_title = 'Salary Status';
$page_sub   = 'Manage member commission payout status';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Salary Status — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <?php if ($msg): ?>
        <div class="alert alert-success"><?= h($msg) ?></div>
      <?php endif; ?>

      <div class="card" style="padding:0">
        <div style="padding:18px 20px 14px;border-bottom:1px solid var(--border)" class="d-flex justify-between align-center">
          <div class="card-title" style="margin:0">💼 MANAGE SALARY STATUS</div>
          <div class="text-muted" style="font-size:0.8rem"><?= count($members) ?> members</div>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>SL NO.</th>
                <th>Member ID</th>
                <th>Name</th>
                <th>Total Invested</th>
                <th>Total Earned</th>
                <th>Wallet Balance</th>
                <th>Commissions</th>
                <th>3X Effect (Status)</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($members)): ?>
              <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--text-muted)">No members registered yet.</td></tr>
            <?php else: ?>
            <?php foreach ($members as $i => $m): ?>
            <tr>
              <td class="text-muted"><?= $i + 1 ?></td>
              <td>
                <span style="font-weight:600;color:var(--gold);font-family:monospace"><?= h($m['referral_code']) ?></span>
              </td>
              <td class="fw-700"><?= h($m['full_name'] ?: $m['username']) ?></td>
              <td class="text-gold fw-700"><?= fmt_inr((float)$m['total_invested']) ?></td>
              <td class="text-emerald fw-700"><?= fmt_inr((float)$m['total_commission']) ?></td>
              <td><?= fmt_inr((float)$m['wallet_balance']) ?></td>
              <td class="text-muted"><?= $m['commission_count'] ?> entries</td>
              <td>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="toggle_user" value="<?= $m['id'] ?>">
                  <input type="hidden" name="curr_status" value="<?= $m['status'] ?>">
                  <?php if ($m['status'] === 'active'): ?>
                    <button type="submit" class="btn-xs" style="background:rgba(0,196,140,0.1);border:1px solid rgba(0,196,140,0.3);color:var(--emerald);cursor:pointer;padding:4px 10px;border-radius:4px">
                      Yes / Click to Disable
                    </button>
                  <?php else: ?>
                    <button type="submit" class="btn-xs" style="background:rgba(255,75,107,0.1);border:1px solid rgba(255,75,107,0.3);color:var(--red);cursor:pointer;padding:4px 10px;border-radius:4px">
                      No / Click to Enable
                    </button>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div>
  </div>
</div>
</body>
</html>
