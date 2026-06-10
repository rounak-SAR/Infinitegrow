<?php
// ============================================================
// api/payments/settings.php — Payment Settings API
// ============================================================
// GET  — Retrieve all payment-related settings
// POST — Update payment rates and configuration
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

$payment_keys = [
    'daily_profit_rate',
    'endorsement_referral_pct',
    'hierarchical_level_1_pct',
    'hierarchical_level_2_pct',
    'hierarchical_level_3_pct',
    'hierarchical_level_4_pct',
    'hierarchical_level_5_pct',
    'matching_bonus_pct',
    'weekly_ranking_enabled',
    'weekly_rank_1_amount',
    'weekly_rank_2_amount',
    'weekly_rank_3_amount',
    'weekly_rank_4_amount',
    'weekly_rank_5_amount',
];

if ($method === 'GET') {
    $settings = [];
    foreach ($payment_keys as $key) {
        $settings[$key] = get_setting($pdo, $key, '');
    }
    echo json_encode(['success' => true, 'settings' => $settings]);

} elseif ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $updated = [];

    foreach ($payment_keys as $key) {
        if (isset($input[$key])) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")
                ->execute([$key, $input[$key], $input[$key]]);
            $updated[$key] = $input[$key];
        }
    }

    echo json_encode(['success' => true, 'updated' => $updated]);
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
