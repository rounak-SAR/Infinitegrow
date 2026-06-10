<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="app-sidebar" id="appSidebar">
  <div class="side-logo">
    <div class="logo-icon">
       <img src="../logo.png" alt="Infinity Growth Club" class="logo-image" style="width: 36px; height: 36px; object-fit: contain;">
    </div>
    <div class="logo-text">INFINITY<span>GROWTH CLUB</span></div>
  </div>

  <nav class="side-nav">
    <a href="dashboard.php" class="nav-item <?= $current_page==='dashboard.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg></span>
      <span class="nav-text">Dashboard</span>
    </a>

    <a href="trade.php" class="nav-item <?= $current_page==='trade.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg></span>
      <span class="nav-text">Trade</span>
    </a>

    <a href="my_tree.php" class="nav-item <?= $current_page==='my_tree.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span>
      <span class="nav-text">Team Network</span>
    </a>
    <a href="referrals.php" class="nav-item <?= $current_page==='referrals.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"></path><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"></path></svg></span>
      <span class="nav-text">Referrals</span>
    </a>
    <a href="rank_journey.php" class="nav-item <?= $current_page==='rank_journey.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span>
      <span class="nav-text">Rank Journey</span>
    </a>
    <a href="wallet.php" class="nav-item <?= $current_page==='wallet.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2" ry="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg></span>
      <span class="nav-text">Wallet</span>
    </a>
    <a href="transactions.php" class="nav-item <?= $current_page==='transactions.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M21 2v6h-6"></path><path d="M3 12a9 9 0 0 1 15-6.7L21 8"></path><path d="M3 22v-6h6"></path><path d="M21 12a9 9 0 0 1-15 6.7L3 16"></path></svg></span>
      <span class="nav-text">Transactions</span>
    </a>
    <a href="bonuses.php" class="nav-item <?= $current_page==='bonuses.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline></svg></span>
      <span class="nav-text">Bonuses</span>
    </a>

    <a href="support.php" class="nav-item <?= $current_page==='support.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span>
      <span class="nav-text">Support</span>
    </a>

    <a href="profile.php" class="nav-item <?= $current_page==='profile.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span>
      <span class="nav-text">Profile</span>
    </a>

    <a href="settings.php" class="nav-item <?= $current_page==='settings.php'?'active':'' ?>">
      <span class="nav-icon"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg></span>
      <span class="nav-text">Settings</span>
    </a>
  </nav>
</aside>


