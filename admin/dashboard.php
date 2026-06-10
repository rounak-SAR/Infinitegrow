<?php
// admin/dashboard.php — Admin Dashboard
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$ref_pct   = (float)get_setting($pdo, 'referral_commission_pct', '8');
$bin_pct   = (float)get_setting($pdo, 'binary_commission_pct', '8');

// KPIs
$total_users     = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$active_users    = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$total_deposits  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='approved'")->fetchColumn();
$total_invested  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM investments WHERE status IN ('active','completed')")->fetchColumn();
$pending_deps    = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds     = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$total_comm      = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions")->fetchColumn();
$total_ref_comm  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE type='referral'")->fetchColumn();
$total_bin_comm  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE type='binary'")->fetchColumn();
$total_roi_comm  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE type='roi'")->fetchColumn();
$today_deposits  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='approved' AND DATE(approved_at)=CURDATE()")->fetchColumn();
$today_joins     = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at)=CURDATE()")->fetchColumn();

// Pending deposits table
$recent_pending = $pdo->query("
    SELECT d.*, u.username, u.mobile, u.referral_code
    FROM deposits d JOIN users u ON d.user_id=u.id
    WHERE d.status='pending' ORDER BY d.created_at DESC LIMIT 10
")->fetchAll();

// Recent registrations
$recent_users = $pdo->query("
    SELECT u.*, (SELECT COUNT(*) FROM deposits WHERE user_id=u.id AND status='approved') dep_count
    FROM users u ORDER BY created_at DESC LIMIT 8
")->fetchAll();

// Recent commissions
$recent_comms = $pdo->query("
    SELECT c.*, u.username FROM commissions c
    JOIN users u ON c.user_id=u.id
    ORDER BY c.created_at DESC LIMIT 8
")->fetchAll();

$page_title = 'Dashboard';
$page_sub   = 'Welcome back · ' . date('d M Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>

    <div class="page-body">

      <!-- Alert: pending actions -->
      <?php if ($pending_deps > 0 || $pending_wds > 0): ?>
      <div class="notice-banner" style="margin-bottom:24px">
        <div class="nb-icon">⚠️</div>
        <div class="nb-text">
          <div class="nb-title">Action Required</div>
          <div class="nb-sub">
            <?= $pending_deps > 0 ? "$pending_deps deposit(s) pending approval · " : '' ?>
            <?= $pending_wds > 0 ? "$pending_wds withdrawal(s) awaiting processing" : '' ?>
          </div>
        </div>
        <a href="deposits.php" class="btn btn-gold btn-sm">Review →</a>
      </div>
      <?php endif; ?>

      <!-- KPI Grid -->
      <div class="kpi-grid">
        <div class="kpi-card k-gold">
          <div class="kpi-icon">👥</div>
          <div class="kpi-label">Total Members</div>
          <div class="kpi-val"><?= number_format($total_users) ?></div>
          <div class="kpi-sub"><?= $active_users ?> active · <?= $today_joins ?> today</div>
        </div>
        <div class="kpi-card k-green">
          <div class="kpi-icon">💰</div>
          <div class="kpi-label">Total Invested</div>
          <div class="kpi-val"><?= fmt_inr($total_invested) ?></div>
          <div class="kpi-sub">Total user deposits: <?= fmt_inr($total_deposits) ?></div>
        </div>
        <div class="kpi-card k-blue">
          <div class="kpi-icon">🏆</div>
          <div class="kpi-label">Total Commissions</div>
          <div class="kpi-val"><?= fmt_inr($total_comm) ?></div>
          <div class="kpi-sub">Ref <?= fmt_inr($total_ref_comm) ?> · Bin <?= fmt_inr($total_bin_comm) ?> · ROI <?= fmt_inr($total_roi_comm) ?></div>
        </div>
        <div class="kpi-card k-red">
          <div class="kpi-icon">⏳</div>
          <div class="kpi-label">Pending Deposits</div>
          <div class="kpi-val"><?= $pending_deps ?></div>
          <div class="kpi-sub"><a href="deposits.php" class="text-gold">Review now →</a></div>
        </div>
        <div class="kpi-card k-purple">
          <div class="kpi-icon">💸</div>
          <div class="kpi-label">Pending Withdrawals</div>
          <div class="kpi-val"><?= $pending_wds ?></div>
          <div class="kpi-sub"><a href="withdrawals.php" class="text-gold">Process →</a></div>
        </div>
        <div class="kpi-card k-orange">
          <div class="kpi-icon">📅</div>
          <div class="kpi-label">Today's Investment</div>
          <div class="kpi-val"><?= fmt_inr($today_deposits) ?></div>
          <div class="kpi-sub">Approved today</div>
        </div>
      </div>

      <!-- Commission Rates Info Banner -->
      <div class="d-flex gap-12 mb-20" style="flex-wrap:wrap">
        <div class="card" style="flex:1;padding:16px 20px;display:flex;align-items:center;gap:14px;min-width:200px">
          <div style="font-size:1.8rem">🤝</div>
          <div>
            <div class="kpi-label">Direct Referral Bonus</div>
            <div style="font-family:'Poppins',sans-serif;font-size:1.4rem;font-weight:700;color:var(--gold)"><?= $ref_pct ?>%</div>
            <div class="kpi-sub">of referral's deposit · instant on approval</div>
          </div>
        </div>
        <div class="card" style="flex:1;padding:16px 20px;display:flex;align-items:center;gap:14px;min-width:200px">
          <div style="font-size:1.8rem">🌳</div>
          <div>
            <div class="kpi-label">Binary Matching Bonus</div>
            <div style="font-family:'Poppins',sans-serif;font-size:1.4rem;font-weight:700;color:var(--emerald)"><?= $bin_pct ?>%</div>
            <div class="kpi-sub">1:1 left/right match · carry-forward remainder</div>
          </div>
        </div>
      </div>

      <!-- Pending Deposits + Recent Users -->
      <div class="grid-2" style="gap:20px;margin-bottom:20px">

        <!-- Pending Deposits -->
        <div class="card" style="padding:0">
          <div style="padding:20px 20px 14px" class="d-flex justify-between align-center">
            <div class="card-title" style="margin:0">⏳ Pending Deposits</div>
            <a href="deposits.php" class="btn btn-sm btn-outline">View All →</a>
          </div>
          <div class="table-wrap">
            <?php if (empty($recent_pending)): ?>
              <p style="color:var(--text-muted);text-align:center;padding:24px">✅ No pending deposits.</p>
            <?php else: ?>
            <table>
              <thead><tr><th>Member</th><th>Amount</th><th>Submitted</th><th>Action</th></tr></thead>
              <tbody>
              <?php foreach ($recent_pending as $dep): ?>
              <tr>
                <td class="user-cell">
                  <div class="uc-name"><?= h($dep['username']) ?></div>
                  <div class="uc-sub"><?= h($dep['mobile']) ?></div>
                </td>
                <td class="text-gold fw-700"><?= fmt_inr((float)$dep['amount']) ?></td>
                <td class="text-muted" style="font-size:0.78rem"><?= time_ago($dep['created_at']) ?></td>
                <td>
                  <a href="deposits.php?id=<?= $dep['id'] ?>" class="btn-view">Review</a>
                </td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <?php endif; ?>
          </div>
        </div>

        <!-- Recent Registrations -->
        <div class="card" style="padding:0">
          <div style="padding:20px 20px 14px" class="d-flex justify-between align-center">
            <div class="card-title" style="margin:0">🆕 New Members</div>
            <a href="users.php" class="btn btn-sm btn-outline">View All →</a>
          </div>
          <div class="table-wrap">
            <table>
              <thead><tr><th>Username</th><th>Status</th><th>Deposits</th><th>Joined</th></tr></thead>
              <tbody>
              <?php foreach ($recent_users as $u): ?>
              <tr>
                <td class="user-cell">
                  <div class="uc-name"><?= h($u['username']) ?></div>
                  <div class="uc-sub"><?= h($u['referral_code']) ?></div>
                </td>
                <td>
                  <span class="badge <?= $u['status']==='active' ? 'badge-active' : 'badge-inactive' ?>">
                    <?= $u['status'] === 'active' ? '● Active' : '● Inactive' ?>
                  </span>
                </td>
                <td class="text-muted"><?= $u['dep_count'] ?></td>
                <td class="text-muted" style="font-size:0.78rem"><?= time_ago($u['created_at']) ?></td>
              </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>

      <!-- Recent Commissions -->
      <div class="card" style="padding:0">
        <div style="padding:20px 20px 14px" class="d-flex justify-between align-center">
          <div class="card-title" style="margin:0">🏆 Recent Commissions</div>
          <a href="commissions.php" class="btn btn-sm btn-outline">Full Ledger →</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Member</th><th>Type</th><th>Amount</th><th>From</th><th>Time</th></tr></thead>
            <tbody>
            <?php foreach ($recent_comms as $c): ?>
            <tr>
              <td class="fw-700"><?= h($c['username']) ?></td>
              <td>
                <span class="comm-pill <?= $c['type']==='referral'?'ref':'bin' ?>">
                  <?= $c['type'] === 'referral' ? '🤝 Referral' : '🌳 Binary' ?>
                </span>
              </td>
              <td class="text-gold fw-700"><?= fmt_inr((float)$c['amount']) ?></td>
              <td class="text-muted" style="font-size:0.78rem"><?= h($c['from_user_id'] ?? '—') ?></td>
              <td class="text-muted" style="font-size:0.78rem"><?= time_ago($c['created_at']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

    </div><!-- /page-body -->
  </div>
</div>


</body>
</html>
