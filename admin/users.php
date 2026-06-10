<?php
// admin/users.php — All Members Management
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name    = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$pending_deps = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds  = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$msg = '';

// Toggle user status, Login As, Regenerate Password, Wallet Adjust, Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid    = (int)($_POST['user_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($action === 'login_as' && $uid) {
        $_SESSION['user_id'] = $uid;
        $_SESSION['username'] = $pdo->query("SELECT username FROM users WHERE id=$uid")->fetchColumn();
        echo "<script>window.open('../dashboard.php', '_blank');</script>";

    } elseif ($action === 'regenerate_pwd' && $uid) {
        $new_pass = generate_password(8);
        $hash = password_hash($new_pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash=?, plain_password=? WHERE id=?")->execute([$hash, $new_pass, $uid]);
        $msg = "✅ Password regenerated for User #{$uid}. New Password: " . $new_pass;

    } elseif ($uid && in_array($status, ['active','inactive'])) {
        $pdo->prepare("UPDATE users SET status=? WHERE id=?")->execute([$status, $uid]);
        $msg = "✅ User #{$uid} status updated to $status.";

    } elseif ($action === 'approve_pan' && $uid) {
        $pdo->prepare("UPDATE users SET pan_status='verified', status='active' WHERE id=?")->execute([$uid]);
        $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Account Activated', 'Your PAN Card has been verified. Your account is now fully active for trading.', 'success')")->execute([$uid]);
        $msg = "✅ PAN for User #{$uid} verified. Account is now active.";

    } elseif ($action === 'wallet_adjust' && $uid) {
        // --- Manual Wallet Credit / Debit ---
        $adj_type   = $_POST['adj_type']   ?? 'credit'; // 'credit' | 'debit'
        $adj_amount = abs((float)($_POST['adj_amount'] ?? 0));
        $adj_remark = trim($_POST['adj_remark'] ?? 'Manual admin adjustment');
        if ($adj_amount > 0) {
            $urow = $pdo->prepare("SELECT wallet_balance, username FROM users WHERE id=?");
            $urow->execute([$uid]); $urow = $urow->fetch();
            if ($adj_type === 'debit' && $urow['wallet_balance'] < $adj_amount) {
                $msg = "❌ Insufficient wallet balance. User has ₹" . number_format($urow['wallet_balance'], 2);
            } else {
                $op = $adj_type === 'credit' ? '+' : '-';
                $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance {$op} ? WHERE id=?")->execute([$adj_amount, $uid]);
                $tx_type = $adj_type === 'credit' ? 'admin_credit' : 'admin_debit';
                $pdo->prepare("INSERT INTO transactions (user_id, type, amount, description, status) VALUES (?,?,?,?,'completed')")
                    ->execute([$uid, $tx_type, $adj_amount, $adj_remark]);
                $notif_msg = $adj_type === 'credit'
                    ? "₹" . number_format($adj_amount,2) . " credited to your wallet by admin. Remark: $adj_remark"
                    : "₹" . number_format($adj_amount,2) . " debited from your wallet by admin. Remark: $adj_remark";
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,?)")
                    ->execute([$uid, 'Wallet Adjustment', $notif_msg, $adj_type === 'credit' ? 'success' : 'warning']);
                $msg = "✅ Wallet " . ucfirst($adj_type) . " of ₹" . number_format($adj_amount,2) . " applied to {$urow['username']}.";
            }
        } else { $msg = "❌ Invalid amount."; }

    } elseif ($action === 'edit_user' && $uid) {
        // --- Full Edit User ---
        $fields = [];
        $vals   = [];
        $allowed = ['full_name','email','mobile','whatsapp','address','profession','dob'];
        foreach ($allowed as $f) {
            if (isset($_POST[$f])) { $fields[] = "$f=?"; $vals[] = trim($_POST[$f]); }
        }
        // Optional password reset
        if (!empty($_POST['new_password'])) {
            $fields[] = "password_hash=?";
            $fields[] = "plain_password=?";
            $vals[] = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $vals[] = $_POST['new_password'];
        }
        if ($fields) {
            $vals[] = $uid;
            $pdo->prepare("UPDATE users SET " . implode(',', $fields) . " WHERE id=?")->execute($vals);
            $msg = "✅ User #{$uid} profile updated successfully.";
        }
    }
}

