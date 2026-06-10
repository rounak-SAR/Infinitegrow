<?php
// admin/withdrawals.php — Manage Withdrawal Requests
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wid    = (int)($_POST['withdrawal_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $note   = trim($_POST['admin_note'] ?? '');

    if ($wid > 0 && in_array($action, ['approve','reject'])) {
        $stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE id=? AND status='pending'");
        $stmt->execute([$wid]);
        $wd = $stmt->fetch();

        if ($wd) {
            if ($action === 'approve') {
                $pdo->prepare("UPDATE withdrawals SET status='approved', admin_note=?, processed_at=NOW() WHERE id=?")
                    ->execute([$note, $wid]);
                $msg = "✅ Withdrawal #{$wid} approved. Please transfer the funds manually.";
            } else {
                // Refund wallet
                $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id=?")
                    ->execute([$wd['amount'], $wd['user_id']]);
                $pdo->prepare("UPDATE withdrawals SET status='rejected', admin_note=? WHERE id=?")
                    ->execute([$note, $wid]);
                $msg = "❌ Withdrawal #{$wid} rejected. Amount refunded to user wallet.";
            }
        }
    }
}

$start_date = $_GET['start'] ?? '';
$end_date   = $_GET['end']   ?? '';
$search     = trim($_GET['q'] ?? '');

$where = ["w.status = 'approved'"]; // QR Payments are generally approved/completed
$params = [];

if ($start_date && $end_date) {
    $where[] = "DATE(w.created_at) BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
}

if ($search) {
    $where[] = "(u.username LIKE ?)";
    $params[] = "%$search%";
}

$sql  = "SELECT w.*, u.username, u.mobile, u.full_name FROM withdrawals w JOIN users u ON w.user_id=u.id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY w.created_at DESC LIMIT 100";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$withdrawals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Withdrawals — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>Previous QR Payment</h1><p>View historical QR-based withdrawal payments</p></div>
      </div>
    </div>
    <div class="page-body">

      <?php if ($msg): ?><div class="alert <?= str_starts_with($msg,'✅')?'alert-success':'alert-danger' ?>"><?= h($msg) ?></div><?php endif; ?>

      <div class="card" style="margin-bottom:24px">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
          <div class="form-group" style="margin-bottom:0">
            <input type="text" name="q" class="form-control" placeholder="Search Member ID..." value="<?= h($search) ?>" style="width:200px">
          </div>
          <div class="form-group" style="margin-bottom:0">
            <input type="date" name="start" class="form-control" value="<?= h($start_date) ?>">
          </div>
          <div class="form-group" style="margin-bottom:0">
            <input type="date" name="end" class="form-control" value="<?= h($end_date) ?>">
          </div>
          <button type="submit" class="btn btn-gold">Search</button>
          <a href="withdraw_qr_payment.php" class="btn btn-outline">Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div style="padding:20px;border-bottom:1px solid rgba(255,255,255,0.05)">
          <h1 style="font-size:1.1rem;color:#fff;margin:0;text-transform:uppercase">PREVIOUS QR PAYMENT DETAILS</h1>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr style="text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;">
                <th>SL No.</th><th>Member ID</th><th>Name</th><th>Amount</th><th>Date</th><th>QR UPI ID</th><th>Status</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($withdrawals)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px">No withdrawals found.</td></tr>
            <?php else: ?>
            <?php foreach ($withdrawals as $i => $w): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i+1 ?></td>
              <td><strong><?= h($w['username']) ?></strong></td>
              <td><?= h($w['full_name'] ?? '—') ?></td>
              <td class="text-gold" style="font-weight:700"><?= fmt_inr((float)$w['amount']) ?></td>
              <td style="font-size:0.78rem;color:var(--text-muted)"><?= date('d-m-Y H:i:s', strtotime($w['created_at'])) ?></td>
              <td style="font-size:0.8rem">
                <?php if ($w['upi_id']): ?>
                  <span style="color:#63b3ed">UPI: <?= h($w['upi_id']) ?></span>
                <?php else: ?>
                  <span style="color:#63b3ed"><?= h($w['account_no']) ?></span>
                <?php endif; ?>
              </td>
              <td><?= status_badge($w['status']) ?></td>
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
