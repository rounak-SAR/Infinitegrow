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

$filter = $_GET['status'] ?? 'pending';
$where  = in_array($filter, ['pending','approved','rejected']) ? "WHERE w.status=:s" : '';
$sql    = "SELECT w.*, u.username, u.mobile FROM withdrawals w JOIN users u ON w.user_id=u.id $where ORDER BY w.created_at DESC LIMIT 100";
$stmt   = $pdo->prepare($sql);
if ($where) $stmt->execute([':s' => $filter]);
else $stmt->execute();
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
        <div class="topbar-title"><h1>Previous Withdrawal Request (Old)</h1><p>View legacy historical withdrawal requests</p></div>
      </div>
    </div>
    <div class="page-body">

      <?php if ($msg): ?><div class="alert <?= str_starts_with($msg,'✅')?'alert-success':'alert-danger' ?>"><?= h($msg) ?></div><?php endif; ?>

      <div class="card" style="margin-bottom: 24px;">
        <form method="GET" style="display:flex;gap:12px;align-items:center;">
          <select name="status" class="form-control" style="width:auto">
            <option value="pending"  <?= $filter==='pending' ?'selected':'' ?>>⏳ Pending</option>
            <option value="approved" <?= $filter==='approved'?'selected':'' ?>>✅ Approved</option>
            <option value="rejected" <?= $filter==='rejected'?'selected':'' ?>>❌ Rejected</option>
            <option value=""         <?= $filter===''        ?'selected':'' ?>>All</option>
          </select>
          <button type="submit" class="btn btn-gold btn-sm" style="padding:8px 16px;">Filter</button>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div class="table-wrap">
          <table>
            <thead>
              <tr style="text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;">
                <th>SL No.</th><th>Member ID</th><th>Name</th><th>Amount</th><th>Date</th><th>Tran ID</th><th>Wallet Address/Bank</th><th>Status</th>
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
              <td style="font-size:0.8rem;color:var(--text-muted)"><?= h($w['tran_id'] ?: '—') ?></td>
              <td style="font-size:0.8rem">
                <?php if ($w['upi_id']): ?>
                  <span style="color:#63b3ed">UPI: <?= h($w['upi_id']) ?></span>
                <?php else: ?>
                  <span style="color:#63b3ed"><?= h($w['account_no']) ?></span> (<?= h($w['ifsc_code']) ?>)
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