// Filters + Pagination
$search = trim($_GET['q'] ?? '');
$filter = $_GET['status'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$per_page = 30;
$where  = []; $params = [];
if ($search) { $where[] = "(username LIKE ? OR email LIKE ? OR mobile LIKE ? OR whatsapp LIKE ? OR referral_code LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%","%$search%"]); }
if ($filter) { $where[] = "status=?"; $params[] = $filter; }
$sql_base = "SELECT u.*, 
               (SELECT COALESCE(SUM(amount),0) FROM investments WHERE user_id=u.id AND status IN ('active', 'completed')) AS total_invested,
               (SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=u.id) AS total_earned,
               (SELECT username FROM users WHERE id=u.referred_by) AS sponsor,
               (SELECT COUNT(*) FROM users WHERE referred_by=u.id) AS total_referrals
        FROM users u";
if ($where) $sql_base .= " WHERE " . implode(' AND ', $where);

// Count total for pagination
$cs = $pdo->prepare("SELECT COUNT(*) FROM users u" . ($where ? " WHERE " . implode(' AND ', $where) : ''));
$cs->execute($params);
$total_count = (int)$cs->fetchColumn();
$total_pages = max(1, ceil($total_count / $per_page));
$offset = ($page - 1) * $per_page;

$sql = $sql_base . " ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
$stmt = $pdo->prepare($sql); $stmt->execute($params);
$users = $stmt->fetchAll();

