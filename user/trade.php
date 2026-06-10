<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'trade.php';
$market = $_GET['market'] ?? 'crypto';

// VERIFIED TradingView symbols
$markets = [
    'crypto' => ['label'=>'Crypto','icon'=>'₿','color'=>'#F7931A','pairs'=>[
        ['symbol'=>'BINANCE:BTCUSDT','name'=>'Bitcoin / USDT','daily_roi'=>1.5],
        ['symbol'=>'BINANCE:ETHUSDT','name'=>'Ethereum / USDT','daily_roi'=>1.4],
        ['symbol'=>'BINANCE:BNBUSDT','name'=>'BNB / USDT','daily_roi'=>1.3],
        ['symbol'=>'BINANCE:SOLUSDT','name'=>'Solana / USDT','daily_roi'=>1.2],
    ]],
    'stocks' => ['label'=>'Stocks','icon'=>'📈','color'=>'#22c55e','pairs'=>[
        ['symbol'=>'NASDAQ:AAPL','name'=>'Apple Inc.','daily_roi'=>1.0],
        ['symbol'=>'NASDAQ:TSLA','name'=>'Tesla Inc.','daily_roi'=>1.2],
        ['symbol'=>'NASDAQ:MSFT','name'=>'Microsoft Corp.','daily_roi'=>1.0],
        ['symbol'=>'NASDAQ:AMZN','name'=>'Amazon.com Inc.','daily_roi'=>1.1],
    ]],
    'nasdaq' => ['label'=>'NASDAQ','icon'=>'🇺🇸','color'=>'#0ea5e9','pairs'=>[
        ['symbol'=>'NASDAQ:NVDA','name'=>'NVIDIA Corp.','daily_roi'=>1.5],
        ['symbol'=>'NASDAQ:META','name'=>'Meta Platforms','daily_roi'=>1.3],
        ['symbol'=>'NASDAQ:GOOGL','name'=>'Alphabet Inc.','daily_roi'=>1.2],
        ['symbol'=>'NASDAQ:NFLX','name'=>'Netflix Inc.','daily_roi'=>1.1],
    ]],
    'uk' => ['label'=>'UK Markets','icon'=>'🇬🇧','color'=>'#CF142B','pairs'=>[
        ['symbol'=>'HSBC','name'=>'HSBC Holdings','daily_roi'=>0.9],
        ['symbol'=>'BP','name'=>'BP PLC','daily_roi'=>0.9],
        ['symbol'=>'SHEL','name'=>'Shell PLC','daily_roi'=>0.9],
        ['symbol'=>'AZN','name'=>'AstraZeneca PLC','daily_roi'=>1.0],
    ]],
    'forex' => ['label'=>'Forex','icon'=>'💱','color'=>'#3b82f6','pairs'=>[
        ['symbol'=>'FX:EURUSD','name'=>'EUR / USD','daily_roi'=>0.8],
        ['symbol'=>'FX:GBPUSD','name'=>'GBP / USD','daily_roi'=>0.9],
        ['symbol'=>'FX:USDJPY','name'=>'USD / JPY','daily_roi'=>0.7],
        ['symbol'=>'FX:AUDUSD','name'=>'AUD / USD','daily_roi'=>0.7],
    ]],
    'real_estate' => ['label'=>'Real Estate','icon'=>'🏢','color'=>'#a855f7','pairs'=>[
        ['symbol'=>'VNQ','name'=>'Vanguard RE ETF','daily_roi'=>0.9],
        ['symbol'=>'IYR','name'=>'iShares RE ETF','daily_roi'=>0.8],
        ['symbol'=>'XLRE','name'=>'RE Select Sector','daily_roi'=>0.9],
        ['symbol'=>'SCHH','name'=>'Schwab US REIT ETF','daily_roi'=>0.8],
    ]],
    'fmcg' => ['label'=>'FMCG','icon'=>'🏪','color'=>'#f59e0b','pairs'=>[
        ['symbol'=>'PG','name'=>'Procter & Gamble','daily_roi'=>0.9],
        ['symbol'=>'KO','name'=>'Coca-Cola Co.','daily_roi'=>0.8],
        ['symbol'=>'WMT','name'=>'Walmart Inc.','daily_roi'=>0.9],
        ['symbol'=>'MDLZ','name'=>'Mondelez Int.','daily_roi'=>0.9],
    ]],
    'p2p' => ['label'=>'P2P Lending','icon'=>'🤝','color'=>'#22d3ee','pairs'=>[
        ['symbol'=>'UPST','name'=>'Upstart Holdings','daily_roi'=>1.3],
        ['symbol'=>'OMF','name'=>'OneMain Financial','daily_roi'=>1.0],
        ['symbol'=>'SOFI','name'=>'SoFi Technologies','daily_roi'=>1.1],
        ['symbol'=>'AFRM','name'=>'Affirm Holdings','daily_roi'=>1.2],
    ]],
];

