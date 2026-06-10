<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'bonuses.php';

$stmt = $pdo->prepare("SELECT * FROM commissions WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$stmt->execute([$user['id']]);
$commissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$sum_stmt = $pdo->prepare("SELECT type,SUM(amount) as tot FROM commissions WHERE user_id=? GROUP BY type");
$sum_stmt->execute([$user['id']]);
$bonus_totals = []; foreach($sum_stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $bonus_totals[$r['type']]=(float)$r['tot'];

$total_bonus = array_sum($bonus_totals);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Bonuses - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
<style>
.pw{max-width:1000px;margin:0 auto;padding:24px 16px}
.pg-title{font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px}
.pg-sub{font-size:.88rem;color:var(--muted);margin-bottom:24px}
.bonus-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;margin-bottom:28px}
.bc{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:20px;position:relative;overflow:hidden}
.bc::before{content:'';position:absolute;top:0;right:0;width:60px;height:60px;border-radius:50%;opacity:.1;transform:translate(20px,-20px)}
.bc.ref::before{background:#7C3AED}.bc.bin::before{background:#22D3EE}.bc.roi::before{background:#22c55e}.bc.rank::before{background:#f59e0b}
.bc-icon{font-size:1.5rem;margin-bottom:8px}
.bc-label{font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px}
.bc-amt{font-size:1.3rem;font-weight:800;color:var(--text)}
.bc-desc{font-size:.73rem;color:var(--muted);margin-top:4px}
.bonus-types{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:28px}
.bt-card{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:20px}
.bt-head{display:flex;align-items:center;gap:10px;margin-bottom:12px}
.bt-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.2rem}
.bt-title{font-size:.92rem;font-weight:700;color:var(--text)}
.bt-rate{font-size:.78rem;color:#7C3AED;font-weight:600}
.bt-body{font-size:.8rem;color:var(--muted);line-height:1.6}
.tbl-wrap{background:var(--bg2);border-radius:16px;border:1px solid var(--border);overflow:hidden;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:500px}
th{padding:12px 16px;font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;background:var(--bg2);border-bottom:1px solid var(--border);text-align:left}
td{padding:12px 16px;font-size:.86rem;color:var(--text);border-bottom:1px solid var(--bg)}
tr:last-child td{border-bottom:none}
.tp{padding:4px 10px;border-radius:20px;font-size:.72rem;font-weight:700}
.tp-referral{background:rgba(124,58,237,.1);color:#7C3AED}
.tp-binary{background:rgba(34,211,238,.1);color:#0891b2}
.tp-roi{background:rgba(34,197,94,.1);color:#16a34a}
.tp-weekly_rank{background:rgba(245,158,11,.1);color:#b45309}
.tp-admin{background:rgba(100,116,139,.1);color:var(--muted)}
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
<div class="pw">
<div class="pg-title">Bonuses & Commissions</div>
<div class="pg-sub">All your earnings from referrals, binary matching, ROI, and ranking rewards</div>

<div class="bonus-grid">
  <div class="bc ref"><div class="bc-icon">🤝</div><div class="bc-label">Referral Bonus</div><div class="bc-amt">&#8377;<?= number_format($bonus_totals['referral']??0,2) ?></div><div class="bc-desc">8% on every direct referral investment</div></div>
  <div class="bc bin"><div class="bc-icon">🌐</div><div class="bc-label">Binary Bonus</div><div class="bc-amt">&#8377;<?= number_format($bonus_totals['binary']??0,2) ?></div><div class="bc-desc">8% on matched Left/Right leg volumes</div></div>
  <div class="bc roi"><div class="bc-icon">📈</div><div class="bc-label">ROI Earnings</div><div class="bc-amt">&#8377;<?= number_format($bonus_totals['roi']??0,2) ?></div><div class="bc-desc">Daily investment returns on your principal</div></div>
</div>

<div style="background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:20px;margin-bottom:24px;display:flex;align-items:center;justify-content:space-between">
  <div><div style="font-size:.8rem;color:var(--muted);font-weight:600">TOTAL BONUSES EARNED</div><div style="font-size:2rem;font-weight:800;color:#7C3AED">&#8377;<?= number_format($total_bonus,2) ?></div></div>
  <div style="font-size:2.5rem">💰</div>
</div>

<div class="bonus-types">
  <div class="bt-card"><div class="bt-head"><div class="bt-icon" style="background:#f5f3ff">🤝</div><div><div class="bt-title">Referral Commission</div><div class="bt-rate">8% of referral's investment</div></div></div><div class="bt-body">You earn 8% every time a member you referred makes an investment. Credited instantly to your wallet.</div></div>
  <div class="bt-card"><div class="bt-head"><div class="bt-icon" style="background:#ecfeff">🌐</div><div><div class="bt-title">Binary Matching Bonus</div><div class="bt-rate">8% of matched volume</div></div></div><div class="bt-body">Calculated daily. Your Left & Right network volumes are matched — you earn 8% on the matched amount. Unmatched volume carries forward.</div></div>
  <div class="bt-card"><div class="bt-head"><div class="bt-icon" style="background:#f0fdf4">📈</div><div><div class="bt-title">Hierarchical (Level) Income</div><div class="bt-rate">Levels 1-5</div></div></div><div class="bt-body">Earn from up to 5 levels in your downline: Level 1: 5% | Level 2: 3% | Level 3: 2% | Level 4: 1% | Level 5: 1%</div></div>
</div>

<div style="font-size:1rem;font-weight:700;color:var(--text);margin-bottom:14px">Bonus History</div>
<div class="tbl-wrap">
  <table>
    <thead><tr><th>#</th><th>Type</th><th>Amount</th><th>Description</th><th>Date</th></tr></thead>
    <tbody>
    <?php if(empty($commissions)): ?>
      <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--muted)">No bonuses earned yet. Start by investing or referring members!</td></tr>
    <?php else: foreach($commissions as $c): ?>
      <tr>
        <td style="color:var(--muted)">#<?= $c['id'] ?></td>
        <td><span class="tp tp-<?= $c['type'] ?>"><?= ucwords(str_replace('_',' ',$c['type'])) ?></span></td>
        <td style="color:#16a34a;font-weight:700">+&#8377;<?= number_format((float)$c['amount'],2) ?></td>
        <td style="font-size:.8rem;color:var(--muted)"><?= h($c['description']??'-') ?></td>
        <td style="color:var(--muted);font-size:.78rem"><?= date('d M Y, H:i',strtotime($c['created_at'])) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
</div>
</div>
</main>
</div>
</body>
</html>








