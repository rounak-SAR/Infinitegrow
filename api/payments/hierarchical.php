<?php
// ============================================================
// api/payments/hierarchical.php — Hierarchical Revenue API
// ============================================================
// GET  — List hierarchical revenue records
// POST — Distribute hierarchical income for a deposit (up 5 levels)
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
    $level = $_GET['level'] ?? '';

    $where = "c.type = 'hierarchical_revenue' AND DATE(c.created_at) BETWEEN ? AND ?";
    $params = [$start, $end];
    if ($level !== '') {
        $where .= " AND c.level = ?";
        $params[] = (int)$level;
    }

    $sql = "SELECT c.id, c.user_id, u.username AS earner, f.username AS from_user, c.amount, c.level, c.matched_amount, c.status, c.created_at
            FROM commissions c
            JOIN users u ON c.user_id = u.id
            JOIN users f ON c.from_user_id = f.id
            WHERE $where ORDER BY c.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = array_sum(array_column($records, 'amount'));
    echo json_encode(['success' => true, 'total' => $total, 'count' => count($records), 'data' => $records]);

} elseif ($method === 'POST') {
    // Distribute hierarchical income upward from a user's deposit
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $from_user_id = (int)($input['from_user_id'] ?? 0);
    $deposit_amt  = (float)($input['deposit_amount'] ?? 0);

    if (!$from_user_id || $deposit_amt <= 0) {
        echo json_encode(['error' => 'Invalid parameters']);
        exit;
    }

    // Walk upward through referral chain (referred_by), not binary tree
    $current_id = $from_user_id;
    $results = [];
    $pdo->beginTransaction();

    for ($level = 1; $level <= 5; $level++) {
        // Find the referrer (upline) of current user
        $stmt = $pdo->prepare("SELECT referred_by FROM users WHERE id = ?");
        $stmt->execute([$current_id]);
        $row = $stmt->fetch();
        if (!$row || !$row['referred_by']) break;

        $upline_id = (int)$row['referred_by'];
        $rate = (float)get_setting($pdo, "hierarchical_level_{$level}_pct", '0');
        if ($rate <= 0) { $current_id = $upline_id; continue; }

        $commission = round(($deposit_amt * $rate) / 100, 2);

        $pdo->prepare("INSERT INTO commissions (user_id, from_user_id, type, amount, matched_amount, level, description, status) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$upline_id, $from_user_id, 'hierarchical_revenue', $commission, $deposit_amt, $level,
                       "Level $level hierarchical revenue {$rate}% on ₹{$deposit_amt}", 'approved']);
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")->execute([$commission, $upline_id]);

        $results[] = ['level' => $level, 'upline_id' => $upline_id, 'rate' => $rate, 'commission' => $commission];
        $current_id = $upline_id;
    }
    $pdo->commit();

    echo json_encode(['success' => true, 'distributed' => $results]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
