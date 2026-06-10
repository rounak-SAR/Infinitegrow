<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();
$current_page = 'support_tickets.php';
$admin_id = (int)$_SESSION['admin_id'];

// ── POST Handlers ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $ticket_id = (int)($_POST['ticket_id'] ?? 0);

    if ($action === 'reply' && $ticket_id) {
        $message = trim($_POST['message'] ?? '');
        if (!empty($message)) {
            $pdo->prepare("INSERT INTO support_replies (ticket_id, sender_type, sender_id, message) VALUES (?,?,?,?)")
                ->execute([$ticket_id, 'admin', $admin_id, $message]);
            $pdo->prepare("UPDATE support_tickets SET status='in_progress', updated_at=NOW() WHERE id=?")->execute([$ticket_id]);

            $ts = $pdo->prepare("SELECT st.*, u.email, u.username FROM support_tickets st JOIN users u ON u.id=st.user_id WHERE st.id=?");
            $ts->execute([$ticket_id]);
            $t = $ts->fetch(PDO::FETCH_ASSOC);
            if ($t) {
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,'info')")
                    ->execute([$t['user_id'], 'Support Reply', "Your ticket {$t['ticket_no']} has a new reply from our support team."]);
                if (!empty($t['email'])) {
                    $body = "Your support ticket ({$t['ticket_no']}) has received a reply. Please log in to view and respond.";
                    send_transaction_email($pdo, $t['email'], $t['username'], 'support', 0, 'in_progress', $body);
                }
            }
        }
        header("Location: support_tickets.php?view={$ticket_id}&status=" . ($_POST['filter'] ?? 'all'));
        exit;
    }

    if ($action === 'update_status' && $ticket_id) {
        $allowed = ['open','in_progress','resolved','closed'];
        $new_status = $_POST['status'] ?? '';
        if (in_array($new_status, $allowed)) {
            $pdo->prepare("UPDATE support_tickets SET status=?, updated_at=NOW() WHERE id=?")->execute([$new_status, $ticket_id]);
            $ts = $pdo->prepare("SELECT st.user_id, st.ticket_no, u.username FROM support_tickets st JOIN users u ON u.id=st.user_id WHERE st.id=?");
            $ts->execute([$ticket_id]);
            $t = $ts->fetch(PDO::FETCH_ASSOC);
            if ($t) {
                $label = ucwords(str_replace('_', ' ', $new_status));
                $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,'info')")
                    ->execute([$t['user_id'], 'Ticket Status Updated', "Ticket {$t['ticket_no']} status changed to: {$label}."]);
            }
        }
        header("Location: support_tickets.php?view={$ticket_id}&status=" . ($_POST['filter'] ?? 'all'));
        exit;
    }
}

// ── Fetch ────────────────────────────────────────────────────
$view_id = (int)($_GET['view'] ?? 0);
$filter  = $_GET['status'] ?? 'all';

$open_count = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN('open','in_progress')")->fetchColumn();

