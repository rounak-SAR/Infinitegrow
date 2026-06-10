<?php
// ============================================================
// api/admin/users.php - Admin User Management API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';

api_admin_auth();

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($action === 'list') {
    $search = trim($_GET['search'] ?? '');
    $status = $_GET['status'] ?? 'all';
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 25;
    $offset = ($page - 1) * $limit;
    
    $where  = [];
    $params = [];
    if ($search) { $where[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)"; $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }
    if ($status !== 'all') { $where[] = "status = ?"; $params[] = $status; }
    
    $whereSQL = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
    $stmt = $pdo->prepare("SELECT id, username, full_name, email, mobile, wallet_balance, total_invested, total_commission, status, referral_code, created_at FROM users {$whereSQL} ORDER BY created_at DESC LIMIT {$limit} OFFSET {$offset}");
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM users {$whereSQL}");
    $count_stmt->execute($params);
    $total = (int)$count_stmt->fetchColumn();
    
    api_success(['users' => $users, 'total' => $total, 'page' => $page]);
}

if ($action === 'adjust_balance') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);
    $user_id = (int)($_POST['user_id'] ?? 0);
    $amount  = (float)($_POST['amount'] ?? 0);
    $type    = $_POST['type'] ?? 'credit'; // credit or debit
    $reason  = trim($_POST['reason'] ?? 'Admin adjustment');
    
    if (!$user_id || $amount <= 0) api_error('Invalid user or amount');
    
    if ($type === 'credit') {
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")->execute([$amount, $user_id]);
        $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'admin_credit',?,'completed')")
            ->execute([$user_id, $amount, "Admin credit: {$reason}"]);
    } else {
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?")->execute([$amount, $user_id]);
        $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'admin_debit',?,'completed')")
            ->execute([$user_id, $amount, "Admin debit: {$reason}"]);
    }
    api_success([], "Balance adjusted successfully");
}

if ($action === 'toggle_status') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);
    $user_id = (int)($_POST['user_id'] ?? 0);
    if (!$user_id) api_error('Invalid user');
    
    $stmt = $pdo->prepare("SELECT status FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $current = $stmt->fetchColumn();
    $new_status = $current === 'active' ? 'inactive' : 'active';
    
    $pdo->prepare("UPDATE users SET status = ? WHERE id = ?")->execute([$new_status, $user_id]);
    api_success(['new_status' => $new_status], "User status changed to {$new_status}");
}

if ($action === 'reset_password') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);
    $user_id = (int)($_POST['user_id'] ?? 0);
    if (!$user_id) api_error('Invalid user');
    
    $new_pass = bin2hex(random_bytes(4)); // 8-char hex password
    $hash = password_hash($new_pass, PASSWORD_BCRYPT);
    $pdo->prepare("UPDATE users SET password_hash = ?, plain_password = ? WHERE id = ?")->execute([$hash, $new_pass, $user_id]);
    api_success(['new_password' => $new_pass], "Password reset successfully");
}

api_error('Unknown action');
