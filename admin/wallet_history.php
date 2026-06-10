<?php
// admin/wallet_history.php — Auto-display all wallet transactions (deposits + commissions + withdrawals)
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name    = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$pending_deps = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds  = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$msg = '';

// Handle manual credit/debit form (admin override)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $amount   = (float)($_POST['amount'] ?? 0);
    $type     = $_POST['type'] ?? 'credit';
    $remark   = trim($_POST['remark'] ?? '');
    $row      = $pdo->prepare("SELECT id FROM users WHERE username=? OR email=? LIMIT 1");
    $row->execute([$username, $username]);
    $user_id  = (int)$row->fetchColumn();
    if ($user_id && $amount > 0) {
        $pdo->prepare("INSERT INTO manual_transactions (user_id, admin_id, amount, type, remark) VALUES (?,?,?,?,?)")
            ->execute([$user_id, $_SESSION['admin_id'], $amount, $type, $remark]);
        if ($type === 'credit') {
            $pdo->prepare("INSERT INTO commissions (user_id, from_user_id, type, amount) VALUES (?, 0, 'manual', ?)")
                ->execute([$user_id, $amount]);
            $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id=?")->execute([$amount, $user_id]);
        } else {
            $pdo->prepare("UPDATE users SET wallet_balance = GREATEST(0, wallet_balance - ?) WHERE id=?")->execute([$amount, $user_id]);
        }
        $msg = "✅ Manual transaction applied successfully.";
    } else {
        $msg = "❌ Member not found or invalid amount.";
    }
}

