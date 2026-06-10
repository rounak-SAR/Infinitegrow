<?php
// ============================================================
// admin/fund_request_previous.php — Previous Fund Request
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

                $msg = "✅ Deposit #{$dep_id} approved. Commissions calculated and credited.";
            } else {
                $pdo->prepare("UPDATE deposits SET status='rejected', admin_note=?, approved_by=? WHERE id=?")
                    ->execute([$note, $_SESSION['admin_id'], $dep_id]);
                $msg = "❌ Deposit #{$dep_id} rejected.";
            }
        }
    }
}

// ── Filters ───────────────────────────────────────────────
$filter  = $_GET['status'] ?? '';
$search  = trim($_GET['q'] ?? '');

$where = ["d.status != 'pending'"];
$params = [];
if (in_array($filter, ['approved','rejected'])) { $where[] = "d.status=?"; $params[] = $filter; }
if ($search) { $where[] = "(u.username LIKE ? OR d.upi_ref LIKE ?)"; $params = array_merge($params, ["%$search%", "%$search%"]); }

$sql = "SELECT d.*, u.username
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
  <title>Previous Fund Request — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<?php
$page_title = 'Previous Fund Request';
$page_sub   = 'View historical deposit requests';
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
          <select name="status" class="form-control" style="max-width:200px">
            <option value="" <?= $filter===''?'selected':'' ?>>All History</option>
            <option value="approved" <?= $filter==='approved'?'selected':'' ?>>✅ Approved</option>
            <option value="rejected" <?= $filter==='rejected'?'selected':'' ?>>❌ Rejected</option>
          </select>
          <input type="text" name="q" class="form-control" placeholder="Search Member ID or Tran ID..." value="<?= h($search) ?>" style="max-width:300px">
          <button type="submit" class="btn btn-gold">Search</button>
          <a href="fund_request_previous.php" class="btn btn-outline">Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div class="topbar-title" style="padding:20px;border-bottom:1px solid rgba(255,255,255,0.05)">
          <h1 style="font-size:1.1rem;color:#fff;margin:0">PREVIOUS FUND REQUEST</h1>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>SL No.</th><th>Member ID</th><th>Amount</th><th>Date</th>
                <th>Tran ID</th><th>Type</th><th>Status</th><th>Link</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($deposits)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px">No historical deposits found.</td></tr>
            <?php else: ?>
            <?php foreach ($deposits as $i => $d): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i + 1 ?></td>
              <td><strong><?= h($d['username']) ?></strong></td>
              <td class="text-gold" style="font-weight:700"><?= fmt_inr((float)$d['amount']) ?></td>
              <td style="font-size:0.82rem;color:var(--text-muted)"><?= date('d-m-Y', strtotime($d['created_at'])) ?></td>
              <td style="font-size:0.82rem"><?= h($d['upi_ref'] ?: $d['payment_ref'] ?: '—') ?></td>
              <td>UPI</td>
              <td><?= status_badge($d['status']) ?></td>
              <td>
                <?php if ($d['screenshot']): ?>
                  <a href="../assets/uploads/<?= h($d['screenshot']) ?>" target="_blank" style="color:#63b3ed;text-decoration:none">View</a>
                <?php else: ?>
                  <span style="color:var(--text-muted)">—</span>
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


</body>
</html>
