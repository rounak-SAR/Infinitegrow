<?php
// ============================================================
// admin/fund_request_current.php — Current Fund Request (Pending)
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/binary_engine.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

// ── Handle approve / reject ───────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dep_id    = (int)($_POST['deposit_id'] ?? 0);
    $action    = $_POST['action'] ?? '';
    $note      = trim($_POST['admin_note'] ?? '');

    if ($dep_id > 0 && in_array($action, ['approve', 'reject'])) {
        // Fetch deposit
        $stmt = $pdo->prepare("SELECT * FROM deposits WHERE id = ? AND status = 'pending'");
        $stmt->execute([$dep_id]);
        $dep = $stmt->fetch();

        if ($dep) {
            if ($action === 'approve') {
                // Update deposit status
                $pdo->prepare("UPDATE deposits SET status='approved', admin_note=?, approved_by=?, approved_at=NOW() WHERE id=?")
                    ->execute([$note, $_SESSION['admin_id'], $dep_id]);

                // ── CORE: Run commission engine ───────────────
                process_deposit_commissions($pdo, (int)$dep['user_id'], (float)$dep['amount'], $dep_id);
                
                // Get user info for email
                $ustmt = $pdo->prepare("SELECT email, username FROM users WHERE id=?");
                $ustmt->execute([$dep['user_id']]);
                $uinfo = $ustmt->fetch();
                
                // Send notification
                $notif_msg = "Your deposit of ₹" . number_format((float)$dep['amount'], 2) . " has been approved and credited to your wallet.";
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Deposit Approved', ?, 'success')")
                    ->execute([$dep['user_id'], $notif_msg]);
                    
                if ($uinfo && !empty($uinfo['email'])) {
                    require_once __DIR__ . '/../includes/mailer.php';
                    send_transaction_email($pdo, $uinfo['email'], $uinfo['username'], 'deposit', (float)$dep['amount'], 'approved', $notif_msg);
                }

                $msg = "✅ Deposit #{$dep_id} approved. Commissions calculated and credited.";
            } else {
                $pdo->prepare("UPDATE deposits SET status='rejected', admin_note=?, approved_by=? WHERE id=?")
                    ->execute([$note, $_SESSION['admin_id'], $dep_id]);
                    
                // Get user info for email
                $ustmt = $pdo->prepare("SELECT email, username FROM users WHERE id=?");
                $ustmt->execute([$dep['user_id']]);
                $uinfo = $ustmt->fetch();
                
                $notif_msg = "Your deposit of ₹" . number_format((float)$dep['amount'], 2) . " has been rejected. Reason: " . ($note ?: 'Invalid payment/screenshot');
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Deposit Rejected', ?, 'error')")
                    ->execute([$dep['user_id'], $notif_msg]);
                    
                if ($uinfo && !empty($uinfo['email'])) {
                    require_once __DIR__ . '/../includes/mailer.php';
                    send_transaction_email($pdo, $uinfo['email'], $uinfo['username'], 'deposit', (float)$dep['amount'], 'rejected', $notif_msg);
                }
                
                $msg = "❌ Deposit #{$dep_id} rejected.";
            }
        }
    }
}

// ── Filters ───────────────────────────────────────────────
$filter  = 'pending';
$search  = trim($_GET['q'] ?? '');
$dep_id_show = (int)($_GET['id'] ?? 0);

