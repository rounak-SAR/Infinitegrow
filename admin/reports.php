<?php
// admin/reports.php — Income & Platform Reports
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name    = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$pending_deps = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds  = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();

// Date filter
$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');
$type = $_GET['type'] ?? 'all';

// Summary stats for period
$dep_total  = (float)$pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='approved' AND DATE(approved_at) BETWEEN ? AND ?")->execute([$from,$to]) ? $pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='approved' AND DATE(approved_at) BETWEEN '$from' AND '$to'")->fetchColumn() : 0;
$comm_total = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE DATE(created_at) BETWEEN '$from' AND '$to'")->fetchColumn();
$ref_total  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE type='referral' AND DATE(created_at) BETWEEN '$from' AND '$to'")->fetchColumn();
$bin_total  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE type='binary' AND DATE(created_at) BETWEEN '$from' AND '$to'")->fetchColumn();
$wd_total   = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM withdrawals WHERE status='approved' AND DATE(processed_at) BETWEEN '$from' AND '$to'")->fetchColumn();
$new_users  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE DATE(created_at) BETWEEN '$from' AND '$to'")->fetchColumn();

// Commission records
$where_c = "WHERE DATE(c.created_at) BETWEEN '$from' AND '$to'";
if ($type === 'referral') $where_c .= " AND c.type='referral'";
if ($type === 'binary')   $where_c .= " AND c.type='binary'";

