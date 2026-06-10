<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();

$user = current_user($pdo);
$current_page = 'referrals.php';

$stmt = $pdo->prepare("
    SELECT u.username, u.email, u.full_name, u.created_at, u.status,
           COALESCE(SUM(i.amount),0) as total_invested
    FROM users u
    LEFT JOIN investments i ON i.user_id = u.id
    WHERE u.referred_by = :uid
    GROUP BY u.id
    ORDER BY u.id DESC");
$stmt->execute(['uid' => $user['id']]);
$referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Commission earned from referrals
$comm_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type='referral'");
$comm_stmt->execute([$user['id']]);
$total_referral_commission = (float)$comm_stmt->fetchColumn();

$total_refs   = count($referrals);
$active_refs  = count(array_filter($referrals, fn($r) => (float)$r['total_invested'] > 0));

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../icon.jpg" type="image/jpeg">
  <title>Referrals - Infinity Growth Club</title>
  <link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
  <style>
    .ref-link-box { background: var(--bg2); padding: 24px; border-radius: var(--r); border: 1px solid var(--border); margin-top: 20px; display: flex; align-items: center; justify-content: space-between; gap: 20px; }
    .ref-link-input { background: rgba(0,0,0,.2); border: 1px solid var(--border); padding: 12px 16px; border-radius: 12px; color: #fff; width: 100%; font-family: monospace; font-size: 1rem; }
    .btn-copy { padding: 12px 24px; background: linear-gradient(90deg, #7C3AED, #22D3EE); border: none; color: #fff; border-radius: 12px; font-weight: 600; cursor: pointer; white-space: nowrap; transition: .3s; }
    .btn-copy:hover { opacity: .9; transform: translateY(-2px); }
    
    .share-icons { display: flex; gap: 12px; margin-top: 16px; }
    .share-icon { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: .3s; text-decoration: none; color: #fff; font-size: 1.2rem; }
    .share-icon:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }
    .si-wa { background: #25D366; }
    .si-ig { background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%,#d6249f 60%,#285AEB 90%); }
    .si-mail { background: #EA4335; }
    
    .table-card { background: var(--bg2); border: 1px solid var(--border); border-radius: var(--r); margin-top: 20px; overflow: hidden; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 16px 24px; text-align: left; }
    th { background: rgba(0,0,0,.2); font-size: .8rem; text-transform: uppercase; color: var(--muted); letter-spacing: 1px; font-weight: 600; }
    td { font-size: .95rem; border-bottom: 1px solid rgba(255,255,255,.05); }
    tr:last-child td { border-bottom: none; }
    .status-badge { padding: 4px 10px; border-radius: 20px; font-size: .75rem; font-weight: 600; }
    .status-active { background: rgba(34,197,94,.15); color: #22c55e; }
    .status-inactive { background: rgba(239,68,68,.15); color: #ef4444; }
    
    @media(max-width:768px){
      .ref-link-box { flex-direction: column; align-items: stretch; }
      .table-card { overflow-x: auto; }
    }
  </style>
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
  
  <main class="app-main">
    <header class="app-header">
      <div class="head-left">
        <button class="hamburger" id="menuBtn" onclick="toggleSidebar()">
          <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <h2 style="font-size:1.2rem; font-weight:700; font-family:'Plus Jakarta Sans',sans-serif;">My Referrals</h2>
      </div>
      <div class="head-actions">
        <div class="h-icon" onclick="toggleLight()"><svg viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></div>
        <div style="position:relative">
          <div class="user-prof" onclick="document.getElementById('profDrop').style.display=document.getElementById('profDrop').style.display==='none'?'block':'none'">
            <div class="u-ava"><?=h(strtoupper(substr($user['username']??'R',0,1)))?></div>
            <div class="u-text"><h4><?=h($user['full_name']??$user['username']??'Rounak')?></h4><p>Silver Member</p></div>
          </div>
          <div id="profDrop" style="display:none;position:absolute;top:100%;right:0;background:var(--bg2);border:1px solid var(--border);border-radius:12px;padding:8px;min-width:150px;margin-top:10px;box-shadow:0 10px 30px rgba(0,0,0,0.5);z-index:999">
            <a href="profile.php" style="display:block;padding:10px 12px;color:var(--text);border-bottom:1px solid var(--border);font-weight:600">Profile</a>
            <a href="../logout.php" style="display:block;padding:10px 12px;color:#EF4444;font-weight:600">Logout</a>
          </div>
        </div>
      </div>
    </header>

    <div class="dash-content">
      
      <div class="ref-link-box fade-up">
        <div style="flex-grow:1;">
          <h4 style="margin-bottom:8px; font-family:'Plus Jakarta Sans',sans-serif;">Your Referral Link</h4>
          <input type="text" class="ref-link-input" id="refLink" value="<?=BASE_URL?>/register.php?ref=<?=h($user['referral_code'])?>" readonly>
          <div class="share-icons">
            <a href="javascript:void(0)" onclick="shareWA()" class="share-icon si-wa" title="Share on WhatsApp">
              <svg fill="#ffffff" width="20px" height="20px" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>
            </a>
            <a href="javascript:void(0)" onclick="shareIG()" class="share-icon si-ig" title="Share on Instagram">
              <svg fill="#ffffff" width="20px" height="20px" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z"/></svg>
            </a>
            <a href="javascript:void(0)" onclick="shareMail()" class="share-icon si-mail" title="Share via Email">
              <svg fill="#ffffff" width="20px" height="20px" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M20.56 3.34a1 1 0 0 0-1-.08l-7.1 3.88a1 1 0 0 1-.92 0L4.44 3.26a1 1 0 0 0-1.44.89v15.7a1 1 0 0 0 1 1h16a1 1 0 0 0 1-1V4.15a1 1 0 0 0-.44-.81zM20 18.85H4V5.7l7.55 4.12a2.93 2.93 0 0 0 2.9 0L20 5.7z"/></svg>
            </a>
          </div>
        </div>
        <button class="btn-copy" onclick="copyLink()">Copy Link</button>
      </div>

      <!-- STATS ROW -->
      <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:16px; margin-top:20px; margin-bottom:20px;">
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:16px;padding:18px;text-align:center">
          <div style="font-size:.75rem;color:var(--muted);font-weight:700;text-transform:uppercase;margin-bottom:6px">Total Referrals</div>
          <div style="font-size:1.8rem;font-weight:800;color:var(--text)"><?= $total_refs ?></div>
        </div>
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:16px;padding:18px;text-align:center">
          <div style="font-size:.75rem;color:var(--muted);font-weight:700;text-transform:uppercase;margin-bottom:6px">Active Referrals</div>
          <div style="font-size:1.8rem;font-weight:800;color:#22c55e"><?= $active_refs ?></div>
        </div>
        <div style="background:var(--bg2);border:1px solid var(--border);border-radius:16px;padding:18px;text-align:center">
          <div style="font-size:.75rem;color:var(--muted);font-weight:700;text-transform:uppercase;margin-bottom:6px">Commission Earned</div>
          <div style="font-size:1.8rem;font-weight:800;color:#7C3AED">&#8377;<?= number_format($total_referral_commission,2) ?></div>
        </div>
      </div>

      <div class="table-card fade-up d1">
        <table>
          <thead>
            <tr>
              <th>User</th>
              <th>Date Joined</th>
              <th>Investment</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if(empty($referrals)): ?>
            <tr><td colspan="4" style="text-align:center; padding:30px; color:var(--muted);">No referrals found yet. Share your link!</td></tr>
            <?php else: ?>
              <?php foreach($referrals as $ref): ?>
              <tr>
                <td>
                  <div style="font-weight:600; color:#fff;"><?=h($ref['username'])?></div>
                  <div style="font-size:.8rem; color:var(--muted);"><?=h($ref['email'])?></div>
                </td>
                <td style="color:var(--muted);"><?=date('M d, Y', strtotime($ref['created_at']))?></td>
                <td style="font-weight:600; color:#22D3EE;">$<?=number_format((float)$ref['total_invested'], 2)?></td>
                <td>
                  <?php if($ref['status'] === 'active'): ?>
                    <span class="status-badge status-active">Active</span>
                  <?php else: ?>
                    <span class="status-badge status-inactive">Inactive</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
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

function copyLink() {
  var copyText = document.getElementById("refLink");
  copyText.select();
  copyText.setSelectionRange(0, 99999);
  navigator.clipboard.writeText(copyText.value);
  alert("Referral link copied!");
}

const shareTextTemplate = `Hi there! 👋 I've been investing with InfiniteGrow Club and seeing great returns. \n\nJoin me today and start your wealth creation journey. It's an incredible platform! 🚀\n\nClick here to register: \n`;

function shareWA() {
  const link = document.getElementById("refLink").value;
  const text = encodeURIComponent(shareTextTemplate + link);
  window.open(`https://wa.me/?text=${text}`, '_blank');
}

function shareIG() {
  const link = document.getElementById("refLink").value;
  navigator.clipboard.writeText(shareTextTemplate + link);
  alert("Text & Link copied to clipboard! Open Instagram to paste and share in your DMs or Story.");
  window.open('https://instagram.com', '_blank');
}

function shareMail() {
  const link = document.getElementById("refLink").value;
  const subject = encodeURIComponent("Invitation to join InfiniteGrow Club!");
  const body = encodeURIComponent(shareTextTemplate + link);
  window.location.href = `mailto:?subject=${subject}&body=${body}`;
}
</script>
</body>
</html>






