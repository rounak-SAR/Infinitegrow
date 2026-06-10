<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../core/response.php';
require_once __DIR__ . '/../../includes/functions.php';

$sess = api_auth();
$uid = $sess['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    api_error('Method not allowed', 405);
}

$username = trim($_GET['username'] ?? '');

if (empty($username)) {
    api_error('Username is required');
}

$stmt = $pdo->prepare("SELECT id, username, full_name, status FROM users WHERE username = ?");
$stmt->execute([$username]);
$receiver = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receiver) {
    api_error('User not found');
}

if ($receiver['id'] == $uid) {
    api_error('You cannot transfer funds to yourself');
}

if ($receiver['status'] !== 'active') {
    api_error('This user account is inactive');
}

api_success([
    'username' => $receiver['username'],
    'full_name' => $receiver['full_name'] ?: 'No Name Provided'
], 'User verified');
