<?php
// admin/binary_tree.php — Members List for Binary Tree
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');

$search = trim($_GET['q'] ?? '');
$where = [];
$params = [];
if ($search) {
    $where[] = "(username LIKE ? OR full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$where_sql = $where ? "WHERE " . implode(' AND ', $where) : "";
$stmt = $pdo->prepare("SELECT id, username, full_name, mobile, total_invested, status, left_team_count, right_team_count, created_at FROM users $where_sql ORDER BY id ASC LIMIT 200");
$stmt->execute($params);
$users = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Binary Tree Details — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>Binary Tree Details</h1><p>View member node network and tree logic</p></div>
      </div>
    </div>
    <div class="page-body">

      <div class="card" style="margin-bottom:24px">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end">
          <div class="form-group" style="margin-bottom:0">
            <input type="text" name="q" class="form-control" placeholder="Search Member ID / Name" value="<?= h($search) ?>" style="width:250px">
          </div>
          <button type="submit" class="btn btn-gold">Search</button>
          <a href="binary_tree.php" class="btn btn-outline">Reset</a>
        </form>
      </div>

      <div class="card" style="padding:0">
        <div style="padding:20px;border-bottom:1px solid rgba(255,255,255,0.05)">
          <h1 style="font-size:1.1rem;color:#fff;margin:0;text-transform:uppercase">MEMBER BINARY NETWORK</h1>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr style="text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;">
                <th>SL No.</th>
                <th>Member Info</th>
                <th>Total Invested</th>
                <th>Left Team</th>
                <th>Right Team</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px">No members found.</td></tr>
            <?php else: ?>
            <?php foreach ($users as $i => $u): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i+1 ?></td>
              <td>
                <div style="font-weight:700"><?= h($u['username']) ?></div>
                <div style="font-size:0.75rem;color:var(--text-muted)"><?= h($u['full_name']) ?></div>
              </td>
              <td class="text-gold" style="font-weight:700"><?= fmt_inr((float)$u['total_invested']) ?></td>
              <td style="font-weight:600;color:var(--emerald)"><?= (int)$u['left_team_count'] ?></td>
              <td style="font-weight:600;color:var(--emerald)"><?= (int)$u['right_team_count'] ?></td>
              <td><?= status_badge($u['status']) ?></td>
              <td>
                <a href="tree_view.php?root=<?= $u['id'] ?>" target="_blank" class="btn btn-emerald btn-sm" style="padding:6px 12px;border-radius:4px;display:inline-flex;align-items:center;gap:6px">
                    <span>👁️</span> View Tree
                </a>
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
