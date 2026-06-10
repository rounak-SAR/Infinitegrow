<?php
// admin/contacts.php — Contact Messages Management
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$pending_deps = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds  = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$msg = '';

// Handle POST (Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'delete') {
        $id = (int)($_POST['message_id'] ?? 0);
        if ($id) {
            $pdo->prepare("DELETE FROM contact_messages WHERE id=?")->execute([$id]);
            $msg = '✅ Message deleted successfully.';
        }
    }
}

$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC")->fetchAll();
$page_title = 'Contact Messages';
$page_sub   = 'View messages sent from the website contact form';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $page_title ?> — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .message-box {
      white-space: pre-wrap;
      background: rgba(255,255,255,0.05);
      padding: 15px;
      border-radius: 8px;
      border: 1px solid rgba(255,255,255,0.1);
      font-size: 0.95rem;
      color: #ccc;
      margin-top: 10px;
    }
  </style>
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

      <div class="card">
        <div class="card-title"><span class="ct-icon">📬</span> All Contact Messages</div>
        
        <?php if (empty($messages)): ?>
          <div style="text-align:center;color:var(--text-muted);padding:40px">
            No messages yet.
          </div>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Name</th>
                  <th>Email</th>
                  <th>Date</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($messages as $msg_item): ?>
                <tr>
                  <td>#<?= $msg_item['id'] ?></td>
                  <td><strong><?= h($msg_item['name']) ?></strong></td>
                  <td><a href="mailto:<?= h($msg_item['email']) ?>" style="color:var(--gold);text-decoration:none;"><?= h($msg_item['email']) ?></a></td>
                  <td><?= date('d M Y, h:i A', strtotime($msg_item['created_at'])) ?></td>
                  <td>
                    <a href="view_contact.php?id=<?= $msg_item['id'] ?>" class="btn btn-sm" style="background:#4d9fff;color:#fff;text-decoration:none;padding:6px 12px;margin-right:5px;display:inline-block;border-radius:4px;">View</a>
                    <form method="POST" onsubmit="return confirm('Delete this message permanently?');" style="display:inline-block">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="message_id" value="<?= $msg_item['id'] ?>">
                      <button type="submit" class="btn btn-sm" style="background:#ff4466;color:#fff;border:none;padding:6px 12px;border-radius:4px;cursor:pointer;">Delete</button>
                    </form>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

    </div> <!-- .page-body -->
  </div> <!-- .main-content -->
</div> <!-- .panel-wrap -->
</body>
</html>
