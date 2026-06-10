<?php // market_history_section.php — Market History section matching design reference ?>
<style>
/* ── Market History Section ─────────────────────────────────────────────── */
#market-history {
  background: linear-gradient(359.84deg, #770280 -113.41%, #0D0D3B 98.5%);
  padding: 80px 0 60px;
  position: relative;
  overflow: hidden;
  border-top-left-radius: 40px;
  border-top-right-radius: 40px;
  z-index: 10;
  opacity: 0;
  transform: translateY(60px);
  transition: opacity 0.8s ease-out, transform 0.8s ease-out;
}
#market-history.animate-up {
  opacity: 1;
  transform: translateY(0);
}
#market-history::before {
  content: '';
  position: absolute;
  top: -120px; left: -120px;
  width: 400px; height: 400px;
  background: radial-gradient(circle, rgba(119,2,128,0.3) 0%, transparent 70%);
  pointer-events: none;
}
#market-history::after {
  content: '';
  position: absolute;
  bottom: -80px; right: -80px;
  width: 350px; height: 350px;
  background: radial-gradient(circle, rgba(77,159,255,0.15) 0%, transparent 70%);
  pointer-events: none;
}
.mh-container {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0 24px;
  position: relative;
  z-index: 2;
}
.mh-title {
  font-family: 'Poppins', sans-serif;
  font-size: clamp(1.6rem, 3vw, 2.4rem);
  font-weight: 700;
  color: #fff;
  margin-bottom: 32px;
}

/* ── Row 1: Total Investment Chart + Stock Chart Table ── */
.mh-row1 {
  display: grid;
  grid-template-columns: 1fr 1.3fr;
  gap: 20px;
  margin-bottom: 20px;
}
.mh-card {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 12px;
  padding: 20px;
  backdrop-filter: blur(10px);
}
.mh-card-title {
  font-size: 0.78rem;
  font-weight: 500;
  color: rgba(255,255,255,0.5);
  text-transform: uppercase;
  letter-spacing: 0.08em;
  margin-bottom: 8px;
}
.mh-card-value {
  font-size: 1.5rem;
  font-weight: 700;
  color: #fff;
  margin-bottom: 16px;
}
/* Day/Week/Month tabs */
.mh-tabs {
  display: flex;
  gap: 4px;
  margin-bottom: 16px;
}
.mh-tab {
  background: rgba(255,255,255,0.08);
  border: none;
  border-radius: 4px;
  color: rgba(255,255,255,0.6);
  font-size: 0.72rem;
  padding: 4px 10px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s;
}
.mh-tab.active, .mh-tab:hover {
  background: rgba(255,255,255,0.2);
  color: #fff;
}

/* Chart canvas area */
.mh-chart-wrap {
  position: relative;
  width: 100%;
  height: 120px;
}

