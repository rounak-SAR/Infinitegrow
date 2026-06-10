<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'rank_journey.php';

// Get the user's referral count and team sizes
$ref_count = (int)$pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=?")->execute([$user['id']]) ? (int)$pdo->query("SELECT COUNT(*) FROM users WHERE referred_by={$user['id']}")->fetchColumn() : 0;
$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=?"); $stmt->execute([$user['id']]); $ref_count = (int)$stmt->fetchColumn();

$invested = (float)$user['total_invested'];
$left_biz  = (float)($user['left_business']??0);
$right_biz = (float)($user['right_business']??0);
$total_team = (int)($user['left_team_count']??0) + (int)($user['right_team_count']??0);

// Rank definitions (based on PDF)
$ranks = [
    ['name'=>'Bronze','icon'=>'🥉','min_invest'=>500,   'min_refs'=>2, 'min_team'=>5,   'color'=>'#CD7F32','bg'=>'#fef3e2','reward'=>'Basic ROI access'],
    ['name'=>'Silver','icon'=>'🥈','min_invest'=>2000,  'min_refs'=>5, 'min_team'=>20,  'color'=>'var(--muted)','bg'=>'var(--bg)','reward'=>'Silver badge + 1% bonus'],
    ['name'=>'Gold',  'icon'=>'🥇','min_invest'=>5000,  'min_refs'=>10,'min_team'=>50,  'color'=>'#f59e0b','bg'=>'var(--bg2)beb','reward'=>'Gold badge + 2% bonus'],
    ['name'=>'Diamond','icon'=>'💎','min_invest'=>15000, 'min_refs'=>25,'min_team'=>150, 'color'=>'#22d3ee','bg'=>'#ecfeff','reward'=>'Diamond badge + 3% bonus + weekly prizes'],
    ['name'=>'Crown', 'icon'=>'👑','min_invest'=>50000, 'min_refs'=>50,'min_team'=>500,  'color'=>'#7C3AED','bg'=>'#f5f3ff','reward'=>'Crown badge + 5% bonus + exclusive rewards'],
];

// Determine current rank
$current_rank_idx = -1;
foreach ($ranks as $idx => $rank) {
    if ($invested >= $rank['min_invest'] && $ref_count >= $rank['min_refs'] && $total_team >= $rank['min_team']) {
        $current_rank_idx = $idx;
    }
}
$current_rank = $current_rank_idx >= 0 ? $ranks[$current_rank_idx] : ['name'=>'Starter','icon'=>'🌱','color'=>'var(--muted)'];
$next_rank    = $ranks[$current_rank_idx + 1] ?? null;

