<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$stmt = $pdo->query("
    SELECT t.*, 
           u_from.username as from_user, u_from.full_name as from_name,
           u_to.username as to_user, u_to.full_name as to_name
    FROM transfers t 
    JOIN users u_from ON t.from_user_id = u_from.id 
    JOIN users u_to ON t.to_user_id = u_to.id
    ORDER BY t.created_at DESC
");
$transfers = $stmt->fetchAll();

$page_title = 'P2P Wallet Transfers';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $page_title ?> — Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">
      <div class="card" style="padding:0">
        <div style="padding:20px 20px 14px" class="d-flex justify-between align-center">
          <div class="card-title" style="margin:0">🔄 P2P Wallet Transfers</div>
          <span class="text-muted" style="font-size:0.8rem"><?= count($transfers) ?> records</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th><th>Sender</th><th>Receiver</th><th>Amount</th><th>Notes</th><th>Date</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($transfers)): ?>
              <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:30px">No P2P transfers found.</td></tr>
            <?php else: ?>
            <?php foreach ($transfers as $t): ?>
            <tr>
              <td class="text-muted font-mono">#<?= $t['id'] ?></td>
              <td><div class="fw-700 text-gold"><?= h($t['from_user']) ?></div><div style="font-size:0.8rem;color:var(--text-muted)"><?= h($t['from_name']) ?></div></td>
              <td><div class="fw-700 text-emerald"><?= h($t['to_user']) ?></div><div style="font-size:0.8rem;color:var(--text-muted)"><?= h($t['to_name']) ?></div></td>
              <td class="fw-700"><?= fmt_inr((float)$t['amount']) ?></td>
              <td class="text-muted" style="font-size:0.85rem"><?= h($t['notes'] ?: '—') ?></td>
              <td class="text-muted" style="font-size:0.78rem"><?= date('d M Y, H:i', strtotime($t['created_at'])) ?></td>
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
