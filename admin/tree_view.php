<?php
// admin/tree_view.php — Global Binary Tree
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');

// Find root users (no parent) — if single root, use it; else show selector
$roots = $pdo->query("SELECT id, username FROM users WHERE parent_id IS NULL ORDER BY id ASC LIMIT 50")->fetchAll();

$selected_root = (int)($_GET['root'] ?? ($roots[0]['id'] ?? 0));
$tree_json = $selected_root ? json_encode(build_tree_node($pdo, $selected_root)) : 'null';
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tree View — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <script src="https://d3js.org/d3.v7.min.js"></script>
  <style>
    body { background: var(--bg); margin: 0; padding: 0; overflow: hidden; }
    #tree-container { width: 100vw; height: 100vh; background: var(--bg); }
    .node rect { fill: var(--navy-card); stroke: var(--text-muted); stroke-width: 1px; rx: 6; ry: 6; }
    .node.active rect { stroke: var(--emerald); stroke-width: 2px; }
    .node.root rect { stroke: var(--gold); stroke-width: 2px; }
    .node.empty rect { fill: transparent; stroke: var(--text-muted); stroke-dasharray: 4; }
    .node text { fill: var(--text); font-family: sans-serif; }
    .link { fill: none; stroke: var(--border); stroke-width: 2px; }
    .controls { position: fixed; top: 20px; right: 20px; display: flex; gap: 10px; background: var(--navy-card); padding: 10px; border-radius: 8px; border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.5); }
    .topbar-info { position: fixed; top: 20px; left: 20px; background: var(--navy-card); padding: 12px 20px; border-radius: 8px; border: 1px solid var(--border); box-shadow: 0 4px 12px rgba(0,0,0,0.5); z-index: 10; }
  </style>
</head>
<body>

<div class="topbar-info">
  <h2 style="margin:0;font-size:1.2rem;color:var(--gold)">Global Binary Tree</h2>
  <div style="font-size:0.85rem;color:var(--text-muted);margin-top:4px">Viewing Root: <strong><?= h($roots[0]['username'] ?? 'None') ?></strong></div>
</div>

<div class="controls">
  <button onclick="expandAll()" class="btn btn-outline btn-sm">📂 Expand All</button>
  <button onclick="resetZoom()" class="btn btn-outline btn-sm">🔍 Center</button>
  <button onclick="window.close()" class="btn btn-danger btn-sm">❌ Close Tab</button>
</div>

<div id="tree-container">
  <svg id="tree-svg"></svg>
</div>

<script>
const treeData = <?= $tree_json ?>;
let svg, g, zoom, treeLayout, root;
let nodeId = 0;

function initTree() {
  const container = document.getElementById('tree-container');
  const W = container.clientWidth, H = container.clientHeight;
  svg = d3.select('#tree-svg').attr('width', W).attr('height', H);
  zoom = d3.zoom().scaleExtent([0.1, 3]).on('zoom', e => g.attr('transform', e.transform));
  svg.call(zoom);
  g = svg.append('g').attr('transform', `translate(${W/2},80)`);
  
  // Card dimensions
  const nodeW = 140, nodeH = 80;
  treeLayout = d3.tree().nodeSize([nodeW + 20, nodeH + 40]);
  root = d3.hierarchy(treeData || {name:'empty', status:'empty', children:[]});
  update(root);
}

function update(source) {
  const nodeW = 140, nodeH = 80;
  const nodes = treeLayout(root);
  const desc = nodes.descendants();
  const links = nodes.links();

  g.selectAll('.link').data(links, d => d.target.data.id || d.target.id)
    .join('path', e => e.append('path').attr('class', 'link').attr('d', d3.linkVertical().x(d => d.x).y(d => d.y - nodeH/2)),
      u => u, x => x.remove())
    .transition().duration(300).attr('d', d3.linkVertical().x(d => d.x).y(d => d.y - nodeH/2));

  const node = g.selectAll('.node').data(desc, d => d.data.id || (d.id = ++nodeId));
  const enter = node.enter().append('g')
    .attr('class', d => 'node ' + (d.depth === 0 ? 'root' : d.data.status))
    .attr('transform', `translate(${source.x0 || 0},${source.y0 || 0})`)
    .style('cursor', d => d.data.status === 'empty' ? 'default' : 'pointer')
    .on('click', (_, d) => {
        if(d.data.status === 'empty') return;
        if(d.children) { d._children = d.children; d.children = null; } 
        else { d.children = d._children; d._children = null; } 
        update(d); 
    });

  // Background rect
  enter.append('rect')
    .attr('x', -nodeW/2).attr('y', -nodeH/2)
    .attr('width', nodeW).attr('height', nodeH);

  // Content
  enter.each(function(d) {
    const el = d3.select(this);
    if (d.data.status === 'empty') {
      el.append('text').attr('dy', '0.3em').attr('text-anchor', 'middle')
        .style('font-size', '12px').style('fill', 'var(--text-muted)')
        .text(d.data.name);
    } else {
      // Username
      el.append('text').attr('y', -20).attr('text-anchor', 'middle')
        .style('font-size', '12px').style('font-weight', 'bold')
        .style('fill', d.depth === 0 ? 'var(--gold)' : 'var(--emerald)')
        .text(d.data.name);
      
      // Full Name
      el.append('text').attr('y', -5).attr('text-anchor', 'middle')
        .style('font-size', '10px').style('fill', 'var(--text)')
        .text((d.data.fullName || '').slice(0, 18));
      
      // Total Invested
      el.append('text').attr('y', 12).attr('text-anchor', 'middle')
        .style('font-size', '11px').style('fill', 'var(--text)')
        .text(d.data.invested > 0 ? '₹' + parseInt(d.data.invested).toLocaleString('en-IN') : 'Inactive');

      // L/R Stats line
      el.append('text').attr('y', 28).attr('text-anchor', 'middle')
        .style('font-size', '9px').style('fill', 'var(--text-muted)')
        .text(`L: ${d.data.leftC} | R: ${d.data.rightC}`);
    }
  });

  node.merge(enter).transition().duration(300).attr('transform', d => `translate(${d.x},${d.y})`);
  node.exit().remove();
  desc.forEach(d => { d.x0 = d.x; d.y0 = d.y; });
}

function resetZoom() { svg.transition().call(zoom.transform, d3.zoomIdentity.translate(document.getElementById('tree-container').clientWidth/2, 80)); }
function expandAll() { root.descendants().forEach(d => { if(d._children){ d.children = d._children; d._children = null; } }); update(root); }

if (treeData) initTree();
</script>
</body>
</html>
