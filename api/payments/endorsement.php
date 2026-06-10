<?php
// ============================================================
// api/payments/endorsement.php — Endorsement Referral API
// ============================================================
// GET  — List endorsement referral records
// POST — Manually credit endorsement referral (or auto-triggered on deposit approval)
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

    $sql = "SELECT c.id, c.user_id, u.username AS earner, f.username AS from_user, c.amount, c.matched_amount, c.status, c.created_at
            FROM commissions c 
            JOIN users u ON c.user_id = u.id
            JOIN users f ON c.from_user_id = f.id
            WHERE c.type = 'endorsement_referral' AND DATE(c.created_at) BETWEEN ? AND ?
            ORDER BY c.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$start, $end]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = array_sum(array_column($records, 'amount'));
    echo json_encode(['success' => true, 'total' => $total, 'count' => count($records), 'data' => $records]);

} elseif ($method === 'POST') {
    // Manually credit referral bonus
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $user_id     = (int)($input['user_id'] ?? 0);
    $from_user_id = (int)($input['from_user_id'] ?? 0);
    $deposit_amt = (float)($input['deposit_amount'] ?? 0);

    if (!$user_id || !$from_user_id || $deposit_amt <= 0) {
        echo json_encode(['error' => 'Invalid parameters']);
        exit;
    }

    $rate = (float)get_setting($pdo, 'endorsement_referral_pct', '8');
    $commission = round(($deposit_amt * $rate) / 100, 2);

    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO commissions (user_id, from_user_id, type, amount, matched_amount, description, status) VALUES (?,?,?,?,?,?,?)")
        ->execute([$user_id, $from_user_id, 'endorsement_referral', $commission, $deposit_amt, 
                   "Endorsement referral {$rate}% on deposit of ₹{$deposit_amt}", 'approved']);
    $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")->execute([$commission, $user_id]);
    $pdo->commit();

    echo json_encode(['success' => true, 'commission' => $commission, 'rate' => $rate]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
