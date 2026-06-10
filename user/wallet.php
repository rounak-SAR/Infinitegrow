<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
$user = current_user($pdo);
$current_page = 'wallet.php';

// Fetch recent deposits
$dep = $pdo->prepare("SELECT * FROM deposits WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$dep->execute([$user['id']]); $deposits = $dep->fetchAll(PDO::FETCH_ASSOC);
// Fetch recent withdrawals
$wd = $pdo->prepare("SELECT * FROM withdrawals WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$wd->execute([$user['id']]); $withdrawals = $wd->fetchAll(PDO::FETCH_ASSOC);
// Fetch transfers
$tr = $pdo->prepare("SELECT t.*,u.username as to_user FROM transfers t LEFT JOIN users u ON u.id=t.to_user_id WHERE t.from_user_id=? ORDER BY t.created_at DESC LIMIT 10");
$tr->execute([$user['id']]); $transfers = $tr->fetchAll(PDO::FETCH_ASSOC);

$usdt_wallet = get_setting($pdo,'usdt_wallet_address','TRXxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');
$upi_id      = get_setting($pdo,'upi_id','infinitygrowthclub@upi');
$tab = $_GET['tab'] ?? 'deposit';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="icon" href="../icon.jpg" type="image/jpeg">
<title>Wallet - Infinity Growth Club</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
<style>
.page-wrap{max-width:900px;margin:0 auto;padding:24px 16px}
.page-title{font-size:1.4rem;font-weight:800;color:var(--text);margin-bottom:4px}
.page-sub{font-size:.88rem;color:var(--muted);margin-bottom:24px}
.balance-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin-bottom:28px}
.bal-card{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.bal-label{font-size:.78rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:8px}
.bal-amount{font-size:1.5rem;font-weight:800;color:var(--text)}
.bal-note{font-size:.75rem;color:var(--muted);margin-top:4px}
.tabs{display:flex;background:var(--bg2);border-radius:14px;padding:6px;gap:4px;margin-bottom:24px;border:1px solid var(--border)}
.tab-btn{flex:1;padding:10px;text-align:center;border-radius:10px;font-size:.85rem;font-weight:700;cursor:pointer;border:none;background:transparent;color:var(--muted);text-decoration:none;transition:.2s}
.tab-btn.active{background:#0F172A;color:#fff}
.tab-btn:hover:not(.active){background:var(--bg)}
.form-card{background:var(--bg2);border-radius:16px;border:1px solid var(--border);padding:24px;margin-bottom:24px}
.form-title{font-size:1rem;font-weight:700;color:var(--text);margin-bottom:18px;display:flex;align-items:center;gap:8px}
.fgrp{margin-bottom:16px}
.fgrp label{display:block;font-size:.8rem;font-weight:700;color:var(--muted);margin-bottom:6px;text-transform:uppercase;letter-spacing:.4px}
.fgrp input,.fgrp select,.fgrp textarea{width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:10px;font-size:.9rem;font-family:inherit;outline:none;transition:.2s}
.fgrp input:focus,.fgrp select:focus,.fgrp textarea:focus{border-color:#7C3AED;box-shadow:0 0 0 3px rgba(124,58,237,.1)}
.fgrp textarea{resize:vertical;min-height:80px}
.fhint{font-size:.75rem;color:var(--muted);margin-top:5px;line-height:1.5}
.copy-box{display:flex;align-items:center;gap:8px;background:var(--bg2);border:1.5px solid var(--border);border-radius:10px;padding:12px 14px}
.copy-box span{flex:1;font-size:.85rem;color:var(--text);font-family:monospace;word-break:break-all}
.copy-btn{padding:7px 14px;background:#0F172A;color:#fff;border:none;border-radius:8px;font-size:.78rem;font-weight:700;cursor:pointer;white-space:nowrap}
.copy-btn:active{background:#374151}
.info-box{background:#f0f9ff;border:1.5px solid #bae6fd;border-radius:12px;padding:14px 16px;margin-bottom:16px}
.info-box p{font-size:.82rem;color:#0369a1;line-height:1.6}
.warn-box{background:var(--bg2)beb;border:1.5px solid #fcd34d;border-radius:12px;padding:14px 16px;margin-bottom:16px}
.warn-box p{font-size:.82rem;color:#92400e;line-height:1.6}
.fee-tag{display:inline-block;background:rgba(239,68,68,.1);color:#dc2626;font-size:.75rem;font-weight:700;border-radius:6px;padding:2px 8px;margin-left:8px}
.txid-help{background:#faf5ff;border:1.5px solid #e9d5ff;border-radius:12px;padding:16px;margin-bottom:16px}
.txid-help h4{font-size:.9rem;font-weight:700;color:#7C3AED;margin-bottom:8px}
.txid-help p{font-size:.8rem;color:#6b7280;line-height:1.6}
.txid-help ol{padding-left:18px;font-size:.8rem;color:#6b7280;line-height:2}
.btn-submit{width:100%;padding:14px;background:linear-gradient(90deg,#7C3AED,#22D3EE);border:none;color:#fff;border-radius:12px;font-weight:800;font-size:1rem;cursor:pointer;margin-top:8px;transition:.2s}
.btn-submit:hover{opacity:.9}
.btn-submit:disabled{opacity:.5;cursor:not-allowed}
.alert-msg{padding:12px 16px;border-radius:10px;font-size:.85rem;font-weight:600;margin-bottom:16px;display:none}
.a-success{background:#f0fdf4;color:#15803d;border:1px solid #86efac}
.a-error{background:#fef2f2;color:#dc2626;border:1px solid #fca5a5}
.hist-title{font-size:1rem;font-weight:700;color:var(--text);margin-bottom:14px}
.htbl-wrap{background:var(--bg2);border-radius:16px;border:1px solid var(--border);overflow:hidden;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:600px}
th{padding:12px 14px;font-size:.75rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.4px;background:var(--bg2);border-bottom:1px solid var(--border);text-align:left}
td{padding:12px 14px;font-size:.85rem;color:var(--text);border-bottom:1px solid var(--bg)}
tr:last-child td{border-bottom:none}
.sp{padding:4px 10px;border-radius:20px;font-size:.72rem;font-weight:700}
.sp-pending{background:rgba(245,158,11,.1);color:#b45309}
.sp-approved,.sp-completed{background:rgba(34,197,94,.1);color:#16a34a}
.sp-rejected{background:rgba(239,68,68,.1);color:#dc2626}
@media(max-width:600px){.tabs{flex-wrap:wrap}.tab-btn{flex:1 1 45%}}
</style>
</head>
<body>
<div class="app-shell">
<?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
<main class="app-main">
<?php include __DIR__ . '/partials/header_infinity.php'; ?>
<div class="app-content">
<div class="page-wrap">

<div class="page-title">Wallet</div>
<div class="page-sub">Manage your funds — Deposit, Withdraw & Transfer</div>

<!-- BALANCE CARDS -->
<div class="balance-grid">
  <div class="bal-card">
    <div class="bal-label">Wallet Balance</div>
    <div class="bal-amount">&#8377;<?= number_format((float)$user['wallet_balance'],2) ?></div>
    <div class="bal-note">Available for investment & withdrawal</div>
  </div>
  <div class="bal-card">
    <div class="bal-label">Total Invested</div>
    <div class="bal-amount">&#8377;<?= number_format((float)$user['total_invested'],2) ?></div>
    <div class="bal-note">Currently in active investments</div>
  </div>
  <div class="bal-card">
    <div class="bal-label">Total Earned</div>
    <div class="bal-amount" style="color:#16a34a">&#8377;<?= number_format((float)$user['total_commission'],2) ?></div>
    <div class="bal-note">Commissions + ROI earned</div>
  </div>
</div>

<!-- TABS -->
<div class="tabs">
  <a href="?tab=deposit"  class="tab-btn <?= $tab==='deposit' ?'active':'' ?>">Deposit</a>
  <a href="?tab=withdraw" class="tab-btn <?= $tab==='withdraw'?'active':'' ?>">Withdraw</a>
  <a href="?tab=transfer" class="tab-btn <?= $tab==='transfer'?'active':'' ?>">Transfer</a>
</div>

<!-- DEPOSIT TAB -->
<?php if($tab==='deposit'): ?>
<div class="form-card">
  <div class="form-title">💳 Deposit Funds</div>
  <div class="alert-msg" id="depAlert"></div>
  <div class="info-box">
    <p><strong>How to Deposit:</strong> Send USDT to our wallet address or pay via UPI/Bank Transfer, then submit the transaction reference below. Our team will verify and credit your account within 24 hours.</p>
  </div>
  <div class="fgrp">
    <label>USDT Wallet (TRC20 / ERC20)</label>
    <div class="copy-box">
      <span id="usdtAddr"><?= h($usdt_wallet) ?></span>
      <button class="copy-btn" onclick="copyText('usdtAddr',this)">Copy</button>
    </div>
    <div class="fhint">Send only USDT (TRC20 or ERC20). Do NOT send other coins to this address.</div>
  </div>
  <div class="fgrp">
    <label>UPI ID</label>
    <div class="copy-box">
      <span id="upiId"><?= h($upi_id) ?></span>
      <button class="copy-btn" onclick="copyText('upiId',this)">Copy</button>
    </div>
  </div>
  <hr style="border:none;border-top:1px solid var(--bg);margin:20px 0">
  <div class="form-title">Submit Your Deposit</div>
  <div class="fgrp">
    <label>Amount (INR)</label>
    <input type="number" id="depAmount" placeholder="e.g. 1000" min="100">
  </div>
  <div class="fgrp">
    <label>Payment Method</label>
    <select id="depNetwork">
      <option value="USDT-TRC20">USDT — TRC20</option>
      <option value="USDT-ERC20">USDT — ERC20</option>
      <option value="UPI">UPI Transfer</option>
      <option value="Bank">Bank Transfer / NEFT / IMPS</option>
    </select>
  </div>
  <div class="txid-help">
    <h4>What is Transaction Hash / Reference ID?</h4>
    <p>After sending payment, you receive a <strong>unique confirmation code</strong>:</p>
    <ol>
      <li><strong>USDT:</strong> Open your wallet app → Transaction History → Copy the long alphanumeric "Tx Hash" (e.g. 0x3fa8b...)</li>
      <li><strong>UPI:</strong> Open your UPI app (PhonePe/GPay/Paytm) → Transaction → Copy the <strong>UPI Transaction Id</strong></li>
      <li><strong>Bank Transfer:</strong> Use the <strong>Reference Number</strong> from your bank statement</li>
    </ol>
  </div>
  <div class="fgrp">
    <label>Transaction Hash / UPI Transaction ID / Reference ID</label>
    <input type="text" id="depTxHash" placeholder="Paste your transaction ID here">
    <div class="fhint">This is used to verify your payment. Required to process your deposit.</div>
  </div>
  <div class="fgrp">
    <label>Notes (optional)</label>
    <textarea id="depNotes" placeholder="Add any additional notes..."></textarea>
  </div>
  <button class="btn-submit" onclick="submitDeposit()">Submit Deposit Request</button>
</div>

<!-- DEPOSIT HISTORY -->
<div class="hist-title">Deposit History</div>
<div class="htbl-wrap">
  <table>
    <thead><tr><th>#</th><th>Amount</th><th>Method</th><th>Reference</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
    <?php if(empty($deposits)): ?>
      <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--muted)">No deposits yet</td></tr>
    <?php else: foreach($deposits as $d): ?>
      <tr>
        <td>#<?= $d['id'] ?></td>
        <td><strong>&#8377;<?= number_format((float)$d['amount'],2) ?></strong></td>
        <td><?= h($d['network']??'USDT') ?></td>
        <td style="font-family:monospace;font-size:.78rem"><?= h(substr($d['tx_hash']??'N/A',0,20)).'...' ?></td>
        <td><span class="sp sp-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span></td>
        <td style="color:var(--muted);font-size:.78rem"><?= date('d M Y, H:i',strtotime($d['created_at'])) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- WITHDRAW TAB -->
<?php elseif($tab==='withdraw'): ?>
<div class="form-card">
  <div class="form-title">🏦 Withdraw Funds</div>
  <div class="alert-msg" id="wdAlert"></div>
  <div class="warn-box">
    <p><strong>Important:</strong> A <strong>5% processing fee</strong> applies to all withdrawals. Minimum withdrawal is <strong>&#8377;200</strong>. Your request will be processed within <strong>24-48 hours</strong>.</p>
  </div>
  <div class="fgrp">
    <label>Amount to Withdraw (INR) <span class="fee-tag">5% fee</span></label>
    <input type="number" id="wdAmount" placeholder="Min ₹200" min="200" oninput="previewWithdrawal()">
    <div class="fhint" id="wdPreview">Available: &#8377;<?= number_format((float)$user['wallet_balance'],2) ?></div>
  </div>
  <div class="fgrp">
    <label>Withdrawal Method</label>
    <select id="wdNetwork">
      <option value="USDT-TRC20">USDT — TRC20</option>
      <option value="USDT-ERC20">USDT — ERC20</option>
      <option value="Bank">Bank Transfer (NEFT/IMPS)</option>
    </select>
  </div>
  <div class="fgrp">
    <label>Wallet Address / Bank Account</label>
    <input type="text" id="wdAddress" placeholder="Enter your USDT wallet address or bank account number">
    <div class="fhint">Double-check your address. Wrong addresses cannot be reversed.</div>
  </div>
  <button class="btn-submit" onclick="submitWithdraw()">Request Withdrawal</button>
</div>
<div class="hist-title">Withdrawal History</div>
<div class="htbl-wrap">
  <table>
    <thead><tr><th>#</th><th>Amount</th><th>Fee</th><th>Net</th><th>Method</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
    <?php if(empty($withdrawals)): ?>
      <tr><td colspan="7" style="text-align:center;padding:30px;color:var(--muted)">No withdrawals yet</td></tr>
    <?php else: foreach($withdrawals as $w): ?>
      <tr>
        <td>#<?= $w['id'] ?></td>
        <td>&#8377;<?= number_format((float)$w['amount'],2) ?></td>
        <td style="color:#dc2626">&#8377;<?= number_format((float)$w['fee'],2) ?></td>
        <td style="color:#16a34a"><strong>&#8377;<?= number_format((float)$w['net_amount'],2) ?></strong></td>
        <td><?= h($w['network']??'USDT') ?></td>
        <td><span class="sp sp-<?= $w['status'] ?>"><?= ucfirst($w['status']) ?></span></td>
        <td style="color:var(--muted);font-size:.78rem"><?= date('d M Y, H:i',strtotime($w['created_at'])) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>

<!-- TRANSFER TAB -->
<?php elseif($tab==='transfer'): ?>
<div class="form-card">
  <div class="form-title">🔄 Transfer to Member</div>
  <div class="alert-msg" id="trAlert"></div>
  <div class="info-box"><p>Transfer funds directly to another Infinity Growth Club member instantly, fee-free.</p></div>
  <div class="fgrp">
    <label>Receiver ID (Member ID)</label>
    <input type="text" id="trUser" placeholder="e.g. IG327124" autocomplete="off">
    <div id="trFeedback" style="font-size:0.82rem;margin-top:6px;display:none;"></div>
  </div>
  <div class="fgrp">
    <label>Amount (INR)</label>
    <input type="number" id="trAmount" placeholder="Min ₹1" min="1">
    <div class="fhint">Available: &#8377;<?= number_format((float)$user['wallet_balance'],2) ?></div>
  </div>
  <div class="fgrp">
    <label>Note (optional)</label>
    <input type="text" id="trNotes" placeholder="Reason / message">
  </div>
  <button class="btn-submit" id="trBtn" onclick="submitTransfer()" disabled style="opacity:.5;cursor:not-allowed">Send Now</button>
</div>
<div class="hist-title">Transfer History</div>
<div class="htbl-wrap">
  <table>
    <thead><tr><th>#</th><th>To</th><th>Amount</th><th>Note</th><th>Date</th></tr></thead>
    <tbody>
    <?php if(empty($transfers)): ?>
      <tr><td colspan="5" style="text-align:center;padding:30px;color:var(--muted)">No transfers yet</td></tr>
    <?php else: foreach($transfers as $t): ?>
      <tr>
        <td>#<?= $t['id'] ?></td>
        <td><strong>@<?= h($t['to_user']??'N/A') ?></strong></td>
        <td style="color:#dc2626">&#8377;<?= number_format((float)$t['amount'],2) ?></td>
        <td><?= h($t['notes']??'-') ?></td>
        <td style="color:var(--muted);font-size:.78rem"><?= date('d M Y, H:i',strtotime($t['created_at'])) ?></td>
      </tr>
    <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

</div>
</div>
</main>
</div>
<script>
function copyText(id,btn){
  const txt=document.getElementById(id).textContent.trim();
  navigator.clipboard.writeText(txt).then(()=>{btn.textContent='Copied!';setTimeout(()=>btn.textContent='Copy',2000);});
}
function previewWithdrawal(){
  const amt=parseFloat(document.getElementById('wdAmount').value)||0;
  const fee=amt*0.05; const net=amt-fee;
  if(amt>=200) document.getElementById('wdPreview').innerHTML=`Fee: <strong style="color:#dc2626">&#8377;${fee.toFixed(2)}</strong> | You receive: <strong style="color:#16a34a">&#8377;${net.toFixed(2)}</strong>`;
  else document.getElementById('wdPreview').innerHTML='Available: &#8377;<?= number_format((float)$user['wallet_balance'],2) ?>';
}
async function apiPost(url,data,alertId){
  const el=document.getElementById(alertId); el.style.display='none';
  const fd=new FormData(); Object.keys(data).forEach(k=>fd.append(k,data[k]));
  try{
    const r=await fetch(url,{method:'POST',body:fd}); const j=await r.json();
    el.className='alert-msg '+(j.status==='success'?'a-success':'a-error');
    el.textContent=j.message; el.style.display='block';
    if(j.status==='success') setTimeout(()=>location.reload(),2500);
  }catch(e){el.className='alert-msg a-error';el.textContent='Network error. Try again.';el.style.display='block';}
}
function submitDeposit(){
  apiPost('../api/user/deposit.php',{amount:document.getElementById('depAmount').value,network:document.getElementById('depNetwork').value,tx_hash:document.getElementById('depTxHash').value,notes:document.getElementById('depNotes').value},'depAlert');
}
function submitWithdraw(){
  apiPost('../api/user/withdraw.php',{amount:document.getElementById('wdAmount').value,network:document.getElementById('wdNetwork').value,wallet_address:document.getElementById('wdAddress').value},'wdAlert');
}
function submitTransfer(){
  const user = document.getElementById('trUser').value;
  const trBtn = document.getElementById('trBtn');
  if (trBtn && trBtn.disabled) { return; }
  apiPost('../api/user/transfer.php',{amount:document.getElementById('trAmount').value,receiver_username:user,notes:document.getElementById('trNotes').value},'trAlert');
}

// Live validation for wallet transfer tab
document.addEventListener('DOMContentLoaded', function() {
  const trUserInput = document.getElementById('trUser');
  if (!trUserInput) return;
  const trFeedback = document.getElementById('trFeedback');
  const trBtn = document.getElementById('trBtn');
  let trTimer;
  trUserInput.addEventListener('input', function() {
    clearTimeout(trTimer);
    const val = this.value.trim();
    trBtn.disabled = true; trBtn.style.opacity = '0.5'; trBtn.style.cursor = 'not-allowed';
    if (val.length < 3) { trFeedback.style.display = 'none'; return; }
    trFeedback.style.display = 'block';
    trFeedback.innerHTML = '<span style="color:#94a3b8">🔄 Checking member ID...</span>';
    trTimer = setTimeout(() => {
      fetch('../api/user/validate_receiver.php?username=' + encodeURIComponent(val))
        .then(r => r.json())
        .then(d => {
          if (d.status === 'success') {
            trFeedback.innerHTML = `<span style="color:#22c55e;">✅ Verified: <b>${d.data.full_name}</b> (${d.data.username})</span>`;
            trBtn.disabled = false; trBtn.style.opacity = '1'; trBtn.style.cursor = 'pointer';
          } else {
            trFeedback.innerHTML = `<span style="color:#ef4444;">❌ ${d.message}</span>`;
          }
        })
        .catch(() => { trFeedback.innerHTML = '<span style="color:#ef4444;">❌ Error. Try again.</span>'; });
    }, 600);
  });
});
</script>
</body>
</html>