// Weekly ranking removed as requested
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Rank Journey - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
<style>
.pw{max-width:1000px;margin:0 auto;padding:24px 16px}
.pg-title{font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px}
.pg-sub{font-size:.88rem;color:var(--muted);margin-bottom:24px}
.current-rank-card{background:linear-gradient(135deg,#0F172A 0%,#1e3a5f 60%,#0F172A 100%);border-radius:20px;padding:28px;display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:28px}
.crc-icon{font-size:4rem;line-height:1}
.crc-info h2{font-size:1.6rem;font-weight:800;margin-bottom:4px;color:#fff}
.crc-info p{color:rgba(255,255,255,.7);font-size:.88rem}
.crc-stats{display:flex;gap:20px;margin-top:14px}
.crc-stat{text-align:center}
.crc-stat-v{font-size:1.2rem;font-weight:800;color:#fff}
.crc-stat-l{font-size:.72rem;color:rgba(255,255,255,.6);margin-top:2px}
.next-rank{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:22px;margin-bottom:24px}
.nr-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.nr-title{font-size:1rem;font-weight:700;color:var(--text)}
.nr-badge{font-size:1.5rem}
.progress-item{margin-bottom:14px}
.pi-top{display:flex;justify-content:space-between;margin-bottom:6px}
.pi-label{font-size:.8rem;font-weight:600;color:var(--muted)}
.pi-val{font-size:.8rem;color:#7C3AED;font-weight:700}
.prog-bar{height:8px;background:var(--bg);border-radius:4px;overflow:hidden}
.prog-fill{height:100%;border-radius:4px;background:linear-gradient(90deg,#7C3AED,#22D3EE);transition:width .8s ease}
.ranks-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:28px}
.rank-card{background:var(--bg2);border-radius:16px;border:2px solid var(--border);padding:20px;text-align:center;transition:.2s;position:relative}
.rank-card.achieved{border-color:#22c55e}
.rank-card.achieved::after{content:'✓';position:absolute;top:10px;right:12px;color:#16a34a;font-weight:800;font-size:.8rem}
.rank-card.current-rk{border-color:#7C3AED;box-shadow:0 0 0 3px rgba(124,58,237,.1)}
.rk-icon{font-size:2rem;margin-bottom:8px}
.rk-name{font-size:.92rem;font-weight:800;margin-bottom:8px}
.rk-req{font-size:.72rem;color:var(--muted);line-height:1.6}
.rk-reward{font-size:.72rem;font-weight:600;margin-top:8px;padding:4px 8px;border-radius:6px}
.weekly-section{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:22px}
.ws-title{font-size:1rem;font-weight:700;color:var(--text);margin-bottom:16px;display:flex;align-items:center;gap:8px}
.leaderboard{display:flex;flex-direction:column;gap:10px}
.lb-row{display:flex;align-items:center;gap:14px;padding:12px 16px;border-radius:12px;background:var(--bg2);border:1px solid var(--bg)}
.lb-rank{font-size:1.2rem;min-width:32px;text-align:center}
.lb-name{flex:1;font-weight:700;font-size:.9rem;color:var(--text)}
.lb-recruits{font-size:.82rem;color:#7C3AED;font-weight:600}
.lb-prize{font-size:.78rem;color:#16a34a;font-weight:700}
@media(max-width:600px){.current-rank-card{flex-direction:column;text-align:center}.crc-stats{justify-content:center}}
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
<div class="pw">
<div class="pg-title">Rank Journey</div>
<div class="pg-sub">Track your progress and unlock higher ranks to earn more rewards</div>

<!-- CURRENT RANK -->
<div class="current-rank-card">
  <div>
    <p style="color:rgba(255,255,255,.7);font-size:.8rem;font-weight:600;text-transform:uppercase;letter-spacing:.8px;margin-bottom:4px">YOUR CURRENT RANK</p>
    <div class="crc-info">
      <h2><?= $current_rank['icon'] ?> <?= $current_rank['name'] ?></h2>
      <p>Keep growing your network and investments to advance!</p>
    </div>
    <div class="crc-stats">
      <div class="crc-stat"><div class="crc-stat-v">&#8377;<?= number_format($invested,0) ?></div><div class="crc-stat-l">Invested</div></div>
      <div class="crc-stat"><div class="crc-stat-v"><?= $ref_count ?></div><div class="crc-stat-l">Direct Refs</div></div>
      <div class="crc-stat"><div class="crc-stat-v"><?= $total_team ?></div><div class="crc-stat-l">Team Size</div></div>
    </div>
  </div>
  <div style="font-size:5rem;line-height:1;filter:drop-shadow(0 4px 16px rgba(124,58,237,.4))"><?= $current_rank['icon'] ?></div>
</div>

<!-- NEXT RANK PROGRESS -->
<?php if($next_rank): $inv_pct=min(100,round($invested/$next_rank['min_invest']*100)); $ref_pct=min(100,round($ref_count/$next_rank['min_refs']*100)); $team_pct=min(100,round($total_team/$next_rank['min_team']*100)); ?>
<div class="next-rank">
  <div class="nr-head">
    <div class="nr-title">Progress</div>
  </div>
  <div class="progress-item">
    <div class="pi-top"><span class="pi-label">Investment Amount</span><span class="pi-val">&#8377;<?= number_format($invested,0) ?> / &#8377;<?= number_format($next_rank['min_invest'],0) ?></span></div>
    <div class="prog-bar"><div class="prog-fill" style="width:<?= $inv_pct ?>%"></div></div>
  </div>
  <div class="progress-item">
    <div class="pi-top"><span class="pi-label">Direct Referrals</span><span class="pi-val"><?= $ref_count ?> / <?= $next_rank['min_refs'] ?></span></div>
    <div class="prog-bar"><div class="prog-fill" style="width:<?= $ref_pct ?>%"></div></div>
  </div>
  <div class="progress-item">
    <div class="pi-top"><span class="pi-label">Team Size</span><span class="pi-val"><?= $total_team ?> / <?= $next_rank['min_team'] ?></span></div>
    <div class="prog-bar"><div class="prog-fill" style="width:<?= $team_pct ?>%"></div></div>
  </div>
</div>
<?php else: ?><div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:12px;padding:16px;margin-bottom:24px;text-align:center;font-weight:700;color:#16a34a">🎉 Congratulations! You have achieved the highest rank — Crown!</div>
<?php endif; ?>

<!-- WEEKLY LEADERBOARD REMOVED -->
</div>
</div>
</main>
</div>
</body>
</html>