$page_title = 'Manage Member';
$page_sub   = number_format($total_count) . ' members found';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Member — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>

      <!-- Filters -->
      <form method="GET" class="filter-bar">
        <input type="text" name="q" class="form-control" placeholder="Search username / email / mobile / referral code" value="<?= h($search) ?>">
        <select name="status" class="form-control" style="max-width:160px; color:#000; background:#fff">
          <option value="" style="color:#000">All Status</option>
          <option value="active"   <?= $filter==='active'?'selected':'' ?> style="color:#000">✅ Active</option>
          <option value="inactive" <?= $filter==='inactive'?'selected':'' ?> style="color:#000">❌ Inactive</option>
        </select>
        <button type="submit" class="btn btn-gold">🔍 Search</button>
        <?php if ($search || $filter): ?><a href="users.php" class="btn btn-outline">✕ Clear</a><?php endif; ?>
      </form>

      <div class="card" style="padding:0">
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th style="font-size:0.75rem;color:var(--text-muted)">SL<br>NO.</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">MEMBER ID</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">MEMBER NAME</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">TREE<br>VIEW</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">LEVEL<br>VIEW</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">REGENERATE<br>PASSWORD</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">PROFILE<br>DETAILS</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">WITHDRAWAL<br>STATUS</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">EMAIL<br>VERIFY</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">PAN<br>VERIFY</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">ACTION</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
              <tr><td colspan="11" style="text-align:center;color:var(--text-muted);padding:30px">No members found.</td></tr>
            <?php else: ?>
            <?php foreach ($users as $i => $u): ?>
            <tr>
              <td class="text-muted font-mono"><?= $i + 1 ?></td>
              <td class="text-muted"><?= h($u['referral_code']) ?></td>
              <td><?= h($u['username']) ?></td>
              <td><a href="tree_view.php?root=<?= $u['id'] ?>" target="_blank" style="color:var(--blue);text-decoration:none">View</a></td>
              <td><a href="#" style="color:var(--blue);text-decoration:none">Level<br>View</a></td>
              <td>
                <form method="POST" style="margin:0" onsubmit="return confirm('Regenerate password for <?= h($u['username']) ?>?')">
                  <input type="hidden" name="action" value="regenerate_pwd">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button type="submit" style="background:none;border:none;color:var(--blue);cursor:pointer;padding:0">Generate</button>
                </form>
              </td>
              <td><a href="#" onclick="showUserDetails(<?= htmlspecialchars(json_encode($u)) ?>); return false;" style="color:var(--blue);text-decoration:none">View</a></td>
              <td style="color:var(--blue)"><?= $u['status'] === 'active' ? 'Open' : 'Close' ?></td>
              <td>
                <?php if($u['email_verified']): ?>
                  <span style="color:#10b981;font-weight:600">✅ <?= h($u['email']) ?></span>
                <?php else: ?>
                  <span style="color:#ef4444;font-weight:600">❌ <?= h($u['email']) ?></span>
                <?php endif; ?>
              </td>
              <td>
                <?php if($u['pan_status'] === 'verified'): ?>
                  <span style="color:#10b981;font-weight:600">✅ <?= h($u['pan_number']) ?></span>
                <?php elseif($u['pan_status'] === 'pending'): ?>
                  <form method="POST" style="margin:0" onsubmit="return confirm('Verify PAN and activate this user?');">
                    <input type="hidden" name="action" value="approve_pan">
                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                    <button type="submit" class="btn" style="background:#f59e0b;color:#fff;padding:4px 8px;font-size:0.7rem;border-radius:2px;border:none">Approve<br><?= h($u['pan_number']) ?></button>
                  </form>
                <?php else: ?>
                  <span style="color:#ef4444;font-size:0.75rem">Not Submitted</span>
                <?php endif; ?>
              </td>
              <td>
                <div style="display:flex; flex-direction:column; gap:4px; align-items:flex-start">
                  <div style="display:flex; gap:6px; margin-bottom:4px">
                    <form method="POST" style="margin:0" target="_blank">
                      <input type="hidden" name="action" value="login_as">
                      <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                      <button type="submit" title="Login as User" style="background:none;border:none;cursor:pointer;font-size:1.1rem">👤</button>
                    </form>
                    <button type="button" title="Edit User" onclick="openEditModal(<?= htmlspecialchars(json_encode($u)) ?>)" style="background:none;border:none;cursor:pointer;font-size:1.1rem">⚙️</button>
                    <?php if ($u['status'] === 'active'): ?>
                      <form method="POST" style="margin:0">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <input type="hidden" name="status" value="inactive">
                        <button type="submit" title="Block" onclick="return confirm('Block member?')" style="background:none;border:none;cursor:pointer;font-size:1.1rem">❌</button>
                      </form>
                    <?php else: ?>
                      <form method="POST" style="margin:0">
                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                        <input type="hidden" name="status" value="active">
                        <button type="submit" title="Activate" style="background:none;border:none;cursor:pointer;font-size:1.1rem">✅</button>
                      </form>
                    <?php endif; ?>
                  </div>
                  <button onclick="openWalletModal(<?= $u['id'] ?>, '<?= h($u['username']) ?>', <?= (float)$u['wallet_balance'] ?>)" class="btn" style="background:#7C3AED;color:#fff;padding:4px 10px;font-size:0.75rem;border-radius:6px;border:none;cursor:pointer;width:100%">💰 Wallet Adjust</button>
                  <a href="wallet_history.php" class="btn" style="background:#ffc107;color:#000;padding:4px 10px;font-size:0.75rem;border-radius:6px;border:none;font-weight:600;width:100%;text-align:center">Wallet History</a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination-bar">
          <span class="pg-info">Showing page <?= $page ?> of <?= $total_pages ?> (<?= $total_count ?> total)</span>
          <div class="pg-links">
            <?php if ($page > 1): ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>" class="pg-btn">&laquo; First</a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="pg-btn">&lsaquo; Prev</a>
            <?php endif; ?>
            <?php
              $start = max(1, $page - 2);
              $end   = min($total_pages, $page + 2);
              for ($p = $start; $p <= $end; $p++):
            ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>" class="pg-btn <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
            <?php endfor; ?>
            <?php if ($page < $total_pages): ?>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="pg-btn">Next &rsaquo;</a>
              <a href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>" class="pg-btn">Last &raquo;</a>
            <?php endif; ?>
          </div>
        </div>
        <?php endif; ?>

      </div>

    </div>
  </div>
