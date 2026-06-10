<?php
// admin/notices.php — Notice Board Management
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$pending_deps = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds  = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$msg = '';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $pinned  = isset($_POST['pinned']) ? 1 : 0;
        if ($title && $content) {
            $pdo->prepare("INSERT INTO notices (title, content, pinned, created_at) VALUES (?,?,?,NOW())")
                ->execute([$title, $content, $pinned]);
            $msg = '✅ Notice published successfully.';
        } else {
            $msg = '❌ Title and content are required.';
        }
    } elseif ($action === 'edit') {
        $id      = (int)($_POST['notice_id'] ?? 0);
        $title   = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $pinned  = isset($_POST['pinned']) ? 1 : 0;
        if ($id && $title && $content) {
            $pdo->prepare("UPDATE notices SET title=?, content=?, pinned=? WHERE id=?")
                ->execute([$title, $content, $pinned, $id]);
            $msg = '✅ Notice updated successfully.';
        } else {
            $msg = '❌ Invalid data for update.';
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['notice_id'] ?? 0);
        if ($id) {
            $pdo->prepare("DELETE FROM notices WHERE id=?")->execute([$id]);
            $msg = '✅ Notice deleted.';
        }
    } elseif ($action === 'toggle_pin') {
        $id  = (int)($_POST['notice_id'] ?? 0);
        $pin = (int)($_POST['pinned'] ?? 0);
        if ($id) {
            $pdo->prepare("UPDATE notices SET pinned=? WHERE id=?")->execute([$pin ? 0 : 1, $id]);
            $msg = '✅ Notice pin status updated.';
        }
    }
}

$notices = $pdo->query("SELECT * FROM notices ORDER BY pinned DESC, created_at DESC")->fetchAll();
$page_title = 'Notice Board';
$page_sub   = 'Publish announcements visible to all members';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Notice Board — <?= h($site_name) ?> Admin</title>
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

      <div class="grid-2" style="gap:20px;align-items:start">

        <!-- Add Notice Form -->
        <div class="card">
          <div class="card-title"><span class="ct-icon">📢</span> Publish New Notice</div>
          <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
              <label class="form-label">Notice Title <span class="required">*</span></label>
              <input type="text" name="title" class="form-control" placeholder="e.g. Platform maintenance on Sunday" required>
            </div>
            <div class="form-group">
              <label class="form-label">Content <span class="required">*</span></label>
              <textarea name="content" class="form-control" rows="5" placeholder="Full notice content..." required></textarea>
            </div>
            <div class="form-group" style="display:flex;align-items:center;gap:10px">
              <input type="checkbox" name="pinned" id="pin_check" style="width:auto;accent-color:var(--gold)">
              <label for="pin_check" style="font-size:0.85rem;color:var(--text-muted);cursor:pointer">📌 Pin this notice (shows at top)</label>
            </div>
            <button type="submit" class="btn btn-gold btn-block">📢 Publish Notice</button>
          </form>
        </div>

        <!-- Existing Notices -->
        <div>
          <div class="section-heading">
            All Notices
            <span class="sh-right"><?= count($notices) ?> total</span>
          </div>
          <?php if (empty($notices)): ?>
            <div class="card" style="text-align:center;color:var(--text-muted);padding:40px">
              No notices yet. Publish one to inform your members.
            </div>
          <?php else: ?>
          <?php foreach ($notices as $n): ?>
          <div class="card" style="margin-bottom:14px;border-left:3px solid <?= $n['pinned'] ? 'var(--gold)' : 'var(--border)' ?>">
            <div class="d-flex justify-between align-center" style="margin-bottom:8px">
              <div>
                <?php if ($n['pinned']): ?><span class="badge badge-warning" style="margin-right:6px">📌 Pinned</span><?php endif; ?>
                <strong style="font-size:0.95rem"><?= h($n['title']) ?></strong>
              </div>
              <div class="d-flex gap-8">
                <button type="button" class="btn-approve btn-xs" onclick="editNotice(<?= htmlspecialchars(json_encode([
                    'id' => $n['id'], 
                    'title' => $n['title'], 
                    'content' => $n['content'], 
                    'pinned' => $n['pinned']
                  ])) ?>)">✏️ Edit</button>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="action" value="toggle_pin">
                  <input type="hidden" name="notice_id" value="<?= $n['id'] ?>">
                  <input type="hidden" name="pinned" value="<?= $n['pinned'] ?>">
                  <button type="submit" class="btn-view btn-xs"><?= $n['pinned'] ? 'Unpin' : '📌 Pin' ?></button>
                </form>
                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this notice?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="notice_id" value="<?= $n['id'] ?>">
                  <button type="submit" class="btn-reject btn-xs">🗑️</button>
                </form>
              </div>
            </div>
            <p style="color:var(--text-muted);font-size:0.875rem;line-height:1.7"><?= nl2br(h($n['content'])) ?></p>
            <div style="font-size:0.72rem;color:var(--text-dim);margin-top:10px"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- Edit Notice Modal -->
<div class="modal-overlay" id="editModal">
  <div class="modal-box">
    <div class="modal-title">
      Edit Notice
      <button class="modal-close" onclick="document.getElementById('editModal').classList.remove('show')">&times;</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="notice_id" id="edit_notice_id">
      <div class="form-group">
        <label class="form-label">Notice Title</label>
        <input type="text" name="title" id="edit_title" class="form-control" required>
      </div>
      <div class="form-group">
        <label class="form-label">Content</label>
        <textarea name="content" id="edit_content" class="form-control" rows="5" required></textarea>
      </div>
      <div class="form-group" style="display:flex;align-items:center;gap:10px">
        <input type="checkbox" name="pinned" id="edit_pinned" style="width:auto;accent-color:var(--gold)">
        <label for="edit_pinned" style="font-size:0.85rem;color:var(--text-muted);cursor:pointer">📌 Pinned</label>
      </div>
      <button type="submit" class="btn btn-gold btn-block">Update Notice</button>
    </form>
  </div>
</div>

<script>
function editNotice(notice) {
  document.getElementById('edit_notice_id').value = notice.id;
  document.getElementById('edit_title').value = notice.title;
  document.getElementById('edit_content').value = notice.content;
  document.getElementById('edit_pinned').checked = notice.pinned == 1;
  document.getElementById('editModal').classList.add('show');
}
</script>

</body>
</html>
