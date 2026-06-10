<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();

$user = current_user($pdo);
$current_page = 'my_tree.php';

// Count direct downline
$direct_left  = $pdo->prepare("SELECT COUNT(*) FROM users WHERE parent_id=? AND position='left'");  $direct_left->execute([$user['id']]);  $direct_left  = (int)$direct_left->fetchColumn();
$direct_right = $pdo->prepare("SELECT COUNT(*) FROM users WHERE parent_id=? AND position='right'"); $direct_right->execute([$user['id']]); $direct_right = (int)$direct_right->fetchColumn();

// Total team volume (left/right carry)
$left_carry  = (float)($user['left_carry']  ?? 0);
$right_carry = (float)($user['right_carry'] ?? 0);

// Build tree JSON for D3
$tree_json = json_encode(build_tree_node($pdo, $user['id']));

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="icon" href="../icon.jpg" type="image/jpeg">
  <title>Team Network - Infinity Growth Club</title>
  <link rel="stylesheet" href="../assets/css/infinity_dashboard.css">
  <script src="https://d3js.org/d3.v7.min.js"></script>
  <style>
    .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-top: 20px; margin-bottom: 24px; }
    .st-card { background: var(--bg2); border: 1px solid var(--border); padding: 20px; border-radius: var(--r); position: relative; overflow: hidden; }
    .st-card::before { content:''; position:absolute; top:0; left:0; width:100%; height:4px; }
    .st-card:nth-child(1)::before { background: linear-gradient(90deg, #7C3AED, #4C1D95); }
    .st-card:nth-child(2)::before { background: linear-gradient(90deg, #22D3EE, #0284C7); }
    .st-card:nth-child(3)::before { background: linear-gradient(90deg, #22C55E, #166534); }
    .st-card:nth-child(4)::before { background: linear-gradient(90deg, #F59E0B, #9A3412); }
    
    .st-lbl { font-size: .85rem; color: var(--muted); text-transform: uppercase; font-weight: 600; margin-bottom: 8px; }
    .st-val { font-size: 1.8rem; font-weight: 800; color: #fff; }
    
    .tree-wrapper { background: var(--bg2); border: 1px solid var(--border); border-radius: var(--r); overflow: hidden; position: relative; }
    .tree-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,.05); display: flex; justify-content: space-between; align-items: center; }
    .tree-btns button { background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.1); color: #fff; padding: 8px 16px; border-radius: 8px; font-size: .85rem; cursor: pointer; transition: .3s; margin-left: 10px; }
    .tree-btns button:hover { background: rgba(124,58,237,.2); border-color: rgba(124,58,237,.5); }
    
    .link { fill: none; stroke: rgba(255,255,255,.15); stroke-width: 2px; }
    .node circle { stroke-width: 2.5px; transition: .3s; }
    .node:hover circle { transform: scale(1.1); box-shadow: 0 0 10px rgba(124,58,237,.5); }
    .node text { font-family: 'Inter', sans-serif; }
    
    .legend { display: flex; gap: 20px; padding: 16px 20px; background: rgba(0,0,0,.2); border-bottom: 1px solid rgba(255,255,255,.05); font-size: .8rem; color: var(--muted); }
    .lg-item { display: flex; align-items: center; gap: 8px; color: var(--text); }
    .lg-dot { width: 12px; height: 12px; border-radius: 50%; }
    
    @media(max-width:900px){ .stat-grid { grid-template-columns: repeat(2, 1fr); } }
    @media(max-width:600px){ .stat-grid { grid-template-columns: 1fr; } .tree-header { flex-direction: column; gap: 15px; } .legend { flex-wrap: wrap; } }
  </style>
</head>
<body>

<div class="app-shell">
  <?php include __DIR__ . '/partials/sidebar_infinity.php'; ?>
  
  <main class="app-main">
    <header class="app-header">
      <div class="head-left">
        <button class="hamburger" id="menuBtn" onclick="toggleSidebar()">
          <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
        <h2 style="font-size:1.2rem; font-weight:700; font-family:'Plus Jakarta Sans',sans-serif;">Team Network</h2>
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
      
      <div class="stat-grid fade-up">
        <div class="st-card">
          <div class="st-lbl">Left Direct</div>
          <div class="st-val"><?= $direct_left ?></div>
        </div>
        <div class="st-card">
          <div class="st-lbl">Right Direct</div>
          <div class="st-val"><?= $direct_right ?></div>
        </div>
        <div class="st-card">
          <div class="st-lbl">Left Carry ($)</div>
          <div class="st-val">$<?= number_format((float)$user['left_carry'], 2) ?></div>
        </div>
        <div class="st-card">
          <div class="st-lbl">Right Carry ($)</div>
          <div class="st-val">$<?= number_format((float)$user['right_carry'], 2) ?></div>
        </div>
      </div>

      <div class="tree-wrapper fade-up d1">
        <div class="tree-header">
          <h3 style="font-family:'Plus Jakarta Sans',sans-serif; margin:0; color:var(--text);">Binary Network Visualizer</h3>
          <div class="tree-btns">
            <button onclick="resetZoom()">🔍 Reset Zoom</button>
            <button onclick="expandAll()">➕ Expand All</button>
          </div>
        </div>
        
        <div class="legend">
          <div class="lg-item"><div class="lg-dot" style="background:#0F172A; border:2px solid #22D3EE;"></div> You (Root)</div>
          <div class="lg-item"><div class="lg-dot" style="background:#0F172A; border:2px solid #22C55E;"></div> Active</div>
          <div class="lg-item"><div class="lg-dot" style="background:#0F172A; border:2px solid #64748B;"></div> Inactive</div>
        </div>
        
        <div id="tree-container" style="width:100%; height:550px; overflow:hidden; background:rgba(0,0,0,.15); cursor:grab;">
          <svg id="tree-svg" style="width:100%; height:100%;"></svg>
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


// D3 Logic
const treeData = <?= $tree_json ?>;
const currentUserId = <?= (int)$user['id'] ?>;

let svg, g, zoom, treeLayout, root;

function initTree() {
  const container = document.getElementById('tree-container');
  const W = container.clientWidth;
  const H = container.clientHeight;

  svg = d3.select('#tree-svg').attr('width', W).attr('height', H);

  zoom = d3.zoom().scaleExtent([0.3, 3]).on('zoom', e => g.attr('transform', e.transform));
  svg.call(zoom);
  
  g = svg.append('g').attr('transform', `translate(${W/2}, 60)`);

  treeLayout = d3.tree().nodeSize([90, 100]);
  root = d3.hierarchy(treeData || { name: 'Empty', status: 'inactive', children: [] });
  root.x0 = 0; root.y0 = 0;

  update(root);
}

let i = 0;
function update(source) {
  const nodes = treeLayout(root);
  const descendants = nodes.descendants();
  const links = nodes.links();

  // Links
  const link = g.selectAll('.link').data(links, d => d.target.data.id);
  link.enter().append('path')
    .attr('class', 'link')
    .attr('d', d3.linkVertical().x(d=>d.x).y(d=>d.y));
  link.transition().duration(400).attr('d', d3.linkVertical().x(d=>d.x).y(d=>d.y));
  link.exit().remove();

  // Nodes
  const node = g.selectAll('.node').data(descendants, d => d.data.id || (d.id = ++i));

  const nodeEnter = node.enter().append('g')
    .attr('class', 'node')
    .attr('transform', `translate(${source.x0||0},${source.y0||0})`)
    .style('cursor', 'pointer')
    .on('click', (_, d) => { d.children ? (d._children=d.children, d.children=null) : (d.children=d._children, d._children=null); update(d); });

  nodeEnter.append('circle').attr('r', 22)
    .style('fill', '#0F172A')
    .style('stroke', d => d.data.id === currentUserId ? '#22D3EE' : (d.data.status==='active' ? '#22C55E' : '#64748B'));

  nodeEnter.append('text').attr('dy','0.35em').attr('text-anchor','middle')
    .style('font-size','10px').style('fill', d => d.data.id === currentUserId ? '#22D3EE' : '#fff')
    .style('font-weight', '600')
    .text(d => (d.data.name||'').slice(0,6));

  nodeEnter.append('text').attr('dy','2.6em').attr('text-anchor','middle')
    .style('font-size','9px').style('fill','#94A3B8')
    .text(d => parseFloat(d.data.invested) > 0 ? '$' + parseFloat(d.data.invested).toLocaleString('en-US') : '');

  node.merge(nodeEnter).transition().duration(400).attr('transform', d => `translate(${d.x},${d.y})`);
  node.exit().remove();

  descendants.forEach(d => { d.x0 = d.x; d.y0 = d.y; });
}

function resetZoom() { svg.transition().call(zoom.transform, d3.zoomIdentity.translate(document.getElementById('tree-container').clientWidth/2, 60)); }
function expandAll() { root.descendants().forEach(d => { if (d._children) { d.children = d._children; d._children = null; } }); update(root); }

if(treeData) {
    // delay init slightly to ensure container is rendered
    setTimeout(initTree, 100);
}
window.addEventListener('resize', () => { document.querySelector('#tree-svg').setAttribute('width', document.getElementById('tree-container').clientWidth); });
</script>
</body>
</html>