if (!isset($markets[$market])) $market = 'crypto';
$active_market = $markets[$market];
$active_pair = $_GET['pair'] ?? $active_market['pairs'][0]['symbol'];
$active_roi  = $active_market['pairs'][0]['daily_roi'];
$active_name = $active_market['pairs'][0]['name'];
foreach ($active_market['pairs'] as $p) {
    if ($p['symbol'] === $active_pair) { $active_name = $p['name']; $active_roi = $p['daily_roi']; break; }
}

// Fetch active trades & history
$stmt = $pdo->prepare("SELECT * FROM investments WHERE user_id=? AND status='active' ORDER BY started_at DESC");
$stmt->execute([$user['id']]);
$active_trades = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt2 = $pdo->prepare("SELECT * FROM investments WHERE user_id=? ORDER BY started_at DESC LIMIT 20");
$stmt2->execute([$user['id']]);
$trade_history = $stmt2->fetchAll(PDO::FETCH_ASSOC);

$wallet_bal = number_format((float)$user['wallet_balance'], 2);
$account_number = $user['username'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title><?= h($active_name) ?> - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root{--bg:#F8FAFC;--bg2:#fff;--border:#e2e8f0;--text:#0F172A;--muted:#64748B;--brand:#1e1b4b}
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg);color:var(--text);overflow-x:hidden}
a{text-decoration:none;color:inherit}
.topbar{background:var(--brand);color:#fff;padding:0 20px;height:56px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.topbar-back{display:flex;align-items:center;cursor:pointer}
.topbar-back svg{width:22px;height:22px;fill:none;stroke:#fff;stroke-width:2;stroke-linecap:round}
.topbar-title{font-weight:700;font-size:1.05rem;letter-spacing:0.5px}
.topbar-right{display:flex;align-items:center;gap:16px}
.topbar-right svg{width:20px;height:20px;fill:none;stroke:#fff;stroke-width:2}
.account-banner{background:#fff;padding:16px 24px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center}
.ab-left{display:flex;flex-direction:column}
.ab-lbl{font-size:.85rem;color:var(--text);font-weight:600;margin-bottom:4px}
.ab-val{font-size:1.6rem;font-weight:800;color:#e11d48;letter-spacing:1px}
.ab-right{display:flex;align-items:center;gap:16px}
.ab-coin{width:48px;height:48px;background:radial-gradient(ellipse at top left, #fde047, #ca8a04);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:1.2rem;box-shadow:inset 0 0 10px rgba(0,0,0,0.2), 0 4px 6px rgba(0,0,0,0.1);border:2px solid #fef08a}
.btn-invest{padding:10px 20px;background:var(--brand);color:#fff;border-radius:8px;font-weight:700;border:none;cursor:pointer;font-size:.9rem;box-shadow:0 4px 6px rgba(0,0,0,0.1);transition:0.2s}
.btn-invest:hover{transform:translateY(-1px);box-shadow:0 6px 12px rgba(0,0,0,0.15)}
.mkt-tabs{display:flex;overflow-x:auto;background:var(--bg2);border-bottom:1px solid var(--border);padding:0 16px;gap:8px}
.mkt-tabs::-webkit-scrollbar{display:none}
.mkt-tab{display:flex;align-items:center;gap:6px;padding:14px 12px;font-size:.82rem;font-weight:700;color:var(--muted);border-bottom:3px solid transparent;margin-bottom:-1px;white-space:nowrap}
.mkt-tab.active{color:var(--text);border-bottom-color:var(--brand)}
.mkt-tab:hover:not(.active){color:var(--text)}
.pair-strip{display:flex;overflow-x:auto;gap:8px;padding:10px 16px;background:var(--bg)}
.pair-strip::-webkit-scrollbar{display:none}
.pair-btn{padding:6px 14px;border-radius:20px;font-size:.78rem;font-weight:700;cursor:pointer;border:1px solid var(--border);white-space:nowrap;background:var(--bg2);color:var(--muted);transition:.2s}
.pair-btn.active{background:var(--brand);color:#fff;border-color:var(--brand)}
.tv-box{height:460px;width:100%;border-bottom:1px solid var(--border);border-top:1px solid var(--border);background:#fff}
.sec-wrap{padding:24px;max-width:1400px;margin:0 auto}
.sec-title{font-size:1.1rem;font-weight:800;color:var(--brand);margin-bottom:16px;display:flex;align-items:center;gap:8px}
.tbl-card{background:#fff;border-radius:8px;border:1px solid var(--border);overflow-x:auto;box-shadow:0 1px 3px rgba(0,0,0,0.05);margin-bottom:32px}
table{width:100%;border-collapse:collapse;min-width:800px;text-align:center}
th{padding:14px 16px;font-size:.75rem;font-weight:800;color:var(--brand);text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border);white-space:nowrap}
td{padding:16px;font-size:.88rem;color:var(--text);border-bottom:1px solid var(--border)}
tr:last-child td{border-bottom:none}
tr:hover td{background:#f8fafc}
.empty-state{padding:40px;color:var(--muted);font-size:.9rem}
.badge{padding:4px 10px;border-radius:4px;font-size:.75rem;font-weight:700}
.badge-active{background:#dcfce7;color:#16a34a}
.badge-done{background:#f1f5f9;color:#64748b}

/* INVEST MODAL */
.modal-overlay{display:none;position:fixed;inset:0;background:rgba(15,23,42,.8);backdrop-filter:blur(4px);z-index:9999;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex}
.modal-box{background:#fff;border-radius:16px;width:100%;max-width:420px;padding:28px;animation:slideUp .3s cubic-bezier(0.16, 1, 0.3, 1);box-shadow:0 20px 40px rgba(0,0,0,.2)}
@keyframes slideUp{from{opacity:0;transform:translateY(30px) scale(0.95)}to{opacity:1;transform:translateY(0) scale(1)}}
.modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
.modal-head h3{font-size:1.15rem;font-weight:800;color:var(--text)}
.modal-close{background:transparent;border:none;font-size:1.5rem;cursor:pointer;color:var(--muted)}
.wallet-badge{background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:14px 16px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center}
.wb-label{font-size:.8rem;color:var(--muted);font-weight:700}
.wb-amount{font-size:1.1rem;font-weight:800;color:var(--brand)}
.form-grp{margin-bottom:20px}
.form-grp label{display:block;font-size:.82rem;font-weight:700;color:var(--text);margin-bottom:8px}
.form-grp input,.form-grp select{width:100%;padding:14px 16px;border:1.5px solid var(--border);border-radius:10px;font-size:.95rem;font-family:inherit;transition:.2s;outline:none;font-weight:600}
.form-grp input:focus,.form-grp select:focus{border-color:var(--brand)}
.returns-preview{background:#f8fafc;border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:24px}
.rp-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0}
.rp-row .rk{font-size:.82rem;color:var(--muted);font-weight:700}
.rp-row .rv{font-size:.95rem;font-weight:800;color:#16a34a}
.btn-confirm{width:100%;padding:16px;background:var(--brand);border:none;color:#fff;border-radius:10px;font-weight:800;font-size:1rem;cursor:pointer;transition:.2s}
.alert-box{padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:.85rem;font-weight:700;display:none}
.alert-success{background:#dcfce7;color:#15803d;border:1px solid #bbf7d0}
.alert-error{background:#fee2e2;color:#b91c1c;border:1px solid #fecaca}
</style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
  <div class="topbar-back" onclick="window.location.href='dashboard.php'">
    <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
  </div>
  <div class="topbar-title">TRADE</div>
  <div class="topbar-right" id="tradeBellBtn" style="position:relative;cursor:pointer" onclick="toggleNotifications(event)">
    <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
    <div class="notif-badge" style="display:none;position:absolute;top:-6px;right:-8px;background:#ef4444;color:#fff;font-size:0.65rem;font-weight:bold;border-radius:10px;min-width:18px;height:18px;padding:0 4px;box-sizing:border-box;border:2px solid var(--brand, #1e1b4b);display:flex;align-items:center;justify-content:center;z-index:10;">0</div>
    <?php include __DIR__ . '/partials/notifications_ui.php'; ?>
  </div>
</div>

<!-- ACCOUNT BANNER -->
<div class="account-banner">
  <div class="ab-left">
    <div class="ab-lbl">Your Account Number</div>
    <div class="ab-val"><?= $account_number ?></div>
  </div>
  <div class="ab-right">
    <button class="btn-invest" onclick="openModal()">Trade / Invest</button>
    <div class="ab-coin">IGC</div>
  </div>
</div>

<!-- MARKET TABS -->
<div class="mkt-tabs">
  <?php foreach($markets as $key=>$m): ?>
  <a href="?market=<?= $key ?>" class="mkt-tab <?= $market===$key?'active':'' ?>">
    <?= $m['label'] ?>
  </a>
  <?php endforeach; ?>
</div>

<div class="pair-strip">
  <?php foreach($active_market['pairs'] as $p): ?>
  <a href="?market=<?= $market ?>&pair=<?= urlencode($p['symbol']) ?>"
     class="pair-btn <?= $active_pair===$p['symbol']?'active':'' ?>"><?= h($p['name']) ?></a>
  <?php endforeach; ?>
</div>

<!-- TRADINGVIEW CHART -->
<div class="tv-box">
  <div class="tradingview-widget-container" style="height:100%;width:100%">
    <div id="tv_chart" style="height:100%;width:100%"></div>
    <script src="https://s3.tradingview.com/tv.js"></script>
    <script>
    new TradingView.widget({
      autosize: true,
      symbol: "<?= addslashes($active_pair) ?>",
      interval: "15",
      timezone: "Etc/UTC",
      theme: "light",
      style: "1",
      locale: "en",
      enable_publishing: false,
      hide_top_toolbar: false,
      hide_legend: false,
      save_image: false,
      container_id: "tv_chart"
    });
    </script>
  </div>
</div>

<!-- TABLES -->
<div class="sec-wrap">
  
  <div class="sec-title">Current Trade</div>
  <div class="tbl-card">
    <table>
      <thead>
        <tr><th>Order No</th><th>Volume (INR)</th><th>Position</th><th>Type</th><th>Daily ROI</th><th>Earned</th><th>Status</th></tr>
      </thead>
      <tbody>
      <?php if(empty($active_trades)): ?>
        <tr><td colspan="7" class="empty-state">No current trades. Start trading to see positions here.</td></tr>
      <?php else: ?>
        <?php foreach($active_trades as $t): ?>
        <tr>
          <td style="font-weight:700;color:var(--brand)">#<?= $t['id'] ?></td>
          <td style="font-weight:800">&#8377;<?= number_format((float)$t['amount'],2) ?></td>
          <td><?= h($t['package_name']) ?></td>
          <td><?= h(ucfirst($t['market']??'General')) ?></td>
          <td style="color:#16a34a;font-weight:700"><?= (float)$t['daily_roi'] ?>%</td>
          <td style="color:#16a34a;font-weight:700">&#8377;<?= number_format((float)$t['total_earned'],2) ?></td>
          <td><span class="badge badge-active">Active</span></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="sec-title">History</div>
  <div class="tbl-card">
    <table>
      <thead>
        <tr><th>Order No</th><th>Volume</th><th>Total Profit</th><th>Your Profit</th><th>Profit Percentage</th><th>Status</th><th>Date</th></tr>
      </thead>
      <tbody>
      <?php if(empty($trade_history)): ?>
        <tr><td colspan="7" class="empty-state">No history available</td></tr>
      <?php else: ?>
        <?php foreach($trade_history as $r): ?>
        <tr>
          <td style="font-weight:700;color:var(--brand)">#<?= $r['id'] ?></td>
          <td>&#8377;<?= number_format((float)$r['amount'],2) ?></td>
          <td style="color:#16a34a;font-weight:700">&#8377;<?= number_format((float)$r['max_return'],2) ?></td>
          <td style="color:#16a34a;font-weight:700">&#8377;<?= number_format((float)$r['total_earned'],2) ?></td>
          <td style="color:#16a34a;font-weight:700"><?= number_format((float)$r['total_earned']/(float)$r['amount']*100,1) ?>%</td>
          <td><span class="badge <?= $r['status']==='active'?'badge-active':'badge-done' ?>"><?= ucfirst($r['status']) ?></span></td>
          <td style="color:var(--muted);font-size:.8rem"><?= date('d M Y',strtotime($r['started_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>

</div>

<!-- INVEST MODAL -->
<div class="modal-overlay" id="investModal">
  <div class="modal-box">
    <div class="modal-head">
      <h3>Trade in <?= h($active_market['label']) ?></h3>
      <button class="modal-close" onclick="closeModal()">&times;</button>
    </div>
    <div class="alert-box alert-success" id="alertSuccess"></div>
    <div class="alert-box alert-error" id="alertError"></div>
    
    <div class="wallet-badge">
      <span class="wb-label">Available Balance</span>
      <span class="wb-amount">&#8377;<?= $wallet_bal ?></span>
    </div>

    <div class="form-grp">
      <label>Market Sector</label>
      <select id="investMarket">
        <?php foreach($markets as $key=>$m): 
          $names = array_map(function($p){return $p['name'];}, $m['pairs']);
          $assetList = implode(', ', $names);
        ?>
        <option value="<?= h($key) ?>" data-roi="<?= $m['pairs'][0]['daily_roi'] ?>" data-assets="<?= h($assetList) ?>" <?= $key===$market?'selected':'' ?>>
          <?= h($m['label']) ?>
        </option>
        <?php endforeach; ?>
      </select>
      <div id="poolInfo" style="margin-top:8px;font-size:0.75rem;color:var(--muted);background:#f8fafc;padding:8px 10px;border-radius:6px;border:1px dashed var(--border);line-height:1.4">
        Funds are automatically diversified equally across: <strong>Loading...</strong> to optimize risk and guarantee ROI.
      </div>
    </div>

    <div class="form-grp">
      <label>Volume (INR)</label>
      <input type="number" id="investAmount" min="100" max="5000" step="100" placeholder="Min ₹100 - Max ₹5000" oninput="updatePreview()">
    </div>
    
    <div class="returns-preview" id="returnsPreview" style="display:none">
      <div class="rp-row"><span class="rk">Daily ROI</span><span class="rv" id="pv-roi">-</span></div>
      <div class="rp-row"><span class="rk">Estimated Daily Profit</span><span class="rv" id="pv-daily">-</span></div>
      <div class="rp-row"><span class="rk">Total Guaranteed Return</span><span class="rv" style="color:var(--brand)" id="pv-max">-</span></div>
    </div>
    <button class="btn-confirm" id="btnConfirm" onclick="submitInvest()" disabled style="opacity:0.6;cursor:not-allowed">Execute Trade</button>
  </div>
</div>

<script>
function openModal(){ document.getElementById('investModal').classList.add('open'); updatePreview(); }
function closeModal(){ document.getElementById('investModal').classList.remove('open'); clearAlerts(); }
document.getElementById('investModal').addEventListener('click',function(e){if(e.target===this)closeModal();});

function clearAlerts(){
  document.getElementById('alertSuccess').style.display='none';
  document.getElementById('alertError').style.display='none';
}

function updatePreview(){
  const amt = parseFloat(document.getElementById('investAmount').value)||0;
  const sel = document.getElementById('investMarket');
  const opt = sel.options[sel.selectedIndex];
  const roi = parseFloat(opt.dataset.roi)||1;
  const assets = opt.dataset.assets;
  const preview = document.getElementById('returnsPreview');
  const btn = document.getElementById('btnConfirm');
  
  // Update pool info
  document.getElementById('poolInfo').innerHTML = `Funds are automatically diversified across: <strong>${assets}</strong> to optimize risk and generate steady ROI.`;

  if(amt>=100 && amt<=5000){
    const daily = (amt*roi/100);
    const maxR  = amt*2;
    document.getElementById('pv-roi').textContent=roi+'%';
    document.getElementById('pv-daily').textContent='+₹'+daily.toFixed(2);
    document.getElementById('pv-max').textContent='₹'+maxR.toFixed(2);
    preview.style.display='block';
    btn.disabled = false;
    btn.style.opacity = '1';
    btn.style.cursor = 'pointer';
  } else {
    preview.style.display='none';
    btn.disabled = true;
    btn.style.opacity = '0.6';
    btn.style.cursor = 'not-allowed';
  }
}

document.getElementById('investMarket').addEventListener('change', updatePreview);

async function submitInvest(){
  clearAlerts();
  const amt = parseFloat(document.getElementById('investAmount').value)||0;
  const mkt = document.getElementById('investMarket').value;
  if(amt<100){showError('Minimum volume is ₹100');return;}
  if(amt>5000){showError('Maximum volume is ₹5,000');return;}

  const btn = document.getElementById('btnConfirm');
  btn.textContent='Executing...';btn.disabled=true;

  const fd = new FormData();
  fd.append('amount',amt);
  fd.append('market',mkt);

  try{
    const r = await fetch('../api/user/invest.php',{method:'POST',body:fd});
    const json = await r.json();
    if(json.status==='success'){
      showSuccess('Trade Executed! ₹'+amt+' invested.');
      setTimeout(()=>location.reload(),2000);
    } else {
      showError(json.message||'Trade failed');
    }
  }catch(e){showError('Network error. Please try again.');}
  finally{btn.textContent='Execute Trade';btn.disabled=false;}
}

function showSuccess(msg){ const el=document.getElementById('alertSuccess'); el.textContent=msg; el.style.display='block'; }
function showError(msg){ const el=document.getElementById('alertError'); el.textContent=msg; el.style.display='block'; }
</script>
</body>
</html>

