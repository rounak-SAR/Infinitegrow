<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();

$user = current_user($pdo);
$current_page = 'investments.php';
// Handle Investment Purchase
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['plan_id'])) {
    $plan_id = (int)$_POST['plan_id'];
    
    $plans = [
        1 => ['name' => 'Starter Plan', 'price' => 50, 'roi' => 1.0],
        2 => ['name' => 'Growth Plan', 'price' => 500, 'roi' => 1.2],
        3 => ['name' => 'Infinity Plan', 'price' => 5000, 'roi' => 1.5]
    ];
    
    if (isset($plans[$plan_id])) {
        $plan = $plans[$plan_id];
        $price = $plan['price'];
        
        if ((float)$user['wallet_balance'] >= $price) {
            $pdo->beginTransaction();
            try {
                // Deduct balance & increase total invested
                $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ?, total_invested = total_invested + ? WHERE id = ?")
                    ->execute([$price, $price, $user['id']]);
                
                // Add Investment
                $max_return = $price * 2; // 200%
                $pdo->prepare("INSERT INTO investments (user_id, package_name, amount, daily_roi, max_return) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$user['id'], $plan['name'], $price, $plan['roi'], $max_return]);
                
                // Log transaction
                $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?, ?, 'investment', ?, 'completed')")
                    ->execute([$user['id'], $price, "Purchased " . $plan['name']]);
                
                $pdo->commit();
                $success = true;
                $user['total_invested'] += $price; // update for UI
            } catch(Exception $e) {
                $pdo->rollBack();
                $error = "Database error during purchase.";
            }
        } else {
            $error = "Insufficient Main Wallet balance to purchase this plan.";
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../icon.jpg" type="image/jpeg">
  <title>Investments - Infinity Growth Club</title>
  <link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
  <style>
    .inv-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-top: 20px; }
    .inv-card { background: var(--bg2); border: 1px solid var(--border); border-radius: var(--r); padding: 30px; position: relative; overflow: hidden; transition: .3s; }
    .inv-card:hover { transform: translateY(-5px); border-color: rgba(124,58,237,.4); box-shadow: 0 10px 30px rgba(0,0,0,.3); }
    .inv-card::before { content:''; position:absolute; top:0; left:0; width:100%; height:4px; background: linear-gradient(90deg, #7C3AED, #22D3EE); }
    .inv-name { font-size: 1.2rem; font-weight: 700; color: var(--text); margin-bottom: 8px; font-family: 'Plus Jakarta Sans', sans-serif; }
    .inv-price { font-size: 2.2rem; font-weight: 800; color: #fff; margin-bottom: 20px; }
    .inv-price span { font-size: 1rem; color: var(--muted); font-weight: 500; }
    .inv-list { display: flex; flex-direction: column; gap: 12px; margin-bottom: 30px; }
    .inv-li { display: flex; align-items: center; gap: 10px; font-size: .85rem; color: var(--muted); }
    .inv-li svg { width: 18px; height: 18px; stroke: var(--green); fill: none; stroke-width: 2.5; flex-shrink: 0; }
    .inv-btn { display: block; width: 100%; text-align: center; padding: 14px; background: rgba(124,58,237,.1); border: 1px solid rgba(124,58,237,.3); color: #A78BFA; border-radius: 12px; font-weight: 600; cursor: pointer; transition: .3s; }
    .inv-card:hover .inv-btn { background: linear-gradient(90deg, #7C3AED, #4C1D95); color: #fff; border-color: transparent; }
    
    .inv-active { grid-column: span 3; background: linear-gradient(135deg, rgba(124,58,237,.1), rgba(34,211,238,.05)); border: 1px solid rgba(124,58,237,.2); border-radius: var(--r); padding: 24px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
    .act-left h4 { font-size: 1.1rem; color: #fff; font-family: 'Plus Jakarta Sans', sans-serif; margin-bottom: 4px; }
    .act-left p { color: var(--muted); font-size: .85rem; }
    .act-right { text-align: right; }
    .act-right .val { font-size: 1.5rem; font-weight: 700; color: var(--green); }
    
    @media(max-width: 900px) { .inv-grid { grid-template-columns: 1fr; } .inv-active { flex-direction: column; text-align: center; gap: 16px; } .act-right { text-align: center; } }
  </style>
</head>
<body>
<form id="investForm" method="POST" style="display:none;"><input type="hidden" name="plan_id" id="plan_id_input"></form>

<div class="app-shell">
  <?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
  
  <main class="app-main">
    <header class="app-header">
      <div class="head-left">
        <button class="hamburger" id="menuBtn" onclick="toggleSidebar()">
          <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <h2 style="font-size:1.2rem; font-weight:700; font-family:'Plus Jakarta Sans',sans-serif;">Investments</h2>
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
      <?php if($success): ?>
        <div style="background:rgba(34,197,94,.1); border:1px solid rgba(34,197,94,.3); color:#22c55e; padding:16px; border-radius:12px; margin-bottom:20px;">✅ Investment package successfully purchased! Your daily ROI will begin accumulating.</div>
      <?php endif; ?>
      <?php if($error): ?>
        <div style="background:rgba(239,68,68,.1); border:1px solid rgba(239,68,68,.3); color:#ef4444; padding:16px; border-radius:12px; margin-bottom:20px;">❌ <?=h($error)?></div>
      <?php endif; ?>
      
      <?php if((float)$user['total_invested'] > 0): ?>
      <div class="inv-active fade-up">
        <div class="act-left">
          <h4>Active Investment Plan</h4>
          <p>Generating daily ROI of 1.5% until 200% limit is reached.</p>
        </div>
        <div class="act-right">
          <div style="font-size:.75rem; color:var(--muted); text-transform:uppercase;">Total Invested</div>
          <div class="val">$<?= number_format($user['total_invested'], 2) ?></div>
        </div>
      </div>
      <?php endif; ?>

      <h3 style="font-family:'Plus Jakarta Sans',sans-serif; margin-top:10px;">Available Packages</h3>
      
      <div class="inv-grid">
        <!-- Plan 1 -->
        <div class="inv-card fade-up d1">
          <div class="inv-name">Starter Plan</div>
          <div class="inv-price">$50 <span>- $499</span></div>
          <div class="inv-list">
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Daily ROI: 1.0%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Maximum Return: 200%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Direct Bonus: 5%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Binary Bonus: 10%</div>
          </div>
          <button class="inv-btn" onclick="document.getElementById('plan_id_input').value=1; document.getElementById('investForm').submit();">Invest Now</button>
        </div>
        
        <!-- Plan 2 -->
        <div class="inv-card fade-up d2">
          <div class="inv-name">Growth Plan</div>
          <div class="inv-price">$500 <span>- $4,999</span></div>
          <div class="inv-list">
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Daily ROI: 1.2%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Maximum Return: 200%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Direct Bonus: 7%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Binary Bonus: 10%</div>
          </div>
          <button class="inv-btn" onclick="document.getElementById('plan_id_input').value=2; document.getElementById('investForm').submit();">Invest Now</button>
        </div>
        
        <!-- Plan 3 -->
        <div class="inv-card fade-up d3" style="border-color:rgba(34,211,238,.4);">
          <div style="position:absolute; top:12px; right:-30px; background:var(--cyan); color:#000; font-weight:700; font-size:.7rem; padding:4px 30px; transform:rotate(45deg);">POPULAR</div>
          <div class="inv-name">Infinity Plan</div>
          <div class="inv-price">$5,000+</div>
          <div class="inv-list">
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Daily ROI: 1.5%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Maximum Return: 200%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Direct Bonus: 10%</div>
            <div class="inv-li"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg> Binary Bonus: 10%</div>
          </div>
          <button class="inv-btn" style="background:linear-gradient(90deg, #7C3AED, #22D3EE); color:#fff;" onclick="document.getElementById('plan_id_input').value=3; document.getElementById('investForm').submit();">Invest Now</button>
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






