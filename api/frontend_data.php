<?php
// api/frontend_data.php — API for Dynamic Frontend Content
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow external frontend fetching
require_once __DIR__ . '/../includes/db.php';

// Fetch all settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings = [];
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Live stats
$total_users  = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active'")->fetchColumn();
$total_invest = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM deposits WHERE status='approved'")->fetchColumn();
$total_comm   = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM commissions")->fetchColumn();

// Default values if not set
$data = [
    'site_name' => $settings['site_name'] ?? 'InfiniteGrow Club',
    'site_tagline' => $settings['site_tagline'] ?? 'Grow Your Wealth Together',
    'min_deposit' => $settings['min_deposit'] ?? '500',
    'max_deposit' => $settings['max_deposit'] ?? '5000',
    
    'hero_badge' => $settings['hero_badge'] ?? 'UK based Investment Club . EST .2024',
    'hero_title' => $settings['hero_title'] ?? 'Multiply Your Wealth With Smart Binary Investment',
    'hero_subtitle' => $settings['hero_subtitle'] ?? 'Designers and typesetters use it to fill a web page or brochure because its standard word lengths and natural letter spacing give an accurate feel of how a finished, readable document will look—without the distraction of an actual, meaningful message',
    
    'step1_title' => $settings['step1_title'] ?? 'Register',
    'step1_desc' => $settings['step1_desc'] ?? 'Sign up with a valid referral code. Your auto-generated password is shown instantly.',
    
    'step2_title' => $settings['step2_title'] ?? 'Deposit',
    'step2_desc' => $settings['step2_desc'] ?? 'Transfer via UPI/bank transfer and upload your screenshot.',
    
    'step3_title' => $settings['step3_title'] ?? 'Build Your Team',
    'step3_desc' => $settings['step3_desc'] ?? 'Share your referral code. Earn instantly when your referrals invest.',
    
    'step4_title' => $settings['step4_title'] ?? 'Earn Binary Bonuses',
    'step4_desc' => $settings['step4_desc'] ?? 'When your left and right team investments match 1:1, earn on the matched amount.',
    
    'footer_text' => $settings['footer_text'] ?? '© ' . date('Y') . ' InfiniteGrow Club — Investment Company UK. All rights reserved.',
    
    'stats' => [
        'total_users' => $total_users,
        'total_invested' => $total_invest,
        'total_commissions' => $total_comm
    ]
];

echo json_encode(['status' => 'success', 'data' => $data]);
