<?php
$current_page = basename($_SERVER['PHP_SELF']);
$user_data    = isset($user) ? $user : current_user($pdo);
$initials     = strtoupper(substr($user_data['username'] ?? 'IG', 0, 2));
?>
<aside class="app-sidebar" id="appSidebar">
  <!-- Logo -->
  <div class="side-logo">
    <div class="side-logo-icon">💠</div>
    <div class="side-logo-text">AVENEXTURE</div>
  </div>

  <!-- Nav -->
  <nav class="side-nav">
    <a href="dashboard.php" class="nav-item <?= $current_page==='dashboard.php'?'active':'' ?>">
      <span class="nav-icon">🏠</span> Dashboard
    </a>
    <a href="deposit.php" class="nav-item <?= $current_page==='deposit.php'?'active':'' ?>">
      <span class="nav-icon">📈</span> Trade
    </a>
    <a href="transactions.php" class="nav-item <?= $current_page==='transactions.php'?'active':'' ?>">
      <span class="nav-icon">📋</span> Transactions
    </a>
    <a href="my_tree.php" class="nav-item <?= $current_page==='my_tree.php'?'active':'' ?>">
      <span class="nav-icon">👥</span> Referrals
    </a>
    <a href="profile.php" class="nav-item <?= $current_page==='profile.php'?'active':'' ?>">
      <span class="nav-icon">⚙️</span> Settings
    </a>
    <a href="../logout.php" class="nav-item" style="margin-top:20px; color:var(--red)">
      <span class="nav-icon">🚪</span> Logout
    </a>
  </nav>

  <!-- Upgrade Box -->
  <div class="upgrade-box">
    <!-- Inline simple SVG for the glowing box in the design -->
    <div style="font-size:3rem;margin-bottom:10px;filter:drop-shadow(0 0 10px var(--cyan))">🧊</div>
    <h4>Grow Your Journey</h4>
    <p>Explore premium features and grow your earnings.</p>
    <a href="deposit.php" class="btn-upgrade">Upgrade Now</a>
  </div>

  <!-- User Profile -->
  <div class="user-profile" onclick="location.href='profile.php'">
    <div class="user-avatar"><?= h($initials) ?></div>
    <div class="user-info">
      <div class="user-name"><?= h($user_data['full_name'] ?: $user_data['username']) ?></div>
      <div class="user-role">Premium User</div>
    </div>
    <div style="color:var(--text-mut)">›</div>
  </div>
</aside>

