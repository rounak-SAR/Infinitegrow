<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'transactions.php';

$filter = $_GET['type'] ?? 'all';
$page_num  = max(1,(int)($_GET['page']??1));
$per_page  = 20;
$offset    = ($page_num-1)*$per_page;

$where  = "WHERE user_id=?";
$params = [$user['id']];
if ($filter !== 'all') { $where .= " AND type=?"; $params[] = $filter; }

$stmt = $pdo->prepare("SELECT * FROM transactions {$where} ORDER BY created_at DESC LIMIT {$per_page} OFFSET {$offset}");
$stmt->execute($params);
$txs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$cnt = $pdo->prepare("SELECT COUNT(*) FROM transactions {$where}");
$cnt->execute($params);
$total = (int)$cnt->fetchColumn();
$pages = ceil($total/$per_page);

// Summary stats
$sum_stmt = $pdo->prepare("SELECT type,SUM(amount) as tot FROM transactions WHERE user_id=? AND status='completed' GROUP BY type");
$sum_stmt->execute([$user['id']]);
$summary = [];
foreach($sum_stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $summary[$r['type']] = (float)$r['tot'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Transactions - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
<style>
.pw{max-width:1100px;margin:0 auto;padding:24px 16px}
.pg-title{font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px}
.pg-sub{font-size:.88rem;color:var(--muted);margin-bottom:24px}
.sum-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin-bottom:24px}
.sum-card{background:var(--bg2);border-radius:14px;border:1px solid var(--border);padding:16px;text-align:center}
.sum-label{font-size:.72rem;font-weight:700;color:var(--muted);text-transform:uppercase;margin-bottom:6px}
.sum-amt{font-size:1.1rem;font-weight:800}
.filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px}
.f-btn{padding:7px 16px;border-radius:20px;font-size:.8rem;font-weight:600;text-decoration:none;border:1.5px solid var(--border);color:var(--muted);background:var(--bg2);transition:.2s}
.f-btn.active{background:#0F172A;color:#fff;border-color:#0F172A}
.f-btn:hover:not(.active){border-color:#7C3AED;color:#7C3AED}
.tbl-wrap{background:var(--bg2);border-radius:16px;border:1px solid var(--border);overflow:hidden;overflow-x:auto;box-shadow:0 2px 8px rgba(0,0,0,.04)}
table{width:100%;border-collapse:collapse;min-width:650px}
th{padding:13px 16px;font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;background:var(--bg2);border-bottom:1px solid var(--border);text-align:left}
td{padding:13px 16px;font-size:.86rem;color:var(--text);border-bottom:1px solid var(--bg)}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafbff}
.type-pill{padding:4px 10px;border-radius:20px;font-size:.72rem;font-weight:700}
.tp-deposit,.tp-transfer_in,.tp-admin_credit,.tp-commission,.tp-roi,.tp-binary_bonus,.tp-refund{background:rgba(34,197,94,.1);color:#16a34a}
.tp-withdrawal,.tp-investment,.tp-admin_debit,.tp-transfer{background:rgba(239,68,68,.1);color:#dc2626}
.st-completed{color:#16a34a} .st-pending{color:#f59e0b} .st-rejected{color:#dc2626}
.amt-credit{color:#16a34a;font-weight:700}
.amt-debit{color:#dc2626;font-weight:700}
.pager{display:flex;gap:8px;justify-content:center;margin-top:20px;flex-wrap:wrap}
.pager a{padding:8px 14px;border-radius:8px;font-size:.82rem;font-weight:600;text-decoration:none;border:1.5px solid var(--border);color:var(--muted);background:var(--bg2)}
.pager a.active,.pager a:hover{background:#0F172A;color:#fff;border-color:#0F172A}
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
<div class="pw">
<div class="pg-title">Transactions</div>
<div class="pg-sub">Complete history of all your financial activity</div>

<div class="sum-grid">
  <div class="sum-card"><div class="sum-label">Total Deposits</div><div class="sum-amt" style="color:#16a34a">&#8377;<?= number_format($summary['deposit']??0,2) ?></div></div>
  <div class="sum-card"><div class="sum-label">Total ROI</div><div class="sum-amt" style="color:#7C3AED">&#8377;<?= number_format($summary['roi']??0,2) ?></div></div>
  <div class="sum-card"><div class="sum-label">Commissions</div><div class="sum-amt" style="color:#22D3EE">&#8377;<?= number_format($summary['commission']??0,2) ?></div></div>
  <div class="sum-card"><div class="sum-label">Withdrawals</div><div class="sum-amt" style="color:#dc2626">&#8377;<?= number_format($summary['withdrawal']??0,2) ?></div></div>
  <div class="sum-card"><div class="sum-label">Invested</div><div class="sum-amt" style="color:#f59e0b">&#8377;<?= number_format($summary['investment']??0,2) ?></div></div>
</div>

<div class="filters">
  <?php $types=['all'=>'All','deposit'=>'Deposits','withdrawal'=>'Withdrawals','roi'=>'Daily ROI','commission'=>'Commissions','investment'=>'Investments','transfer'=>'Transfers','binary_bonus'=>'Binary Bonus']; ?>
  <?php foreach($types as $k=>$v): ?>
  <a href="?type=<?=$k?>" class="f-btn <?=$filter===$k?'active':''?>"><?=$v?></a>
  <?php endforeach; ?>
</div>

<div class="tbl-wrap">
  <table>
    <thead><tr><th>#</th><th>Type</th><th>Description</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
    <?php $credit_types=['deposit','roi','commission','transfer_in','admin_credit','binary_bonus','refund']; ?>
    <?php if(empty($txs)): ?>
      <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--muted)">No transactions found</td></tr>
    <?php else: foreach($txs as $tx): $is_credit=in_array($tx['type'],$credit_types); ?>
      <tr>
        <td style="color:var(--muted);font-size:.78rem">#<?= $tx['id'] ?></td>
        <td><span class="type-pill tp-<?= $tx['type'] ?>"><?= ucwords(str_replace('_',' ',$tx['type'])) ?></span></td>
        <td style="font-size:.82rem;color:var(--muted);max-width:280px"><?= h($tx['description']??'-') ?></td>
        <td class="<?= $is_credit?'amt-credit':'amt-debit' ?>"><?= $is_credit?'+':'-' ?>&#8377;<?= number_format((float)$tx['amount'],2) ?></td>
        <td class="st-<?= $tx['status']??'completed' ?>"><?= ucfirst($tx['status']??'completed') ?></td>
        <td style="color:var(--muted);font-size:.78rem;white-space:nowrap"><?= date('d M Y, H:i',strtotime($tx['created_at'])) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<?php if($pages>1): ?>
<div class="pager">
  <?php for($i=1;$i<=$pages;$i++): ?>
    <a href="?type=<?=$filter?>&page=<?=$i?>" class="<?=$i===$page_num?'active':''?>"><?=$i?></a>
  <?php endfor; ?>
</div>
<?php endif; ?>
</div>
</div>
</main>
</div>
</body>
</html>








