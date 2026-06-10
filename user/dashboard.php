<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
if(session_status()===PHP_SESSION_NONE)session_start();
require_user_login();
$user=current_user($pdo);

// --- LIVE DATA QUERIES ---
$uid = (int)$user['id'];

// Wallet
$wallet_bal = (float)$user['wallet_balance'];

// Real investments
$inv_s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM investments WHERE user_id=? AND status IN ('active','completed')");
$inv_s->execute([$uid]); $total_invested = (float)$inv_s->fetchColumn();

// Total commissions earned
$earn_s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=?");
$earn_s->execute([$uid]); $total_earned = (float)$earn_s->fetchColumn();

// This month earnings
$month_s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())");
$month_s->execute([$uid]); $month_earned = (float)$month_s->fetchColumn();

// Today earnings
$today_s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND DATE(created_at)=CURDATE()");
$today_s->execute([$uid]); $today_earned = (float)$today_s->fetchColumn();

// ROI
$roi_s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type='roi'");
$roi_s->execute([$uid]); $total_roi = (float)$roi_s->fetchColumn();
$roi_pct = $total_invested > 0 ? round(($total_roi/$total_invested)*100,2) : 0;

// Breakdown this month
$ref_s  = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type='referral' AND MONTH(created_at)=MONTH(NOW())"); $ref_s->execute([$uid]);  $ref_comm  = (float)$ref_s->fetchColumn();
$bin_s  = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type='binary'   AND MONTH(created_at)=MONTH(NOW())"); $bin_s->execute([$uid]);  $bin_comm  = (float)$bin_s->fetchColumn();
$roi_ms = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type='roi'      AND MONTH(created_at)=MONTH(NOW())"); $roi_ms->execute([$uid]); $roi_month = (float)$roi_ms->fetchColumn();
$lvl_s  = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type='level'    AND MONTH(created_at)=MONTH(NOW())"); $lvl_s->execute([$uid]);  $lvl_comm  = (float)$lvl_s->fetchColumn();

// Referrals
$tr_s  = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=?"); $tr_s->execute([$uid]); $total_refs  = (int)$tr_s->fetchColumn();
$ar_s  = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=? AND status='active'"); $ar_s->execute([$uid]); $active_refs = (int)$ar_s->fetchColumn();

// Team business
$lbiz_s = $pdo->prepare("SELECT COALESCE(SUM(i.amount),0) FROM users u JOIN investments i ON i.user_id=u.id WHERE u.parent_id=? AND u.position='left'"); $lbiz_s->execute([$uid]); $left_biz = (float)$lbiz_s->fetchColumn();
$rbiz_s = $pdo->prepare("SELECT COALESCE(SUM(i.amount),0) FROM users u JOIN investments i ON i.user_id=u.id WHERE u.parent_id=? AND u.position='right'"); $rbiz_s->execute([$uid]); $right_biz = (float)$rbiz_s->fetchColumn();

