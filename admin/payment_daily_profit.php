<?php
// ============================================================
// admin/payment_daily_profit.php — View Daily Profit (ROI)
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$daily_rate = get_setting($pdo, 'daily_profit_rate', '1');

$start_date = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date   = $_GET['end']   ?? date('Y-m-d');
$searched   = isset($_GET['start']);

// Fetch daily profit records within date range
$sql = "SELECT c.*, u.username, u.full_name 
        FROM commissions c 
        JOIN users u ON c.user_id = u.id 
        WHERE c.type = 'daily_profit' 
        AND DATE(c.created_at) BETWEEN ? AND ? 
        ORDER BY c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$start_date, $end_date]);
$records = $stmt->fetchAll();

// Summary stats
$total_paid = 0;
foreach ($records as $r) $total_paid += (float)$r['amount'];
$total_count = count($records);

$page_title = 'Daily Profit';
$page_sub   = 'View daily ROI distributed to members';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daily Profit — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>DAILY PROFIT</h1><p>Daily ROI distribution records • Rate: <?= h($daily_rate) ?>%</p></div>
      </div>
    </div>
    <div class="page-body">

      <!-- KPI Cards -->
      <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:24px">
        <div class="kpi-card gold-k"><div class="kpi-icon">📊</div><div class="kpi-label">Current Rate</div><div class="kpi-val"><?= h($daily_rate) ?>%</div></div>
        <div class="kpi-card green-k"><div class="kpi-icon">💰</div><div class="kpi-label">Total Paid (Filtered)</div><div class="kpi-val"><?= fmt_inr($total_paid) ?></div></div>
        <div class="kpi-card blue-k"><div class="kpi-icon">📋</div><div class="kpi-label">Records Found</div><div class="kpi-val"><?= number_format($total_count) ?></div></div>
      </div>

      <!-- Date Filter -->
      <div class="card" style="margin-bottom:24px">
        <form method="GET" style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start">
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label" style="text-transform:uppercase; font-size:0.75rem; letter-spacing:0.5px;">Enter Starting Date</label>
            <input type="date" name="start" class="form-control" value="<?= h($start_date) ?>" style="min-width:180px">
            <small style="color:var(--text-muted); display:block; margin-top:4px;">📅 (dd-mm-yyyy)</small>
          </div>
          <div class="form-group" style="margin-bottom:0">
            <label class="form-label" style="text-transform:uppercase; font-size:0.75rem; letter-spacing:0.5px;">Enter End Date</label>
            <input type="date" name="end" class="form-control" value="<?= h($end_date) ?>" style="min-width:180px">
            <small style="color:var(--text-muted); display:block; margin-top:4px;">📅 (dd-mm-yyyy)</small>
          </div>
          <div style="padding-top: 24px; display:flex; gap:10px;">
            <button type="submit" class="btn btn-gold">🔍 Search</button>
            <a href="payment_daily_profit.php" class="btn btn-outline">✕ Reset</a>
          </div>
        </form>
      </div>

      <!-- Results Table -->
      <div class="card" style="padding:0">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>SL</th><th>Member ID</th><th>Name</th><th>Investment</th><th>Profit Amount</th><th>Rate</th><th>Status</th><th>Date</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($records)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px">No daily profit records found for this date range.</td></tr>
            <?php else: ?>
            <?php foreach ($records as $i => $r): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
              <td><strong><?= h($r['username']) ?></strong></td>
              <td><?= h($r['full_name'] ?: 'N/A') ?></td>
              <td><?= $r['matched_amount'] ? fmt_inr((float)$r['matched_amount']) : '—' ?></td>
              <td class="text-emerald" style="font-weight:700">+<?= fmt_inr((float)$r['amount']) ?></td>
              <td><?= h($daily_rate) ?>%</td>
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