$where = ($filter !== 'all') ? "WHERE st.status = " . $pdo->quote($filter) : '';
$tickets = $pdo->query("
    SELECT st.*, u.username, u.full_name, u.email, u.mobile,
        (SELECT COUNT(*) FROM support_replies WHERE ticket_id=st.id) AS reply_count,
        (SELECT message FROM support_replies WHERE ticket_id=st.id ORDER BY created_at DESC LIMIT 1) AS last_message
    FROM support_tickets st
    JOIN users u ON u.id=st.user_id
    {$where}
    ORDER BY st.updated_at DESC LIMIT 200
")->fetchAll(PDO::FETCH_ASSOC);

$ticket_data = null;
$ticket_replies = [];
if ($view_id) {
    $ts = $pdo->prepare("
        SELECT st.*, u.username, u.full_name, u.email, u.mobile, u.whatsapp, u.referral_code, u.status AS user_status, u.wallet_balance, u.created_at AS member_since
        FROM support_tickets st
        JOIN users u ON u.id=st.user_id
        WHERE st.id=?
    ");
    $ts->execute([$view_id]);
    $ticket_data = $ts->fetch(PDO::FETCH_ASSOC);
    if ($ticket_data) {
        $rs = $pdo->prepare("SELECT * FROM support_replies WHERE ticket_id=? ORDER BY created_at ASC");
        $rs->execute([$view_id]);
        $ticket_replies = $rs->fetchAll(PDO::FETCH_ASSOC);
    }
}

function pc(string $p): string { return match($p) { 'high'=>'#ef4444','medium'=>'#f59e0b',default=>'#22c55e' }; }
function sc(string $s): string { return match($s) { 'open'=>'#3b82f6','in_progress'=>'#f59e0b','resolved'=>'#22c55e','closed'=>'#94a3b8',default=>'#94a3b8' }; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Support Tickets — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=<?=time()?>">
<style>
.pw{max-width:1400px;margin:0 auto;padding:24px 20px}
.pg-hd{display:flex;align-items:center;gap:12px;margin-bottom:6px}
.pg-title{font-size:1.35rem;font-weight:800;color:var(--text)}
.pg-sub{font-size:.84rem;color:var(--muted);margin-bottom:20px}
.badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:.7rem;font-weight:700;color:#fff;white-space:nowrap}
.badge-lg{padding:5px 14px;font-size:.78rem}
/* Filters */
.filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px}
.f-btn{padding:7px 18px;border-radius:20px;border:1.5px solid #e2e8f0;background:transparent;color:#64748b;font-weight:600;font-size:.8rem;cursor:pointer;text-decoration:none;transition:all .2s}
.f-btn.active,.f-btn:hover{background:#6C63FF;border-color:#6C63FF;color:#fff}
/* Grid */
.sp-grid{display:grid;grid-template-columns:380px 1fr;gap:20px;align-items:start}
@media(max-width:1000px){.sp-grid{grid-template-columns:1fr}}
/* Left panel - ticket list */
.tkt-list{display:flex;flex-direction:column;gap:8px}
.tkt-card{background:var(--bg2);border:1.5px solid var(--border);border-radius:12px;padding:14px 16px;cursor:pointer;transition:all .18s;text-decoration:none;display:block}
.tkt-card:hover,.tkt-card.active{border-color:#6C63FF;box-shadow:0 4px 16px rgba(108,99,255,.15)}
.tkt-card.active{background:rgba(108,99,255,.1)}
.tkt-no{font-size:.72rem;font-weight:700;color:#6C63FF;margin-bottom:2px}
.tkt-subj{font-size:.88rem;font-weight:700;color:var(--text);margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tkt-user{font-size:.75rem;color:var(--muted);margin-bottom:6px}
.tkt-foot{display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.tkt-time{font-size:.68rem;color:var(--muted);margin-left:auto}
/* Right panel */
.detail-panel{display:flex;flex-direction:column;gap:16px}
/* Ticket meta card */
.meta-card{background:var(--bg2);border:1px solid var(--border);border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.04)}
.mc-head{background:linear-gradient(135deg,#6C63FF,#4f46e5);padding:16px 20px;color:#fff}
.mc-no{font-size:.72rem;font-weight:700;opacity:.75;margin-bottom:3px}
.mc-subj{font-size:1rem;font-weight:800;line-height:1.3}
.mc-status{margin-top:8px}
.info-row{display:flex;justify-content:space-between;align-items:center;padding:10px 20px;border-bottom:1px solid var(--border);font-size:.82rem}
.info-row:last-child{border-bottom:none}
.ir-lbl{color:var(--muted);font-weight:600}
.ir-val{color:var(--text);font-weight:700;text-align:right}
/* User details card */
.user-card{background:var(--bg2);border:1px solid var(--border);border-radius:14px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.04)}
.uc-head{padding:14px 20px;background:#0f172a;color:#fff;font-weight:800;font-size:.9rem;display:flex;align-items:center;gap:8px}
/* Chat */
.chat-card{background:var(--bg2);border:1px solid var(--border);border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,.04);display:flex;flex-direction:column}
.chat-hd{padding:14px 20px;border-bottom:1px solid var(--border);font-weight:800;font-size:.9rem;color:var(--text);display:flex;align-items:center;justify-content:space-between}
.chat-body{padding:20px;display:flex;flex-direction:column;gap:14px;min-height:300px;max-height:420px;overflow-y:auto}
.bubble{max-width:80%;display:flex;flex-direction:column}
.b-user{align-self:flex-start;align-items:flex-start}
.b-admin{align-self:flex-end;align-items:flex-end}
.b-content{padding:11px 15px;border-radius:14px;font-size:.85rem;line-height:1.65;word-break:break-word}
.b-user .b-content{background:var(--bg);border:1px solid var(--border);color:var(--text);border-bottom-left-radius:3px}
.b-admin .b-content{background:linear-gradient(135deg,#6C63FF,#4f46e5);color:#fff;border-bottom-right-radius:3px}
.b-meta{font-size:.65rem;color:var(--muted);margin-top:4px}
/* Reply form */
.reply-area{padding:16px 20px;border-top:1px solid var(--border);display:flex;flex-direction:column;gap:10px}
.reply-area textarea{width:100%;border:1.5px solid var(--border);background:var(--bg);color:var(--text);border-radius:10px;padding:11px 14px;font-size:.85rem;font-family:inherit;resize:vertical;min-height:90px;box-sizing:border-box;transition:border .2s}
.reply-area textarea:focus{outline:none;border-color:#6C63FF}
.reply-btns{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
.btn{padding:10px 22px;border-radius:10px;border:none;font-weight:700;font-size:.84rem;cursor:pointer;transition:all .2s}
.btn-primary{background:linear-gradient(135deg,#6C63FF,#4f46e5);color:#fff}
.empty-pick{background:var(--bg2);border:1px solid var(--border);border-radius:14px;padding:60px 20px;text-align:center;color:var(--muted)}
.btn-primary:hover{opacity:.9}
.btn-danger{background:#ef4444;color:#fff}
.status-select{border:1.5px solid var(--border);border-radius:8px;padding:9px 12px;font-size:.84rem;font-family:inherit;background:var(--bg);color:var(--text);cursor:pointer}
/* Empty state */
.empty-pick{display:flex;flex-direction:column;align-items:center;justify-content:center;padding:80px 20px;color:var(--muted);background:var(--bg2);border-radius:14px;border:1px solid var(--border);text-align:center}
.empty-list{padding:40px 20px;text-align:center;color:var(--muted);background:var(--bg2);border-radius:12px;border:1px dashed var(--border)}
</style>
</head>
<body>
<div class="panel-wrap">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="main-content">
<?php include __DIR__ . '/partials/topbar.php'; ?>
<div class="page-body">
<div class="pw">

<div class="pg-hd">
  <span style="font-size:1.4rem">🎫</span>
  <h1 class="pg-title">Support Tickets</h1>
  <?php if ($open_count): ?>
  <span class="badge badge-lg" style="background:#ef4444"><?=$open_count?> Open</span>
  <?php endif; ?>
</div>
<div class="pg-sub">Manage all user support requests · Reply directly · Update ticket status</div>

<div class="filters">
  <?php foreach(['all'=>'All Tickets','open'=>'Open','in_progress'=>'In Progress','resolved'=>'Resolved','closed'=>'Closed'] as $k=>$v): ?>
  <a href="support_tickets.php?status=<?=$k?><?=$view_id?"&view={$view_id}":''?>" class="f-btn <?=$filter===$k?'active':''?>"><?=$v?></a>
  <?php endforeach; ?>
</div>

<div class="sp-grid">

<!-- ── LEFT: Ticket List ─────────────────────────────────── -->
<div>
  <div style="font-size:.75rem;font-weight:700;color:#94a3b8;text-transform:uppercase;margin-bottom:10px;letter-spacing:.5px"><?=count($tickets)?> ticket<?=count($tickets)!=1?'s':''?></div>
  <?php if (empty($tickets)): ?>
  <div class="empty-list">
    <div style="font-size:2rem;margin-bottom:8px">📭</div>
    <p>No tickets found</p>
  </div>
  <?php else: ?>
  <div class="tkt-list">
  <?php foreach ($tickets as $t): ?>
  <a href="support_tickets.php?view=<?=$t['id']?>&status=<?=$filter?>" class="tkt-card <?=$view_id===$t['id']?'active':''?>">
    <div class="tkt-no"><?=h($t['ticket_no'])?> &nbsp;·&nbsp; <?=$t['reply_count']?> msg<?=$t['reply_count']!=1?'s':''?></div>
    <div class="tkt-subj"><?=h($t['subject'])?></div>
    <div class="tkt-user">
      <div style="font-weight:700;color:#1e293b;margin-bottom:2px">👤 <?=h($t['username'])?> - <?=h($t['full_name']?:'No Name')?></div>
      <div style="color:#64748b;font-size:0.78rem">📧 <?=h($t['email'])?> &nbsp;·&nbsp; 📱 <?=h($t['mobile']?:'No Phone')?></div>
    </div>
    <div style="margin-bottom:10px;font-size:0.8rem;color:#64748b;line-height:1.4">
      <?=h(mb_strimwidth(strip_tags($t['last_message'] ?? ''), 0, 70, '…'))?>
    </div>
    <div class="tkt-foot">
      <span class="badge" style="background:<?=sc($t['status'])?>"><?=ucwords(str_replace('_',' ',$t['status']))?></span>
      <span class="badge" style="background:<?=pc($t['priority'])?>"><?=ucfirst($t['priority'])?></span>
      <span class="badge" style="background:#6366f1"><?=h($t['category'])?></span>
      <span class="tkt-time"><?=date('d M, H:i', strtotime($t['updated_at']))?></span>
    </div>
  </a>
  <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<!-- ── RIGHT: Ticket Detail ─────────────────────────────── -->
<div class="detail-panel">
<?php if ($ticket_data): ?>

  <!-- Status Banner -->
  <div class="meta-card">
    <div class="mc-head">
      <div class="mc-no"><?=h($ticket_data['ticket_no'])?></div>
      <div class="mc-subj"><?=h($ticket_data['subject'])?></div>
      <div class="mc-status">
        <span class="badge badge-lg" style="background:<?=sc($ticket_data['status'])?>"><?=ucwords(str_replace('_',' ',$ticket_data['status']))?></span>
        &nbsp;
        <span class="badge badge-lg" style="background:<?=pc($ticket_data['priority'])?>"><?=ucfirst($ticket_data['priority'])?> Priority</span>
      </div>
    </div>
    <div class="info-row"><span class="ir-lbl">Category</span><span class="ir-val"><?=h($ticket_data['category'])?></span></div>
    <div class="info-row"><span class="ir-lbl">Opened</span><span class="ir-val"><?=date('d M Y, H:i', strtotime($ticket_data['created_at']))?></span></div>
    <div class="info-row"><span class="ir-lbl">Last Updated</span><span class="ir-val"><?=date('d M Y, H:i', strtotime($ticket_data['updated_at']))?></span></div>
    <div class="info-row"><span class="ir-lbl">Total Messages</span><span class="ir-val"><?=count($ticket_replies)?></span></div>
  </div>

  <!-- User Details Card -->
  <div class="user-card">
    <div class="uc-head">👤 User Information</div>
    <div class="info-row"><span class="ir-lbl">Member ID</span><span class="ir-val"><?=h($ticket_data['username'])?></span></div>
    <div class="info-row"><span class="ir-lbl">Full Name</span><span class="ir-val"><?=h($ticket_data['full_name'] ?: 'N/A')?></span></div>
    <div class="info-row"><span class="ir-lbl">Email</span><span class="ir-val"><a href="mailto:<?=h($ticket_data['email'])?>" style="color:#6C63FF"><?=h($ticket_data['email'])?></a></span></div>
    <div class="info-row"><span class="ir-lbl">Mobile</span><span class="ir-val"><?=h($ticket_data['mobile'] ?: 'N/A')?></span></div>
    <div class="info-row"><span class="ir-lbl">WhatsApp</span><span class="ir-val"><?=h($ticket_data['whatsapp'] ?: 'N/A')?></span></div>
    <div class="info-row"><span class="ir-lbl">Referral Code</span><span class="ir-val"><?=h($ticket_data['referral_code'])?></span></div>
    <div class="info-row"><span class="ir-lbl">Wallet Balance</span><span class="ir-val" style="color:#16a34a">₹<?=number_format((float)$ticket_data['wallet_balance'],2)?></span></div>
    <div class="info-row"><span class="ir-lbl">Account Status</span><span class="ir-val"><span class="badge" style="background:<?=$ticket_data['user_status']==='active'?'#16a34a':'#ef4444'?>"><?=ucfirst($ticket_data['user_status'])?></span></span></div>
    <div class="info-row"><span class="ir-lbl">Member Since</span><span class="ir-val"><?=date('d M Y', strtotime($ticket_data['member_since']))?></span></div>
  </div>

  <!-- Conversation -->
  <div class="chat-card">
    <div class="chat-hd">
      <span>💬 Conversation</span>
      <span style="font-size:.75rem;color:#94a3b8;font-weight:400"><?=count($ticket_replies)?> message<?=count($ticket_replies)!=1?'s':''?></span>
    </div>
    <div class="chat-body" id="chatWrap">
      <?php if (empty($ticket_replies)): ?>
      <div style="text-align:center;padding:40px;color:#94a3b8">
        <div style="font-size:2rem;margin-bottom:8px">📭</div>
        <p>No messages yet</p>
      </div>
      <?php else: ?>
      <?php foreach ($ticket_replies as $r):
        $is_user = ($r['sender_type'] === 'user');
      ?>
      <div class="bubble <?=$is_user?'b-user':'b-admin'?>">
        <div class="b-content"><?=nl2br(h($r['message']))?></div>
        <div class="b-meta">
          <?=$is_user ? ('👤 ' . h($ticket_data['full_name']?:$ticket_data['username'])) : '🛡️ Support Agent'?>
          &nbsp;·&nbsp; <?=date('d M Y, H:i', strtotime($r['created_at']))?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Reply + Status Form -->
    <?php if ($ticket_data['status'] !== 'closed'): ?>
    <div class="reply-area">
      <form method="POST" action="support_tickets.php">
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="ticket_id" value="<?=$ticket_data['id']?>">
        <input type="hidden" name="filter" value="<?=h($filter)?>">
        <textarea name="message" placeholder="Type your reply to the user here..." required></textarea>
        <div class="reply-btns">
          <button type="submit" class="btn btn-primary">📨 Send Reply</button>
          <div style="margin-left:auto;display:flex;align-items:center;gap:8px">
            <span style="font-size:.78rem;color:#64748b;font-weight:600">Change Status:</span>
            <form method="POST" action="support_tickets.php" style="display:contents">
              <input type="hidden" name="action" value="update_status">
              <input type="hidden" name="ticket_id" value="<?=$ticket_data['id']?>">
              <input type="hidden" name="filter" value="<?=h($filter)?>">
              <select name="status" class="status-select" onchange="this.form.submit()">
                <option value="">— Change Status —</option>
                <?php foreach(['open'=>'Open','in_progress'=>'In Progress','resolved'=>'Resolved','closed'=>'Close Ticket'] as $sv=>$sl): ?>
                <option value="<?=$sv?>" <?=$ticket_data['status']===$sv?'selected':''?>><?=$sl?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>
        </div>
      </form>
    </div>
    <?php else: ?>
    <div style="padding:16px 20px;text-align:center;color:#94a3b8;font-size:.84rem">
      🔒 Ticket is closed.
      <form method="POST" action="support_tickets.php" style="display:inline;margin-left:8px">
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="ticket_id" value="<?=$ticket_data['id']?>">
        <input type="hidden" name="status" value="open">
        <input type="hidden" name="filter" value="<?=h($filter)?>">
        <button type="submit" class="btn" style="padding:6px 14px;font-size:.78rem;background:#3b82f6;color:#fff;border:none;border-radius:8px;cursor:pointer">Reopen</button>
      </form>
    </div>
    <?php endif; ?>
  </div>

<?php else: ?>
  <div class="empty-pick">
    <div style="font-size:3rem;margin-bottom:12px">💬</div>
    <p style="font-weight:700;font-size:1rem;color:var(--text);margin-bottom:6px">Select a ticket</p>
    <p style="font-size:.84rem">Click any ticket from the list to view the conversation and user details.</p>
  </div>
<?php endif; ?>
</div>

</div><!-- /.sp-grid -->
</div><!-- /.pw -->
</div><!-- /.page-body -->
</div><!-- /.main-content -->
</div><!-- /.panel-wrap -->

<script>
// Scroll chat to bottom
(function(){
  const b = document.getElementById('chatWrap');
  if (b) {
      b.scrollTop = b.scrollHeight;
      window.scrollTo(0, 0); // Prevent page jump
  }
})();</script>
</body>
</html>
