<?php
// api/user/dashboard_data.php — Live dashboard stats API
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../api/core/response.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['user_id'])) { api_error('Not authenticated'); exit; }

$uid   = (int)$_SESSION['user_id'];
$range = $_GET['range'] ?? 'month'; // today | month | 6month | year

switch ($range) {
    case 'today':   $from = date('Y-m-d'); break;
    case '6month':  $from = date('Y-m-d', strtotime('-6 months')); break;
    case 'year':    $from = date('Y-m-01', strtotime('-11 months')); break;
    default:        $from = date('Y-m-01'); // month
}
$to = date('Y-m-d');

// ---- Core user row ----
$urow = $pdo->prepare("SELECT wallet_balance, total_invested FROM users WHERE id=?");
$urow->execute([$uid]); $urow = $urow->fetch(PDO::FETCH_ASSOC);

$wallet_bal  = (float)($urow['wallet_balance'] ?? 0);
$total_inv   = (float)($urow['total_invested']  ?? 0);

// ---- Total invested from investments table ----
$inv_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM investments WHERE user_id=? AND status IN ('active','completed')");
$inv_stmt->execute([$uid]); $total_invested_real = (float)$inv_stmt->fetchColumn();

// ---- Total earnings (all commissions) ----
$earn_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND created_at BETWEEN ? AND ?");
$earn_stmt->execute([$uid, $from, $to . ' 23:59:59']); $total_earned = (float)$earn_stmt->fetchColumn();

// ---- ROI (all time) ----
$roi_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type='roi'");
$roi_stmt->execute([$uid]); $total_roi = (float)$roi_stmt->fetchColumn();
$roi_pct = $total_invested_real > 0 ? round(($total_roi / $total_invested_real) * 100, 2) : 0;

// ---- Net profit (commissions - investments) in range ----
$profit_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND created_at BETWEEN ? AND ?");
$profit_stmt->execute([$uid, $from, $to . ' 23:59:59']); $net_profit = (float)$profit_stmt->fetchColumn();

// ---- Commission breakdown ----
$comm_types = ['referral','binary','roi','level'];
$breakdown  = [];
foreach ($comm_types as $t) {
    $s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE user_id=? AND type=? AND created_at BETWEEN ? AND ?");
    $s->execute([$uid, $t, $from, $to . ' 23:59:59']); $breakdown[$t] = (float)$s->fetchColumn();
}

// ---- Quick stats ----
$total_refs  = (int)$pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=?")->execute([$uid]) ? 0 : 0;
$ref_s = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=?"); $ref_s->execute([$uid]); $total_refs = (int)$ref_s->fetchColumn();
$act_s = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by=? AND status='active'"); $act_s->execute([$uid]); $active_refs = (int)$act_s->fetchColumn();
$left_s  = $pdo->prepare("SELECT COALESCE(SUM(i.amount),0) FROM users u JOIN investments i ON i.user_id=u.id WHERE u.parent_id=? AND u.position='left'"); $left_s->execute([$uid]); $left_biz = (float)$left_s->fetchColumn();
$right_s = $pdo->prepare("SELECT COALESCE(SUM(i.amount),0) FROM users u JOIN investments i ON i.user_id=u.id WHERE u.parent_id=? AND u.position='right'"); $right_s->execute([$uid]); $right_biz = (float)$right_s->fetchColumn();

// ---- Recent transactions (last 8) ----
$tx_s = $pdo->prepare("SELECT type, amount, description, created_at FROM transactions WHERE user_id=? ORDER BY created_at DESC LIMIT 8");
$tx_s->execute([$uid]); $recent_tx = $tx_s->fetchAll(PDO::FETCH_ASSOC);

// ---- Portfolio chart points (daily wallet balance snapshots from commissions) ----
$chart_s = $pdo->prepare("SELECT DATE(created_at) as d, SUM(amount) as amt FROM commissions WHERE user_id=? AND created_at >= ? GROUP BY DATE(created_at) ORDER BY d ASC LIMIT 30");
$chart_s->execute([$uid, $from]); $chart_raw = $chart_s->fetchAll(PDO::FETCH_ASSOC);
$chart_labels = array_column($chart_raw, 'd');
$chart_values = array_column($chart_raw, 'amt');

api_success([
    'wallet_balance'    => $wallet_bal,
    'total_invested'    => $total_invested_real,
    'total_earned'      => $total_earned,
    'net_profit'        => $net_profit,
    'roi_pct'           => $roi_pct,
    'total_roi'         => $total_roi,
    'breakdown'         => $breakdown,
    'total_refs'        => $total_refs,
    'active_refs'       => $active_refs,
    'left_business'     => $left_biz,
    'right_business'    => $right_biz,
    'total_business'    => $left_biz + $right_biz,
    'recent_tx'         => $recent_tx,
    'chart_labels'      => $chart_labels,
    'chart_values'      => $chart_values,
    'range'             => $range,
]);
