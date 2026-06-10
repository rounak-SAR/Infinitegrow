<?php
// admin/withdraw_request_current.php — Manage Current Withdraw Requests
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

// Handle Export to Excel
if (($_GET['export'] ?? '') === 'excel') {
    $filename = "Withdrawal_Requests_" . date('Ymd_His') . ".csv";
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    $output = fopen('php://output', 'w');
    fputcsv($output, ['SL No.', 'Member ID', 'Name', 'Amount', 'Amount in USD', 'Date', 'Wallet Address/Bank', 'Status']);
    
    // Fetch all for export without limit
    $sql_ex  = "SELECT w.*, u.username, u.mobile, u.full_name FROM withdrawals w JOIN users u ON w.user_id=u.id WHERE w.status='pending' ORDER BY w.created_at DESC";
    $stmt_ex = $pdo->query($sql_ex);
    $i = 1;
    while ($row = $stmt_ex->fetch(PDO::FETCH_ASSOC)) {
        $wallet = $row['upi_id'] ? "UPI: {$row['upi_id']}" : "A/C: {$row['account_no']} IFSC: {$row['ifsc_code']}";
        fputcsv($output, [$i++, $row['username'], $row['full_name'], $row['amount'], round($row['amount']/85, 2), date('d-m-Y H:i:s', strtotime($row['created_at'])), $wallet, $row['status']]);
    }
    fclose($output);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wid    = (int)($_POST['withdrawal_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $note   = trim($_POST['admin_note'] ?? '');

    if ($wid > 0 && in_array($action, ['approve','reject','manual'])) {
        $stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE id=? AND status='pending'");
        $stmt->execute([$wid]);
        $wd = $stmt->fetch();

        if ($wd) {
            if ($action === 'approve' || $action === 'manual') {
                $pdo->prepare("UPDATE withdrawals SET status='approved', admin_note=?, processed_at=NOW() WHERE id=?")
                    ->execute([$note, $wid]);
                
                // Email & Notif
                $ustmt = $pdo->prepare("SELECT email, username FROM users WHERE id=?");
                $ustmt->execute([$wd['user_id']]);
                $uinfo = $ustmt->fetch();
                $notif_msg = "Your withdrawal of ₹" . number_format((float)$wd['amount'], 2) . " has been approved and processed.";
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Withdrawal Approved', ?, 'success')")
                    ->execute([$wd['user_id'], $notif_msg]);
                if ($uinfo && !empty($uinfo['email'])) {
                    require_once __DIR__ . '/../includes/mailer.php';
                    send_transaction_email($pdo, $uinfo['email'], $uinfo['username'], 'withdrawal', (float)$wd['amount'], 'approved', $notif_msg);
                }
                
                $msg = "✅ Withdrawal #{$wid} approved. Please transfer the funds manually.";
            } else {
                // Refund wallet
                $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id=?")
                    ->execute([$wd['amount'], $wd['user_id']]);
                $pdo->prepare("UPDATE withdrawals SET status='rejected', admin_note=? WHERE id=?")
                    ->execute([$note, $wid]);
                    
                // Email & Notif
                $ustmt = $pdo->prepare("SELECT email, username FROM users WHERE id=?");
                $ustmt->execute([$wd['user_id']]);
                $uinfo = $ustmt->fetch();
                $notif_msg = "Your withdrawal of ₹" . number_format((float)$wd['amount'], 2) . " was rejected. Amount has been refunded to your wallet. Reason: " . ($note ?: 'Invalid request');
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Withdrawal Rejected', ?, 'error')")
                    ->execute([$wd['user_id'], $notif_msg]);
                if ($uinfo && !empty($uinfo['email'])) {
                    require_once __DIR__ . '/../includes/mailer.php';
                    send_transaction_email($pdo, $uinfo['email'], $uinfo['username'], 'withdrawal', (float)$wd['amount'], 'rejected', $notif_msg);
                }
                
                $msg = "❌ Withdrawal #{$wid} rejected. Amount refunded to user wallet.";
            }
        }
    }
}

$start_date = $_GET['start'] ?? '';
$end_date   = $_GET['end']   ?? '';
$search     = trim($_GET['q'] ?? '');

$where = ["w.status = 'pending'"];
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
        <div class="topbar-title"><h1>Withdrawal Request</h1><p>Process member withdrawal requests</p></div>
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
          <a href="withdraw_request_current.php" class="btn btn-outline">Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div style="padding:20px;border-bottom:1px solid rgba(255,255,255,0.05);display:flex;justify-content:space-between;align-items:flex-start;">
          <div>
            <h1 style="font-size:1.1rem;color:#fff;margin:0 0 16px 0;text-transform:uppercase">WITHDRAWAL REQUEST DETAILS</h1>
            <div style="color:var(--gold);font-weight:600;font-size:0.9rem;margin-bottom:4px;">BNB BALANCE: 0.0000</div>
            <div style="color:var(--gold);font-weight:600;font-size:0.9rem;">USDT BALANCE: 0.00</div>
          </div>
          <a href="?export=excel" class="btn btn-emerald" style="border-radius:4px;padding:8px 16px;">Export to Excel</a>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr style="text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;">
                <th>SL No.</th><th>Member ID</th><th>Name</th><th>Amount</th><th>Amount in USD</th><th>Date</th><th>Wallet Address</th><th>Action</th>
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
              <td><?= h($w['full_name'] ?: '—') ?></td>
              <td style="font-weight:600"><?= fmt_inr((float)$w['amount']) ?><br><span style="font-size:0.75rem;color:var(--text-muted)">INR</span></td>
              <td><?= round($w['amount'] / 85, 2) ?></td>
              <td style="font-size:0.78rem;color:var(--text-muted)"><?= date('d-m-Y<br>H:i:s', strtotime($w['created_at'])) ?></td>
              <td style="font-size:0.8rem;color:#63b3ed">
                <?php 
                  $wallet_txt = $w['upi_id'] ? "UPI: ".$w['upi_id'] : "A/C: ".$w['account_no'];
                  echo h($wallet_txt);
                ?>
                <br><button onclick="navigator.clipboard.writeText('<?= h($wallet_txt) ?>');alert('Copied!')" class="btn btn-emerald btn-sm" style="padding:2px 8px;font-size:0.7rem;margin-top:4px;">Click to Copy</button>
              </td>
              <td>
                <?php if ($w['status'] === 'pending'): ?>
                  <div style="display:flex;gap:4px">
                    <button onclick="openWd(<?= $w['id'] ?>,'approve','<?= h($w['username']) ?>','<?= fmt_inr((float)$w['amount']) ?>')" class="btn btn-emerald btn-sm" style="padding:4px 8px;">Approve</button>
                    <button onclick="openWd(<?= $w['id'] ?>,'manual','<?= h($w['username']) ?>','<?= fmt_inr((float)$w['amount']) ?>')" class="btn btn-emerald btn-sm" style="padding:4px 8px;background:transparent;border:1px solid #48bb78;color:#48bb78;">Manual Approval</button>
                    <button onclick="openWd(<?= $w['id'] ?>,'reject','<?= h($w['username']) ?>','<?= fmt_inr((float)$w['amount']) ?>')"  class="btn btn-danger btn-sm" style="padding:4px 8px;">Cancel</button>
                  </div>
                <?php else: ?>
                  <span style="font-size:0.78rem;color:var(--text-muted)"><?= h($w['admin_note'] ?: 'Processed') ?></span>
                <?php endif; ?>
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

<div class="action-modal" id="wdModal">
  <div class="action-modal-box">
    <h3 id="wdTitle" style="margin-bottom:8px">Confirm Action</h3>
    <p id="wdDesc" style="color:var(--text-muted);font-size:0.88rem;margin-bottom:20px"></p>
    <form method="POST" id="wdForm">
      <input type="hidden" name="withdrawal_id" id="wdId">
      <input type="hidden" name="action" id="wdAction">
      <div class="form-group">
        <label class="form-label">Admin Note</label>
        <input type="text" name="admin_note" class="form-control" placeholder="Transaction reference, reason, etc.">
      </div>
      <div style="display:flex;gap:10px">
        <button type="button" onclick="closeWd()" class="btn btn-outline" style="flex:1">Cancel</button>
        <button type="submit" id="wdSubmit" class="btn" style="flex:1">Confirm</button>
      </div>
    </form>
  </div>
</div>

<script>

function openWd(id, action, user, amount) {
  document.getElementById('wdId').value = id;
  document.getElementById('wdAction').value = action;
  const isApprove = action === 'approve';
  document.getElementById('wdTitle').textContent = isApprove ? '✅ Approve Withdrawal' : '❌ Reject Withdrawal';
  document.getElementById('wdDesc').innerHTML = `User: <strong>${user}</strong> · Amount: <strong>${amount}</strong><br>
    ${isApprove ? 'Please ensure you transfer the funds manually after approving.' : 'Amount will be refunded to user wallet.'}`;
  const btn = document.getElementById('wdSubmit');
  btn.textContent = isApprove ? '✅ Approve' : '❌ Reject & Refund';
  btn.className = isApprove ? 'btn btn-emerald' : 'btn btn-danger';
  btn.style.flex = '1';
  document.getElementById('wdModal').classList.add('show');
}
function closeWd() { document.getElementById('wdModal').classList.remove('show'); }
</script>
</body>
</html>
