<?php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$attempts = 0;
while ($attempts < 10) {
    // Generate IG + 6 random digits
    $randomNum = mt_rand(100000, 999999);
    $username = 'IG' . $randomNum;

    // Check if it exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if (!$stmt->fetch()) {
        echo json_encode(['username' => $username]);
        exit;
    }
    $attempts++;
}

echo json_encode(['username' => 'IG' . mt_rand(10000000, 99999999)]); // Fallback
