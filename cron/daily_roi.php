<?php
// ============================================================
// cron/daily_roi.php - Daily ROI Distribution Engine
// 
// INDUSTRIALIZATION & GO-LIVE SETUP (Currently Commented/Local Mode)
// ------------------------------------------------------------
// When migrating to a live production server (cPanel, AWS, Hostinger):
// 1. Open your server's control panel and navigate to "Cron Jobs".
// 2. Add a new Cron Job to run this script automatically every day.
// 3. Command to execute: 
//    0 0 * * * /usr/local/bin/php /home/username/public_html/cron/daily_roi.php
// 
// Note: The "0 0 * * *" timing means it will execute exactly at Midnight server time.
// ============================================================
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$log = [];
$log[] = "=== Daily ROI Run: " . date('Y-m-d H:i:s') . " ===";

// Get daily profit rate from settings
$daily_rate = (float)(get_setting($pdo, 'daily_profit_rate', '1'));

// Fetch all active investments that haven't hit max_return
$stmt = $pdo->prepare("
    SELECT i.*, u.wallet_balance
    FROM investments i
    JOIN users u ON u.id = i.user_id
    WHERE i.status = 'active' AND i.total_earned < i.max_return
");
$stmt->execute();
$investments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$log[] = "Active investments to process: " . count($investments);
$total_distributed = 0;

foreach ($investments as $inv) {
    $roi_pct    = (float)$inv['daily_roi'];
    $amount     = (float)$inv['amount'];
    $earned     = (float)$inv['total_earned'];
    $max_return = (float)$inv['max_return'];
    
    // Calculate today's ROI
    $daily_profit = round($amount * ($roi_pct / 100), 2);
    
    // Cap at max_return
    $remaining = $max_return - $earned;
    if ($daily_profit > $remaining) {
        $daily_profit = $remaining;
    }
    
    if ($daily_profit <= 0) {
        // Investment completed - mark as completed
        $pdo->prepare("UPDATE investments SET status = 'completed' WHERE id = ?")->execute([$inv['id']]);
        $log[] = "  Investment #{$inv['id']} completed (max return reached)";
        continue;
    }
    
    $pdo->beginTransaction();
    try {
        // Credit user wallet
        $pdo->prepare("UPDATE users SET wallet_balance = wallet_balance + ?, total_commission = total_commission + ? WHERE id = ?")
            ->execute([$daily_profit, $daily_profit, $inv['user_id']]);
        
        // Update investment earned
        $new_earned = $earned + $daily_profit;
        $new_status = ($new_earned >= $max_return) ? 'completed' : 'active';
        $pdo->prepare("UPDATE investments SET total_earned = ?, status = ? WHERE id = ?")
            ->execute([$new_earned, $new_status, $inv['id']]);
        
        // Log transaction
        $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, status) VALUES (?,?,'roi',?,'completed')")
            ->execute([$inv['user_id'], $daily_profit, "Daily ROI {$roi_pct}% on Investment #{$inv['id']}"]);
        
        $pdo->commit();
        $total_distributed += $daily_profit;
        $log[] = "  User #{$inv['user_id']}: +\${$daily_profit} ROI (Investment #{$inv['id']})";
    } catch (Exception $e) {
        $pdo->rollBack();
        $log[] = "  ERROR on Investment #{$inv['id']}: " . $e->getMessage();
    }
}

$log[] = "Total ROI Distributed: \${$total_distributed}";
$log[] = "=== Done ===";

// Write log file
$log_path = __DIR__ . '/../storage/logs/roi_' . date('Y-m-d') . '.log';
if (!is_dir(dirname($log_path))) mkdir(dirname($log_path), 0755, true);
file_put_contents($log_path, implode("\n", $log) . "\n", FILE_APPEND);

echo implode("\n", $log) . "\n";
