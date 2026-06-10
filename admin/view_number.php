<?php
// admin/view_number.php — Member Contact Directory
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');

// Filters
$search_id   = trim($_GET['search_id'] ?? '');
$search_name = trim($_GET['search_name'] ?? '');

$where = [];
$params = [];
if ($search_id) { $where[] = "referral_code LIKE ?"; $params[] = "%$search_id%"; }
if ($search_name) { $where[] = "(username LIKE ? OR full_name LIKE ?)"; $params[] = "%$search_name%"; $params[] = "%$search_name%"; }

$sql = "SELECT id, referral_code, username, full_name, mobile, address FROM users";
if ($where) { $sql .= " WHERE " . implode(' AND ', $where); }
$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$page_title = 'View Number';
$page_sub   = 'Member directory with mobile and address info';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>View Number — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .search-block { display:flex; align-items:center; gap:10px; margin-bottom: 20px; }
    .search-block .form-label { margin:0; font-weight:600; color:#fff; white-space:nowrap; }
    .search-block .form-control { width: 200px; height: 36px; }
    .btn-search { background:#fff; color:#000; font-weight:600; border:none; padding:0 15px; height:36px; border-radius:2px; cursor:pointer; }
  </style>
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <div class="card" style="padding:0">
        <div style="padding:15px; border-bottom:1px solid var(--border)">
          <div class="card-title" style="margin-bottom:20px">MANAGE MEMBER</div>
          
          <form method="GET" class="search-block">
            <label class="form-label">Search By Member ID</label>
            <input type="text" name="search_id" class="form-control" value="<?= h($search_id) ?>">
            <button type="submit" class="btn-search">Search</button>

            <label class="form-label" style="margin-left:20px">Search By Name</label>
            <input type="text" name="search_name" class="form-control" value="<?= h($search_name) ?>">
            <button type="submit" class="btn-search">Search</button>
            
            <?php if($search_id || $search_name): ?><a href="view_number.php" style="margin-left:10px;color:var(--text-muted)">Clear</a><?php endif; ?>
          </form>
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th style="font-size:0.75rem;color:var(--text-muted)">SL NO.</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">MEMBER ID</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">MEMBER NAME</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">MOBILE</th>
                <th style="font-size:0.75rem;color:var(--text-muted)">ADDRESS</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
              <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--text-muted)">No records found.</td></tr>
            <?php else: ?>
            <?php foreach ($users as $i => $u): ?>
            <tr>
              <td class="text-muted"><?= $i + 1 ?></td>
              <td style="color:var(--text-muted)"><?= h($u['referral_code']) ?></td>
              <td><?= h($u['full_name'] ?: $u['username']) ?></td>
              <td style="color:var(--text-muted)"><?= $u['mobile'] ? h($u['mobile']) : 'NULL' ?></td>
              <td style="color:var(--text-muted)"><?= $u['address'] ? h($u['address']) : 'NULL' ?></td>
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
