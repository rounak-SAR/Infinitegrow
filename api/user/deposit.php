<?php
// ============================================================
// api/user/deposit.php - Deposit Submission API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mailer.php';
require_once __DIR__ . '/../core/response.php';

$sess = api_auth();
$uid = $sess['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') api_error('Method not allowed', 405);

$stmt = $pdo->prepare("SELECT username, email, status FROM users WHERE id=?");
$stmt->execute([$uid]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);
if ($u['status'] !== 'active') {
    api_error('Your account is inactive. Please contact admin.');
}

$amount   = (float)($_POST['amount'] ?? 0);
$tx_hash  = trim($_POST['tx_hash'] ?? '');
$network  = trim($_POST['network'] ?? 'TRC20');
$notes    = trim($_POST['notes'] ?? '');

$min_dep = (float)(get_setting($pdo, 'min_deposit', '10'));

if ($amount < $min_dep) api_error("Minimum deposit is ₹{$min_dep}");
if (empty($tx_hash)) api_error('Transaction hash / reference is required');

// Check for duplicate tx_hash
$dup = $pdo->prepare("SELECT id FROM deposits WHERE tx_hash = ?");
$dup->execute([$tx_hash]);
if ($dup->fetch()) api_error('This transaction hash has already been submitted');

// Handle screenshot upload
$screenshot = null;
if (!empty($_FILES['screenshot']) && $_FILES['screenshot']['error'] === UPLOAD_ERR_OK) {
    $screenshot = upload_screenshot($_FILES['screenshot']);
}

try {
    $pdo->prepare("INSERT INTO deposits (user_id, amount, tx_hash, network, notes, screenshot, status) VALUES (?,?,?,?,?,?,'pending')")
        ->execute([$uid, $amount, $tx_hash, $network, $notes, $screenshot]);
    
    // Log transaction as pending
    $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'deposit',?,'pending')")
        ->execute([$uid, $amount, "Deposit submitted via {$network} (Ref: {$tx_hash})"]);
        
    // Send In-App Notification
    $notif_msg = "Your deposit request for ₹" . number_format($amount, 2) . " has been submitted successfully and is pending admin verification.";
    $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'info')")
        ->execute([$uid, 'Deposit Request Submitted', $notif_msg]);

    // Send Email Notification
    if (!empty($u['email'])) {
        send_transaction_email($pdo, $u['email'], $u['username'], 'deposit', $amount, 'pending', $notif_msg);
    }
    
    api_success(['deposit_id' => $pdo->lastInsertId()], 'Deposit submitted. Admin will verify within 24 hours.');
} catch (Exception $e) {
    api_error('Failed to submit deposit: ' . $e->getMessage());
}
