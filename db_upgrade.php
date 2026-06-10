<?php
// ============================================================
// db_upgrade.php - Add missing columns and tables
// Run once: http://localhost/Infinitegrow/db_upgrade.php
// ============================================================
require_once __DIR__ . '/includes/db.php';

$results = [];

$upgrades = [
    // Add missing columns to investments
    "ALTER TABLE investments ADD COLUMN IF NOT EXISTS total_earned DECIMAL(12,2) NOT NULL DEFAULT 0.00",
    "ALTER TABLE investments ADD COLUMN IF NOT EXISTS market VARCHAR(50) NOT NULL DEFAULT 'general'",
    "ALTER TABLE investments ADD COLUMN IF NOT EXISTS status ENUM('active','completed','paused') NOT NULL DEFAULT 'active'",
    "ALTER TABLE investments ADD COLUMN IF NOT EXISTS started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP",
    
    // Add missing columns to deposits
    "ALTER TABLE deposits ADD COLUMN IF NOT EXISTS tx_hash VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE deposits ADD COLUMN IF NOT EXISTS network VARCHAR(50) DEFAULT 'TRC20'",
    "ALTER TABLE deposits ADD COLUMN IF NOT EXISTS notes TEXT DEFAULT NULL",
    "ALTER TABLE deposits ADD COLUMN IF NOT EXISTS screenshot VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE deposits ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL DEFAULT NULL",
    "ALTER TABLE deposits ADD COLUMN IF NOT EXISTS admin_note TEXT DEFAULT NULL",
    
    // Add missing columns to withdrawals
    "ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS fee DECIMAL(10,2) DEFAULT 0.00",
    "ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS net_amount DECIMAL(12,2) DEFAULT 0.00",
    "ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS wallet_address VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS network VARCHAR(50) DEFAULT 'TRC20'",
    "ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS tx_hash VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS processed_at TIMESTAMP NULL DEFAULT NULL",
    "ALTER TABLE withdrawals ADD COLUMN IF NOT EXISTS admin_note TEXT DEFAULT NULL",
    
    // Commissions table
    "CREATE TABLE IF NOT EXISTS commissions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        from_user_id INT DEFAULT 0,
        type ENUM('referral','binary','roi','weekly_rank','admin') NOT NULL DEFAULT 'referral',
        amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
        description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id)
    )",
    
    // Transfers table
    "CREATE TABLE IF NOT EXISTS transfers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        from_user_id INT NOT NULL,
        to_user_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(from_user_id),
        INDEX(to_user_id)
    )",
    
    // Transactions table
    "CREATE TABLE IF NOT EXISTS transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        amount DECIMAL(12,2) NOT NULL,
        type VARCHAR(50) NOT NULL,
        description TEXT,
        status ENUM('pending','completed','rejected') DEFAULT 'completed',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX(user_id),
        INDEX(type),
        INDEX(created_at)
    )",
    
    // Add settings if missing
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('usdt_wallet_address', 'TRXxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx')",
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('min_deposit', '10')",
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('min_withdrawal', '10')",
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('daily_profit_rate', '1')",
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('endorsement_referral_pct', '8')",
    "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('matching_bonus_pct', '8')",
];

foreach ($upgrades as $sql) {
    try {
        $pdo->exec($sql);
        $label = substr(trim($sql), 0, 60) . '...';
        $results[] = ['ok' => true, 'sql' => $label];
    } catch (PDOException $e) {
        $results[] = ['ok' => false, 'sql' => substr(trim($sql),0,60), 'err' => $e->getMessage()];
    }
}

header('Content-Type: text/html; charset=utf-8');
echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>DB Upgrade</title><style>body{font-family:monospace;padding:20px;background:#0f172a;color:#fff}.ok{color:#22c55e}.err{color:#ef4444}</style></head><body>';
echo '<h2>Database Upgrade Results</h2>';
foreach ($results as $r) {
    $cls = $r['ok'] ? 'ok' : 'err';
    $ico = $r['ok'] ? '✅' : '❌';
    echo "<p class='{$cls}'>{$ico} " . htmlspecialchars($r['sql']);
    if (!$r['ok']) echo ' — ' . htmlspecialchars($r['err']);
    echo '</p>';
}
echo '<p style="margin-top:20px;color:#22D3EE">✅ Database upgrade complete! <a href="/Infinitegrow/user/dashboard.php" style="color:#A855F7">Go to Dashboard</a></p>';
echo '</body></html>';
