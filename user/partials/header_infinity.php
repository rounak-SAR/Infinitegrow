<header class="app-header">
  <div class="head-left">
    <button class="hamburger" id="menuBtn" onclick="toggleSidebar()">
      <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <div class="ticker-wrap">
      <span class="live-lbl">Live Market</span>
      <div class="ticker-track">
        <div class="ticker-scroll" id="tkr">
          <div class="ticker-card"><div class="tk-icon" style="background:#F7931A;color:#000">₿</div><span class="tk-name">BTC/USDT</span><span class="tk-price" id="bp">$66,521</span><span class="tk-pct up" id="bpc">+2.45%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#627EEA;color:#fff">⟠</div><span class="tk-name">ETH/USDT</span><span class="tk-price" id="ep">$3,142</span><span class="tk-pct up" id="epc">+1.85%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#F3BA2F;color:#000">B</div><span class="tk-name">BNB/USDT</span><span class="tk-price" id="bnp">$598</span><span class="tk-pct up" id="bnpc">+1.24%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#14F195;color:#000">S</div><span class="tk-name">SOL/USDT</span><span class="tk-price" id="sp">$147</span><span class="tk-pct up" id="spc">+3.65%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#346AA9;color:#fff">X</div><span class="tk-name">XRP/USDT</span><span class="tk-price" id="xp">$0.52</span><span class="tk-pct up" id="xpc">+2.15%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#0033AD;color:#fff">A</div><span class="tk-name">ADA/USDT</span><span class="tk-price" id="ap">$0.45</span><span class="tk-pct up" id="apc">+1.45%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#F7931A;color:#000">₿</div><span class="tk-name">BTC/USDT</span><span class="tk-price">$66,521</span><span class="tk-pct up">+2.45%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#627EEA;color:#fff">⟠</div><span class="tk-name">ETH/USDT</span><span class="tk-price">$3,142</span><span class="tk-pct up">+1.85%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#F3BA2F;color:#000">B</div><span class="tk-name">BNB/USDT</span><span class="tk-price">$598</span><span class="tk-pct up">+1.24%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#14F195;color:#000">S</div><span class="tk-name">SOL/USDT</span><span class="tk-price">$147</span><span class="tk-pct up">+3.65%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#346AA9;color:#fff">X</div><span class="tk-name">XRP/USDT</span><span class="tk-price">$0.52</span><span class="tk-pct up">+2.15%</span></div>
          <div class="ticker-card"><div class="tk-icon" style="background:#0033AD;color:#fff">A</div><span class="tk-name">ADA/USDT</span><span class="tk-price">$0.45</span><span class="tk-pct up">+1.45%</span></div>
        </div>
      </div>
    </div>
  </div>
  <div class="head-actions">
    <div class="h-icon" onclick="toggleLight()"><svg viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></div>
    <div class="h-icon" id="headerBellBtn" style="position:relative" onclick="toggleNotifications(event)">
      <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
      <div class="badge-dot notif-badge" style="display:none;position:absolute;top:-6px;right:-8px;background:#ef4444;color:#fff;font-size:0.65rem;font-weight:bold;border-radius:10px;min-width:18px;height:18px;padding:0 4px;box-sizing:border-box;border:2px solid var(--bg2, #fff);display:flex;align-items:center;justify-content:center;z-index:10;">0</div>
      <?php include __DIR__ . '/notifications_ui.php'; ?>
    </div>
    <div style="position:relative">
      <div class="user-prof" onclick="document.getElementById('profDrop').style.display=document.getElementById('profDrop').style.display==='none'?'block':'none'">
        <div class="u-ava"><?=h(strtoupper(substr($user['username']??'R',0,1)))?></div>
        <div class="u-text"><h4><?=h($user['full_name']??$user['username']??'User')?></h4><p>Member</p></div>
      </div>
      <div id="profDrop" style="display:none;position:absolute;top:100%;right:0;background:var(--bg2, #fff);border:1px solid var(--border, #e2e8f0);border-radius:12px;padding:8px;min-width:150px;margin-top:10px;box-shadow:0 10px 30px rgba(0,0,0,0.1);z-index:999">
        <a href="profile.php" style="display:block;padding:10px 12px;color:var(--text, #1e293b);border-bottom:1px solid var(--border, #f1f5f9);font-weight:600;text-decoration:none">Profile</a>
        <a href="../logout.php" style="display:block;padding:10px 12px;color:#EF4444;font-weight:600;text-decoration:none">Logout</a>
      </div>
    </div>
  </div>
</header>
<script>
function toggleLight() {
    document.body.classList.toggle('light');
    const isLight = document.body.classList.contains('light');
    localStorage.setItem('theme', isLight ? 'light' : 'dark');
}
if(localStorage.getItem('theme') === 'light') document.body.classList.add('light');
</script>


