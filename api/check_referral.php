<?php
// api/check_referral.php — AJAX referral code validator
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';

$code = strtoupper(trim($_GET['code'] ?? ''));

if (strlen($code) < 4) {
    echo json_encode(['valid' => false, 'msg' => 'Too short']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, username FROM users WHERE referral_code = ? AND status = 'active'");
$stmt->execute([$code]);
$user = $stmt->fetch();

echo json_encode([
    'valid'    => (bool)$user,
    'username' => $user ? $user['username'] : null,
]);
