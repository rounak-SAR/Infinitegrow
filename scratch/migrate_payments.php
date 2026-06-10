<?php
// ============================================================
// Migration: Expand commissions table + add payment settings
// ============================================================
require __DIR__ . '/../includes/db.php';

echo "=== Payment System Migration ===\n\n";

// 1. Alter commissions.type to support all 5 payment types
try {
    $pdo->exec("ALTER TABLE commissions MODIFY COLUMN type ENUM('referral','binary','daily_profit','endorsement_referral','hierarchical_revenue','matching_bonus','weekly_ranking') NOT NULL DEFAULT 'referral'");
    echo "✅ commissions.type expanded to 5 payment types\n";
} catch(Exception $e) {
    echo "⚠ type column: " . $e->getMessage() . "\n";
}

// 2. Add level column for hierarchical revenue tracking
$cols = array_column($pdo->query('DESCRIBE commissions')->fetchAll(PDO::FETCH_ASSOC), 'Field');
if (!in_array('level', $cols)) {
    $pdo->exec("ALTER TABLE commissions ADD COLUMN level INT DEFAULT NULL AFTER matched_amount");
    echo "✅ Added 'level' column to commissions\n";
} else {
    echo "ℹ 'level' column already exists\n";
}

// 3. Add status column for payment approval tracking
if (!in_array('status', $cols)) {
    $pdo->exec("ALTER TABLE commissions ADD COLUMN status ENUM('pending','approved','rejected') DEFAULT 'approved' AFTER level");
    echo "✅ Added 'status' column to commissions\n";
} else {
    echo "ℹ 'status' column already exists\n";
}

// 4. Insert default payment-related settings
$payment_settings = [
    'daily_profit_rate'         => '1',       // 1% daily ROI
    'endorsement_referral_pct'  => '8',       // 8% direct referral
    'hierarchical_level_1_pct'  => '5',       // Level 1: 5%
    'hierarchical_level_2_pct'  => '3',       // Level 2: 3%
    'hierarchical_level_3_pct'  => '2',       // Level 3: 2%
    'hierarchical_level_4_pct'  => '1',       // Level 4: 1%
    'hierarchical_level_5_pct'  => '0.5',     // Level 5: 0.5%
    'matching_bonus_pct'        => '8',       // 8% on matched binary
    'weekly_ranking_enabled'    => '1',
    'weekly_rank_1_amount'      => '5000',    // Top performer bonus
    'weekly_rank_2_amount'      => '3000',
    'weekly_rank_3_amount'      => '2000',
    'weekly_rank_4_amount'      => '1000',
    'weekly_rank_5_amount'      => '500',
];

$insert = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=setting_value");
foreach ($payment_settings as $key => $val) {
    $insert->execute([$key, $val]);
}
echo "✅ Payment rate settings inserted (preserved existing values)\n";

// 5. Migrate existing 'referral' type rows → 'endorsement_referral' for clarity
$count = $pdo->exec("UPDATE commissions SET type='endorsement_referral' WHERE type='referral'");
echo "✅ Migrated $count existing referral commissions → endorsement_referral\n";

$count2 = $pdo->exec("UPDATE commissions SET type='matching_bonus' WHERE type='binary'");
echo "✅ Migrated $count2 existing binary commissions → matching_bonus\n";

echo "\n=== Migration Complete ===\n";
