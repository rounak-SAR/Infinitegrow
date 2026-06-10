<?php
// ============================================================
// admin/payment_hierarchical.php — Hierarchical Revenue (Multi-level)
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');

// Load level-wise rates
$level_rates = [];
for ($l = 1; $l <= 5; $l++) {
    $level_rates[$l] = get_setting($pdo, "hierarchical_level_{$l}_pct", '0');
}

$start_date = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end']   ?? date('Y-m-d');
$level_filter = $_GET['level'] ?? '';

$where = "c.type = 'hierarchical_revenue' AND DATE(c.created_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];
if ($level_filter !== '') {
    $where .= " AND c.level = ?";
    $params[] = (int)$level_filter;
}

$sql = "SELECT c.*, u.username AS earner, u.full_name, f.username AS from_user
        FROM commissions c
        JOIN users u ON c.user_id = u.id
        JOIN users f ON c.from_user_id = f.id
        WHERE $where ORDER BY c.created_at DESC LIMIT 500";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$total_paid = 0;
foreach ($records as $r) $total_paid += (float)$r['amount'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hierarchical Revenue — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>HIERARCHICAL REVENUE</h1><p>Multi-level upline income distribution</p></div>
      </div>
    </div>
    <div class="page-body">

      <!-- Level Rate Cards -->
      <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr));margin-bottom:24px">
        <?php for ($l = 1; $l <= 5; $l++): 
          $colors = ['gold-k','green-k','blue-k','purple-k','gold-k'];
          $icons  = ['1️⃣','2️⃣','3️⃣','4️⃣','5️⃣'];
        ?>
        <div class="kpi-card <?= $colors[$l-1] ?>">
          <div class="kpi-icon"><?= $icons[$l-1] ?></div>
          <div class="kpi-label">Level <?= $l ?></div>
          <div class="kpi-val"><?= h($level_rates[$l]) ?>%</div>
        </div>
        <?php endfor; ?>
        <div class="kpi-card green-k"><div class="kpi-icon">💰</div><div class="kpi-label">Total Paid</div><div class="kpi-val"><?= fmt_inr($total_paid) ?></div></div>
      </div>

      <div class="card" style="margin-bottom:24px">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end">
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Start Date</label>
            <input type="date" name="start" class="form-control" value="<?= h($start_date) ?>">
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">End Date</label>
            <input type="date" name="end" class="form-control" value="<?= h($end_date) ?>">
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Filter Level</label>
            <select name="level" class="form-control" style="min-width:120px">
              <option value="">All Levels</option>
              <?php for ($l = 1; $l <= 5; $l++): ?>
                <option value="<?= $l ?>" <?= $level_filter == $l ? 'selected' : '' ?>>Level <?= $l ?> (<?= $level_rates[$l] ?>%)</option>
              <?php endfor; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-gold">🔍 Search</button>
          <a href="payment_hierarchical.php" class="btn btn-outline">✕ Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>SL No.</th><th>Date</th><th>Distributor ID</th><th>Name</th><th>Amount</th><th>Payment For</th><th>Level</th></tr>
            </thead>
            <tbody>
            <?php if (empty($records)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px">No hierarchical revenue records found.</td></tr>
            <?php else: ?>
            <?php foreach ($records as $i => $r): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
              <td style="font-size:0.82rem;color:var(--text-muted)"><?= date('d-m-Y H:i', strtotime($r['created_at'])) ?></td>
              <td><strong><?= h($r['earner']) ?></strong></td>
              <td><?= h($r['full_name'] ?: '—') ?></td>
              <td class="text-emerald" style="font-weight:700"><?= fmt_inr((float)$r['amount']) ?></td>
              <td><?= h($r['from_user']) ?></td>
              <td><?= (int)$r['level'] ?></td>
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
