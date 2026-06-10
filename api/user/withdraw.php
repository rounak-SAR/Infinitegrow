<?php
// ============================================================
// api/user/withdraw.php - Withdrawal Request API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mailer.php';
require_once __DIR__ . '/../core/response.php';

$sess = api_auth();
$uid = $sess['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);

$stmt = $pdo->prepare("SELECT username, email, status, wallet_balance FROM users WHERE id=?");
$stmt->execute([$uid]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if ($u['status'] !== 'active') {
    api_error('Your account is inactive. Please contact admin.');
}

$amount  = (float)($_POST['amount'] ?? 0);
$wallet  = trim($_POST['wallet_address'] ?? '');
$network = trim($_POST['network'] ?? 'TRC20');

$min_wd = (float)(get_setting($pdo, 'min_withdrawal', '10'));
$fee_pct = 5;

// Fetch user balance
$balance = (float)$u['wallet_balance'];

if ((float)$u['wallet_balance'] < $amount) api_error("Insufficient balance. Available: ₹".number_format((float)$u['wallet_balance'],2));

if ($amount < $min_wd) api_error("Minimum withdrawal is ₹{$min_wd}");
if ($amount > $balance) api_error("Insufficient balance. Available: ₹{$balance}");
if (empty($wallet)) api_error('Wallet address is required');

$fee = round($amount * ($fee_pct / 100), 2);
$net = round($amount - $fee, 2);

$pdo->beginTransaction();
try {
    // Deduct wallet balance immediately
    $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance - ? WHERE id = ?")->execute([$amount, $uid]);
    
    // Create withdrawal record
    $pdo->prepare("INSERT INTO withdrawals (user_id, amount, fee, net_amount, wallet_address, network, status) VALUES (?,?,?,?,?,?,'pending')")
        ->execute([$uid, $amount, $fee, $net, $wallet, $network]);
    
    // Log transaction
    $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'withdrawal',?,'pending')")
        ->execute([$uid, $amount, "Withdrawal to {$network}: {$wallet} (Net: ₹{$net})"]);
        
    // Send In-App Notification
    $notif_msg = "Your withdrawal request for ₹" . number_format($amount, 2) . " has been successfully submitted. It will be processed within 24-48 hours.";
    $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'info')")
        ->execute([$uid, 'Withdrawal Request Submitted', $notif_msg]);

    // Send Email Notification
    if (!empty($u['email'])) {
        send_transaction_email($pdo, $u['email'], $u['username'], 'withdrawal', $amount, 'pending', $notif_msg);
    }
    
    $pdo->commit();
    api_success(['net_amount' => $net, 'fee' => $fee], 'Withdrawal request submitted successfully. Processing will take 24-48 hours.');
} catch (Exception $e) {
    $pdo->rollBack();
    api_error('Failed to process withdrawal');
}
