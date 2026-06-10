<?php
// admin/admins.php — Manage System Administrators
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Add new admin
    if ($action === 'add') {
        $username = trim($_POST['username'] ?? '');
        $fullname = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $type     = $_POST['admin_type'] ?? 'Super Admin';
        $password = $_POST['password'] ?? '';
        
        if ($username && $password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $pdo->prepare("INSERT INTO admins (username, full_name, email, admin_type, password_hash) VALUES (?,?,?,?,?)")->execute([$username, $fullname, $email, $type, $hash]);
                $msg = '✅ New admin account created successfully.';
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) $msg = '❌ Username or email already exists.';
                else $msg = '❌ Error creating account.';
            }
        }
    }
    // Change admin password
    elseif ($action === 'change_pass') {
        $admin_id = (int)($_POST['admin_id'] ?? 0);
        $new_pass = $_POST['new_password'] ?? '';
        
        if ($admin_id && $new_pass) {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE admins SET password_hash=? WHERE id=?")->execute([$hash, $admin_id]);
            $msg = '✅ Admin password updated successfully.';
        }
    }
}

$admins = $pdo->query("SELECT id, username, full_name, email, admin_type, created_at FROM admins ORDER BY id ASC")->fetchAll();

$page_title = 'Manage Admins';
$page_sub   = 'View admins, add new admins, and change passwords';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Manage Admins — <?= h($site_name) ?> Admin</title>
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

      <div class="grid-2" style="gap:20px; align-items:start">
        
        <!-- Add Admin -->
        <div class="card">
          <div class="card-title"><span class="ct-icon">🛡️</span> Add New Admin</div>
          <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
              <label class="form-label">Username</label>
              <input type="text" name="username" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Full Name</label>
              <input type="text" name="full_name" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Email ID</label>
              <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">Admin Type</label>
              <select name="admin_type" class="form-control" required>
                <option value="Super Admin">Super Admin</option>
                <option value="Support Admin">Support Admin</option>
                <option value="Finance Admin">Finance Admin</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-gold btn-block">Create Admin</button>
          </form>
        </div>

        <!-- Admin List & Change Pass -->
        <div>
          <div class="card" style="padding:0">
            <div class="card-title" style="padding:20px 20px 14px; margin:0; border-bottom:1px solid var(--border)">
              System Administrators
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Admin</th>
                    <th>Joined</th>
                    <th>Change Password</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach($admins as $a): ?>
                  <tr>
                    <td class="user-cell">
                      <div class="uc-name">
                        <a href="#" onclick="showAdminDetails(<?= $a['id'] ?>); return false;" style="color:var(--text);text-decoration:underline;">
                          <?= h($a['username']) ?>
                        </a> 
                        <?= $_SESSION['admin_id'] == $a['id'] ? '<span class="badge badge-active" style="margin-left:4px">You</span>' : '' ?>
                      </div>
                      <div class="uc-sub"><?= h($a['admin_type']) ?></div>
                    </td>
                    <td class="text-muted" style="font-size:0.75rem"><?= date('d M Y', strtotime($a['created_at'])) ?></td>
                    <td>
                      <form method="POST" style="display:flex;gap:8px" onsubmit="return confirm('Change password for <?= h($a['username']) ?>?')">
                        <input type="hidden" name="action" value="change_pass">
                        <input type="hidden" name="admin_id" value="<?= $a['id'] ?>">
                        <input type="password" name="new_password" class="form-control" style="padding:4px 8px;font-size:0.8rem;height:auto;min-width:140px" placeholder="New pass" required>
                        <button type="submit" class="btn btn-outline btn-xs">Update</button>
                      </form>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

      </div>

    </div>
  </div>
</div>

<!-- Admin Details Modal -->
<div class="modal-overlay" id="adminModal">
  <div class="modal-box">
    <div class="modal-title">
      Admin Details
      <button class="modal-close" onclick="document.getElementById('adminModal').classList.remove('show')">&times;</button>
    </div>
    <div id="adminModalContent" style="color:var(--text-muted);font-size:0.9rem;line-height:1.6">
      Loading...
    </div>
  </div>
</div>

<script>
const adminsData = <?= json_encode($admins) ?>;
function showAdminDetails(id) {
  const a = adminsData.find(x => x.id == id);
  if(!a) return;
  const html = `
    <table style="width:100%; text-align:left;">
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">ID:</td><td style="border-bottom:1px solid var(--border)">${a.id}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Username:</td><td style="border-bottom:1px solid var(--border)">${a.username}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Full Name:</td><td style="border-bottom:1px solid var(--border)">${a.full_name}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Email:</td><td style="border-bottom:1px solid var(--border)">${a.email || 'N/A'}</td></tr>
      <tr><td style="padding:8px 0; border-bottom:1px solid var(--border); font-weight:bold;">Role:</td><td style="border-bottom:1px solid var(--border)"><span class="badge badge-active">${a.admin_type}</span></td></tr>
      <tr><td style="padding:8px 0; font-weight:bold;">Joined:</td><td>${a.created_at}</td></tr>
    </table>
  `;
  document.getElementById('adminModalContent').innerHTML = html;
  document.getElementById('adminModal').classList.add('show');
}
</script>

</body>
</html>
