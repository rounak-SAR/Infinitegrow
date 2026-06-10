<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';
$sess = api_auth();
$uid  = $sess['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Fetch notifications
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? OR user_id IS NULL ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$uid]);
    $notifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Count unread
    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE (user_id=? OR user_id IS NULL) AND is_read=0");
    $stmt2->execute([$uid]);
    $unread = $stmt2->fetchColumn();
    
    api_success(['notifications' => $notifs, 'unread_count' => $unread]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Mark as read
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read') {
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? OR user_id IS NULL")->execute([$uid]);
        api_success([], 'Marked all as read');
    }
}
