<?php
// admin/view_contact.php — View single contact message
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$pending_deps = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds  = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header("Location: contacts.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM contact_messages WHERE id = ?");
$stmt->execute([$id]);
$message = $stmt->fetch();

if (!$message) {
    header("Location: contacts.php");
    exit;
}

$page_title = 'View Message #' . $message['id'];
$page_sub   = 'Full details of the contact submission';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $page_title ?> — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .info-row { margin-bottom: 15px; }
    .info-label { font-size: 0.85rem; color: #888; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; display: block; }
    .info-value { font-size: 1.1rem; color: #fff; }
    .msg-content { background: rgba(255,255,255,0.05); padding: 20px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.1); font-size: 1rem; color: #ddd; white-space: pre-wrap; margin-top: 10px; min-height: 150px; line-height: 1.6; }
  </style>
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <div class="card" style="max-width:800px; margin:0 auto;">
        <div class="card-title" style="display:flex;justify-content:space-between;align-items:center;">
          <div><span class="ct-icon">📬</span> Message Details</div>
          <a href="contacts.php" class="btn btn-sm" style="background:#334466;color:#fff;text-decoration:none;padding:6px 15px;border-radius:4px;">&larr; Back to List</a>
        </div>
        
        <div class="grid-2" style="margin-top:20px;gap:20px;">
          <div class="info-row">
            <span class="info-label">Sender Name</span>
            <span class="info-value"><strong><?= h($message['name']) ?></strong></span>
          </div>
          <div class="info-row">
            <span class="info-label">Email Address</span>
            <span class="info-value"><a href="mailto:<?= h($message['email']) ?>" style="color:var(--gold);text-decoration:none;"><?= h($message['email']) ?></a></span>
          </div>
          <div class="info-row">
            <span class="info-label">Date Received</span>
            <span class="info-value"><?= date('d M Y, h:i A', strtotime($message['created_at'])) ?></span>
          </div>
          <div class="info-row">
            <span class="info-label">Subject</span>
            <span class="info-value"><?= h($message['subject'] ?: 'Website Contact Form') ?></span>
          </div>
        </div>
        
        <div class="info-row" style="margin-top:20px;">
          <span class="info-label">Full Message</span>
          <div class="msg-content"><?= h($message['message']) ?></div>
        </div>

        <div style="margin-top:30px; text-align:right;">
            <form method="POST" action="contacts.php" onsubmit="return confirm('Delete this message permanently?');" style="display:inline-block">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
              <button type="submit" class="btn" style="background:#ff4466;color:#fff;border:none;padding:10px 20px;border-radius:4px;cursor:pointer;font-weight:bold;">🗑️ Delete Message</button>
            </form>
        </div>

      </div>

    </div> <!-- .page-body -->
  </div> <!-- .main-content -->
</div> <!-- .panel-wrap -->
</body>
</html>
