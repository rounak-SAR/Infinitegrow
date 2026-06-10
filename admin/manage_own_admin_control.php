<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

// Check for super admin
$stmt_admin = $pdo->prepare("SELECT admin_type FROM admins WHERE id = ?");
$stmt_admin->execute([$_SESSION['admin_id']]);
$current_admin = $stmt_admin->fetch();
$is_super = ($current_admin && stripos($current_admin['admin_type'], 'super') !== false) || ($_SESSION['admin_user'] ?? '') === 'admin';

if (!$is_super) {
    die("<div style='padding:40px;text-align:center;font-family:sans-serif;'><h2>Access Denied</h2><p>This page is restricted to Super Admin only.</p><a href='dashboard.php'>Return to Dashboard</a></div>");
}

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

// Handle Actions (Delete/Edit)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        $pdo->prepare("DELETE FROM admin_controls WHERE id = ?")->execute([$id]);
        $msg = "✅ Admin control deleted successfully.";
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['control_name']);
        $desc = trim($_POST['description']);
        $pdo->prepare("UPDATE admin_controls SET control_name = ?, description = ? WHERE id = ?")->execute([$name, $desc, $id]);
        $msg = "✅ Admin control updated successfully.";
    }
}

// Fetch controls
$stmt = $pdo->query("SELECT * FROM admin_controls ORDER BY id ASC");
$controls = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Admin Control — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .action-icons { display: flex; gap: 8px; align-items: center; }
    .action-icons button { background: none; border: none; cursor: pointer; color: #fff; padding: 4px; border-radius: 4px; }
    .action-icons button:hover { background: rgba(255,255,255,0.1); }
  </style>
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>Manage Own Admin Control</h1><p>Configure personal admin permissions</p></div>
      </div>
    </div>
    <div class="page-body">
      <?php if ($msg): ?><div class="alert <?= str_starts_with($msg,'✅')?'alert-success':'alert-danger' ?>"><?= h($msg) ?></div><?php endif; ?>

      <div class="card" style="padding:0">
        <div style="padding:20px;border-bottom:1px solid rgba(255,255,255,0.05);background: var(--navy-mid);">
          <h1 style="font-size:1.1rem;color:#fff;margin:0;text-transform:uppercase">OWN ADMIN CONTROL</h1>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr style="text-transform: uppercase; font-size: 0.8rem; letter-spacing: 0.5px;">
                <th>SL NO.</th>
                <th>CONTROL NAME</th>
                <th>DESCRIPTION</th>
                <th>ACTION</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($controls)): ?>
              <tr><td colspan="4" style="text-align:center;padding:30px">No controls found.</td></tr>
            <?php else: ?>
            <?php foreach ($controls as $i => $c): ?>
            <tr>
              <td style="color:var(--text-muted)"><?= $i+1 ?>.</td>
              <td><?= h($c['control_name']) ?></td>
              <td><?= h($c['description']) ?></td>
              <td>
                <div class="action-icons">
                  <button type="button" onclick="openEdit(<?= $c['id'] ?>, '<?= h($c['control_name']) ?>', '<?= h($c['description']) ?>')" title="Edit">📝 Edit</button>
                  <form method="POST" style="display:inline" onsubmit="return confirm('Are you sure you want to delete this control?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                    <button type="submit" title="Delete">🗑️</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div style="padding:15px 20px; border-top:1px solid rgba(255,255,255,0.05); font-size:0.85rem; color:#63b3ed;">
          &laquo; First &laquo; Previous 1 Next &raquo; Last &raquo;
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Edit Modal -->
<div class="action-modal" id="editModal">
  <div class="action-modal-box">
    <h3 style="margin-bottom:20px">Edit Admin Control</h3>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="id" id="editId">
      <div class="form-group">
        <label class="form-label">Control Name</label>
        <input type="text" name="control_name" id="editName" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Description</label>
        <input type="text" name="description" id="editDesc" class="form-control" required>
      </div>
      <div style="display:flex;gap:10px">
        <button type="button" onclick="closeEdit()" class="btn btn-outline" style="flex:1">Cancel</button>
        <button type="submit" class="btn btn-emerald" style="flex:1">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<script>

function openEdit(id, name, desc) {
    document.getElementById('editId').value = id;
    document.getElementById('editName').value = name;
    document.getElementById('editDesc').value = desc;
    document.getElementById('editModal').classList.add('show');
}
function closeEdit() {
    document.getElementById('editModal').classList.remove('show');
}
</script>
</body>
</html>