</div>

<!-- User Details Modal -->
<div class="modal-overlay" id="userModal">
  <div class="modal-box">
    <div class="modal-title">
      Member Details
      <button class="modal-close" onclick="document.getElementById('userModal').classList.remove('show')">&times;</button>
    </div>
    <div id="userModalContent" style="color:var(--text-muted);font-size:0.9rem;line-height:1.6">
      Loading...
    </div>
  </div>
</div>

<script>
function showUserDetails(u) {
  // Rank definitions (based on PDF logic)
  const ranks = [
      {name:'Bronze', icon:'🥉', min_invest:500,   min_refs:2,  min_team:5},
      {name:'Silver', icon:'🥈', min_invest:2000,  min_refs:5,  min_team:20},
      {name:'Gold',   icon:'🥇', min_invest:5000,  min_refs:10, min_team:50},
      {name:'Diamond',icon:'💎', min_invest:15000, min_refs:25, min_team:150},
      {name:'Crown',  icon:'👑', min_invest:50000, min_refs:50, min_team:500}
  ];
  
  const invested = parseFloat(u.total_invested) || 0;
  const refs = parseInt(u.total_referrals) || 0;
  const team = (parseInt(u.left_team_count) || 0) + (parseInt(u.right_team_count) || 0);
  
  let currentRank = {name:'Starter', icon:'🌱'};
  for (const rank of ranks) {
      if (invested >= rank.min_invest && refs >= rank.min_refs && team >= rank.min_team) {
          currentRank = rank;
      }
  }

  const html = `
    <table style="width:100%; text-align:left; border-collapse:collapse;">
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold; width:40%;">User ID:</td><td style="border-bottom:1px solid var(--border)">#${u.id}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Current Rank:</td><td style="border-bottom:1px solid var(--border); font-weight:bold; color:var(--gold)">${currentRank.icon} ${currentRank.name}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Username:</td><td style="border-bottom:1px solid var(--border)">${u.username}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Full Name:</td><td style="border-bottom:1px solid var(--border)">${u.full_name || 'N/A'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Email:</td><td style="border-bottom:1px solid var(--border)">${u.email}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Country Code:</td><td style="border-bottom:1px solid var(--border)">${u.country_code || '+91'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Mobile:</td><td style="border-bottom:1px solid var(--border)">${u.country_code || ''} ${u.mobile}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">WhatsApp:</td><td style="border-bottom:1px solid var(--border)">${u.whatsapp ? '💬 ' + u.whatsapp : 'N/A'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Referral Code:</td><td style="border-bottom:1px solid var(--border)"><span class="text-gold fw-700">${u.referral_code}</span></td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Date of Birth:</td><td style="border-bottom:1px solid var(--border)">${u.dob || 'N/A'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Plain Password:</td><td style="border-bottom:1px solid var(--border)">${u.plain_password || 'N/A'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Sponsor:</td><td style="border-bottom:1px solid var(--border)">${u.sponsor || 'None'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Total Invested:</td><td style="border-bottom:1px solid var(--border)" class="text-gold fw-700">₹${parseFloat(u.total_invested).toFixed(2)}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Total Earned:</td><td style="border-bottom:1px solid var(--border)" class="text-emerald fw-700">₹${parseFloat(u.total_earned).toFixed(2)}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Wallet Balance:</td><td style="border-bottom:1px solid var(--border)">₹${parseFloat(u.wallet_balance).toFixed(2)}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold; color:var(--blue)">Direct Referrals:</td><td style="border-bottom:1px solid var(--border); color:var(--blue); font-weight:bold">${u.total_referrals || 0}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Left Team Size:</td><td style="border-bottom:1px solid var(--border)">${u.left_team_count || 0}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Right Team Size:</td><td style="border-bottom:1px solid var(--border)">${u.right_team_count || 0}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Left Business (Carry):</td><td style="border-bottom:1px solid var(--border)">₹${parseFloat(u.left_carry || 0).toFixed(2)}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Right Business (Carry):</td><td style="border-bottom:1px solid var(--border)">₹${parseFloat(u.right_carry || 0).toFixed(2)}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Address:</td><td style="border-bottom:1px solid var(--border)">${u.address || 'N/A'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Profession:</td><td style="border-bottom:1px solid var(--border)">${u.profession || 'N/A'}</td></tr>
      <tr><td style="padding:8px 0; font-weight:bold;">Joined:</td><td>${u.created_at}</td></tr>
    </table>
  `;
  document.getElementById('userModalContent').innerHTML = html;
  document.getElementById('userModal').classList.add('show');
}

