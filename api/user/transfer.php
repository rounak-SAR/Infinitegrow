<?php
// ============================================================
// api/user/transfer.php - P2P Wallet Transfer API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';

$sess = api_auth();
$uid = $sess['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);

$amount   = (float)($_POST['amount'] ?? 0);
$receiver = trim($_POST['receiver_username'] ?? '');
$notes    = trim($_POST['notes'] ?? '');

if ($amount < 1) api_error('Minimum transfer amount is ₹1');
if (empty($receiver)) api_error('Receiver username is required');

// Fetch sender
$sender_stmt = $pdo->prepare("SELECT id, username, wallet_balance FROM users WHERE id = ?");
$sender_stmt->execute([$uid]);
$sender = $sender_stmt->fetch(PDO::FETCH_ASSOC);

if (strtolower($receiver) === strtolower($sender['username'])) api_error('Cannot transfer to yourself');
if ((float)$sender['wallet_balance'] < $amount) api_error("Insufficient balance. Available: ₹{$sender['wallet_balance']}");

// Find receiver
$recv_stmt = $pdo->prepare("SELECT id, username, full_name FROM users WHERE username = ?");
$recv_stmt->execute([$receiver]);
$recv_user = $recv_stmt->fetch(PDO::FETCH_ASSOC);

if (!$recv_user) api_error("User '{$receiver}' not found");

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?")->execute([$amount, $uid]);
    $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?")->execute([$amount, $recv_user['id']]);
    
    // Log in transfers table
    $pdo->prepare("INSERT INTO transfers (from_user_id, to_user_id, amount, notes) VALUES (?,?,?,?)")
        ->execute([$uid, $recv_user['id'], $amount, $notes]);
    
    // Log transactions for both
    $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'transfer',?,'completed')")
        ->execute([$uid, $amount, "Sent to {$recv_user['username']}"]);
    $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'transfer_in',?,'completed')")
        ->execute([$recv_user['id'], $amount, "Received from {$sender['username']}"]);
    
    // Send Notifications
    $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Transfer Sent', ?, 'success')")
        ->execute([$uid, "You sent ₹" . number_format($amount, 2) . " to " . $recv_user['username']]);
    $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, 'Transfer Received', ?, 'success')")
        ->execute([$recv_user['id'], "You received ₹" . number_format($amount, 2) . " from " . $sender['username']]);
        
    // Send Emails
    require_once __DIR__ . '/../../includes/mailer.php';
    $sender_email = $pdo->query("SELECT email FROM users WHERE id={$uid}")->fetchColumn();
    $recv_email   = $pdo->query("SELECT email FROM users WHERE id={$recv_user['id']}")->fetchColumn();
    
    if ($sender_email) send_transaction_email($pdo, $sender_email, $sender['username'], 'transfer_out', $amount, 'completed', "You sent ₹{$amount} to {$recv_user['username']}");
    if ($recv_email) send_transaction_email($pdo, $recv_email, $recv_user['username'], 'transfer_in', $amount, 'completed', "You received ₹{$amount} from {$sender['username']}");
    
    $pdo->commit();
    api_success(['to' => $recv_user['username'], 'amount' => $amount], "Successfully sent ₹{$amount} to {$recv_user['username']}");
} catch (Exception $e) {
    $pdo->rollBack();
    api_error('Transfer failed');
}
