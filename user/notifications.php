<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'notifications.php';

// Mark all read if requested
if (isset($_POST['mark_all_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? OR user_id IS NULL")->execute([$user['id']]);
}

// Fetch all notifications with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$stmt = $pdo->prepare("SELECT SQL_CALC_FOUND_ROWS * FROM notifications WHERE user_id=? OR user_id IS NULL ORDER BY created_at DESC LIMIT ?,?");
$stmt->bindValue(1, $user['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->bindValue(3, $limit, PDO::PARAM_INT);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = $pdo->query("SELECT FOUND_ROWS()")->fetchColumn();
$pages = ceil($total / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Notifications - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
<style>
.n-wrap { max-width:800px; margin: 0 auto; padding: 20px; }
.n-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:24px; }
.n-head h2 { font-size:1.5rem; font-weight:800; color:var(--text); }
.btn-mark { padding:8px 16px; background:rgba(59,130,246,0.1); color:#3b82f6; border:none; border-radius:8px; font-weight:700; cursor:pointer; transition:.2s; text-decoration:none; display:inline-block; }
.btn-mark:hover { background:#3b82f6; color:#fff; }
.n-card { background:var(--bg2); border:1px solid var(--border); border-radius:12px; box-shadow:0 4px 6px rgba(0,0,0,0.02); overflow:hidden; }
.n-item { padding:20px; border-bottom:1px solid var(--border); display:flex; gap:16px; transition:.2s; }
.n-item:last-child { border-bottom:none; }
.n-item:hover { background:var(--bg); }
.n-item.unread { background:rgba(59,130,246,0.03); border-left:4px solid #3b82f6; }
.n-icon { width:48px; height:48px; border-radius:50%; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:1.2rem; }
.n-icon.info { background:rgba(59,130,246,0.1); color:#3b82f6; }
.n-icon.success { background:rgba(34,197,94,0.1); color:#22c55e; }
.n-icon.warning { background:rgba(245,158,11,0.1); color:#f59e0b; }
.n-icon.error { background:rgba(239,68,68,0.1); color:#ef4444; }
.n-body h4 { font-size:1.05rem; font-weight:700; color:var(--text); margin-bottom:6px; }
.n-body p { font-size:0.9rem; color:var(--muted); line-height:1.5; margin-bottom:8px; }
.n-time { font-size:0.8rem; font-weight:600; color:var(--muted); }
.empty { padding:60px; text-align:center; color:var(--muted); }
.empty svg { width:64px; height:64px; fill:none; stroke:currentColor; stroke-width:1; opacity:0.3; margin-bottom:16px; }
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
  <div class="n-wrap fade-up">
    <div class="n-head">
      <h2>Notifications</h2>
      <?php if($total > 0): ?>
      <form method="POST">
        <button type="submit" name="mark_all_read" class="btn-mark">Mark All as Read</button>
      </form>
      <?php endif; ?>
    </div>
    
    <div class="n-card">
      <?php if(empty($notifications)): ?>
        <div class="empty">
          <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
          <h3>No notifications yet</h3>
          <p>You're all caught up! System alerts will appear here.</p>
        </div>
      <?php else: ?>
        <?php foreach($notifications as $n): 
            $type = $n['type'] ?? 'info';
            $icon = 'ℹ️';
            if($type==='success') $icon='✓';
            if($type==='warning') $icon='⚠️';
            if($type==='error') $icon='✕';
            $isUnread = (int)$n['is_read'] === 0;
            $time = date('d M Y, h:i A', strtotime($n['created_at']));
        ?>
        <div class="n-item <?= $isUnread ? 'unread' : '' ?>">
          <div class="n-icon <?= $type ?>"><?= $icon ?></div>
          <div class="n-body">
            <h4><?= h($n['title']) ?></h4>
            <p><?= h($n['message']) ?></p>
            <div class="n-time"><?= $time ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
</main>
</div>
<script>
function toggleSidebar(){
  var s=document.getElementById('appSidebar');
  if(window.innerWidth<=900){s.classList.toggle('open');}
  else{s.classList.toggle('collapsed');}
}

function toggleLight() {
    document.body.classList.toggle("light");
    localStorage.setItem("theme", document.body.classList.contains("light") ? "light" : "dark");
}
document.addEventListener("DOMContentLoaded", function() {
    if (localStorage.getItem("theme") === "light") {
        document.body.classList.add("light");
    }
});

</script>
</body>
</html>