document.getElementById('userModal').addEventListener('click', function(e) {
  if (e.target === this) {
    this.classList.remove('show');
  }
});
</script>

<!-- WALLET ADJUST MODAL -->
<div class="modal-overlay" id="walletModal" style="display:none; position:fixed; top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:9999;align-items:center;justify-content:center;">
  <div class="modal-box" style="max-width:480px;width:95%;">
    <div class="modal-title">
      💰 Manual Wallet Adjustment
      <button class="modal-close" onclick="document.getElementById('walletModal').style.display='none'">&times;</button>
    </div>
    <form method="POST" id="walletAdjForm">
      <input type="hidden" name="action" value="wallet_adjust">
      <input type="hidden" name="user_id" id="walletUserId">
      <div style="margin-bottom:12px;padding:12px;background:var(--bg2);border-radius:10px;border:1px solid var(--border);">
        <div style="font-size:0.8rem;color:var(--text-muted)">Member</div>
        <div id="walletUserName" style="font-weight:700;font-size:1rem;color:var(--text)"></div>
        <div style="font-size:0.8rem;color:var(--text-muted);margin-top:4px">Current Balance: <span id="walletCurrentBal" style="color:#22c55e;font-weight:700;"></span></div>
      </div>
      <div class="form-group">
        <label class="form-label">Adjustment Type</label>
        <select name="adj_type" id="adjType" class="form-control" onchange="updateAdjPreview()" style="color:#000">
          <option value="credit">⬆️ Credit (Add funds)</option>
          <option value="debit">⬇️ Debit (Remove funds)</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">Amount (&#8377;)</label>
        <input type="number" name="adj_amount" id="adjAmount" class="form-control" placeholder="e.g. 500" min="1" step="0.01" oninput="updateAdjPreview()" required>
      </div>
      <div class="form-group">
        <label class="form-label">Remark / Reason</label>
        <input type="text" name="adj_remark" class="form-control" placeholder="e.g. Manual refund for failed transaction" required>
      </div>
      <div id="adjPreview" style="display:none;margin:12px 0;padding:12px;border-radius:10px;border:1px solid;font-size:0.9rem;font-weight:600;"></div>
      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="submit" class="btn btn-gold" style="flex:1" onclick="return confirm('Confirm wallet adjustment?')">Apply Adjustment</button>
        <button type="button" class="btn btn-outline" style="flex:1" onclick="document.getElementById('walletModal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal-overlay" id="editUserModal" style="display:none; position:fixed; top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);z-index:9999;align-items:center;justify-content:center;overflow-y:auto;">
  <div class="modal-box" style="max-width:560px;width:95%;margin:20px auto;">
    <div class="modal-title">
      ⚙️ Edit Member Profile
      <button class="modal-close" onclick="document.getElementById('editUserModal').style.display='none'">&times;</button>
    </div>
    <form method="POST" id="editUserForm">
      <input type="hidden" name="action" value="edit_user">
      <input type="hidden" name="user_id" id="editUserId">
      <div class="grid-2" style="gap:14px;">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" id="eu_full_name" class="form-control" placeholder="Full Name">
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" id="eu_email" class="form-control" placeholder="Email">
        </div>
        <div class="form-group">
          <label class="form-label">Mobile Number</label>
          <input type="text" name="mobile" id="eu_mobile" class="form-control" placeholder="Mobile">
        </div>
        <div class="form-group">
          <label class="form-label">WhatsApp Number</label>
          <input type="text" name="whatsapp" id="eu_whatsapp" class="form-control" placeholder="WhatsApp">
        </div>
        <div class="form-group">
          <label class="form-label">Date of Birth</label>
          <input type="date" name="dob" id="eu_dob" class="form-control">
        </div>
        <div class="form-group">
          <label class="form-label">Profession</label>
          <input type="text" name="profession" id="eu_profession" class="form-control" placeholder="Profession">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Address</label>
        <input type="text" name="address" id="eu_address" class="form-control" placeholder="Full Address">
      </div>
      <div class="form-group" style="border-top:1px solid var(--border);padding-top:14px;margin-top:4px;">
        <label class="form-label">🔒 Reset Password <small style="color:var(--text-muted);font-weight:400">(leave blank to keep current)</small></label>
        <input type="text" name="new_password" id="eu_password" class="form-control" placeholder="New password (or leave blank)">
      </div>
      <div style="display:flex;gap:10px;margin-top:16px;">
        <button type="submit" class="btn btn-gold" style="flex:1" onclick="return confirm('Save changes to this member?')">Save Changes</button>
        <button type="button" class="btn btn-outline" style="flex:1" onclick="document.getElementById('editUserModal').style.display='none'">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
