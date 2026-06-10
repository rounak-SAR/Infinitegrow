<?php
// ============================================================
// admin/payment_endorsement.php — Endorsement Referral
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$ref_rate  = get_setting($pdo, 'endorsement_referral_pct', '8');

$start_date = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end']   ?? date('Y-m-d');
$search     = trim($_GET['q'] ?? '');

$where = "c.type = 'endorsement_referral' AND DATE(c.created_at) BETWEEN ? AND ?";
$params = [$start_date, $end_date];
if ($search) {
    $where .= " AND (u.username LIKE ? OR f.username LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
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
  <title>Endorsement Referral — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>ENDORSEMENT REFERRAL</h1><p>Direct referral commissions • Rate: <?= h($ref_rate) ?>%</p></div>
      </div>
    </div>
    <div class="page-body">

      <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:24px">
        <div class="kpi-card gold-k"><div class="kpi-icon">🤝</div><div class="kpi-label">Referral Rate</div><div class="kpi-val"><?= h($ref_rate) ?>%</div></div>
        <div class="kpi-card green-k"><div class="kpi-icon">💰</div><div class="kpi-label">Total Paid</div><div class="kpi-val"><?= fmt_inr($total_paid) ?></div></div>
        <div class="kpi-card blue-k"><div class="kpi-icon">📋</div><div class="kpi-label">Records</div><div class="kpi-val"><?= count($records) ?></div></div>
      </div>

      <div class="card" style="margin-bottom:24px">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end">
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Start Date</label>
            <input type="date" name="start" class="form-control" value="<?= h($start_date) ?>" style="min-width:180px">
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">End Date</label>
            <input type="date" name="end" class="form-control" value="<?= h($end_date) ?>" style="min-width:180px">
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label">Search Member</label>
            <input type="text" name="q" class="form-control" placeholder="Username..." value="<?= h($search) ?>" style="min-width:160px">
          </div>
          <button type="submit" class="btn btn-gold">🔍 Search</button>
          <a href="payment_endorsement.php" class="btn btn-outline">✕ Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>SL</th><th>Earner</th><th>Referred By</th><th>Deposit Amount</th><th>Commission</th><th>Rate</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php if (empty($records)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px">No endorsement referral records found.</td></tr>
            <?php else: ?>
            <?php foreach ($records as $i => $r): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
              <td><strong><?= h($r['earner']) ?></strong><br><small style="color:var(--text-muted)"><?= h($r['full_name'] ?: '') ?></small></td>
              <td><?= h($r['from_user']) ?></td>
              <td><?= $r['matched_amount'] ? fmt_inr((float)$r['matched_amount']) : '—' ?></td>
              <td class="text-emerald" style="font-weight:700">+<?= fmt_inr((float)$r['amount']) ?></td>
              <td><?= h($ref_rate) ?>%</td>
              <td><?= status_badge($r['status'] ?? 'approved') ?></td>
              <td style="font-size:0.78rem;color:var(--text-muted)"><?= date('d M Y, h:i A', strtotime($r['created_at'])) ?></td>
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