$where = ["d.status = 'pending'"];
$params = [];
if ($search) { $where[] = "(u.username LIKE ? OR u.mobile LIKE ? OR d.upi_ref LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); }

$sql = "SELECT d.*, u.username, u.mobile, u.email, u.referral_code
        FROM deposits d JOIN users u ON d.user_id=u.id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY d.created_at DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$deposits = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Current Fund Request — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<?php
$page_title = 'Manage Deposits';
$page_sub   = 'Approve or reject member deposit requests — commissions fire on approval';
?>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <?php if ($msg): ?>
        <div class="alert <?= str_starts_with($msg,'✅')?'alert-success':'alert-danger' ?>"><?= h($msg) ?></div>
      <?php endif; ?>

      <div class="card" style="margin-bottom:24px">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap">
          <input type="text" name="q" class="form-control" placeholder="Search User or UPI Ref..." value="<?= h($search) ?>" style="max-width:300px">
          <button type="submit" class="btn btn-gold">Search</button>
          <a href="fund_request_current.php" class="btn btn-outline">Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div style="padding:20px;border-bottom:1px solid rgba(255,255,255,0.05)">
          <h1 style="font-size:1.1rem;color:#fff;margin:0">CURRENT FUND REQUEST</h1>
          <p style="font-size:0.85rem;color:var(--text-muted);margin:4px 0 0 0">Review and approve new deposit requests</p>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr style="text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;">
                <th>#</th><th>User</th><th>Amount</th><th>UPI Ref</th>
                <th>Screenshot</th><th>Status</th><th>Date</th><th>Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($deposits)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px">No deposits found.</td></tr>
            <?php else: ?>
            <?php foreach ($deposits as $d): ?>
            <tr id="dep-<?= $d['id'] ?>" <?= ($d['id']==$dep_id_show)?'style="background:rgba(245,197,24,0.06)"':'' ?>>
              <td style="color:var(--text-muted)"><?= $d['id'] ?></td>
              <td>
                <strong><?= h($d['username']) ?></strong><br>
                <span style="font-size:0.75rem;color:var(--text-muted)"><?= h($d['mobile']) ?></span>
              </td>
              <td class="text-gold" style="font-weight:700"><?= fmt_inr((float)$d['amount']) ?></td>
              <td style="font-size:0.82rem"><?= h($d['upi_ref'] ?: $d['payment_ref'] ?: '—') ?></td>
              <td>
                <?php if ($d['screenshot']): ?>
                  <a href="../assets/uploads/<?= h($d['screenshot']) ?>" target="_blank" class="btn btn-outline btn-sm">📷 View</a>
                <?php else: ?>
                  <span style="color:var(--text-muted);font-size:0.8rem">No file</span>
                <?php endif; ?>
              </td>
              <td><?= status_badge($d['status']) ?></td>
              <td style="font-size:0.78rem;color:var(--text-muted)"><?= date('d M Y, h:i A', strtotime($d['created_at'])) ?></td>
              <td>
                <?php if ($d['status'] === 'pending'): ?>
                  <div style="display:flex;gap:6px">
                    <button onclick="openAction(<?= $d['id'] ?>,'approve','<?= h($d['username']) ?>','<?= fmt_inr((float)$d['amount']) ?>')" class="btn-approve">✅ Approve</button>
                    <button onclick="openAction(<?= $d['id'] ?>,'reject','<?= h($d['username']) ?>','<?= fmt_inr((float)$d['amount']) ?>')"  class="btn-reject">❌ Reject</button>
                  </div>
                <?php else: ?>
                  <span style="font-size:0.78rem;color:var(--text-muted)"><?= h($d['admin_note'] ?: 'Processed') ?></span>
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

<!-- Action Modal -->
<div class="action-modal" id="actionModal">
  <div class="action-modal-box">
    <h3 id="modalTitle" style="margin-bottom:8px">Confirm Action</h3>
    <p id="modalDesc" style="color:var(--text-muted);font-size:0.88rem;margin-bottom:20px"></p>
    <form method="POST" id="actionForm">
      <input type="hidden" name="deposit_id" id="modalDepId">
      <input type="hidden" name="action"     id="modalAction">
      <div class="form-group">
        <label class="form-label">Admin Note (optional)</label>
        <input type="text" name="admin_note" class="form-control" placeholder="e.g. Verified via screenshot">
      </div>
      <div style="display:flex;gap:10px">
        <button type="button" onclick="closeAction()" class="btn btn-outline" style="flex:1">Cancel</button>
        <button type="submit" id="modalSubmit" class="btn" style="flex:1">Confirm</button>
      </div>
    </form>
  </div>
</div>

<script>


function openAction(id, action, user, amount) {
  document.getElementById('modalDepId').value = id;
  document.getElementById('modalAction').value  = action;

  const isApprove = action === 'approve';
  document.getElementById('modalTitle').textContent = isApprove ? '✅ Approve Deposit' : '❌ Reject Deposit';
  document.getElementById('modalDesc').innerHTML = `User: <strong>${user}</strong> · Amount: <strong>${amount}</strong><br>
    ${isApprove ? '⚡ Commission will be auto-calculated and credited.' : 'This deposit will be rejected.'}`;

  const btn = document.getElementById('modalSubmit');
  btn.textContent = isApprove ? '✅ Yes, Approve' : '❌ Yes, Reject';
  btn.className   = isApprove ? 'btn btn-emerald' : 'btn btn-danger';
  btn.style.flex  = '1';

  document.getElementById('actionModal').classList.add('show');
}
function closeAction() { document.getElementById('actionModal').classList.remove('show'); }

// Auto-scroll to highlighted deposit
<?php if ($dep_id_show): ?>
setTimeout(() => { document.getElementById('dep-<?= $dep_id_show ?>')?.scrollIntoView({behavior:'smooth', block:'center'}); }, 300);
<?php endif; ?>
</script>
</body>
</html>
