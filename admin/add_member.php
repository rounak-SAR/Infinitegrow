<?php
// admin/add_member.php — Add New Member
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_admin_login();

$site_name = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$msg = '';

// Generate a unique ID (like AV537127, but we use IG format)
$new_member_id = generate_referral_code($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $introducer_id = trim($_POST['introducer_id'] ?? '');
    $name          = trim($_POST['name'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $mobile        = trim($_POST['mobile'] ?? '');
    $address       = trim($_POST['address'] ?? '');
    $city          = trim($_POST['city'] ?? '');
    $pin_code      = trim($_POST['pin_code'] ?? '');
    $country       = trim($_POST['country'] ?? '');
    
    // Find introducer (sponsor)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE referral_code = ? LIMIT 1");
    $stmt->execute([$introducer_id]);
    $sponsor_id = $stmt->fetchColumn() ?: null;
    
    if (!$sponsor_id && $introducer_id) {
        $msg = "❌ Invalid Introducer ID.";
    } elseif ($name && $email && $mobile) {
        $password = generate_password(8);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        try {
            $pdo->prepare("INSERT INTO users (username, full_name, email, mobile, password_hash, referral_code, referred_by, address, status, created_at) VALUES (?,?,?,?,?,?,?,?,'active',NOW())")
                ->execute([$email, $name, $email, $mobile, $hash, $new_member_id, $sponsor_id, "$address, $city, $pin_code, $country"]);
                
            $msg = "✅ Member added successfully! Default Password: " . $password;
            // Generate a new ID for the next potential user
            $new_member_id = generate_referral_code($pdo);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) $msg = "❌ Email or Mobile already exists.";
            else $msg = "❌ Error adding member.";
        }
    } else {
        $msg = "❌ Required fields are missing.";
    }
}

$page_title = 'Add New Member';
$page_sub   = 'Register a new member to the platform manually';

$countries = [
    "Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Antigua and Barbuda", "Argentina", "Armenia", "Australia", "Austria", "Azerbaijan", "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bhutan", "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brazil", "Brunei", "Bulgaria", "Burkina Faso", "Burundi", "Cabo Verde", "Cambodia", "Cameroon", "Canada", "Central African Republic", "Chad", "Chile", "China", "Colombia", "Comoros", "Congo", "Costa Rica", "Croatia", "Cuba", "Cyprus", "Czech Republic", "Denmark", "Djibouti", "Dominica", "Dominican Republic", "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini", "Ethiopia", "Fiji", "Finland", "France", "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Greece", "Grenada", "Guatemala", "Guinea", "Guinea-Bissau", "Guyana", "Haiti", "Honduras", "Hungary", "Iceland", "India", "Indonesia", "Iran", "Iraq", "Ireland", "Israel", "Italy", "Jamaica", "Japan", "Jordan", "Kazakhstan", "Kenya", "Kiribati", "Korea, North", "Korea, South", "Kosovo", "Kuwait", "Kyrgyzstan", "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg", "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Marshall Islands", "Mauritania", "Mauritius", "Mexico", "Micronesia", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar", "Namibia", "Nauru", "Nepal", "Netherlands", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Macedonia", "Norway", "Oman", "Pakistan", "Palau", "Palestine", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Poland", "Portugal", "Qatar", "Romania", "Russia", "Rwanda", "Saint Kitts and Nevis", "Saint Lucia", "Saint Vincent and the Grenadines", "Samoa", "San Marino", "Sao Tome and Principe", "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Solomon Islands", "Somalia", "South Africa", "South Sudan", "Spain", "Sri Lanka", "Sudan", "Suriname", "Sweden", "Switzerland", "Syria", "Taiwan", "Tajikistan", "Tanzania", "Thailand", "Timor-Leste", "Togo", "Tonga", "Trinidad and Tobago", "Tunisia", "Turkey", "Turkmenistan", "Tuvalu", "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States", "Uruguay", "Uzbekistan", "Vanuatu", "Vatican City", "Venezuela", "Vietnam", "Yemen", "Zambia", "Zimbabwe"
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" href="<?= BASE_URL ?>/icon.jpg">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Add Member — <?= h($site_name) ?> Admin</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <style>
    .am-form-grid {
      display: grid;
      grid-template-columns: 200px 1fr;
      align-items: center;
      gap: 20px;
      margin-bottom: 20px;
    }
    @media (max-width: 768px) {
      .am-form-grid { grid-template-columns: 1fr; gap: 5px; margin-bottom: 15px; }
    }
    .am-label { font-weight: 500; color: var(--text-muted); }
    .card-dark { background: var(--navy-card); border: 1px solid var(--border); border-radius: 4px; padding: 30px; }
    .card-header-dark { font-size: 1rem; font-weight: 700; color: var(--text); text-transform: uppercase; margin-bottom: 30px; border-bottom: 1px solid var(--border); padding-bottom: 15px; }
  </style>
</head>
<body>
<div class="panel-wrap">
  <?php include __DIR__ . '/partials/sidebar.php'; ?>
  <div class="main-content">
    <?php include __DIR__ . '/partials/topbar.php'; ?>
    <div class="page-body">

      <?php if ($msg): ?>
        <div class="alert <?= str_starts_with($msg,'✅')?'alert-success':'alert-danger' ?>" style="font-size:1rem; font-weight:600"><?= h($msg) ?></div>
      <?php endif; ?>

      <div class="card-dark" style="max-width:800px; margin:0 auto">
        <div class="card-header-dark">ADD NEW MEMBER</div>
        <form method="POST">
          
          <div class="am-form-grid">
            <div class="am-label">Member ID</div>
            <div><input type="text" value="<?= $new_member_id ?>" class="form-control" style="opacity:0.7; cursor:not-allowed;" readonly></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">Introducer ID</div>
            <div><input type="text" name="introducer_id" placeholder="Enter Introducer" class="form-control"></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">Name</div>
            <div><input type="text" name="name" placeholder="Name" class="form-control" required></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">Email</div>
            <div><input type="email" name="email" placeholder="Email" class="form-control" required></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">Mobile No</div>
            <div><input type="text" name="mobile" placeholder="Mobile No" class="form-control" required></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">Address</div>
            <div><textarea name="address" placeholder="Address" class="form-control" rows="3"></textarea></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">City</div>
            <div><input type="text" name="city" placeholder="Enter City" class="form-control"></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">PIN Code</div>
            <div><input type="text" name="pin_code" placeholder="ZIP code" class="form-control"></div>
          </div>

          <div class="am-form-grid">
            <div class="am-label">Country</div>
            <div>
              <select name="country" class="form-control" required>
                <option value="">Please Select</option>
                <?php foreach($countries as $c): ?>
                  <option value="<?= h($c) ?>"><?= h($c) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div style="text-align:right; margin-top:30px">
             <button type="submit" class="btn btn-gold" style="padding:10px 30px; font-weight:600">SUBMIT</button>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>
</body>
</html>
