<?php
// ============================================================
// user/support.php — User Support Ticket System (Full Rewrite)
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'support.php';

$success = $error = '';
$tab = $_GET['tab'] ?? 'my_tickets';
$view_id = (int)($_GET['id'] ?? 0);

// ── Handle new ticket submission ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'new_ticket') {
    $subject  = trim($_POST['subject'] ?? '');
    $category = trim($_POST['category'] ?? 'General');
    $priority = trim($_POST['priority'] ?? 'medium');
    $message  = trim($_POST['message'] ?? '');

    if (empty($subject) || empty($message)) {
        $error = 'Subject and message are required.';
        $tab = 'new_ticket';
    } else {
        try {
            // Generate unique ticket number
            do {
                $ticket_no = 'TKT-' . strtoupper(substr(uniqid(), -6)) . '-' . date('ymd');
                $check = $pdo->prepare("SELECT id FROM support_tickets WHERE ticket_no=?");
                $check->execute([$ticket_no]);
            } while ($check->fetch());

            $pdo->prepare("INSERT INTO support_tickets (user_id, ticket_no, subject, category, priority, status) VALUES (?,?,?,?,?,'open')")
                ->execute([$user['id'], $ticket_no, $subject, $category, $priority]);
            $tid = (int)$pdo->lastInsertId();

            // Save first message as a reply
            $pdo->prepare("INSERT INTO support_replies (ticket_id, sender_type, sender_id, message) VALUES (?,?,?,?)")
                ->execute([$tid, 'user', $user['id'], $message]);

            // In-app notification for user
            $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?,?,?,'info')")
                ->execute([$user['id'], 'Ticket Submitted', "Your support ticket {$ticket_no} has been submitted. Our team will respond within 24 hours."]);

            header("Location: support.php?tab=view&id={$tid}&new=1");
            exit;
        } catch (Exception $e) {
            $error = 'Failed to submit ticket: ' . $e->getMessage();
            $tab = 'new_ticket';
        }
    }
}

// ── Handle user reply ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reply') {
    $reply_ticket_id = (int)($_POST['ticket_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');

    if ($reply_ticket_id && !empty($message)) {
        // Verify ticket belongs to this user
        $chk = $pdo->prepare("SELECT id, status FROM support_tickets WHERE id=? AND user_id=?");
        $chk->execute([$reply_ticket_id, $user['id']]);
        $ticket_chk = $chk->fetch(PDO::FETCH_ASSOC);

        if ($ticket_chk && $ticket_chk['status'] !== 'closed') {
            $pdo->prepare("INSERT INTO support_replies (ticket_id, sender_type, sender_id, message) VALUES (?,?,?,?)")
                ->execute([$reply_ticket_id, 'user', $user['id'], $message]);
            // Reopen if resolved
            if ($ticket_chk['status'] === 'resolved') {
                $pdo->prepare("UPDATE support_tickets SET status='open', updated_at=NOW() WHERE id=?")->execute([$reply_ticket_id]);
            } else {
                $pdo->prepare("UPDATE support_tickets SET updated_at=NOW() WHERE id=?")->execute([$reply_ticket_id]);
            }
        }
        header("Location: support.php?tab=view&id={$reply_ticket_id}");
        exit;
    }
}