// ---- Wallet Adjust Modal ----
function openWalletModal(uid, username, balance) {
  document.getElementById('walletUserId').value = uid;
  document.getElementById('walletUserName').textContent = username + ' (ID: ' + uid + ')';
  document.getElementById('walletCurrentBal').textContent = '\u20b9' + parseFloat(balance).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
  document.getElementById('adjAmount').value = '';
  document.getElementById('adjPreview').style.display = 'none';
  document.getElementById('walletModal').style.display = 'flex';
}
function updateAdjPreview() {
  const type = document.getElementById('adjType').value;
  const amount = parseFloat(document.getElementById('adjAmount').value) || 0;
  const preview = document.getElementById('adjPreview');
  if (amount > 0) {
    preview.style.display = 'block';
    if (type === 'credit') {
      preview.style.borderColor = '#22c55e'; preview.style.background = 'rgba(34,197,94,0.1)'; preview.style.color = '#22c55e';
      preview.textContent = '\u2b06\ufe0f Will CREDIT \u20b9' + amount.toLocaleString('en-IN') + ' — funds will be ADDED to wallet';
    } else {
      preview.style.borderColor = '#ef4444'; preview.style.background = 'rgba(239,68,68,0.1)'; preview.style.color = '#ef4444';
      preview.textContent = '\u2b07\ufe0f Will DEBIT \u20b9' + amount.toLocaleString('en-IN') + ' — funds will be REMOVED from wallet';
    }
  } else { preview.style.display = 'none'; }
}
document.getElementById('walletModal').addEventListener('click', function(e) {
  if (e.target === this) this.style.display = 'none';
});

// ---- Edit User Modal ----
function openEditModal(u) {
  document.getElementById('editUserId').value = u.id;
  document.getElementById('eu_full_name').value = u.full_name || '';
  document.getElementById('eu_email').value = u.email || '';
  document.getElementById('eu_mobile').value = u.mobile || '';
  document.getElementById('eu_whatsapp').value = u.whatsapp || '';
  document.getElementById('eu_dob').value = u.dob || '';
  document.getElementById('eu_profession').value = u.profession || '';
  document.getElementById('eu_address').value = u.address || '';
  document.getElementById('eu_password').value = '';
  document.getElementById('editUserModal').style.display = 'flex';
}
document.getElementById('editUserModal').addEventListener('click', function(e) {
  if (e.target === this) this.style.display = 'none';
});
</script>
</body>
</html>
