<?php
// ============================================================
// api/admin/deposits.php - Admin Deposit Management API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';

api_admin_auth();

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($action === 'list') {
    $status = $_GET['status'] ?? 'pending';
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 20;
    $offset = ($page - 1) * $limit;
    
    $stmt = $pdo->prepare("
        SELECT d.*, u.username, u.full_name, u.email 
        FROM deposits d 
        JOIN users u ON u.id = d.user_id
        WHERE d.status = ?
        ORDER BY d.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$status, $limit, $offset]);
    $deposits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM deposits WHERE status = ?");
    $count_stmt->execute([$status]);
    $total = (int)$count_stmt->fetchColumn();
    
    api_success(['deposits' => $deposits, 'total' => $total, 'page' => $page, 'pages' => ceil($total/$limit)]);
}

if ($action === 'approve') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);
    $dep_id = (int)($_POST['deposit_id'] ?? 0);
    if (!$dep_id) api_error('Invalid deposit ID');
    
    $dep = $pdo->prepare("SELECT * FROM deposits WHERE id = ? AND status = 'pending'");
    $dep->execute([$dep_id]);
    $deposit = $dep->fetch(PDO::FETCH_ASSOC);
    if (!$deposit) api_error('Deposit not found or already processed');
    
    $pdo->beginTransaction();
    try {
        // Update status
        $pdo->prepare("UPDATE deposits SET status = 'approved', approved_at = NOW() WHERE id = ?")
            ->execute([$dep_id]);
        
        // Credit user wallet
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ?, status = 'active' WHERE id = ?")
            ->execute([$deposit['amount'], $deposit['user_id']]);
        
        // Update transaction status
        $pdo->prepare("UPDATE transactions SET status = 'completed' WHERE user_id = ? AND type = 'deposit' AND status = 'pending' ORDER BY created_at DESC LIMIT 1")
            ->execute([$deposit['user_id']]);
        
        $pdo->commit();
        api_success([], "Deposit #{$dep_id} approved and \${$deposit['amount']} credited to user");
    } catch (Exception $e) {
        $pdo->rollBack();
        api_error('Failed to approve deposit: ' . $e->getMessage());
    }
}

if ($action === 'reject') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);
    $dep_id = (int)($_POST['deposit_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    
    $dep = $pdo->prepare("SELECT * FROM deposits WHERE id = ? AND status = 'pending'");
    $dep->execute([$dep_id]);
    $deposit = $dep->fetch(PDO::FETCH_ASSOC);
    if (!$deposit) api_error('Deposit not found');
    
    $pdo->prepare("UPDATE deposits SET status = 'rejected', admin_note = ? WHERE id = ?")->execute([$reason, $dep_id]);
    $pdo->prepare("UPDATE transactions SET status = 'rejected' WHERE user_id = ? AND type = 'deposit' AND status = 'pending' ORDER BY created_at DESC LIMIT 1")
        ->execute([$deposit['user_id']]);
    
    api_success([], "Deposit rejected");
}

api_error('Unknown action');
