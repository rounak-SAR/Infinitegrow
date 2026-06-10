<?php
// ============================================================
// cron/binary_match.php - Binary Matching Bonus Engine
// Run daily after daily_roi.php: 5 0 * * * php /path/to/binary_match.php
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$log = [];
$log[] = "=== Binary Match Run: " . date('Y-m-d H:i:s') . " ===";

$matching_pct = (float)(get_setting($pdo, 'matching_bonus_pct', '8'));

// Get all active users who have both left and right leg business
$stmt = $pdo->prepare("
    SELECT id, username, left_carry, right_carry, left_business, right_business
    FROM users 
    WHERE status = 'active' 
    AND (left_carry > 0 OR left_business > 0)
    AND (right_carry > 0 OR right_business > 0)
");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$log[] = "Users with binary legs to process: " . count($users);
$total_bonus = 0;

foreach ($users as $user) {
    $left  = (float)$user['left_carry'] + (float)$user['left_business'];
    $right = (float)$user['right_carry'] + (float)$user['right_business'];
    
    // Matching amount = minimum of both legs
    $matched = min($left, $right);
    if ($matched <= 0) continue;
    
    $bonus = round($matched * ($matching_pct / 100), 2);
    if ($bonus < 0.01) continue;
    
    // Remaining carry (unmatched volume)
    $left_carry_new  = max(0, $left - $matched);
    $right_carry_new = max(0, $right - $matched);

    // Business Protection: Binary Capping (Industry Standard)
    // A user cannot earn more binary bonus in a day than their own active investment amount.
    $cap_stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM investments WHERE user_id = ? AND status = 'active'");
    $cap_stmt->execute([$user['id']]);
    $user_active_invested = (float)$cap_stmt->fetchColumn();
    
    $capped_msg = "";
    if ($bonus > $user_active_invested) {
        $bonus = $user_active_invested;
        $capped_msg = " (Capped at user's active investment: \${$user_active_invested})";
    }

    if ($bonus < 0.01) {
        // If cap is 0, update carry but don't pay bonus
        $pdo->prepare("UPDATE users SET left_carry = ?, right_carry = ?, left_business = 0, right_business = 0 WHERE id = ?")
            ->execute([$left_carry_new, $right_carry_new, $user['id']]);
        $log[] = "  User #{$user['id']} skipped: No active investment to receive binary bonus.";
        continue;
    }
    
    $pdo->beginTransaction();
    try {
        // Credit bonus
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ?, total_commission = total_commission + ?, left_carry = ?, right_carry = ?, left_business = 0, right_business = 0 WHERE id = ?")
            ->execute([$bonus, $bonus, $left_carry_new, $right_carry_new, $user['id']]);
        
        // Log transaction
        $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'binary_bonus',?,'completed')")
            ->execute([$user['id'], $bonus, "Binary matching bonus: L=\${$left} vs R=\${$right}, matched=\${$matched}{$capped_msg}"]);
        
        // Log commission
        $pdo->prepare("INSERT INTO commissions (user_id, from_user_id, type, amount) VALUES (?,0,'binary',?)")
            ->execute([$user['id'], $bonus]);
        
        $pdo->commit();
        $total_bonus += $bonus;
        $log[] = "  User #{$user['id']} ({$user['username']}): +\${$bonus} binary bonus (matched: \${$matched}){$capped_msg}";
    } catch (Exception $e) {
        $pdo->rollBack();
        $log[] = "  ERROR User #{$user['id']}: " . $e->getMessage();
    }
}

$log[] = "Total Binary Bonus Distributed: \${$total_bonus}";
$log[] = "=== Done ===";

$log_path = __DIR__ . '/../storage/logs/binary_' . date('Y-m-d') . '.log';
if (!is_dir(dirname($log_path))) mkdir(dirname($log_path), 0755, true);
file_put_contents($log_path, implode("\n", $log) . "\n", FILE_APPEND);

echo implode("\n", $log) . "\n";
