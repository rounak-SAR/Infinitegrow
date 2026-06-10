<?php
// ============================================================
// api/user/dashboard.php - Dashboard Stats API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';

$sess = api_auth();
$uid = $sess['user_id'];

// Fetch user
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) api_error('User not found', 404);

// Total profit (commissions earned)
$total_commission = (float)$user['total_commission'];

// Active investments
$inv_stmt = $pdo->prepare("SELECT SUM(amount) as total FROM investments WHERE user_id = ? AND status = 'active'");
$inv_stmt->execute([$uid]);
$inv_total = (float)($inv_stmt->fetchColumn() ?? 0);

// Today's ROI earnings from transactions
$today_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND type = 'roi' AND DATE(created_at) = CURDATE()");
$today_stmt->execute([$uid]);
$today_profit = (float)$today_stmt->fetchColumn();

// 30-day net profit
$net30_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id = ? AND type IN ('roi','commission') AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$net30_stmt->execute([$uid]);
$net30 = (float)$net30_stmt->fetchColumn();

// Portfolio chart data (last 30 days of wallet balance snapshots)
// Generate from transactions for chart
$chart_stmt = $pdo->prepare("
    SELECT DATE(created_at) as day, SUM(CASE WHEN type IN ('deposit','roi','commission') THEN amount ELSE -amount END) as delta
    FROM transactions WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at) ORDER BY day ASC
");
$chart_stmt->execute([$uid]);
$chart_rows = $chart_stmt->fetchAll(PDO::FETCH_ASSOC);

$chart_labels = [];
$chart_values = [];
$running = (float)$user['wallet_balance'];
foreach ($chart_rows as $row) {
    $chart_labels[] = date('M d', strtotime($row['day']));
    $chart_values[] = round($running, 2);
    $running += (float)$row['delta'];
}
if (empty($chart_labels)) {
    // Generate dummy sparkline if no transactions
    for ($i = 29; $i >= 0; $i--) {
        $chart_labels[] = date('M d', strtotime("-{$i} days"));
        $chart_values[] = round((float)$user['wallet_balance'] * (0.85 + ($i * 0.005)), 2);
    }
}

// Recent transactions
$tx_stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
$tx_stmt->execute([$uid]);
$recent_tx = $tx_stmt->fetchAll(PDO::FETCH_ASSOC);

// Referral count
$ref_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE referred_by = ?");
$ref_stmt->execute([$uid]);
$referral_count = (int)$ref_stmt->fetchColumn();

api_success([
    'wallet_balance'  => number_format((float)$user['wallet_balance'], 2),
    'total_invested'  => number_format($inv_total, 2),
    'total_earned'    => number_format($total_commission, 2),
    'today_profit'    => number_format($today_profit, 2),
    'net_profit_30d'  => number_format($net30, 2),
    'referral_count'  => $referral_count,
    'rank'            => $user['status'] === 'active' ? 'Silver Member' : 'Inactive',
    'username'        => $user['username'],
    'full_name'       => $user['full_name'] ?: $user['username'],
    'chart' => [
        'labels' => $chart_labels,
        'values' => $chart_values,
    ],
    'recent_transactions' => $recent_tx,
]);