$commissions = $pdo->query("
    SELECT c.*, u.username, s.username AS source_user
    FROM commissions c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN users s ON c.from_user_id = s.id
    $where_c
    ORDER BY c.created_at DESC LIMIT 200
")->fetchAll();

$page_title = 'Income Reports';
$page_sub   = "Filtered: $from to $to";

if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    $filename = "Income_Report_{$from}_to_{$to}.csv";
    header("Content-Type: text/csv");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    $out = fopen('php://output', 'w');
    // Write summary
    fputcsv($out, ['INCOME REPORT', "Period: $from to $to", 'Generated: ' . date('Y-m-d H:i:s')]);
    fputcsv($out, []);
    fputcsv($out, ['KEY PERFORMANCE INDICATORS']);
    fputcsv($out, ['Deposits (Period)', 'Referral Commissions', 'Binary Commissions', 'Total Paid Out', 'Withdrawals Processed', 'New Members']);
    fputcsv($out, [$dep_total, $ref_total, $bin_total, $comm_total, $wd_total, $new_users]);
    fputcsv($out, []);
    fputcsv($out, ['COMMISSION LEDGER']);
    fputcsv($out, ['#', 'Earner', 'Type', 'Amount', 'Source Member', 'Deposit Ref', 'Date']);
    foreach ($commissions as $c) {
        $type = $c['type'] === 'referral' ? 'Referral' : 'Binary';
        fputcsv($out, [$c['id'], $c['username'], $type, $c['amount'], $c['source_user'] ?? '—', $c['deposit_id'] ?? '—', date('Y-m-d H:i', strtotime($c['created_at']))]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reports — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <!-- Date Filter -->
      <div class="card" style="margin-bottom:24px">
        <form method="GET" class="filter-bar" style="margin:0; display:flex; align-items:flex-end; gap:16px;">
          <div>
            <label class="form-label">From Date</label>
            <input type="date" name="from" class="form-control" value="<?= h($from) ?>">
          </div>
          <div>
            <label class="form-label">To Date</label>
            <input type="date" name="to" class="form-control" value="<?= h($to) ?>">
          </div>
          <div>
            <label class="form-label">Commission Type</label>
            <select name="type" class="form-control">
              <option value="all"      <?= $type==='all'?'selected':'' ?>>All Types</option>
              <option value="referral" <?= $type==='referral'?'selected':'' ?>>🤝 Referral Only</option>
              <option value="binary"   <?= $type==='binary'?'selected':'' ?>>🌳 Binary Only</option>
            </select>
          </div>
          <div><button type="submit" class="btn btn-gold">🔍 Filter</button></div>
          <div style="margin-left:auto; display:flex; gap:10px;">
            <a href="?export=excel&from=<?= urlencode($from) ?>&to=<?= urlencode($to) ?>&type=<?= urlencode($type) ?>" class="btn btn-emerald">📊 Export Excel</a>
            <button type="button" class="btn btn-red" onclick="generatePDF()">📄 Download PDF</button>
          </div>
        </form>
      </div>

      <div id="printable-area">
        <!-- PDF Header (Hidden normally) -->
        <div id="pdf-header" style="display:none; padding-bottom: 20px; border-bottom: 2px solid var(--border); margin-bottom: 20px;">
          <div style="display:flex; justify-content:space-between; align-items:center;">
            <div>
                <h1 style="margin:0; color:var(--text); font-family:'Poppins', sans-serif;">INCOME REPORTS</h1>
                <p style="margin:0; color:var(--text-muted); font-size:12px;">Period: <?= h($from) ?> to <?= h($to) ?> | Generated: <?= date('d M Y, H:i') ?></p>
            </div>
            <img src="<?= BASE_URL ?>/icon.jpg" style="height:50px; border-radius:8px;">
          </div>
        </div>

        <!-- Period KPIs -->
        <div class="kpi-grid" style="margin-bottom:24px">
        <div class="kpi-card k-green">
          <div class="kpi-icon">💰</div>
          <div class="kpi-label">Deposits (Period)</div>
          <div class="kpi-val"><?= fmt_inr($dep_total) ?></div>
          <div class="kpi-sub">Approved deposits</div>
        </div>
        <div class="kpi-card k-gold">
          <div class="kpi-icon">🤝</div>
          <div class="kpi-label">Referral Commissions</div>
          <div class="kpi-val"><?= fmt_inr($ref_total) ?></div>
          <div class="kpi-sub">8% of referral deposits</div>
        </div>
        <div class="kpi-card k-purple">
          <div class="kpi-icon">🌳</div>
          <div class="kpi-label">Binary Commissions</div>
          <div class="kpi-val"><?= fmt_inr($bin_total) ?></div>
          <div class="kpi-sub">1:1 matched income</div>
        </div>
        <div class="kpi-card k-blue">
          <div class="kpi-icon">📊</div>
          <div class="kpi-label">Total Paid Out</div>
          <div class="kpi-val"><?= fmt_inr($comm_total) ?></div>
          <div class="kpi-sub">All commission types</div>
        </div>
        <div class="kpi-card k-red">
          <div class="kpi-icon">💸</div>
          <div class="kpi-label">Withdrawals Processed</div>
          <div class="kpi-val"><?= fmt_inr($wd_total) ?></div>
          <div class="kpi-sub">Approved withdrawals</div>
        </div>
        <div class="kpi-card k-orange">
          <div class="kpi-icon">👥</div>
          <div class="kpi-label">New Members</div>
          <div class="kpi-val"><?= number_format($new_users) ?></div>
          <div class="kpi-sub">Registered in period</div>
        </div>
      </div>

      <!-- Commission Log Table -->
      <div class="card" style="padding:0">
        <div style="padding:20px 20px 14px" class="d-flex justify-between align-center">
          <div class="card-title" style="margin:0">📋 Commission Ledger</div>
          <span class="text-muted" style="font-size:0.8rem"><?= count($commissions) ?> records</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>#</th><th>Earner</th><th>Type</th><th>Amount</th>
                <th>Source Member</th><th>Deposit Ref</th><th>Date</th>
              </tr>
            </thead>
            <tbody>
            <?php if (empty($commissions)): ?>
              <tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:30px">No commission records for this period.</td></tr>
            <?php else: ?>
            <?php foreach ($commissions as $c): ?>
            <tr>
              <td class="text-muted font-mono"><?= $c['id'] ?></td>
              <td class="fw-700"><?= h($c['username']) ?></td>
              <td>
                <span class="comm-pill <?= $c['type']==='referral'?'ref':'bin' ?>">
                  <?= $c['type']==='referral' ? '🤝 Referral' : '🌳 Binary' ?>
                </span>
              </td>
              <td class="text-gold fw-700"><?= fmt_inr((float)$c['amount']) ?></td>
              <td class="text-muted"><?= h($c['source_user'] ?? '—') ?></td>
              <td class="text-muted font-mono" style="font-size:0.78rem">#<?= $c['deposit_id'] ?? '—' ?></td>
              <td class="text-muted" style="font-size:0.78rem"><?= date('d M Y, H:i', strtotime($c['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
      </div> <!-- /printable-area -->

    </div>
  </div>
</div>

<style>
/* Clean, industry-level PDF specific styling */
.pdf-mode {
    background: #ffffff !important;
    color: #1e293b !important;
    width: 1050px !important; /* Fixed width optimized for A4 Landscape */
    max-width: none !important;
    padding: 20px !important;
    margin: 0 !important;
    box-sizing: border-box !important;
}
.pdf-mode .kpi-grid {
    display: grid !important;
    grid-template-columns: repeat(3, 1fr) !important;
    gap: 15px !important;
}
.pdf-mode .kpi-card {
    background: #f8fafc !important;
    border: 1px solid #e2e8f0 !important;
    border-top: 4px solid var(--gold) !important;
    box-shadow: none !important;
    padding: 15px !important;
}
.pdf-mode .kpi-card.k-green { border-top-color: #00c48c !important; }
.pdf-mode .kpi-card.k-blue { border-top-color: #4a9eff !important; }
.pdf-mode .kpi-card.k-red { border-top-color: #ff4b6b !important; }
.pdf-mode .kpi-card.k-purple { border-top-color: #b794f4 !important; }
.pdf-mode .kpi-card.k-orange { border-top-color: #f6ad55 !important; }

.pdf-mode .kpi-label, .pdf-mode .kpi-sub { color: #64748b !important; }
.pdf-mode .kpi-val { color: #0f172a !important; }
.pdf-mode .card-title { color: #0f172a !important; }
.pdf-mode table { border: 1px solid #e2e8f0 !important; width: 100% !important; }
.pdf-mode thead th { background: #f1f5f9 !important; color: #475569 !important; border-bottom: 2px solid #cbd5e1 !important; padding: 10px !important; }
.pdf-mode tbody td { border-bottom: 1px solid #e2e8f0 !important; color: #334155 !important; padding: 10px !important; }
.pdf-mode .text-muted { color: #64748b !important; }
.pdf-mode .text-gold { color: #b4860b !important; }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" integrity="sha512-GsLlZN/3F2ErC5ifS5QtgpiJtWd43JWSuIgh7mbzZ8zBps+dvLusV+eNQATqgA/HdeKFVgA5v3S/cIrLF7QnIg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
function generatePDF() {
    const element = document.getElementById('printable-area');
    const header = document.getElementById('pdf-header');
    
    // Temporarily show the header and apply PDF styles
    header.style.display = 'block';
    element.classList.add('pdf-mode');
    
    // Force reflow
    element.offsetHeight;
    
    // Configure html2pdf options for industry level rendering
    const opt = {
        margin:       [10, 10, 10, 10], // top, left, bottom, right
        filename:     'Income_Reports_<?= h($from) ?>_to_<?= h($to) ?>.pdf',
        image:        { type: 'jpeg', quality: 1.0 },
        html2canvas:  { scale: 2, useCORS: true, logging: false },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' }
    };

    // Generate PDF and then reset view
    html2pdf().set(opt).from(element).save().then(() => {
        header.style.display = 'none';
        element.classList.remove('pdf-mode');
    });
}
</script>
</body>
</html>