/* Stock Chart Table */
.mh-stock-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 14px;
}
.mh-view-all {
  display: none; /* Removed as requested */
}
.mh-stock-table {
  width: 100%;
  border-collapse: collapse;
}
.mh-stock-table thead th {
  font-size: 0.7rem;
  color: rgba(255,255,255,0.4);
  text-transform: uppercase;
  letter-spacing: 0.06em;
  padding: 6px 8px;
  text-align: left;
  border-bottom: 1px solid rgba(255,255,255,0.06);
}
.mh-stock-table tbody td {
  padding: 9px 8px;
  font-size: 0.85rem;
  color: rgba(255,255,255,0.9);
  border-bottom: 1px solid rgba(255,255,255,0.04);
}
.mh-stock-table .st-num { color: rgba(255,255,255,0.35); font-size: 0.72rem; }
.mh-stock-table .st-chg.pos { color: #00e676; font-weight: 600; }
.mh-stock-table .st-chg.neg { color: #ff4b6b; font-weight: 600; }

/* ── Row 2: Bottom Managers (3 cards) ── */
.mh-row2 {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-bottom: 20px;
}
.bm-card {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 12px;
  display: flex;
  overflow: hidden;
  position: relative;
}
.bm-label {
  writing-mode: vertical-rl;
  text-orientation: mixed;
  transform: rotate(180deg);
  background: linear-gradient(180deg, #ff4b6b, #b794f4);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  padding: 12px 8px;
  white-space: nowrap;
  min-width: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.bm-body {
  flex: 1;
  padding: 14px 12px;
}
.bm-pct {
  font-size: 1.1rem;
  font-weight: 700;
  color: #fff;
  margin-bottom: 2px;
}
.bm-company {
  font-size: 0.72rem;
  color: rgba(255,255,255,0.5);
  margin-bottom: 10px;
}
.bm-tabs { display:flex; gap:4px; margin-bottom:10px; }
.bm-tab {
  font-size: 0.68rem; padding: 2px 8px; border: none;
  border-radius: 3px; cursor:pointer; font-weight:600;
  background: rgba(255,255,255,0.08); color: rgba(255,255,255,0.6);
  transition: all 0.2s;
}
.bm-tab.active { background: rgba(255,255,255,0.2); color: #fff; }
.bm-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
}
.bm-name { font-size: 0.82rem; color: rgba(255,255,255,0.85); }
.bm-val.pos { color: #00e676; font-size: 0.82rem; font-weight: 600; }
.bm-val.neg { color: #ff4b6b; font-size: 0.82rem; font-weight: 600; }
.bm-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 6px; }
.bm-dot.pos { background: #00e676; }
.bm-dot.neg { background: #ff4b6b; }
.bm-dot.neu { background: #f5c518; }

/* ── Row 3: Mini Stock Cards (Apple, Google, Microsoft) ── */
.mh-row3 {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
}
.ms-card {
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 12px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 6px;
  position: relative;
  overflow: hidden;
}
.ms-header { display: flex; justify-content: space-between; align-items: flex-start; }
.ms-name { font-size: 0.8rem; color: rgba(255,255,255,0.5); }
.ms-sym { font-size: 0.8rem; font-weight: 700; color: rgba(255,255,255,0.8); }
.ms-price { font-size: 1.15rem; font-weight: 700; color: #fff; }
.ms-chg { font-size: 0.75rem; font-weight: 600; }
.ms-chg.pos { color: #00e676; }
.ms-chg.neg { color: #ff4b6b; }
.ms-chart-wrap { height: 55px; margin-top: 6px; }

/* ── Responsive ── */
@media (max-width: 900px) {
  .mh-row1, .mh-row2, .mh-row3 { grid-template-columns: 1fr; }
}
@media (max-width: 600px) {
  .mh-row2 { grid-template-columns: 1fr; }
}
</style>

<section id="market-history">
  <div class="mh-container">
    <div class="mh-title">Market History</div>

    <!-- Row 1: Investment Chart + Stock Table -->
    <div class="mh-row1">
      <!-- Total Investment Chart -->
      <div class="mh-card">
        <div class="mh-card-title">Total Investment</div>
        <div class="mh-card-value" id="mh-total-val">$10,216.53</div>
        <div class="mh-tabs">
          <button class="mh-tab" onclick="switchPeriod('day',this)">Day</button>
          <button class="mh-tab active" onclick="switchPeriod('week',this)">Week</button>
          <button class="mh-tab" onclick="switchPeriod('month',this)">Month</button>
        </div>
        <div class="mh-chart-wrap">
          <canvas id="mh-invest-chart" style="width:100%;height:100%"></canvas>
        </div>
      </div>

      <!-- Stock Chart Table -->
      <div class="mh-card">
        <div class="mh-stock-header">
          <div style="font-size:1rem; font-weight:700; color:#fff;">Stock Chart</div>
        </div>
        <table class="mh-stock-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Price</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody id="mh-stock-tbody">
            <!-- populated by JS -->
          </tbody>
        </table>
      </div>
    </div>

    <!-- Row 2: Bottom Managers (GS, HSBC, Barclays) -->
    <div class="mh-row2">
      <?php
      $bm_banks = [
        ['Goldman Sachs', '26.6%', 'GS', ['Tech Growth', 'Real Estate', 'Global Eq']],
        ['HSBC Holdings',  '22.1%', 'HSBC', ['Euro Bonds', 'Asia Pacific', 'Income Plus']],
        ['Barclays PLC',   '19.8%', 'BARC', ['UK Equity', 'Green Energy', 'Alpha Fund']],
      ];
      foreach ($bm_banks as $bk): ?>
      <div class="bm-card">
        <div class="bm-label">Bottom Managers</div>
        <div class="bm-body">
          <div class="bm-pct"><?= $bk[1] ?></div>
          <div class="bm-company"><?= $bk[0] ?></div>
          <div class="bm-tabs">
            <button class="bm-tab active" onclick="switchBMPeriod('W', this, '<?= $bk[2] ?>')">W</button>
            <button class="bm-tab" onclick="switchBMPeriod('M', this, '<?= $bk[2] ?>')">M</button>
            <button class="bm-tab" onclick="switchBMPeriod('Y', this, '<?= $bk[2] ?>')">Y</button>
          </div>
          <div class="bm-row">
            <span><span class="bm-dot pos"></span><span class="bm-name"><?= $bk[3][0] ?></span></span>
            <span class="bm-val pos" data-bank="<?= $bk[2] ?>" data-row="0">+2.4%</span>
          </div>
          <div class="bm-row">
            <span><span class="bm-dot neg"></span><span class="bm-name"><?= $bk[3][1] ?></span></span>
            <span class="bm-val neg" data-bank="<?= $bk[2] ?>" data-row="1">-1.6%</span>
          </div>
          <div class="bm-row">
            <span><span class="bm-dot neu"></span><span class="bm-name"><?= $bk[3][2] ?></span></span>
            <span class="bm-val pos" data-bank="<?= $bk[2] ?>" data-row="2">+1.6%</span>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Row 3: Mini Stock Cards (Apple, Google, Microsoft) -->
    <div class="mh-row3">
      <div class="ms-card" id="ms-card-0">
        <div class="ms-header">
          <div class="ms-name">Apple</div>
          <div class="ms-sym">AAPL</div>
        </div>
        <div class="ms-price" id="ms-price-0">$178.61</div>
        <div class="ms-chg pos" id="ms-chg-0">+1.36%</div>
        <div class="ms-chart-wrap"><canvas id="ms-chart-0"></canvas></div>
      </div>
      <div class="ms-card" id="ms-card-1">
        <div class="ms-header">
          <div class="ms-name">Google</div>
          <div class="ms-sym">GOOGL</div>
        </div>
        <div class="ms-price" id="ms-price-1">$141.80</div>
        <div class="ms-chg pos" id="ms-chg-1">+0.95%</div>
        <div class="ms-chart-wrap"><canvas id="ms-chart-1"></canvas></div>
      </div>
      <div class="ms-card" id="ms-card-2">
        <div class="ms-header">
          <div class="ms-name">Microsoft</div>
          <div class="ms-sym">MSFT</div>
        </div>
        <div class="ms-price" id="ms-price-2">$325.80</div>
        <div class="ms-chg neg" id="ms-chg-2">-0.83%</div>
        <div class="ms-chart-wrap"><canvas id="ms-chart-2"></canvas></div>
      </div>
    </div>

  </div>
</section>

<script>
/* ── Market History Live Data Engine ──────────────────────── */
(function(){
  /* ── Seed Data ── */
  function spark(n, base, vol) {
    let v = base;
    return Array.from({length: n}, () => { v += (Math.random() - 0.49) * vol; return Math.max(v, 1); });
  }

  const STOCKS_TABLE = [
    {sym:'NFLX', price:416.03, chg:+2.37, bull:true,  data:spark(30,410,8)},
    {sym:'AMZN', price:251.84, chg:+2.05, bull:true,  data:spark(30,248,4)},
    {sym:'AAPL', price:178.61, chg:+1.36, bull:true,  data:spark(30,176,3)},
    {sym:'NFLX', price:416.03, chg:+0.25, bull:true,  data:spark(30,414,5)},
    {sym:'META', price:285.50, chg:-0.44, bull:false, data:spark(30,288,4)},
  ];

  const MINI_STOCKS = [
    {id:0, sym:'AAPL', base:178.61, chg:+1.36, bull:true,  data:spark(30,176,3)},
    {id:1, sym:'GOOGL',base:141.80, chg:+0.95, bull:true,  data:spark(30,140,2.5)},
    {id:2, sym:'MSFT', base:325.80, chg:-0.83, bull:false, data:spark(30,328,4)},
  ];

  let BM_BASE_STOCKS = {
    GS:   [+2.4, -1.6, +1.6],
    HSBC: [+1.8, -2.1, +0.9],
    BARC: [+3.1, -0.7, +2.2],
  };

  let investData = { day: spark(12,9000,400), week: spark(12,9500,600), month: spark(12,10000,800) };
  let activePeriod = 'week';

  /* ── Render Stock Table ── */
  function renderTable() {
    const tbody = document.getElementById('mh-stock-tbody');
    if (!tbody) return;
    tbody.innerHTML = STOCKS_TABLE.map((s, i) => `
      <tr>
        <td class="st-num">${i+1}</td>
        <td style="font-weight:600">${s.sym}</td>
        <td>$${s.price.toFixed(2)}</td>
        <td class="st-chg ${s.bull?'pos':'neg'}">${s.chg>=0?'+':''}${s.chg.toFixed(2)}%</td>
      </tr>
    `).join('');
  }

  let hoverStates = {};

  /* ── Draw Line Chart (generic) ── */
  function drawLine(canvas, data, color, filled, isMain = false) {
    if (!canvas) return;
    const parent = canvas.parentElement;
    canvas.width  = parent.offsetWidth  || 300;
    canvas.height = parent.offsetHeight || 100;
    const ctx = canvas.getContext('2d');
    const W = canvas.width, H = canvas.height;
    ctx.clearRect(0,0,W,H);
    if (data.length < 2) return;
    const mn = Math.min(...data), mx = Math.max(...data), rng = mx - mn || 1;
    const pts = data.map((v, i) => ({
      x: (i / (data.length-1)) * W,
      y: H - ((v - mn) / rng) * (H * 0.85) - H*0.05
    }));

    // Draw area fill
    if (filled) {
      const grad = ctx.createLinearGradient(0,0,0,H);
      grad.addColorStop(0, color + '44');
      grad.addColorStop(1, color + '00');
      ctx.beginPath();
      pts.forEach((p,i) => i===0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y));
      ctx.lineTo(W, H); ctx.lineTo(0, H); ctx.closePath();
      ctx.fillStyle = grad; ctx.fill();
    }

    // Draw line
    ctx.beginPath();
    pts.forEach((p,i) => i===0 ? ctx.moveTo(p.x, p.y) : ctx.lineTo(p.x, p.y));
    ctx.strokeStyle = color; ctx.lineWidth = 2; ctx.stroke();

    // Hover Tooltip
    if (canvas.id && hoverStates[canvas.id]) {
      const hx = hoverStates[canvas.id].x;
      // Find closest point
      let closest = pts[0], minDist = Math.abs(pts[0].x - hx), idx = 0;
      pts.forEach((p, i) => {
        let dist = Math.abs(p.x - hx);
        if (dist < minDist) { minDist = dist; closest = p; idx = i; }
      });

      // Draw dashed line
      ctx.setLineDash([3,3]);
      ctx.beginPath(); ctx.moveTo(closest.x, 0); ctx.lineTo(closest.x, H);
      ctx.strokeStyle = 'rgba(255,255,255,0.3)'; ctx.lineWidth = 1; ctx.stroke();
      ctx.setLineDash([]);
      
      // Draw tooltip box
      const label = '$' + data[idx].toFixed(2);
      ctx.fillStyle = 'rgba(40,40,80,0.95)';
      const bw = 72, bh = 22;
      let bx = closest.x;
      if (bx < bw/2) bx = bw/2;
      if (bx > W - bw/2) bx = W - bw/2;
      
      ctx.beginPath(); ctx.roundRect(bx - bw/2, closest.y - bh - 8, bw, bh, 4); ctx.fill();
      ctx.fillStyle = '#fff'; ctx.font = 'bold 10px Inter,sans-serif';
      ctx.textAlign = 'center'; ctx.fillText(label, bx, closest.y - 12); ctx.textAlign = 'left';
      
      // Dot on line
      ctx.beginPath(); ctx.arc(closest.x, closest.y, 4, 0, Math.PI*2);
      ctx.fillStyle = '#fff'; ctx.fill();
      ctx.strokeStyle = color; ctx.lineWidth = 2; ctx.stroke();
    }

    // Month labels (only for main chart)
    if (isMain) {
      const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      ctx.fillStyle = 'rgba(255,255,255,0.3)'; ctx.font = '9px Inter,sans-serif';
      data.forEach((_, i) => {
        if (i % 2 === 0) ctx.fillText(months[i] || '', pts[i].x, H - 2);
      });
    }
  }

  function setupHover(canvasId) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    canvas.addEventListener('mousemove', (e) => {
      const rect = canvas.getBoundingClientRect();
      hoverStates[canvasId] = { x: e.clientX - rect.left };
      if (canvasId === 'mh-invest-chart') drawInvestChart();
      else drawMiniCharts();
    });
    canvas.addEventListener('mouseleave', () => {
      hoverStates[canvasId] = null;
      if (canvasId === 'mh-invest-chart') drawInvestChart();
      else drawMiniCharts();
    });
  }

  /* ── Main investment chart ── */
  function drawInvestChart() {
    const canvas = document.getElementById('mh-invest-chart');
    drawLine(canvas, investData[activePeriod], '#e040fb', true, true);
  }

  window.switchPeriod = function(period, btn) {
    activePeriod = period;
    document.querySelectorAll('.mh-tabs .mh-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    drawInvestChart();
  };

  /* ── Mini stock charts ── */
  function drawMiniCharts() {
    MINI_STOCKS.forEach(s => {
      const canvas = document.getElementById('ms-chart-' + s.id);
      const color = s.bull ? '#00e676' : '#ff4b6b';
      drawLine(canvas, s.data, color, true);
    });
  }

  /* ── Update live prices ── */
  function updateLivePrices() {
    // Update stock table
    STOCKS_TABLE.forEach(s => {
      s.price += (Math.random() - 0.495) * s.price * 0.003;
      s.chg += (Math.random() - 0.5) * 0.1;
      s.bull = s.chg >= 0;
      s.data.push(s.price);
      if (s.data.length > 30) s.data.shift();
    });

    // Update mini stocks
    MINI_STOCKS.forEach(s => {
      s.base += (Math.random() - 0.495) * s.base * 0.003;
      s.chg += (Math.random() - 0.5) * 0.08;
      s.bull = s.chg >= 0;
      s.data.push(s.base);
      if (s.data.length > 30) s.data.shift();

      const priceEl = document.getElementById('ms-price-' + s.id);
      const chgEl   = document.getElementById('ms-chg-' + s.id);
      if (priceEl) priceEl.textContent = '$' + s.base.toFixed(2);
      if (chgEl) {
        chgEl.textContent = (s.chg >= 0 ? '+' : '') + s.chg.toFixed(2) + '%';
        chgEl.className = 'ms-chg ' + (s.bull ? 'pos' : 'neg');
      }
    });

    // Update BM values with drift on the BASE array
    Object.keys(BM_BASE_STOCKS).forEach(bank => {
      BM_BASE_STOCKS[bank] = BM_BASE_STOCKS[bank].map(v => {
        const drift = (Math.random() - 0.5) * 0.2;
        return parseFloat((v + drift).toFixed(1));
      });
      // Render to DOM using current multiplier
      document.querySelectorAll(`[data-bank="${bank}"]`).forEach((el, i) => {
        const val = parseFloat((BM_BASE_STOCKS[bank][i] * bmMultipliers[bank]).toFixed(1));
        el.textContent = (val >= 0 ? '+' : '') + val + '%';
        el.className = 'bm-val ' + (val >= 0 ? 'pos' : 'neg');
      });
    });

    // Update investment total
    const totalEl = document.getElementById('mh-total-val');
    if (totalEl) {
      const currentVal = parseFloat(totalEl.textContent.replace(/[^0-9.]/g, ''));
      const newVal = currentVal + (Math.random() - 0.48) * 50;
      totalEl.textContent = '$' + newVal.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    // Redraw charts
    drawInvestChart();
    drawMiniCharts();
    renderTable();
  }

  /* ── BM tab toggle ── */
  let bmMultipliers = { 'GS': 1, 'HSBC': 1, 'BARC': 1 };
  
  window.switchBMPeriod = function(period, btn, bank) {
    btn.closest('.bm-tabs').querySelectorAll('.bm-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    
    // Simulate larger changes for Month/Year
    if (period === 'W') bmMultipliers[bank] = 1;
    if (period === 'M') bmMultipliers[bank] = 4;
    if (period === 'Y') bmMultipliers[bank] = 12;
    
    // Immediately update values to reflect new period multiplier against base
    document.querySelectorAll(`[data-bank="${bank}"]`).forEach((el, i) => {
        let newVal = parseFloat((BM_BASE_STOCKS[bank][i] * bmMultipliers[bank]).toFixed(1));
        el.textContent = (newVal >= 0 ? '+' : '') + newVal + '%';
        el.className = 'bm-val ' + (newVal >= 0 ? 'pos' : 'neg');
    });
  };

  /* ── Scroll Animation Observer ── */
  function setupScrollObserver() {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('animate-up');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });
    
    const el = document.getElementById('market-history');
    if (el) observer.observe(el);
  }

  /* ── Init ── */
  function init() {
    renderTable();
    drawInvestChart();
    drawMiniCharts();
    setupHover('mh-invest-chart');
    setupHover('ms-chart-0');
    setupHover('ms-chart-1');
    setupHover('ms-chart-2');
    setupScrollObserver();
    setInterval(updateLivePrices, 2500);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    setTimeout(init, 100);
  }
})();
</script>
