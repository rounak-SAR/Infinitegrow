<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$stmt = $pdo->query("
    SELECT i.*, u.username, u.full_name 
    FROM investments i 
    JOIN users u ON i.user_id = u.id 
    ORDER BY i.created_at DESC
");
$investments = $stmt->fetchAll();

$page_title = 'User Trades & Investments';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $page_title ?> — Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .market-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; background: rgba(255,255,255,0.1); text-transform: uppercase; }
    .status-active { background: rgba(34,197,94,0.15); color: #22c55e; }
    .status-completed { background: rgba(59,130,246,0.15); color: #3b82f6; }
  </style>
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">
      <div class="card" style="padding:0">
        <div style="padding:20px 20px 14px" class="d-flex justify-between align-center">
          <div class="card-title" style="margin:0">📈 All User Trades</div>
          <span class="text-muted" style="font-size:0.8rem"><?= count($investments) ?> trades</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th><th>User</th><th>Market</th><th>Amount</th><th>Daily ROI</th><th>Earned</th><th>Status</th><th>Date</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($investments)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px">No trades found.</td></tr>
            <?php else: ?>
            <?php foreach ($investments as $i): ?>
            <tr>
              <td class="text-muted font-mono">#<?= $i['id'] ?></td>
              <td><div class="fw-700"><?= h($i['username']) ?></div><div style="font-size:0.8rem;color:var(--text-muted)"><?= h($i['full_name']) ?></div></td>
              <td><span class="market-badge"><?= h($i['market']) ?></span></td>
              <td class="text-gold fw-700"><?= fmt_inr((float)$i['amount']) ?></td>
              <td><?= (float)$i['daily_roi'] ?>%</td>
              <td style="color:#22c55e;font-weight:600"><?= fmt_inr((float)$i['total_earned']) ?></td>
              <td><span class="status-badge status-<?= $i['status'] ?>"><?= ucfirst($i['status']) ?></span></td>
              <td class="text-muted" style="font-size:0.78rem"><?= date('d M Y, H:i', strtotime($i['created_at'])) ?></td>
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
