<?php
// admin/settings.php — Site Settings & UPI Config
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = ['site_name','site_tagline','min_deposit','max_deposit','min_withdrawal',
               'referral_commission_pct','binary_commission_pct','upi_id','usdt_wallet_address',
               'smtp_host','smtp_port','smtp_user','smtp_pass','smtp_from','smtp_from_name','smtp_enabled',
               'hero_badge', 'hero_title', 'hero_subtitle', 'footer_text',
               'step1_title', 'step1_desc', 'step2_title', 'step2_desc',
               'step3_title', 'step3_desc', 'step4_title', 'step4_desc',
               'daily_profit_rate','endorsement_referral_pct',
               'hierarchical_level_1_pct','hierarchical_level_2_pct','hierarchical_level_3_pct',
               'hierarchical_level_4_pct','hierarchical_level_5_pct',
               'matching_bonus_pct'];

    foreach ($fields as $key) {
        if (isset($_POST[$key])) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")
                ->execute([$key, $_POST[$key], $_POST[$key]]);
        }
    }

    // UPI QR upload
    if (isset($_FILES['upi_qr']) && $_FILES['upi_qr']['error'] === UPLOAD_ERR_OK) {
        $qr = upload_screenshot($_FILES['upi_qr']);
        if ($qr) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('upi_qr_image',?) ON DUPLICATE KEY UPDATE setting_value=?")
                ->execute([$qr, $qr]);
        }
    }

    // Admin password change
    if (!empty($_POST['new_password'])) {
        $hash = password_hash($_POST['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("UPDATE admins SET password_hash=? WHERE id=?")->execute([$hash, $_SESSION['admin_id']]);
        $msg = '✅ Settings & password updated successfully.';
    } else {
        $msg = '✅ Settings saved successfully.';
    }
}

// Load all settings
$all_settings = [];
foreach ($pdo->query("SELECT setting_key, setting_value FROM settings") as $row) {
    $all_settings[$row['setting_key']] = $row['setting_value'];
}
function s(array $settings, string $key, string $default=''): string {
    return htmlspecialchars($settings[$key] ?? $default, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Settings — <?= h($site_name) ?></title>
  <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <button class="hamburger" onclick="toggleSidebar()">☰</button>
        <div class="topbar-title"><h1>Settings</h1><p>Platform configuration</p></div>
      </div>
    </div>
    <div class="page-body">

      <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div class="grid-2" style="gap:24px;align-items:start">

          <!-- General Settings -->
          <div class="card">
            <h3 style="margin-bottom:20px;color:var(--gold)">⚙️ General Settings</h3>
            <div class="form-group">
              <label class="form-label">Site Name</label>
              <input type="text" name="site_name" class="form-control" value="<?= s($all_settings,'site_name','InfiniteGrow Club') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Site Tagline</label>
              <input type="text" name="site_tagline" class="form-control" value="<?= s($all_settings,'site_tagline') ?>">
            </div>
            <div class="grid-2">
              <div class="form-group">
                <label class="form-label">Min Deposit (₹)</label>
                <input type="number" name="min_deposit" class="form-control" value="<?= s($all_settings,'min_deposit','500') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Max Deposit (₹)</label>
                <input type="number" name="max_deposit" class="form-control" value="<?= s($all_settings,'max_deposit','5000') ?>">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Min Withdrawal (₹)</label>
              <input type="number" name="min_withdrawal" class="form-control" value="<?= s($all_settings,'min_withdrawal','200') ?>">
            </div>
            <div class="grid-2">
              <div class="form-group">
                <label class="form-label">Referral Commission %</label>
                <input type="number" step="0.01" name="referral_commission_pct" class="form-control" value="<?= s($all_settings,'referral_commission_pct','8') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Binary Commission %</label>
                <input type="number" step="0.01" name="binary_commission_pct" class="form-control" value="<?= s($all_settings,'binary_commission_pct','8') ?>">
              </div>
            </div>
          </div>

          <!-- UPI Payment Settings -->
          <div class="card">
            <h3 style="margin-bottom:20px;color:var(--emerald)">💳 Payment Settings</h3>
            <div class="form-group">
              <label class="form-label">UPI ID (For INR Deposits)</label>
              <input type="text" name="upi_id" class="form-control" value="<?= s($all_settings,'upi_id') ?>" placeholder="yourname@paytm">
            </div>
            <div class="form-group">
              <label class="form-label">Upload UPI QR Code Image</label>
              <input type="file" name="upi_qr" class="form-control" accept="image/*">
              <?php if (!empty($all_settings['upi_qr_image'])): ?>
                <div style="margin-top:10px">
                  <img src="../assets/uploads/<?= h($all_settings['upi_qr_image']) ?>" style="max-width:140px;border-radius:8px;border:1px solid var(--border)" alt="Current QR">
                  <div style="font-size:0.75rem;color:var(--text-muted);margin-top:4px">Current QR Code</div>
                </div>
              <?php endif; ?>
            </div>
            <div class="form-group mt-3">
              <label class="form-label">USDT Wallet Address (BEP20 / TRC20)</label>
              <input type="text" name="usdt_wallet_address" class="form-control" value="<?= s($all_settings,'usdt_wallet_address') ?>" placeholder="TRXxxxxxxxxxxxxxxxxxxxxxxxxxx">
            </div>

            <hr class="divider">
            <h3 style="margin-bottom:16px;font-size:0.95rem;color:var(--gold)">🔐 Change Admin Password</h3>
            <div class="form-group">
              <label class="form-label">New Password (leave blank to keep current)</label>
              <input type="password" name="new_password" class="form-control" placeholder="New admin password" autocomplete="new-password">
            </div>
          </div>
        </div>

        <!-- Frontend Content CMS -->
        <div class="card mt-3">
          <h3 style="margin-bottom:20px;color:var(--text)">🖥️ Frontend Content (CMS)</h3>
          
          <h4 style="font-size:0.95rem;color:var(--gold);margin-bottom:12px">Hero Section</h4>
          <div class="form-group">
            <label class="form-label">Hero Badge Text</label>
            <input type="text" name="hero_badge" class="form-control" value="<?= s($all_settings,'hero_badge','🇬🇧 UK Based Investment Club &nbsp;·&nbsp; EST. 2024') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Hero Title (HTML allowed)</label>
            <input type="text" name="hero_title" class="form-control" value="<?= s($all_settings,'hero_title','Multiply Your Wealth with <span class="highlight">Smart Binary</span> Investing') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Hero Subtitle</label>
            <textarea name="hero_subtitle" class="form-control" rows="2"><?= s($all_settings,'hero_subtitle','Join thousands of investors earning through our powerful 1:1 binary matching system. Start with as little as ₹500 — grow without limits.') ?></textarea>
          </div>

          <hr class="divider">
          <h4 style="font-size:0.95rem;color:var(--gold);margin-bottom:12px">How It Works Steps</h4>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Step 1 Title</label>
              <input type="text" name="step1_title" class="form-control" value="<?= s($all_settings,'step1_title','Register') ?>">
              <label class="form-label mt-1">Step 1 Description</label>
              <input type="text" name="step1_desc" class="form-control" value="<?= s($all_settings,'step1_desc','Sign up with a valid referral code. Your auto-generated password is shown instantly.') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Step 2 Title</label>
              <input type="text" name="step2_title" class="form-control" value="<?= s($all_settings,'step2_title','Deposit') ?>">
              <label class="form-label mt-1">Step 2 Description</label>
              <input type="text" name="step2_desc" class="form-control" value="<?= s($all_settings,'step2_desc','Transfer ₹500–₹5,000 via UPI/bank transfer and upload your screenshot.') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Step 3 Title</label>
              <input type="text" name="step3_title" class="form-control" value="<?= s($all_settings,'step3_title','Build Your Team') ?>">
              <label class="form-label mt-1">Step 3 Description</label>
              <input type="text" name="step3_desc" class="form-control" value="<?= s($all_settings,'step3_desc','Share your referral code. Earn 8% instantly when your referrals invest.') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Step 4 Title</label>
              <input type="text" name="step4_title" class="form-control" value="<?= s($all_settings,'step4_title','Earn Binary Bonuses') ?>">
              <label class="form-label mt-1">Step 4 Description</label>
              <input type="text" name="step4_desc" class="form-control" value="<?= s($all_settings,'step4_desc','When your left and right team investments match 1:1, earn 8% on the matched amount.') ?>">
            </div>
          </div>

          <hr class="divider">
          <h4 style="font-size:0.95rem;color:var(--gold);margin-bottom:12px">Footer</h4>
          <div class="form-group">
            <label class="form-label">Footer Text (HTML allowed)</label>
            <input type="text" name="footer_text" class="form-control" value="<?= s($all_settings,'footer_text','© ' . date('Y') . ' InfiniteGrow Club — Investment Company UK. All rights reserved.') ?>">
          </div>
        </div>

        <!-- Payment Rate Settings -->
        <div class="card mt-3">
          <h3 style="margin-bottom:20px;color:var(--gold)">💰 Payment Rate Settings</h3>
          <p style="color:var(--text-muted);font-size:0.85rem;margin-bottom:16px">Configure all commission & bonus rates. These are used by the Manage Payment module.</p>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">Daily Profit Rate (%)</label>
              <input type="number" step="0.01" name="daily_profit_rate" class="form-control" value="<?= s($all_settings,'daily_profit_rate','1') ?>">
              <small style="color:var(--text-muted)">ROI % paid daily on user investments</small>
            </div>
            <div class="form-group">
              <label class="form-label">Endorsement Referral (%)</label>
              <input type="number" step="0.01" name="endorsement_referral_pct" class="form-control" value="<?= s($all_settings,'endorsement_referral_pct','8') ?>">
              <small style="color:var(--text-muted)">Direct referral commission on deposits</small>
            </div>
            <div class="form-group">
              <label class="form-label">Matching Bonus (%)</label>
              <input type="number" step="0.01" name="matching_bonus_pct" class="form-control" value="<?= s($all_settings,'matching_bonus_pct','8') ?>">
              <small style="color:var(--text-muted)">Binary tree 1:1 matching percentage</small>
            </div>
          </div>

          <hr class="divider">
          <h4 style="font-size:0.95rem;color:var(--gold);margin-bottom:12px">📊 Hierarchical Revenue (Level-wise %)</h4>
          <div class="grid-2">
            <div class="form-group"><label class="form-label">Level 1 (%)</label><input type="number" step="0.01" name="hierarchical_level_1_pct" class="form-control" value="<?= s($all_settings,'hierarchical_level_1_pct','5') ?>"></div>
            <div class="form-group"><label class="form-label">Level 2 (%)</label><input type="number" step="0.01" name="hierarchical_level_2_pct" class="form-control" value="<?= s($all_settings,'hierarchical_level_2_pct','3') ?>"></div>
            <div class="form-group"><label class="form-label">Level 3 (%)</label><input type="number" step="0.01" name="hierarchical_level_3_pct" class="form-control" value="<?= s($all_settings,'hierarchical_level_3_pct','2') ?>"></div>
            <div class="form-group"><label class="form-label">Level 4 (%)</label><input type="number" step="0.01" name="hierarchical_level_4_pct" class="form-control" value="<?= s($all_settings,'hierarchical_level_4_pct','1') ?>"></div>
            <div class="form-group"><label class="form-label">Level 5 (%)</label><input type="number" step="0.01" name="hierarchical_level_5_pct" class="form-control" value="<?= s($all_settings,'hierarchical_level_5_pct','0.5') ?>"></div>
          </div>
        </div>

        <!-- SMTP Settings -->
        <div class="card mt-3">
          <h3 style="margin-bottom:20px;color:#63b3ed">📧 Email / SMTP Settings <span style="font-size:0.78rem;color:var(--text-muted)">(optional — for sending credentials by email)</span></h3>
          <div class="form-group">
            <label class="form-label">Enable SMTP Email</label>
            <select name="smtp_enabled" class="form-control" style="width:200px">
              <option value="0" <?= ($all_settings['smtp_enabled']??'0')==='0'?'selected':'' ?>>Disabled (show on screen only)</option>
              <option value="1" <?= ($all_settings['smtp_enabled']??'0')==='1'?'selected':'' ?>>Enabled</option>
            </select>
          </div>
          <div class="grid-2">
            <div class="form-group">
              <label class="form-label">SMTP Host</label>
              <input type="text" name="smtp_host" class="form-control" value="<?= s($all_settings,'smtp_host') ?>" placeholder="smtp.gmail.com">
            </div>
            <div class="form-group">
              <label class="form-label">SMTP Port</label>
              <input type="number" name="smtp_port" class="form-control" value="<?= s($all_settings,'smtp_port','587') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">SMTP Username</label>
              <input type="text" name="smtp_user" class="form-control" value="<?= s($all_settings,'smtp_user') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">SMTP Password / App Password</label>
              <input type="password" name="smtp_pass" class="form-control" placeholder="Leave blank to keep existing">
            </div>
            <div class="form-group">
              <label class="form-label">From Email</label>
              <input type="email" name="smtp_from" class="form-control" value="<?= s($all_settings,'smtp_from') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">From Name</label>
              <input type="text" name="smtp_from_name" class="form-control" value="<?= s($all_settings,'smtp_from_name','InfiniteGrow Club') ?>">
            </div>
          </div>
        </div>

        <div style="margin-top:24px">
          <button type="submit" class="btn btn-gold" style="padding:14px 40px;font-size:1rem">💾 Save All Settings</button>
        </div>
      </form>

    </div>
  </div>
</div>

</body>
</html>
