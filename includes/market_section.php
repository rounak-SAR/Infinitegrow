<?php // market_section.php ?>
<style>
@media (min-width:769px){ .landing-page .hero { animation: bgWave 22s linear infinite !important; } }
@keyframes bgWave { 0%{background-position:110% center!important;} 100%{background-position:-10% center!important;} }
#globe-lights { position:absolute;bottom:-20%;left:0;right:0;height:70%;background:radial-gradient(ellipse at center bottom,rgba(255,180,100,0.2) 0%,transparent 60%);animation:globePulse 4s ease-in-out infinite;pointer-events:none;z-index:2; }
@keyframes globePulse { 0%,100%{opacity:0.3;} 50%{opacity:1;} }
#market-section { position:relative;padding:80px 20px 140px;text-align:center;overflow:hidden;background:#06000d;z-index:10; }
#market-bg-orbs { position:absolute;inset:0;pointer-events:none;overflow:hidden;z-index:0; }
#market-bg-orbs .oa,
#market-bg-orbs .ob,
#market-bg-orbs .oc {
  position:absolute;
  border-radius:50%;
  opacity:.6;
  filter:blur(200px);
  transform:translateZ(0);
}
#market-bg-orbs .oa { top:15%;left:8%;width:46vw;height:46vw;max-width:620px;max-height:620px;background:linear-gradient(180deg,#FF009D 0%,#FFFFFF 100%); }
#market-bg-orbs .ob { top:11%;right:4%;width:44vw;height:44vw;max-width:600px;max-height:600px;background:linear-gradient(180deg,#B6349A 0%,#FFFFFF 100%); }
#market-bg-orbs .oc { bottom:1%;left:30%;width:52vw;height:52vw;max-width:760px;max-height:760px;background:linear-gradient(246.47deg,#FFFFFF 11.81%,#4C0AD0 65.17%);opacity:.44; }
#laptop-wrap { position:relative;display:block;margin:0 auto;width:100%;max-width:980px; isolation:isolate; }
#laptop-wrap::before,
#laptop-wrap::after {
  content:'';
  position:absolute;
  pointer-events:none;
  border-radius:50%;
  z-index:0;
  filter:blur(150px);
}
#laptop-wrap::before { width:58%;height:62%;left:-5%;top:9%;background:linear-gradient(180deg,#FF009D 0%,#FFFFFF 100%);opacity:.5; }
#laptop-wrap::after { width:58%;height:60%;right:-4%;top:0;background:linear-gradient(246.47deg,#FFFFFF 11.81%,#4C0AD0 65.17%);opacity:.48; }
#laptop-wrap > img { width:100%;display:block;position:relative;z-index:1; }
#sim-screen { position:absolute;top:4.4%;left:10%;width:80.2%;height:83%;z-index:2;border-radius:9px;overflow:hidden; }
#sim-screen canvas { width:100%;height:100%;display:block; }
#explore-btn-wrap { margin-top:32px;text-align:center; }
.btn-ef { display:inline-block;padding:14px 44px;background:#fff;color:#111;font-family:'Poppins',sans-serif;font-weight:700;font-size:.95rem;letter-spacing:.12em;text-transform:uppercase;border-radius:50px;text-decoration:none;transition:all .25s ease;box-shadow:0 4px 24px rgba(255,255,255,.12); }
.btn-ef:hover { background:#f0f0f0;transform:translateY(-2px);color:#111; }
@media (max-width:768px){
  #market-section { padding:60px 16px 90px; }
  #market-bg-orbs .oa { width:80vw;height:80vw;left:-30%;top:22%; }
  #market-bg-orbs .ob { width:82vw;height:82vw;right:-35%;top:18%; }
  #market-bg-orbs .oc { width:92vw;height:92vw;left:5%;bottom:5%; }
  #laptop-wrap::before,
  #laptop-wrap::after { filter:blur(52px); }
}
</style>

<section id="market-section">
  <div id="market-bg-orbs"><div class="oa"></div><div class="ob"></div><div class="oc"></div></div>
  <div class="container" style="position:relative;z-index:2;">
    <h2 style="font-size:clamp(2rem,4vw,3.4rem);font-weight:700;color:#ECECEC;margin-bottom:12px;font-family:'Poppins',sans-serif;">Where The World Does Market</h2>
    <p style="color:rgba(255,255,255,.75);font-size:1.1rem;margin-bottom:48px;">Join 100 million traders and investors taking the future into their own hands.</p>
    <div id="laptop-wrap">
      <img src="<?= defined('BASE_URL') ? BASE_URL : '/Infinitegrow' ?>/laptop.png" alt="InfiniteGrow Trading Platform">
      <div id="sim-screen"><canvas id="tc"></canvas></div>
    </div>
    <div id="explore-btn-wrap"><a href="#how-it-works" class="btn-ef">EXPLORE FEATURES</a></div>
  </div>
</section>

<script>
/* Globe glow */
(function(){const h=document.querySelector('.landing-page .hero');if(!h)return;const d=document.createElement('div');d.id='globe-lights';h.appendChild(d);})();

/* Trading Simulation */
(function(){
const wrap=document.getElementById('sim-screen');
const canvas=document.getElementById('tc');
if(!canvas||!wrap)return;
const ctx=canvas.getContext('2d');

function resize(){
    canvas.width=wrap.clientWidth||980;
    canvas.height=wrap.clientHeight||560;
  }
  resize();
  window.addEventListener('resize',()=>{resize();});
  /* Also resize once laptop image loads in case dimensions weren't ready */
  document.getElementById('laptop-img') && document.getElementById('laptop-img').addEventListener('load',resize);
  setTimeout(resize,200);

/* ── Data ── */
function spark(n,base,vol){let v=base;return Array.from({length:n},()=>{v+=((Math.random()-.49)*vol);return Math.max(v,1);});}
const STOCKS=[
  {sym:'AAPL',name:'Apple Inc.',icon:'🍎',price:174.20,chg:+1.24,bull:true, data:spark(40,170,3)},
  {sym:'TSLA',name:'Tesla Inc.',icon:'⚡',price:202.50,chg:+2.41,bull:true, data:spark(40,198,5)},
  {sym:'MSFT',name:'Microsoft',icon:'🪟',price:325.80,chg:-0.83,bull:false,data:spark(40,328,4)},
  {sym:'BTC', name:'Bitcoin',  icon:'₿',price:64120, chg:+4.10,bull:true, data:spark(40,63000,800)},
  {sym:'NVDA',name:'Nvidia',   icon:'🟢',price:486.00,chg:+3.21,bull:true, data:spark(40,480,8)},
  {sym:'AMZN',name:'Amazon',   icon:'📦',price:178.90,chg:-1.10,bull:false,data:spark(40,180,3)},
];
/* live drift */
setInterval(()=>{ STOCKS.forEach(s=>{ s.price+=(Math.random()-.495)*s.price*.002; s.data.push(s.price); if(s.data.length>60)s.data.shift(); }); },1200);

/* ── Cursor ── */
let cx=50,cy=50,tx=50,ty=50;
function lerp(a,b,t){return a+(b-a)*t;}
function animCursor(){cx=lerp(cx,tx,.08);cy=lerp(cy,ty,.08);requestAnimationFrame(animCursor);}
animCursor();
let clicks=[],ripples=[];
function moveTo(px,py,dur=800){return new Promise(r=>{tx=px;ty=py;setTimeout(r,dur);});}
function clickAt(px,py){tx=px;ty=py;ripples.push({x:px,y:py,r:0,o:1});return new Promise(r=>setTimeout(r,300));}
function wait(ms){return new Promise(r=>setTimeout(r,ms));}

/* ── State ── */
let tab='dash'; // dash|stock|chart
let typedSearch='';
let showDrop=false;
let selectedStock=null;
let toastMsg='';let toastTimer=0;

/* ── Draw helpers ── */
function roundRect(x,y,w,h,r,fill,stroke){
  ctx.beginPath();ctx.roundRect(x,y,w,h,r);
  if(fill){ctx.fillStyle=fill;ctx.fill();}
  if(stroke){ctx.strokeStyle=stroke;ctx.lineWidth=1;ctx.stroke();}
}
function txt(t,x,y,size,col,bold=false,align='left'){
  ctx.font=(bold?'bold ':'')+size+'px Inter,sans-serif';
  ctx.fillStyle=col;ctx.textAlign=align;ctx.fillText(t,x,y);ctx.textAlign='left';
}
function sparkLine(data,x,y,w,h,col){
  if(data.length<2)return;
  const mn=Math.min(...data),mx=Math.max(...data),rng=mx-mn||1;
  const grd=ctx.createLinearGradient(x,y,x,y+h);
  grd.addColorStop(0,col.replace('rgb','rgba').replace(')',',0.25)'));
  grd.addColorStop(1,col.replace('rgb','rgba').replace(')',',0)'));
  ctx.beginPath();
  data.forEach((v,i)=>{const px=x+i*(w/(data.length-1)),py=y+h-((v-mn)/rng)*h;i===0?ctx.moveTo(px,py):ctx.lineTo(px,py);});
  ctx.lineTo(x+w,y+h);ctx.lineTo(x,y+h);ctx.closePath();ctx.fillStyle=grd;ctx.fill();
  ctx.beginPath();
  data.forEach((v,i)=>{const px=x+i*(w/(data.length-1)),py=y+h-((v-mn)/rng)*h;i===0?ctx.moveTo(px,py):ctx.lineTo(px,py);});
  ctx.strokeStyle=col;ctx.lineWidth=1.5;ctx.stroke();
}

/* ── Main draw ── */
function draw(){
  const W=canvas.width,H=canvas.height;
  if(!W||!H){requestAnimationFrame(draw);return;}
  ctx.clearRect(0,0,W,H);

  /* BG */
  roundRect(0,0,W,H,0,'#0d1117');

  /* Sidebar */
  const SB=W*0.22;
  const SW=W-SB;
  roundRect(0,0,SB,H,0,'#161b27');
  ctx.fillStyle='#E9A84C';ctx.font='bold '+H*.032+'px Poppins,sans-serif';
  ctx.fillText('◈ InfiniteGrow',SB*.06,H*.075);

  const navs=[{lbl:'Dashboard',t:'dash'},{lbl:'Stock',t:'stock'},{lbl:'Wallet',t:'wallet'},{lbl:'Favourites',t:'fav'},{lbl:'Our Community',t:'comm'},{lbl:'Profile',t:'prof'},{lbl:'Logout',t:'out'}];
  navs.forEach((n,i)=>{
    const ny=H*(0.14+i*.1),nh=H*.08;
    const active=tab===n.t||(tab==='chart'&&n.t==='stock');
    if(active){roundRect(2,ny,SB-4,nh,4,'#1e2a45');}
    txt((active?'› ':'')+n.lbl,SB*.1,ny+nh*.62,H*.025,active?'#4d9fff':'#667799',active);
  });

  /* Topbar */
  roundRect(SB,0,SW,H*.1,'#1a2035');
  ctx.strokeStyle='#1e2538';ctx.lineWidth=1;ctx.beginPath();ctx.moveTo(SB,H*.1);ctx.lineTo(W,H*.1);ctx.stroke();
  /* Search box */
  const sx=SB+15,sw=(SW)*.42,sy=H*.022,sh=H*.058;
  roundRect(sx,sy,sw,sh,6,showDrop?'#0f1117':'#0d1117',showDrop?'#4d9fff':'#2a3550');
  txt('🔍  '+(typedSearch||'Search stocks...')+(showDrop?'|':''),sx+10,sy+sh*.68,H*.022,typedSearch?'#fff':'#445577');
  /* User */
  roundRect(W-130,H*.02,120,H*.06,20,'#1e2a45');
  txt('👤  John Marker',W-120,H*.068,H*.02,'#ccc');

  /* === DASHBOARD VIEW === */
  if(tab==='dash'){
    txt('Dashboard',SB+20,H*.17,H*.04,'#fff',true);
    txt('Welcome back, John  •  '+new Date().toLocaleDateString('en-GB'),SB+20,H*.22,H*.022,'#556688');
    /* Stats row */
    const stats=[{l:'Portfolio',v:'$12,480'},{l:'Today P&L',v:'+$204'},{l:'Open Positions',v:'5'},{l:'Win Rate',v:'68%'}];
    const sw2=(SW-60)/4;
    stats.forEach((s,i)=>{
      const sx2=SB+15+i*(sw2+12),sy2=H*.25;
      roundRect(sx2,sy2,sw2,H*.13,8,'#1a2035','#1e2538');
      txt(s.l,sx2+12,sy2+H*.05,H*.02,'#667799');
      txt(s.v,sx2+12,sy2+H*.105,H*.034,i===1?'#00c48c':'#fff',true);
    });
    /* Watchlist */
    txt('Watchlist',SB+20,H*.435,H*.032,'#fff',true);
    txt('Live updates',SB+20,H*.465,H*.02,'#445577');
    /* Headers */
    txt('Symbol',SB+20,H*.5,H*.02,'#445577',true);
    txt('Price',SB+SW*.22,H*.5,H*.02,'#445577',true);
    txt('Change',SB+SW*.4,H*.5,H*.02,'#445577',true);
    txt('Chart',SB+SW*.6,H*.5,H*.02,'#445577',true);
    txt('Action',SB+SW*.82,H*.5,H*.02,'#445577',true);
    STOCKS.slice(0,4).forEach((s,i)=>{
      const ry=H*(.52+i*.118);
      if(i%2===0){roundRect(SB,ry-H*.025,SW,H*.1,0,'rgba(26,32,53,0.4)');}
      ctx.beginPath();ctx.arc(SB+SW*.04,ry+H*.02,H*.016,0,Math.PI*2);
      ctx.fillStyle=s.bull?'#00c48c':'#ff4466';ctx.fill();
      txt(s.sym,SB+SW*.08,ry+H*.028,H*.026,'#cce0ff',true);
      txt(s.name,SB+SW*.18,ry+H*.028,H*.018,'#667799');
      txt('$'+s.price.toFixed(2),SB+SW*.22,ry+H*.028,H*.026,'#e0e8ff');
      txt((s.chg>=0?'+':'')+s.chg.toFixed(2)+'%',SB+SW*.4,ry+H*.028,H*.024,s.bull?'#00c48c':'#ff4466',true);
      sparkLine(s.data.slice(-20),SB+SW*.58,ry-H*.02,SW*.2,H*.075,s.bull?'rgb(0,196,140)':'rgb(255,68,102)');
      roundRect(SB+SW*.83,ry-H*.018,SW*.1,H*.065,4,'#4d9fff');
      txt('Buy',SB+SW*.853,ry+H*.026,H*.022,'#fff',true);
    });
  }

  /* === STOCK VIEW === */
  else if(tab==='stock'){
    txt('Stock Market',SB+20,H*.17,H*.04,'#fff',true);
    txt('Explore all instruments',SB+20,H*.21,H*.022,'#556688');
    /* category tabs */
    ['All','Stocks','Crypto','Forex','ETF'].forEach((t,i)=>{
      const tx2=SB+20+i*90,th=H*.045;
      roundRect(tx2,H*.23,80,th,20,i===0?'#4d9fff':'#1a2035',i===0?'':'#2a3550');
      txt(t,tx2+40,H*.261,H*.022,i===0?'#fff':'#667799',false,'center');
    });
    /* All stocks grid */
    const cols=['Symbol','Company','Price','24h Change','Chart','Trade'];
    const cxs=[.03,.18,.35,.5,.65,.86];
    cols.forEach((c,i)=>txt(c,SB+SW*cxs[i],H*.33,H*.02,'#445577',true));
    STOCKS.forEach((s,i)=>{
      const ry=H*(.36+i*.1);
      if(i%2===0){roundRect(SB,ry-H*.02,SW,H*.09,0,'rgba(26,32,53,0.4)');}
      ctx.font='bold '+H*.028+'px sans-serif';ctx.fillText(s.icon,SB+SW*.03+2,ry+H*.026);
      txt(s.sym,SB+SW*.08,ry+H*.028,H*.026,'#cce0ff',true);
      txt(s.name,SB+SW*.18,ry+H*.028,H*.02,'#667799');
      txt('$'+s.price.toFixed(2),SB+SW*.35,ry+H*.028,H*.026,'#e0e8ff');
      txt((s.chg>=0?'+':'')+s.chg.toFixed(2)+'%',SB+SW*.5,ry+H*.028,H*.024,s.bull?'#00c48c':'#ff4466',true);
      sparkLine(s.data.slice(-15),SB+SW*.65,ry-H*.01,SW*.18,H*.065,s.bull?'rgb(0,196,140)':'rgb(255,68,102)');
      roundRect(SB+SW*.87,ry-H*.015,SW*.1,H*.06,4,s.bull?'#00c48c':'#ff4466');
      txt('Trade',SB+SW*.892,ry+H*.023,H*.02,'#fff',true);
    });
    /* Dropdown */
    if(showDrop&&typedSearch){
      roundRect(sx,sy+sh,sw,H*.2,6,'#1a2035','#334466');
      const res=STOCKS.filter(s=>s.sym.startsWith(typedSearch.toUpperCase())||s.name.toLowerCase().includes(typedSearch.toLowerCase()));
      if(!res.length)txt('No results',sx+15,sy+sh+H*.06,H*.022,'#667799');
      res.slice(0,3).forEach((r,i)=>{
        if(i===0)roundRect(sx+2,sy+sh+H*.01,sw-4,H*.06,4,'rgba(77,159,255,.12)');
        txt(r.icon+' '+r.sym,sx+15,sy+sh+H*.055+i*H*.065,H*.024,'#4d9fff',true);
        txt(r.name,sx+80,sy+sh+H*.055+i*H*.065,H*.02,'#667799');
        txt('$'+r.price.toFixed(2),sx+sw-70,sy+sh+H*.055+i*H*.065,H*.022,'#fff');
      });
    }
  }

  /* === CHART VIEW === */
  else if(tab==='chart'&&selectedStock){
    const s=selectedStock;
    txt(s.sym+' / USD',SB+20,H*.17,H*.04,'#fff',true);
    txt((s.chg>=0?'▲ +':'▼ ')+s.chg.toFixed(2)+'%  •  Live',SB+20,H*.215,H*.024,s.bull?'#00c48c':'#ff4466');
    txt('$'+s.price.toFixed(2),SB+20,H*.268,H*.046,'#fff',true);
    /* Chart area */
    const cx2=SB+15,cy2=H*.29,cw=W-SB-30,ch=H*.48;
    roundRect(cx2,cy2,cw,ch,8,'#0f1419','#1e2538');
    sparkLine(s.data,cx2+10,cy2+10,cw-20,ch-20,s.bull?'rgb(77,159,255)':'rgb(255,100,100)');
    /* Price tag */
    const lastY=cy2+10+(ch-20)*(1-(s.data[s.data.length-1]-Math.min(...s.data))/(Math.max(...s.data)-Math.min(...s.data)||1));
    const tagW=SW*.14;
    roundRect(W-tagW-20,lastY-12,tagW,H*.04,4,'#4d9fff');
    txt('$'+s.price.toFixed(2),W-tagW-12,lastY+H*.015,H*.02,'#fff',true);
    /* Volume */
    s.data.slice(-30).forEach((_,i)=>{
      const bh=ch*.06*(Math.random()*.6+.2),bx=cx2+10+i*(cw-20)/30,by=cy2+ch-20-bh;
      roundRect(bx,by,(cw-20)/32,bh,1,s.bull?'rgba(0,196,140,.28)':'rgba(255,68,102,.28)');
    });
    /* Time labels */
    ['9:30','10:00','10:30','11:00','11:30','12:00'].forEach((t,i)=>{
      txt(t,cx2+15+i*(cw/6),cy2+ch+H*.03,H*.018,'#445577');
    });
    /* Trade panel */
    const tpW = SB*1.2;
    const tpX = W - tpW - 20;
    roundRect(tpX,H*.78,tpW,H*.19,8,'#1a2035','#1e2538');
    txt('Place Trade',tpX+15,H*.815,H*.026,'#fff',true);
    txt('Qty:  1 lot',tpX+15,H*.855,H*.02,'#667799');
    txt('Est. cost:  $'+s.price.toFixed(2),tpX+15,H*.885,H*.02,'#667799');
    roundRect(tpX+10,H*.90,tpW-20,H*.065,6,'#00c48c');
    txt('CONFIRM BUY',tpX+(tpW/2),H*.942,H*.021,'#fff',true,'center');
    /* Toast */
    if(toastMsg&&Date.now()<toastTimer){
      roundRect(SB+15,H*.04,(W-SB-30)*.55,H*.07,6,'rgba(0,196,140,.95)');
      txt('✓  '+toastMsg,SB+25,H*.086,H*.026,'#fff',true);
    }
  }

  /* Cursor */
  const rx=cx*.01*W,ry2=cy*.01*H;
  ctx.save();ctx.shadowColor='rgba(0,0,0,.5)';ctx.shadowBlur=4;
  ctx.beginPath();ctx.moveTo(rx,ry2);ctx.lineTo(rx+6,ry2+18);ctx.lineTo(rx+10,ry2+12);ctx.lineTo(rx+16,ry2+12);ctx.closePath();
  ctx.fillStyle='#fff';ctx.fill();ctx.strokeStyle='#111';ctx.lineWidth=1.1;ctx.stroke();
  ctx.restore();
  /* Ripples */
  ripples=ripples.filter(r=>{
    ctx.beginPath();ctx.arc(r.x*.01*W,r.y*.01*H,r.r,0,Math.PI*2);
    ctx.strokeStyle=`rgba(255,255,255,${r.o})`;ctx.lineWidth=1.5;ctx.stroke();
    r.r+=2.5;r.o-=.06;return r.o>0;
  });

  requestAnimationFrame(draw);
}
draw();

/* ── Simulation timeline ── */
async function sim(){
  // 1. Start on Dashboard, move around
  tab='dash';typedSearch='';showDrop=false;
  await moveTo(65,38);
  await moveTo(90,53);await wait(500);
  await moveTo(70,63);await wait(500);
  await clickAt(90,53);await wait(600);

  // 2. Go to Stock tab
  await moveTo(10,24);await wait(400);
  await clickAt(10,24);tab='stock';await wait(800);
  await moveTo(60,55);await wait(600);

  // 3. Click search, type AAPL
  await moveTo(30,6);await wait(400);
  await clickAt(30,6);showDrop=true;typedSearch='';
  for(const ch of 'AAPL'){typedSearch+=ch;await wait(180);}
  await wait(500);

  // 4. Select AAPL from dropdown
  await moveTo(28,18);await wait(400);
  await clickAt(28,18);
  selectedStock=STOCKS[0];showDrop=false;typedSearch='';tab='chart';
  await wait(800);

  // 5. Inspect chart, hover around
  await moveTo(65,45);await wait(700);
  await moveTo(80,38);await wait(600);
  await moveTo(90,42);await wait(700);

  // 6. Click Confirm Buy
  await moveTo(79,95);await wait(500);
  await clickAt(79,95);
  toastMsg='Trade Executed — AAPL 1 lot @ $'+STOCKS[0].price.toFixed(2);
  toastTimer=Date.now()+3000;
  await wait(2500);toastMsg='';

  // 7. Back to dashboard
  await moveTo(10,14);await wait(400);
  await clickAt(10,14);tab='dash';
  await wait(1000);

  sim();
}
setTimeout(sim,800);
})();
</script>