// Auto-display: union of ALL wallet movements across deposits, commissions, withdrawals & manual adjustments
$history = $pdo->query("
    SELECT 
        'deposit' AS tx_type,
        d.id AS tx_id,
        u.username,
        u.referral_code,
        u.full_name,
        d.amount,
        d.status,
        NULL AS remark,
        d.created_at
    FROM deposits d JOIN users u ON d.user_id = u.id
    WHERE d.status = 'approved'

    UNION ALL

    SELECT 
        CONCAT('commission_', c.type) AS tx_type,
        c.id,
        u.username, u.referral_code, u.full_name,
        c.amount,
        'approved' AS status,
        c.description AS remark,
        c.created_at
    FROM commissions c JOIN users u ON c.user_id = u.id

    UNION ALL

    SELECT 
        'withdrawal' AS tx_type,
        w.id,
        u.username, u.referral_code, u.full_name,
        w.amount,
        w.status,
        w.admin_note AS remark,
        w.created_at
    FROM withdrawals w JOIN users u ON w.user_id = u.id
    WHERE w.status = 'approved'

    UNION ALL

    SELECT 
        CONCAT('manual_', m.type) AS tx_type,
        m.id,
        u.username, u.referral_code, u.full_name,
        m.amount,
        'approved' AS status,
        m.remark,
        m.created_at
    FROM manual_transactions m JOIN users u ON m.user_id = u.id

    ORDER BY created_at DESC LIMIT 300
")->fetchAll();

// Totals
$total_deposited = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='approved'")->fetchColumn();
$total_comm      = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions")->fetchColumn();
$total_withdrawn = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='approved'")->fetchColumn();

$page_title = 'Manual Wallet History';
$page_sub   = 'Full platform wallet movement ledger';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Wallet History — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <?php if ($msg): ?>
        <div class="alert <?= str_starts_with($msg,'✅')?'alert-success':'alert-danger' ?>"><?= h($msg) ?></div>
      <?php endif; ?>

      <!-- Summary KPIs -->
      <div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:20px">
        <div class="kpi-card k-green">
          <div class="kpi-icon">💰</div>
          <div class="kpi-label">Total Deposits</div>
          <div class="kpi-val"><?= fmt_inr($total_deposited) ?></div>
          <div class="kpi-sub">All approved</div>
        </div>
        <div class="kpi-card k-gold">
          <div class="kpi-icon">🏆</div>
          <div class="kpi-label">Total Commissions</div>
          <div class="kpi-val"><?= fmt_inr($total_comm) ?></div>
          <div class="kpi-sub">All types</div>
        </div>
        <div class="kpi-card k-red">
          <div class="kpi-icon">💸</div>
          <div class="kpi-label">Total Withdrawals</div>
          <div class="kpi-val"><?= fmt_inr($total_withdrawn) ?></div>
          <div class="kpi-sub">Approved only</div>
        </div>
      </div>

      <!-- Manual Adjustment (Admin Override) - Collapsible -->
      <details class="card" style="margin-bottom:20px">
        <summary style="cursor:pointer;font-weight:600;color:var(--gold);list-style:none;display:flex;align-items:center;gap:8px">
          <span>⚙️ Manual Balance Adjustment (Admin Override)</span>
          <span style="margin-left:auto;color:var(--text-muted);font-size:0.8rem">Click to expand ▼</span>
        </summary>
        <div style="margin-top:20px">
          <form method="POST" style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:12px;align-items:end">
            <div class="form-group" style="margin:0">
              <label class="form-label">Member Username</label>
              <input type="text" name="username" class="form-control" placeholder="username" required>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Amount (INR)</label>
              <input type="number" step="0.01" name="amount" class="form-control" placeholder="1000" required>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Type</label>
              <select name="type" class="form-control">
                <option value="credit">➕ Credit</option>
                <option value="debit">➖ Debit</option>
              </select>
            </div>
            <div class="form-group" style="margin:0">
              <label class="form-label">Remark</label>
              <input type="text" name="remark" class="form-control" placeholder="Bonus, correction...">
            </div>
            <button type="submit" class="btn btn-gold" style="height:42px">Apply</button>
          </form>
        </div>
      </details>

      <!-- Full Wallet History Table -->
      <div class="card" style="padding:0">
        <div style="padding:18px 20px 14px;border-bottom:1px solid var(--border)" class="d-flex justify-between align-center">
          <div class="card-title" style="margin:0">📜 MANUAL WALLET HISTORY</div>
          <span class="text-muted" style="font-size:0.8rem"><?= count($history) ?> records</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>SL No.</th>
                <th>Member ID (Name)</th>
                <th>Amount</th>
                <th>Date</th>
                <th>Wallet Type</th>
                <th>Credit/Debit</th>
                <th>Remark</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($history)): ?>
              <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted)">No wallet transactions found yet.</td></tr>
            <?php else: ?>
            <?php foreach ($history as $i => $h): ?>
            <?php
              $ttype = $h['tx_type'];
              $is_credit = true;
              
              if ($ttype === 'deposit') { $label = '💰 Deposit'; $is_credit = true; }
              elseif (str_starts_with($ttype, 'commission')) { $label = '🏆 Commission'; $is_credit = true; }
              elseif ($ttype === 'withdrawal') { $label = '💸 Withdrawal'; $is_credit = false; }
              elseif ($ttype === 'manual_credit') { $label = '➕ Manual Credit'; $is_credit = true; }
              elseif ($ttype === 'manual_debit')  { $label = '➖ Manual Debit'; $is_credit = false; }
              else { $label = $ttype; }
            ?>
            <tr>
              <td class="text-muted"><?= $i + 1 ?></td>
              <td>
                <div class="fw-700" style="font-family:monospace;color:var(--gold)"><?= h($h['referral_code']) ?></div>
                <div style="font-size:0.75rem;color:var(--text-muted)"><?= h($h['full_name'] ?: $h['username']) ?></div>
              </td>
              <td class="fw-700"><?= fmt_inr((float)$h['amount']) ?></td>
              <td class="text-muted" style="font-size:0.75rem"><?= date('d M Y, H:i', strtotime($h['created_at'])) ?></td>
              <td><span class="badge" style="background:rgba(255,255,255,0.05);color:var(--text-muted)">Main Wallet</span></td>
              <td>
                <span class="badge <?= $is_credit ? 'badge-active' : 'badge-inactive' ?>">
                  <?= $is_credit ? 'Credit' : 'Debit' ?>
                </span>
                <div style="font-size:0.7rem;color:var(--text-dim);margin-top:4px"><?= $label ?></div>
              </td>
              <td class="text-muted" style="font-size:0.78rem"><?= h($h['remark'] ?: '—') ?></td>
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
