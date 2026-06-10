<?php
// ============================================================
// api/payments/daily_profit.php — Daily Profit API
// ============================================================
// GET  — List daily profit records (date range filter)
// POST — Distribute daily profit to all active investors
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

// Must be admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
    $end   = $_GET['end']   ?? date('Y-m-d');

    $sql = "SELECT c.id, c.user_id, u.username, c.amount, c.matched_amount, c.status, c.created_at
            FROM commissions c JOIN users u ON c.user_id = u.id
            WHERE c.type = 'daily_profit' AND DATE(c.created_at) BETWEEN ? AND ?
            ORDER BY c.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start, $end]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $total = array_sum(array_column($records, 'amount'));
    echo json_encode(['success' => true, 'total' => $total, 'count' => count($records), 'data' => $records]);

} elseif ($method === 'POST') {
    // Distribute daily profit to all active users with investments
    $rate = (float)get_setting($pdo, 'daily_profit_rate', '1');
    
    $users = $pdo->query("
        SELECT u.id, u.username, 
               (SELECT COALESCE(SUM(amount),0) FROM deposits WHERE user_id=u.id AND status='approved') AS invested
        FROM users u WHERE u.status = 'active'
        HAVING invested > 0
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Check if already distributed today
    $today_check = $pdo->prepare("SELECT COUNT(*) FROM commissions WHERE type='daily_profit' AND DATE(created_at) = CURDATE()");
    $today_check->execute();
    if ((int)$today_check->fetchColumn() > 0) {
        echo json_encode(['error' => 'Daily profit already distributed today']);
        exit;
    }

    $pdo->beginTransaction();
    $count = 0;
    $total = 0;
    $insert = $pdo->prepare("INSERT INTO commissions (user_id, from_user_id, type, amount, matched_amount, description, status) VALUES (?,?,?,?,?,?,?)");
    $wallet_update = $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?");

    foreach ($users as $u) {
        $profit = round(($u['invested'] * $rate) / 100, 2);
        if ($profit <= 0) continue;

        $insert->execute([
            $u['id'], $u['id'], 'daily_profit', $profit, $u['invested'],
            "Daily ROI {$rate}% on investment of ₹{$u['invested']}", 'approved'
        ]);
        $wallet_update->execute([$profit, $u['id']]);
        $count++;
        $total += $profit;
    }
    $pdo->commit();

    echo json_encode(['success' => true, 'distributed' => $count, 'total_amount' => $total, 'rate' => $rate]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
