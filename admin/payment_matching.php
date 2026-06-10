<?php
// ============================================================
// admin/payment_matching.php — Matching Bonus (Binary)
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name    = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$matching_pct = get_setting($pdo, 'matching_bonus_pct', '8');

$start_date = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end']   ?? date('Y-m-d');
$search     = trim($_GET['q'] ?? '');

$where = "c.type = 'matching_bonus' AND DATE(c.created_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];
if ($search) {
    $where .= " AND (u.username LIKE ?)";
    $params[] = "%$search%";
}

$sql = "SELECT c.*, u.username AS earner, u.full_name, u.left_carry, u.right_carry
        FROM commissions c
        JOIN users u ON c.user_id = u.id
        WHERE $where ORDER BY c.created_at DESC LIMIT 500";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$total_paid = 0;
$total_matched = 0;
foreach ($records as $r) {
    $total_paid += (float)$r['amount'];
    $total_matched += (float)$r['matched_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Matching Bonus — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>MATCHING BONUS</h1><p>Binary tree 1:1 matching commissions • Rate: <?= h($matching_pct) ?>%</p></div>
      </div>
    </div>
    <div class="page-body">

      <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:24px">
        <div class="kpi-card gold-k"><div class="kpi-icon">🌳</div><div class="kpi-label">Matching Rate</div><div class="kpi-val"><?= h($matching_pct) ?>%</div></div>
        <div class="kpi-card green-k"><div class="kpi-icon">💰</div><div class="kpi-label">Total Paid</div><div class="kpi-val"><?= fmt_inr($total_paid) ?></div></div>
        <div class="kpi-card blue-k"><div class="kpi-icon">🔄</div><div class="kpi-label">Total Matched</div><div class="kpi-val"><?= fmt_inr($total_matched) ?></div></div>
        <div class="kpi-card purple-k"><div class="kpi-icon">📋</div><div class="kpi-label">Records</div><div class="kpi-val"><?= count($records) ?></div></div>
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
            <label class="form-label">Search Member</label>
            <input type="text" name="q" class="form-control" placeholder="Username..." value="<?= h($search) ?>">
          </div>
          <button type="submit" class="btn btn-gold">🔍 Search</button>
          <a href="payment_matching.php" class="btn btn-outline">✕ Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>SL No.</th><th>Date</th><th>Distributor ID</th><th>Name</th><th>Left Carry</th><th>Right Carry</th><th>Amount</th><th>Commission Amount</th></tr>
            </thead>
            <tbody>
            <?php if (empty($records)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px">No matching bonus records found.</td></tr>
            <?php else: ?>
            <?php foreach ($records as $i => $r): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
              <td style="font-size:0.78rem;color:var(--text-muted)"><?= date('d-m-Y H:i', strtotime($r['created_at'])) ?></td>
              <td><strong><?= h($r['earner']) ?></strong></td>
              <td><?= h($r['full_name'] ?: '—') ?></td>
              <td style="color:#63b3ed"><?= fmt_inr((float)$r['left_carry']) ?></td>
              <td style="color:#f6ad55"><?= fmt_inr((float)$r['right_carry']) ?></td>
              <td style="font-weight:600"><?= $r['matched_amount'] ? fmt_inr((float)$r['matched_amount']) : '—' ?></td>
              <td class="text-emerald" style="font-weight:700">+<?= fmt_inr((float)$r['amount']) ?></td>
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