// Recent transactions
$tx_s = $pdo->prepare("SELECT type,amount,description,status,created_at FROM transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$tx_s->execute([$uid]); $recent_tx = $tx_s->fetchAll(PDO::FETCH_ASSOC);

// Chart data (last 30 days)
$ch_s = $pdo->prepare("SELECT DATE(created_at) as d, SUM(amount) as amt FROM commissions WHERE user_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY DATE(created_at) ORDER BY d");
$ch_s->execute([$uid]); $chart_data = $ch_s->fetchAll(PDO::FETCH_ASSOC);
$chart_labels = json_encode(array_column($chart_data,'d'));
$chart_values = json_encode(array_column($chart_data,'amt'));

// Donut: portfolio allocation (from investments breakdown)
$total_comm_sum = $ref_comm + $bin_comm + $roi_month + $lvl_comm;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
  <title>Dashboard - Infinity Growth Club</title>
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="dash-content">
<!-- HERO CARD -->
<div class="hero-card fade-up">
  <div class="hero-bg" style="background-image:url('../bg6.png')"></div>
  <div class="hero-top">
    <div>
      <div class="h-lbl">Total Portfolio Value
        <svg id="eyeIcon" viewBox="0 0 24 24" style="cursor:pointer" onclick="toggleBalance()">
          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
        </svg>
      </div>
      <div class="h-val" id="heroBalance">&#8377;<span><?=number_format($wallet_bal,2)?></span></div>
      <div class="h-sub" id="heroSub">
        <?= $today_earned > 0 ? '+&#8377;'.number_format($today_earned,2).' today' : 'No earnings today' ?>
      </div>
    </div>
  </div>
  <div class="hero-mid">
    <div class="h-profit">
      <div>
        <div class="h-p-lbl">Total Invested</div>
        <div class="h-p-val">&#8377;<?=number_format($total_invested,2)?></div>
      </div>
      <div>
        <div class="h-p-lbl">Total Earned</div>
        <div class="h-p-val" style="color:#22c55e">&#8377;<?=number_format($total_earned,2)?></div>
      </div>
      <svg class="mini-chart" viewBox="0 0 60 24"><path d="M0 20 L15 10 L30 15 L45 5 L60 8"/></svg>
    </div>
  </div>
  <div class="h-actions-wrap">
    <div class="h-btn" onclick="location.href='deposit.php'"><div class="h-bi bg-g"><svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg></div><span class="h-bt">Deposit</span></div>
    <div class="h-btn" onclick="location.href='withdraw.php'"><div class="h-bi bg-r"><svg viewBox="0 0 24 24"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg></div><span class="h-bt">Withdraw</span></div>
    <div class="h-btn" onclick="location.href='transfer.php'"><div class="h-bi bg-b"><svg viewBox="0 0 24 24"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/></svg></div><span class="h-bt">Transfer</span></div>
    <div class="h-btn" onclick="location.href='referrals.php'"><div class="h-bi bg-c"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div><span class="h-bt">Referral</span></div>
  </div>
</div>

<!-- 4 STAT CARDS -->
<div class="grid-4 fade-up d1">
  <div class="stat-card"><div class="s-top"><div class="s-icon" style="color:#EF4444;background:rgba(239,68,68,.1)"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div><span class="s-lbl">Total ROI</span></div><div class="s-val" style="color:#22C55E">+<?=$roi_pct?>%</div><svg class="s-sparkline" viewBox="0 0 200 60" preserveAspectRatio="none"><defs><linearGradient id="g1" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="rgba(34,197,94,.35)"/><stop offset="100%" stop-color="rgba(34,197,94,0)"/></linearGradient></defs><path d="M0 60L0 45L40 38L80 50L120 20L160 25L200 10L200 60Z" fill="url(#g1)"/><path d="M0 45L40 38L80 50L120 20L160 25L200 10" stroke="#22C55E" stroke-width="2" fill="none"/></svg></div>
  <div class="stat-card"><div class="s-top"><div class="s-icon" style="color:#22C55E;background:rgba(34,197,94,.1)"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></div><span class="s-lbl">This Month Earned</span></div><div class="s-val">&#8377;<?=number_format($month_earned,2)?></div><svg class="s-sparkline" viewBox="0 0 200 60" preserveAspectRatio="none"><defs><linearGradient id="g2" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="rgba(34,197,94,.35)"/><stop offset="100%" stop-color="rgba(34,197,94,0)"/></linearGradient></defs><path d="M0 60L0 40L30 55L70 30L120 45L160 15L200 25L200 60Z" fill="url(#g2)"/><path d="M0 40L30 55L70 30L120 45L160 15L200 25" stroke="#22C55E" stroke-width="2" fill="none"/></svg></div>
  <div class="stat-card"><div class="s-top"><div class="s-icon" style="color:#3B82F6;background:rgba(59,130,246,.1)"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div><span class="s-lbl">Total Investment</span></div><div class="s-val">&#8377;<?=number_format($total_invested,2)?></div><svg class="s-sparkline" viewBox="0 0 200 60" preserveAspectRatio="none"><defs><linearGradient id="g3" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="rgba(59,130,246,.35)"/><stop offset="100%" stop-color="rgba(59,130,246,0)"/></linearGradient></defs><path d="M0 60L0 35L40 25L80 45L130 15L170 25L200 12L200 60Z" fill="url(#g3)"/><path d="M0 35L40 25L80 45L130 15L170 25L200 12" stroke="#3B82F6" stroke-width="2" fill="none"/></svg></div>
  <div class="stat-card"><div class="s-top"><div class="s-icon" style="color:#A855F7;background:rgba(168,85,247,.1)"><svg viewBox="0 0 24 24"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div><span class="s-lbl">Total Earnings</span></div><div class="s-val">&#8377;<?=number_format($total_earned,2)?></div><svg class="s-sparkline" viewBox="0 0 200 60" preserveAspectRatio="none"><defs><linearGradient id="g4" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="rgba(168,85,247,.35)"/><stop offset="100%" stop-color="rgba(168,85,247,0)"/></linearGradient></defs><path d="M0 60L0 25L50 45L100 20L150 40L200 15L200 60Z" fill="url(#g4)"/><path d="M0 25L50 45L100 20L150 40L200 15" stroke="#A855F7" stroke-width="2" fill="none"/></svg></div>
</div>
<!-- ROW: Revenue Ecosystem + Portfolio Performance -->
<div class="row-2 fade-up d2">
  <div class="b-card">
    <div class="b-head"><span class="b-title">Revenue Ecosystem</span>
      <select class="b-filter" id="revFilter" onchange="reloadRev(this.value)">
        <option value="month">This Month</option><option value="today">Today</option>
        <option value="6month">Last 6 Months</option><option value="year">This Year</option>
      </select>
    </div>
    <div class="donut-ring"><div class="donut-inner"><span>Total</span><strong id="revTotal">&#8377;<?=number_format($total_comm_sum,2)?></strong></div></div>
    <div class="leg-list" id="revList">
      <?php $rev=[['Direct Referral','#7C3AED',$ref_comm],['Binary Bonus','#3B82F6',$bin_comm],['Daily ROI','#22C55E',$roi_month],['Level Income','#F59E0B',$lvl_comm]];
      foreach($rev as $rv): $rpct=$total_comm_sum>0?round($rv[2]/$total_comm_sum*100,1):0; ?>
      <div class="leg-item"><div class="leg-l"><div class="leg-dot" style="background:<?=$rv[1]?>"></div><?=$rv[0]?> <span class="leg-pct" style="color:#22C55E"><?=$rpct?>%</span></div><span>&#8377;<?=number_format($rv[2],2)?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="b-card">
    <div class="b-head"><span class="b-title">Portfolio Performance</span>
      <div class="period-tabs" id="perfTabs">
        <span onclick="reloadChart('today',this)">Today</span>
        <span onclick="reloadChart('month',this)" class="active">Month</span>
        <span onclick="reloadChart('6month',this)">6M</span>
        <span onclick="reloadChart('year',this)">Year</span>
      </div>
    </div>
    <div style="position:relative;height:220px;"><canvas id="perfChart" style="position:absolute;top:0;left:0;width:100%;height:100%;"></canvas></div>
  </div>
</div>

<!-- ROW: Income Breakdown + Recent Activities -->
<div class="row-3 fade-up d3">
  <div class="b-card">
    <div class="b-head"><span class="b-title">Income Breakdown</span>
      <select class="b-filter" id="incFilter" onchange="reloadInc(this.value)">
        <option value="month">This Month</option><option value="today">Today</option>
        <option value="6month">Last 6 Months</option><option value="year">This Year</option>
      </select>
    </div>
    <div class="inc-list" id="incList">
      <?php $inc=[['Direct Commission','#A78BFA',$ref_comm],['Binary Bonus','#60A5FA',$bin_comm],['Daily ROI','#FBBF24',$roi_month],['Level Income','#F87171',$lvl_comm]];
      $itot=array_sum(array_column($inc,2));
      foreach($inc as $it): $ipct=$itot>0?round($it[2]/$itot*100,1):0; ?>
      <div class="inc-item">
        <div class="inc-l"><div class="inc-ico" style="color:<?=$it[1]?>"><svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>
        <div><div class="inc-name"><?=$it[0]?></div><div class="inc-amount">&#8377;<?=number_format($it[2],2)?></div></div></div>
        <div class="inc-r"><span class="inc-pct"><?=$ipct?>%</span></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="b-card">
    <div class="b-head"><span class="b-title">Recent Activities</span>
      <a href="transactions.php" class="view-all">View All</a>
    </div>
    <div class="act-list">
      <?php if(empty($recent_tx)): ?>
        <p style="color:var(--muted);text-align:center;padding:20px;font-size:.85rem">No transactions yet.</p>
      <?php else: foreach(array_slice($recent_tx,0,6) as $tx):
        $crt=['deposit','roi','commission','transfer_in','admin_credit','binary_bonus','refund','level'];
        $ic=in_array($tx['type'],$crt); $cl=$ic?'#22C55E':'#EF4444'; $sg=$ic?'+':'-';
        $diff=time()-strtotime($tx['created_at']); $ago=$diff<60?$diff.'s':($diff<3600?round($diff/60).'m':($diff<86400?round($diff/3600).'h':round($diff/86400).'d')).' ago';
      ?>
      <div class="act-item">
        <div class="act-ico" style="color:<?=$cl?>;background:<?=$cl?>1a"><svg viewBox="0 0 24 24"><?=$ic?'<polyline points="20 6 9 17 4 12"/>':'<polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>'?></svg></div>
        <div class="act-body"><div class="act-title"><?=ucwords(str_replace('_',' ',$tx['type']))?></div><div class="act-val" style="color:<?=$cl?>"><?=$sg?>&#8377;<?=number_format((float)$tx['amount'],2)?></div></div>
        <div class="act-time"><?=$ago?></div>
      </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<!-- ROW: Wallet Overview + Quick Stats -->
<div class="row-3 fade-up d4">
  <div class="w-card">
    <div class="w-head"><span class="w-title">Wallet Overview</span><a href="wallet.php" class="view-all">Manage &rarr;</a></div>
    <div class="w-list">
      <div class="w-item"><div class="w-ico" style="background:rgba(124,58,237,.15);color:#A78BFA"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></div><div><div class="w-lbl">Main Wallet</div><div class="w-val">&#8377;<?=number_format($wallet_bal,2)?></div></div></div>
      <div class="w-item"><div class="w-ico" style="background:rgba(34,197,94,.15);color:#4ADE80"><svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg></div><div><div class="w-lbl">Total Invested</div><div class="w-val">&#8377;<?=number_format($total_invested,2)?></div></div></div>
      <div class="w-item"><div class="w-ico" style="background:rgba(245,158,11,.15);color:#FBBF24"><svg viewBox="0 0 24 24"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/></svg></div><div><div class="w-lbl">Total Commissions</div><div class="w-val">&#8377;<?=number_format($total_earned,2)?></div></div></div>
      <div class="w-item"><div class="w-ico" style="background:rgba(59,130,246,.15);color:#60A5FA"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div><div><div class="w-lbl">Today's Earnings</div><div class="w-val" style="color:#22c55e">&#8377;<?=number_format($today_earned,2)?></div></div></div>
    </div>
  </div>
  <div class="qs-box">
    <div class="qs-box-title">Quick Stats</div>
    <div class="qs-list">
      <div class="qs-card"><div class="qs-ico" style="color:#60A5FA;background:rgba(59,130,246,.1)"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div><div><div class="qs-lbl">Total Referrals</div><div class="qs-val"><?=$total_refs?></div></div></div>
      <div class="qs-card"><div class="qs-ico" style="color:#F59E0B;background:rgba(245,158,11,.1)"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div><div><div class="qs-lbl">Active Referrals</div><div class="qs-val"><?=$active_refs?></div></div></div>
      <div class="qs-card"><div class="qs-ico" style="color:#10B981;background:rgba(16,185,129,.1)"><svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/></svg></div><div><div class="qs-lbl">Team Business</div><div class="qs-val">&#8377;<?=number_format($left_biz+$right_biz,0)?></div></div></div>
      <div class="qs-card"><div class="qs-ico" style="color:#8B5CF6;background:rgba(139,92,246,.1)"><svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg></div><div><div class="qs-lbl">ROI %</div><div class="qs-val"><?=$roi_pct?>%</div></div></div>
    </div>
  </div>
</div>

</div></main></div>

<!-- TRANSACTIONS POPUP -->
<div id="txModal" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.75);z-index:9999;align-items:center;justify-content:center;">
  <div style="background:var(--bg2);border-radius:20px;width:95%;max-width:680px;max-height:85vh;overflow-y:auto;padding:24px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
      <div style="font-weight:700;font-size:1.05rem;color:var(--text)">&#128196; Recent Transactions</div>
      <button onclick="document.getElementById('txModal').style.display='none'" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--muted)">&times;</button>
    </div>
    <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
      <thead><tr style="color:var(--muted);font-size:.72rem;text-transform:uppercase;border-bottom:1px solid var(--border)">
        <th style="padding:8px 4px;text-align:left">Type</th><th style="padding:8px 4px;text-align:left">Note</th><th style="padding:8px 4px;text-align:right">Amount</th><th style="padding:8px 4px;text-align:right">Date</th>
      </tr></thead>
      <tbody>
      <?php $crt2=['deposit','roi','commission','transfer_in','admin_credit','binary_bonus','refund','level'];
      foreach($recent_tx as $tx): $ic2=in_array($tx['type'],$crt2); $cl2=$ic2?'#22C55E':'#EF4444'; ?>
      <tr style="border-bottom:1px solid var(--border)">
        <td style="padding:8px 4px;color:<?=$cl2?>;font-weight:600"><?=ucwords(str_replace('_',' ',$tx['type']))?></td>
        <td style="padding:8px 4px;color:var(--muted);font-size:.8rem"><?=htmlspecialchars($tx['description']??'—')?></td>
        <td style="padding:8px 4px;text-align:right;color:<?=$cl2?>;font-weight:700"><?=$ic2?'+':'-'?>&#8377;<?=number_format((float)$tx['amount'],2)?></td>
        <td style="padding:8px 4px;text-align:right;color:var(--muted);font-size:.75rem"><?=date('d M, H:i',strtotime($tx['created_at']))?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div style="margin-top:16px;text-align:center"><a href="transactions.php" style="color:#7C3AED;font-weight:600;text-decoration:none">View Full History &rarr;</a></div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
