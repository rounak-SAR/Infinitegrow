<?php
// api/get_tree.php — Returns binary tree JSON for a given user
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$user_id = (int)($_GET['user_id'] ?? 0);

// Allow admin OR the user themselves
$is_admin = !empty($_SESSION['admin_id']);
$is_self  = (!empty($_SESSION['user_id']) && $_SESSION['user_id'] === $user_id);

if (!$is_admin && !$is_self) {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

$max_depth = min((int)($_GET['depth'] ?? 6), 10);
$tree = build_tree_node($pdo, $user_id, 0, $max_depth);
echo json_encode($tree);
