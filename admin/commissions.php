<?php
// admin/commissions.php — Commission Ledger
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');

$filter = $_GET['type'] ?? '';
$where  = in_array($filter, ['referral','binary']) ? "WHERE c.type=:t" : '';
$sql    = "SELECT c.*, u.username as earner, f.username as from_user
           FROM commissions c
           JOIN users u ON c.user_id=u.id
           JOIN users f ON c.from_user_id=f.id
           $where ORDER BY c.created_at DESC LIMIT 300";
$stmt = $pdo->prepare($sql);
if ($where) $stmt->execute([':t' => $filter]);
else $stmt->execute();
$comms = $stmt->fetchAll();

$total_ref = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE type='referral'")->fetchColumn();
$total_bin = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE type='binary'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Commissions — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>Commission Ledger</h1><p>All referral & binary commissions</p></div>
      </div>
    </div>
    <div class="page-body">

      <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
        <div class="kpi-card gold-k"><div class="kpi-icon">🤝</div><div class="kpi-label">Total Referral</div><div class="kpi-val"><?= fmt_inr((float)$total_ref) ?></div></div>
        <div class="kpi-card green-k"><div class="kpi-icon">🌳</div><div class="kpi-label">Total Binary</div><div class="kpi-val"><?= fmt_inr((float)$total_bin) ?></div></div>
        <div class="kpi-card blue-k"><div class="kpi-icon">💰</div><div class="kpi-label">Grand Total</div><div class="kpi-val"><?= fmt_inr((float)$total_ref + (float)$total_bin) ?></div></div>
        <div class="kpi-card purple-k"><div class="kpi-icon">📋</div><div class="kpi-label">Total Records</div><div class="kpi-val"><?= count($comms) ?></div></div>
      </div>

      <form method="GET" class="search-bar">
        <select name="type" class="form-control" style="width:auto">
          <option value=""         <?= $filter===''         ?'selected':'' ?>>All Types</option>
          <option value="referral" <?= $filter==='referral' ?'selected':'' ?>>🤝 Referral</option>
          <option value="binary"   <?= $filter==='binary'   ?'selected':'' ?>>🌳 Binary</option>
        </select>
        <button type="submit" class="btn btn-gold btn-sm">Filter</button>
      </form>

      <div class="card" style="padding:0">
        <div class="table-wrap">
          <table>
            <thead>
              <tr><th>#</th><th>Earner</th><th>Commission</th><th>Type</th><th>Triggered By</th><th>Matched Amount</th><th>Description</th><th>Date</th></tr>
            </thead>
            <tbody>
            <?php if (empty($comms)): ?>
              <tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:30px">No commissions yet.</td></tr>
            <?php else: ?>
            <?php foreach ($comms as $i => $c): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i+1 ?></td>
              <td><strong><?= h($c['earner']) ?></strong></td>
              <td class="text-emerald" style="font-weight:700">+<?= fmt_inr((float)$c['amount']) ?></td>
              <td><span class="badge <?= $c['type']==='binary'?'badge-warning':'badge-success' ?>"><?= ucfirst($c['type']) ?></span></td>
              <td><?= h($c['from_user']) ?></td>
              <td style="font-size:0.82rem"><?= $c['matched_amount'] ? fmt_inr((float)$c['matched_amount']) : '—' ?></td>
              <td style="font-size:0.75rem;color:var(--text-muted);max-width:200px"><?= h(substr($c['description'],0,80)) ?></td>
              <td style="font-size:0.78rem;color:var(--text-muted)"><?= date('d M Y, h:i A', strtotime($c['created_at'])) ?></td>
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