function toggleSidebar(){var s=document.getElementById('appSidebar');if(window.innerWidth<=900){s.classList.toggle('open');}else{s.classList.toggle('collapsed');}}
function toggleLight(){document.body.classList.toggle("light");localStorage.setItem("theme",document.body.classList.contains("light")?"light":"dark");}
document.addEventListener("DOMContentLoaded",function(){
  if(localStorage.getItem("theme")==="light")document.body.classList.add("light");
  initChart();
});
document.getElementById('txModal').addEventListener('click',function(e){if(e.target===this)this.style.display='none';});

// Eye toggle
var _vis=true,_bal='<?=number_format($wallet_bal,2)?>';
function toggleBalance(){
  _vis=!_vis;
  var el=document.getElementById('heroBalance');
  if(el)el.innerHTML=_vis?'&#8377;<span>'+_bal+'</span>':'<span style="letter-spacing:4px;font-size:1.5rem">&#9679;&#9679;&#9679;&#9679;&#9679;&#9679;</span>';
  var eye=document.getElementById('eyeIcon');
  if(eye)eye.style.opacity=_vis?'1':'0.3';
}

// Chart.js portfolio
var _chartLabels=<?=$chart_labels?>;
var _chartVals=<?=$chart_values?>;
var _chart=null;
function initChart(){
  var ctx=document.getElementById('perfChart');
  if(!ctx)return;
  if(_chart){_chart.destroy();_chart=null;}
  _chart=new Chart(ctx,{
    type:'line',
    data:{labels:_chartLabels.length?_chartLabels:['No data'],datasets:[{
      label:'Earnings (₹)',data:_chartVals.length?_chartVals:[0],
      borderColor:'#7C3AED',backgroundColor:'rgba(124,58,237,0.1)',
      borderWidth:2,pointRadius:4,pointBackgroundColor:'#7C3AED',fill:true,tension:0.4
    }]},
    options:{
      responsive:true,maintainAspectRatio:false,
      plugins:{legend:{display:false},tooltip:{callbacks:{label:function(c){return '₹'+c.parsed.y.toFixed(2);}}}},
      scales:{
        x:{ticks:{color:'#94a3b8',font:{size:10},maxTicksLimit:8},grid:{color:'rgba(148,163,184,0.06)'}},
        y:{ticks:{color:'#94a3b8',font:{size:10},callback:function(v){return '₹'+v;}},grid:{color:'rgba(148,163,184,0.06)'}}
      }
    }
  });
}
function reloadChart(range,el){
  document.querySelectorAll('#perfTabs span').forEach(function(s){s.classList.remove('active');});
  if(el)el.classList.add('active');
  fetch('../api/user/dashboard_data.php?range='+range).then(r=>r.json()).then(d=>{
    if(d.status==='success'&&_chart){
      _chart.data.labels=d.data.chart_labels.length?d.data.chart_labels:['No data'];
      _chart.data.datasets[0].data=d.data.chart_values.length?d.data.chart_values:[0];
      _chart.update();
    }
  });
}
function reloadInc(range){
  fetch('../api/user/dashboard_data.php?range='+range).then(r=>r.json()).then(d=>{
    if(d.status!=='success')return;
    var bd=d.data.breakdown;
    var items=[['Direct Commission','#A78BFA',bd.referral||0],['Binary Bonus','#60A5FA',bd.binary||0],['Daily ROI','#FBBF24',bd.roi||0],['Level Income','#F87171',bd.level||0]];
    var tot=items.reduce(function(a,i){return a+i[2];},0);
    document.getElementById('incList').innerHTML=items.map(function(i){
      var p=tot>0?Math.round(i[2]/tot*1000)/10:0;
      return '<div class="inc-item"><div class="inc-l"><div class="inc-ico" style="color:'+i[1]+'"><svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div><div><div class="inc-name">'+i[0]+'</div><div class="inc-amount">&#8377;'+i[2].toLocaleString("en-IN",{minimumFractionDigits:2})+'</div></div></div><div class="inc-r"><span class="inc-pct">'+p+'%</span></div></div>';
    }).join('');
  });
}
function reloadRev(range){
  fetch('../api/user/dashboard_data.php?range='+range).then(r=>r.json()).then(d=>{
    if(d.status!=='success')return;
    var bd=d.data.breakdown;
    var items=[['Direct Referral','#7C3AED',bd.referral||0],['Binary Bonus','#3B82F6',bd.binary||0],['Daily ROI','#22C55E',bd.roi||0],['Level Income','#F59E0B',bd.level||0]];
    var tot=items.reduce(function(a,i){return a+i[2];},0);
    document.getElementById('revTotal').innerHTML='&#8377;'+tot.toLocaleString('en-IN',{minimumFractionDigits:2});
    document.getElementById('revList').innerHTML=items.map(function(i){
      var p=tot>0?Math.round(i[2]/tot*1000)/10:0;
      return '<div class="leg-item"><div class="leg-l"><div class="leg-dot" style="background:'+i[1]+'"></div>'+i[0]+' <span class="leg-pct" style="color:#22C55E">'+p+'%</span></div><span>&#8377;'+i[2].toLocaleString("en-IN",{minimumFractionDigits:2})+'</span></div>';
    }).join('');
  });
}
// Binance WS live ticker
var wsIds={BTCUSDT:{p:'bp',pc:'bpc'},ETHUSDT:{p:'ep',pc:'epc'},BNBUSDT:{p:'bnp',pc:'bnpc'},SOLUSDT:{p:'sp',pc:'spc'},XRPUSDT:{p:'xp',pc:'xpc'},ADAUSDT:{p:'ap',pc:'apc'}};
try{
  var ws=new WebSocket('wss://stream.binance.com:9443/ws/btcusdt@ticker/ethusdt@ticker/bnbusdt@ticker/solusdt@ticker/xrpusdt@ticker/adausdt@ticker');
  ws.onmessage=function(e){
    var d=JSON.parse(e.data);if(!wsIds[d.s])return;
    var sym=wsIds[d.s];var pr=parseFloat(d.c);var pct=parseFloat(d.P);
    var pel=document.getElementById(sym.p);var pcel=document.getElementById(sym.pc);
    if(pel)pel.innerText='$'+pr.toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:4});
    if(pcel){pcel.innerText=(pct>=0?'+':'')+pct.toFixed(2)+'%';pcel.className='tk-pct '+(pct>=0?'up':'down');}
  };
}catch(ex){}
</script>
</body></html>