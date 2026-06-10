<?php
// admin/view_topup_date.php — View Topup Date-wise
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');

$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';

$where = ["d.status = 'approved'"];
$params = [];
if ($start_date) { $where[] = "DATE(d.created_at) >= ?"; $params[] = date('Y-m-d', strtotime($start_date)); }
if ($end_date)   { $where[] = "DATE(d.created_at) <= ?"; $params[] = date('Y-m-d', strtotime($end_date)); }

$sql = "SELECT d.id, d.amount, d.created_at, u.referral_code, u.username, u.full_name 
        FROM deposits d 
        JOIN users u ON d.user_id = u.id";
if ($where) { $sql .= " WHERE " . implode(' AND ', $where); }
$sql .= " ORDER BY d.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$deposits = $stmt->fetchAll();

$page_title = 'View Topup Date-wise';
$page_sub   = 'Filter member deposits by date';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>View Topup Date-wise — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .date-form { max-width: 600px; padding: 20px; }
    .df-row { display: grid; grid-template-columns: 200px 1fr; align-items: center; gap: 15px; margin-bottom: 20px; }
    .df-label { font-weight: 500; color: #fff; }
    .df-sub { font-size: 0.8rem; color: var(--text-muted); display: block; margin-top: 5px; }
    .btn-search { background: #4d9fff; color: #fff; padding: 8px 24px; border: none; border-radius: 4px; font-weight: 600; cursor: pointer; }
  </style>
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <div class="card" style="padding:0">
        <div style="padding:15px; border-bottom:1px solid var(--border)">
          <div class="card-title" style="margin-bottom:20px; text-transform:uppercase;">VIEW TOPUP DATE-WISE</div>
          
          <form method="GET" class="date-form">
            <div class="df-row">
              <div class="df-label">Enter Starting Date</div>
              <div>
                <input type="date" name="start_date" class="form-control" value="<?= h($start_date) ?>" required>
                <span class="df-sub">📅 (dd-mm-yyyy)</span>
              </div>
            </div>
            <div class="df-row">
              <div class="df-label">Enter End Date</div>
              <div>
                <input type="date" name="end_date" class="form-control" value="<?= h($end_date) ?>" required>
                <span class="df-sub">📅 (dd-mm-yyyy)</span>
              </div>
            </div>
            <div>
              <button type="submit" class="btn-search">Search.</button>
              <?php if($start_date || $end_date): ?><a href="view_topup_date.php" style="margin-left:15px;color:var(--text-muted)">Clear</a><?php endif; ?>
            </div>
          </form>
        </div>

        <?php if ($start_date || $end_date): ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th style="font-size:0.75rem;color:var(--text-muted)">SL No.</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">Distributor ID</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">Name</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">Topup Amount</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">Topup Date</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($deposits)): ?>
              <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--text-muted)">No topups found in this range.</td></tr>
            <?php else: ?>
            <?php foreach ($deposits as $i => $d): ?>
            <tr>
              <td class="text-muted"><?= $i + 1 ?></td>
              <td style="color:var(--text-muted)"><?= h($d['referral_code']) ?></td>
              <td><?= h($d['full_name'] ?: $d['username']) ?></td>
              <td class="fw-700 text-gold"><?= fmt_inr((float)$d['amount']) ?></td>
              <td style="color:var(--text-muted)"><?= date('d-m-Y H:i', strtotime($d['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>

      </div>

    </div>
  </div>
</div>
</body>
</html>
