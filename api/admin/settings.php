<?php
// ============================================================
// api/admin/settings.php - Platform Settings API
// ============================================================
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../core/response.php';

api_admin_auth();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    api_success($rows);
}

if ($method === 'POST') {
    $data = $_POST;
    if (empty($data)) {
        $data = json_decode(file_get_contents('php://input'), true) ?? [];
    }
    
    $allowed = [
        'site_name', 'site_tagline', 'min_deposit', 'max_deposit', 'min_withdrawal',
        'referral_commission_pct', 'binary_commission_pct', 'daily_profit_rate',
        'endorsement_referral_pct', 'matching_bonus_pct', 'upi_id',
        'hero_badge', 'hero_title', 'hero_subtitle', 'footer_text',
        'step1_title', 'step1_desc', 'step2_title', 'step2_desc',
        'step3_title', 'step3_desc', 'step4_title', 'step4_desc',
        'weekly_ranking_enabled', 'hierarchical_level_1_pct', 'hierarchical_level_2_pct',
        'hierarchical_level_3_pct', 'hierarchical_level_4_pct', 'hierarchical_level_5_pct',
        'weekly_rank_1_amount', 'weekly_rank_2_amount', 'weekly_rank_3_amount',
        'weekly_rank_4_amount', 'weekly_rank_5_amount',
        'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_from_name', 'smtp_enabled',
    ];
    
    $updated = [];
    foreach ($allowed as $key) {
        if (array_key_exists($key, $data)) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")
                ->execute([$key, $data[$key], $data[$key]]);
            $updated[] = $key;
        }
    }
    
    api_success(['updated' => $updated], count($updated) . ' settings saved');
}

api_error('Method not allowed', 405);
