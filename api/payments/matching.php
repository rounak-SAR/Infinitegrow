<?php
// ============================================================
// api/payments/matching.php — Matching Bonus API  
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) session_start();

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
            WHERE c.type = 'matching_bonus' AND DATE(c.created_at) BETWEEN ? AND ?
            ORDER BY c.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start, $end]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = array_sum(array_column($records, 'amount'));
    echo json_encode(['success' => true, 'total' => $total, 'count' => count($records), 'data' => $records]);

} elseif ($method === 'POST') {
    // Run binary matching for all eligible users
    $rate = (float)get_setting($pdo, 'matching_bonus_pct', '8');
    
    $users = $pdo->query("SELECT id, username, left_carry, right_carry FROM users WHERE status='active'")->fetchAll(PDO::FETCH_ASSOC);

    $pdo->beginTransaction();
    $count = 0;
    $total = 0;

    foreach ($users as $u) {
        $left  = (float)$u['left_carry'];
        $right = (float)$u['right_carry'];
        if ($left <= 0 || $right <= 0) continue;

        $matched = min($left, $right);
        $bonus   = round(($matched * $rate) / 100, 2);
        if ($bonus <= 0) continue;

        // Deduct carry
        $new_left  = $left - $matched;
        $new_right = $right - $matched;

        $pdo->prepare("INSERT INTO commissions (user_id, from_user_id, type, amount, matched_amount, description, status) VALUES (?,?,?,?,?,?,?)")
            ->execute([$u['id'], $u['id'], 'matching_bonus', $bonus, $matched,
                       "Binary matching {$rate}% on matched ₹{$matched} (L:₹{$left} R:₹{$right})", 'approved']);

        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ?, left_carry = ?, right_carry = ? WHERE id = ?")
            ->execute([$bonus, $new_left, $new_right, $u['id']]);

        $count++;
        $total += $bonus;
    }
    $pdo->commit();

    echo json_encode(['success' => true, 'matched_users' => $count, 'total_bonus' => $total, 'rate' => $rate]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