// ── Fetch data ──────────────────────────────────────────────
$tickets = [];
if ($tab === 'my_tickets') {
    $stmt = $pdo->prepare("
        SELECT st.*,
            (SELECT COUNT(*) FROM support_replies WHERE ticket_id=st.id) AS reply_count,
            (SELECT message FROM support_replies WHERE ticket_id=st.id ORDER BY created_at DESC LIMIT 1) AS last_message
        FROM support_tickets st
        WHERE st.user_id=?
        ORDER BY st.updated_at DESC
        LIMIT 50
    ");
    $stmt->execute([$user['id']]);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$ticket_data = null;
$ticket_replies = [];
if ($tab === 'view' && $view_id) {
    $stmt = $pdo->prepare("SELECT * FROM support_tickets WHERE id=? AND user_id=?");
    $stmt->execute([$view_id, $user['id']]);
    $ticket_data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ticket_data) {
        $rStmt = $pdo->prepare("SELECT * FROM support_replies WHERE ticket_id=? ORDER BY created_at ASC");
        $rStmt->execute([$view_id]);
        $ticket_replies = $rStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

function priority_color(string $p): string {
    return match($p) { 'high' => '#ef4444', 'medium' => '#f59e0b', default => '#22c55e' };
}
function status_color(string $s): string {
    return match($s) { 'open' => '#3b82f6', 'in_progress' => '#f59e0b', 'resolved' => '#22c55e', 'closed' => '#94a3b8', default => '#94a3b8' };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Support — Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css?v=<?=time()?>">
<style>
/* ─── Page Wrapper ─── */
.sp-wrap{max-width:1100px;margin:0 auto;padding:24px 16px}
.pg-title{font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px}
.pg-sub{font-size:.88rem;color:var(--muted);margin-bottom:24px}

/* ─── Tabs ─── */
.tabs{display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap}
.tab-btn{padding:9px 20px;border-radius:24px;border:1.5px solid var(--border);background:transparent;color:var(--muted);font-weight:600;font-size:.83rem;cursor:pointer;text-decoration:none;transition:all .2s}
.tab-btn.active{background:linear-gradient(135deg,#6C63FF,#4f46e5);border-color:transparent;color:#fff;box-shadow:0 4px 14px rgba(108,99,255,.35)}
.tab-btn:hover:not(.active){background:var(--bg2);color:var(--text)}

/* ─── Alert Messages ─── */
.alert-msg{padding:14px 18px;border-radius:12px;margin-bottom:20px;font-size:.88rem;font-weight:600;display:flex;align-items:center;gap:10px}
.a-success{background:rgba(34,197,94,.1);color:#16a34a;border:1px solid rgba(34,197,94,.2)}
.a-error{background:rgba(239,68,68,.08);color:#dc2626;border:1px solid rgba(239,68,68,.2)}

/* ─── Ticket Cards (My Tickets list) ─── */
.ticket-list{display:flex;flex-direction:column;gap:12px}
.ticket-card{background:var(--bg2);border:1px solid var(--border);border-radius:16px;padding:18px 20px;display:flex;align-items:center;gap:16px;cursor:pointer;transition:all .2s;text-decoration:none}
.ticket-card:hover{border-color:#6C63FF;box-shadow:0 4px 20px rgba(108,99,255,.12);transform:translateY(-1px)}
.tc-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:1.1rem;flex-shrink:0}
.tc-body{flex:1;min-width:0}
.tc-no{font-size:.75rem;font-weight:700;color:#6C63FF;margin-bottom:2px}
.tc-subject{font-size:.95rem;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:4px}
.tc-preview{font-size:.78rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.tc-meta{display:flex;flex-direction:column;align-items:flex-end;gap:6px;flex-shrink:0}
.badge{display:inline-block;padding:3px 11px;border-radius:20px;font-size:.7rem;font-weight:700;color:#fff;white-space:nowrap}
.tc-time{font-size:.72rem;color:var(--muted)}

/* ─── New Ticket Form ─── */
.form-card{background:var(--bg2);border-radius:18px;border:1px solid var(--border);padding:28px;margin-bottom:20px}
.form-title{font-size:1.05rem;font-weight:800;color:var(--text);margin-bottom:20px;padding-bottom:14px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px}
.form-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:16px}
@media(max-width:600px){.form-grid-2{grid-template-columns:1fr}}
.fgrp{margin-bottom:16px}
.fgrp label{display:block;font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:7px;letter-spacing:.5px}
.fgrp input,.fgrp select,.fgrp textarea{width:100%;background:var(--bg);border:1.5px solid var(--border);border-radius:10px;padding:11px 14px;font-size:.9rem;color:var(--text);font-family:inherit;box-sizing:border-box;transition:border .2s}
.fgrp input:focus,.fgrp select:focus,.fgrp textarea:focus{outline:none;border-color:#6C63FF;box-shadow:0 0 0 3px rgba(108,99,255,.12)}
.fgrp textarea{min-height:130px;resize:vertical}
.btn-submit{background:linear-gradient(135deg,#6C63FF,#4f46e5);color:#fff;border:none;border-radius:12px;padding:13px 32px;font-size:.9rem;font-weight:700;cursor:pointer;transition:all .2s;box-shadow:0 4px 14px rgba(108,99,255,.35)}
.btn-submit:hover{opacity:.88;transform:translateY(-1px)}

/* ─── Ticket View / Chat ─── */
.view-layout{display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start}
@media(max-width:850px){.view-layout{grid-template-columns:1fr}}
.info-panel{background:var(--bg2);border:1px solid var(--border);border-radius:16px;overflow:hidden}
.info-panel-head{padding:16px 20px;background:linear-gradient(135deg,#6C63FF,#4f46e5);color:#fff}
.iph-no{font-size:.75rem;font-weight:700;opacity:.8;margin-bottom:4px}
.iph-subject{font-size:.95rem;font-weight:800;line-height:1.3}
.info-rows{padding:4px 0}
.info-row{display:flex;justify-content:space-between;align-items:center;padding:11px 20px;border-bottom:1px solid var(--border);font-size:.82rem}
.info-row:last-child{border-bottom:none}
.ir-label{color:var(--muted);font-weight:600}
.ir-val{color:var(--text);font-weight:700;text-align:right;max-width:60%}
.chat-panel{background:var(--bg2);border:1px solid var(--border);border-radius:16px;display:flex;flex-direction:column;min-height:500px}
.chat-header{padding:16px 20px;border-bottom:1px solid var(--border);font-weight:800;font-size:.95rem;color:var(--text);display:flex;align-items:center;justify-content:space-between}
.chat-body{flex:1;padding:20px;display:flex;flex-direction:column;gap:16px;overflow-y:auto;max-height:420px}
.chat-bubble{max-width:78%;display:flex;flex-direction:column}
.cb-you{align-self:flex-end;align-items:flex-end}
.cb-admin{align-self:flex-start;align-items:flex-start}
.cb-content{padding:12px 16px;border-radius:16px;font-size:.88rem;line-height:1.65;word-break:break-word}
.cb-you .cb-content{background:linear-gradient(135deg,#6C63FF,#4f46e5);color:#fff;border-bottom-right-radius:4px}
.cb-admin .cb-content{background:var(--bg);border:1.5px solid var(--border);color:var(--text);border-bottom-left-radius:4px}
.cb-meta{font-size:.68rem;color:var(--muted);margin-top:5px;display:flex;align-items:center;gap:5px}
.chat-footer{padding:16px 20px;border-top:1px solid var(--border)}
.chat-form{display:flex;gap:10px;align-items:flex-end}
.chat-form textarea{flex:1;background:var(--bg);border:1.5px solid var(--border);border-radius:12px;padding:12px 14px;font-size:.88rem;color:var(--text);font-family:inherit;resize:none;min-height:60px;transition:border .2s}
.chat-form textarea:focus{outline:none;border-color:#6C63FF}
.btn-send{background:linear-gradient(135deg,#6C63FF,#4f46e5);color:#fff;border:none;border-radius:12px;padding:12px 22px;font-size:.85rem;font-weight:700;cursor:pointer;white-space:nowrap;flex-shrink:0}
.closed-notice{padding:20px;text-align:center;color:var(--muted);font-size:.85rem;background:var(--bg);margin:16px;border-radius:10px;border:1px dashed var(--border)}

/* ─── Empty State ─── */
.empty-state{text-align:center;padding:60px 20px;color:var(--muted)}
.empty-state .es-icon{font-size:3rem;margin-bottom:16px;opacity:.4}
.back-link{color:#6C63FF;font-weight:700;font-size:.82rem;text-decoration:none}
.back-link:hover{opacity:.8}
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
<div class="sp-wrap">

<div class="pg-title">💬 Support Center</div>
<div class="pg-sub">Need help? Submit a ticket and our team will assist you within 24 hours.</div>

<?php if (!empty($error)): ?>
<div class="alert-msg a-error">⚠️ <?=h($error)?></div>
<?php endif; ?>
<?php if (isset($_GET['new'])): ?>
<div class="alert-msg a-success">✅ Ticket submitted successfully! Our team will respond within 24 hours.</div>
<?php endif; ?>

<div class="tabs">
  <a href="support.php?tab=my_tickets" class="tab-btn <?=$tab==='my_tickets'?'active':''?>">🎫 My Tickets</a>
  <a href="support.php?tab=new_ticket" class="tab-btn <?=$tab==='new_ticket'?'active':''?>">➕ New Ticket</a>
  <?php if ($tab === 'view' && $ticket_data): ?>
  <span class="tab-btn active">📨 Viewing Ticket</span>
  <?php endif; ?>
</div>

<?php if ($tab === 'my_tickets'): ?>
<!-- ── MY TICKETS ──────────────────────────────────────────── -->
<?php if (empty($tickets)): ?>
<div class="empty-state">
  <div class="es-icon">💬</div>
  <p style="font-size:1rem;font-weight:700;color:var(--text);margin-bottom:8px">No support tickets yet</p>
  <p style="margin-bottom:20px">Have a question or issue? Our support team is here to help.</p>
  <a href="support.php?tab=new_ticket" class="btn-submit" style="display:inline-block;text-decoration:none">➕ Open Your First Ticket</a>
</div>
<?php else: ?>
<div class="ticket-list">
  <?php foreach ($tickets as $t): 
    $cat_icons = ['Deposit Issue'=>'💰','Withdrawal Issue'=>'💸','ROI / Earnings'=>'📈','Transfer Issue'=>'🔄','Account / Profile'=>'👤','Team / Referral'=>'👥','Technical Issue'=>'🔧','General'=>'💬'];
    $cat_icon = $cat_icons[$t['category']] ?? '💬';
    $cat_color = ['open'=>'rgba(59,130,246,.15)','in_progress'=>'rgba(245,158,11,.15)','resolved'=>'rgba(34,197,94,.15)','closed'=>'rgba(148,163,184,.15)'][$t['status']] ?? 'rgba(108,99,255,.15)';
  ?>
  <a href="support.php?tab=view&id=<?=$t['id']?>" class="ticket-card">
    <div class="tc-icon" style="background:<?=$cat_color?>"><?=$cat_icon?></div>
    <div class="tc-body">
      <div class="tc-no"><?=h($t['ticket_no'])?> &nbsp;·&nbsp; <?=h($t['category'])?> &nbsp;·&nbsp; <?=$t['reply_count']?> message<?=$t['reply_count']!=1?'s':''?></div>
      <div class="tc-subject"><?=h($t['subject'])?></div>
      <div class="tc-preview"><?=h(mb_strimwidth(strip_tags($t['last_message'] ?? ''), 0, 80, '…'))?></div>
    </div>
    <div class="tc-meta">
      <span class="badge" style="background:<?=status_color($t['status'])?>"><?=ucwords(str_replace('_',' ',$t['status']))?></span>
      <span class="badge" style="background:<?=priority_color($t['priority'])?>"><?=ucfirst($t['priority'])?></span>
      <span class="tc-time"><?=date('d M, H:i', strtotime($t['updated_at']))?></span>
    </div>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php elseif ($tab === 'new_ticket'): ?>
<!-- ── NEW TICKET FORM ─────────────────────────────────────── -->
<div class="form-card">
  <div class="form-title">📋 Submit New Support Ticket</div>
  <form method="POST" action="support.php" autocomplete="off">
    <input type="hidden" name="action" value="new_ticket">
    <div class="form-grid-2">
      <div class="fgrp">
        <label>Category</label>
        <select name="category">
          <option value="Deposit Issue">💰 Deposit Issue</option>
          <option value="Withdrawal Issue">💸 Withdrawal Issue</option>
          <option value="ROI / Earnings">📈 ROI / Earnings</option>
          <option value="Transfer Issue">🔄 Transfer Issue</option>
          <option value="Account / Profile">👤 Account / Profile</option>
          <option value="Team / Referral">👥 Team / Referral</option>
          <option value="Technical Issue">🔧 Technical Issue</option>
          <option value="General">💬 General</option>
        </select>
      </div>
      <div class="fgrp">
        <label>Priority</label>
        <select name="priority">
          <option value="low">🟢 Low — General query</option>
          <option value="medium" selected>🟡 Medium — Needs attention</option>
          <option value="high">🔴 High — Urgent / Financial issue</option>
        </select>
      </div>
    </div>
    <div class="fgrp">
      <label>Subject</label>
      <input type="text" name="subject" placeholder="e.g. My deposit of ₹5,000 was not credited" required maxlength="200">
    </div>
    <div class="fgrp">
      <label>Describe Your Issue in Detail</label>
      <textarea name="message" placeholder="Please provide full details — transaction ID, amount, date, and exactly what happened..." required></textarea>
    </div>
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
      <button type="submit" class="btn-submit">🚀 Submit Ticket</button>
      <a href="support.php?tab=my_tickets" style="color:var(--muted);font-size:.85rem;text-decoration:none">← Back to My Tickets</a>
    </div>
  </form>
</div>

<?php elseif ($tab === 'view' && $ticket_data): ?>
<!-- ── TICKET CONVERSATION VIEW ────────────────────────────── -->
<div style="margin-bottom:14px">
  <a href="support.php?tab=my_tickets" class="back-link">← Back to My Tickets</a>
</div>
<div class="view-layout">
  <!-- Left: Ticket Info Panel -->
  <div class="info-panel">
    <div class="info-panel-head">
      <div class="iph-no"><?=h($ticket_data['ticket_no'])?></div>
      <div class="iph-subject"><?=h($ticket_data['subject'])?></div>
    </div>
    <div class="info-rows">
      <div class="info-row">
        <span class="ir-label">Status</span>
        <span class="ir-val"><span class="badge" style="background:<?=status_color($ticket_data['status'])?>"><?=ucwords(str_replace('_',' ',$ticket_data['status']))?></span></span>
      </div>
      <div class="info-row">
        <span class="ir-label">Priority</span>
        <span class="ir-val"><span class="badge" style="background:<?=priority_color($ticket_data['priority'])?>"><?=ucfirst($ticket_data['priority'])?></span></span>
      </div>
      <div class="info-row">
        <span class="ir-label">Category</span>
        <span class="ir-val"><?=h($ticket_data['category'])?></span>
      </div>
      <div class="info-row">
        <span class="ir-label">Opened</span>
        <span class="ir-val"><?=date('d M Y, H:i', strtotime($ticket_data['created_at']))?></span>
      </div>
      <div class="info-row">
        <span class="ir-label">Last Updated</span>
        <span class="ir-val"><?=date('d M Y, H:i', strtotime($ticket_data['updated_at']))?></span>
      </div>
      <div class="info-row">
        <span class="ir-label">Messages</span>
        <span class="ir-val"><?=count($ticket_replies)?></span>
      </div>
    </div>
  </div>

  <!-- Right: Chat Panel -->
  <div class="chat-panel">
    <div class="chat-header">
      <span>💬 Conversation</span>
      <span class="badge" style="background:<?=status_color($ticket_data['status'])?>"><?=ucwords(str_replace('_',' ',$ticket_data['status']))?></span>
    </div>
    <div class="chat-body" id="chatWrap">
      <?php if (empty($ticket_replies)): ?>
      <div style="text-align:center;padding:40px 20px;color:var(--muted)">
        <div style="font-size:2rem;margin-bottom:8px">📭</div>
        <p>No messages yet.</p>
      </div>
      <?php else: ?>
      <?php foreach ($ticket_replies as $r): 
        $is_user = ($r['sender_type'] === 'user');
      ?>
      <div class="chat-bubble <?=$is_user?'cb-you':'cb-admin'?>">
        <div class="cb-content">
          <?=nl2br(h($r['message']))?>
        </div>
        <div class="cb-meta">
          <?php if ($is_user): ?>
          <span>👤 You</span>
          <?php else: ?>
          <span>🛡️ Support Agent</span>
          <?php endif; ?>
          <span>·</span>
          <span><?=date('d M Y, H:i', strtotime($r['created_at']))?></span>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <?php if ($ticket_data['status'] !== 'closed'): ?>
    <div class="chat-footer">
      <form method="POST" action="support.php" class="chat-form" id="replyForm">
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="ticket_id" value="<?=$ticket_data['id']?>">
        <textarea name="message" id="replyMsg" placeholder="Type your message here... (Press Ctrl+Enter to send)" required rows="2"></textarea>
        <button type="submit" class="btn-send">Send ➤</button>
      </form>
    </div>
    <?php else: ?>
    <div class="closed-notice">🔒 This ticket is closed. <a href="support.php?tab=new_ticket" style="color:#6C63FF;font-weight:700">Open a new ticket</a> for further queries.</div>
    <?php endif; ?>
  </div>
</div>

<?php elseif ($tab === 'view'): ?>
<div class="empty-state">
  <div class="es-icon">🚫</div>
  <p style="font-size:1rem;font-weight:700;color:var(--text);margin-bottom:8px">Ticket not found</p>
  <p style="margin-bottom:20px">This ticket does not exist or you don't have access.</p>
  <a href="support.php?tab=my_tickets" class="back-link">← Back to My Tickets</a>
</div>
<?php endif; ?>

</div><!-- /.sp-wrap -->
</div><!-- /.app-content -->
</main>
</div><!-- /.app-shell -->

<script>
// Auto-scroll chat to bottom
(function(){
  const cw = document.getElementById('chatWrap');
  if (cw) {
      cw.scrollTop = cw.scrollHeight;
      window.scrollTo(0, 0); // Prevent page jump
  }
})();

// Ctrl+Enter to send reply
const replyMsg = document.getElementById('replyMsg');
if (replyMsg) {
  replyMsg.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'Enter') {
      document.getElementById('replyForm').submit();
    }
  });
}
</script>
</body>
</html>
