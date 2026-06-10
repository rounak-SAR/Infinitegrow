<?php
// ============================================================
// api/admin/withdrawals.php - Admin Withdrawal Management API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';

api_admin_auth();

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';

if ($action === 'list') {
    $status = $_GET['status'] ?? 'pending';
    $stmt = $pdo->prepare("
        SELECT w.*, u.username, u.full_name, u.email
        FROM withdrawals w
        JOIN users u ON u.id = w.user_id
        WHERE w.status = ?
        ORDER BY w.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$status]);
    api_success(['withdrawals' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'process') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);
    $wd_id   = (int)($_POST['withdrawal_id'] ?? 0);
    $tx_hash = trim($_POST['tx_hash'] ?? '');
    if (!$wd_id || !$tx_hash) api_error('Withdrawal ID and TX hash are required');
    
    $stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE id = ? AND status = 'pending'");
    $stmt->execute([$wd_id]);
    $wd = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$wd) api_error('Withdrawal not found or already processed');
    
    $pdo->prepare("UPDATE withdrawals SET status = 'paid', tx_hash = ?, processed_at = NOW() WHERE id = ?")
        ->execute([$tx_hash, $wd_id]);
    $pdo->prepare("UPDATE transactions SET status = 'completed' WHERE user_id = ? AND type = 'withdrawal' AND status = 'pending' ORDER BY created_at DESC LIMIT 1")
        ->execute([$wd['user_id']]);
    
    api_success([], "Withdrawal marked as paid");
}

if ($action === 'reject') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);
    $wd_id  = (int)($_POST['withdrawal_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');
    if (!$wd_id) api_error('Invalid ID');
    
    $stmt = $pdo->prepare("SELECT * FROM withdrawals WHERE id = ? AND status = 'pending'");
    $stmt->execute([$wd_id]);
    $wd = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$wd) api_error('Not found');
    
    // Refund user balance
    $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")->execute([$wd['amount'], $wd['user_id']]);
    $pdo->prepare("UPDATE withdrawals SET status = 'rejected', admin_note = ? WHERE id = ?")->execute([$reason, $wd_id]);
    $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'refund',?,'completed')")
        ->execute([$wd['user_id'], $wd['amount'], "Withdrawal rejected - refunded: " . $reason]);
    
    api_success([], "Withdrawal rejected and amount refunded");
}

api_error('Unknown action');
