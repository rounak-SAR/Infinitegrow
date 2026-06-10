<?php
// admin/partials/sidebar.php — Avenexture-style accordion sidebar
$current_page = basename($_SERVER['PHP_SELF']);
$pending_deps    = (int)$pdo->query("SELECT COUNT(*) FROM deposits WHERE status='pending'")->fetchColumn();
$pending_wds     = (int)$pdo->query("SELECT COUNT(*) FROM withdrawals WHERE status='pending'")->fetchColumn();
$pending_tickets = (int)$pdo->query("SELECT COUNT(*) FROM support_tickets WHERE status IN('open','in_progress')")->fetchColumn();
$site_name    = get_setting($pdo, 'site_name', 'InfiniteGrow Club');
$admin_name   = $_SESSION['admin_name'] ?? 'Admin';
$initials     = strtoupper(substr($admin_name, 0, 2));

$reports_pages = ['reports.php'];
$tools_pages   = ['notices.php','admins.php','token_rate.php','wallet_history.php','salary_status.php','contacts.php'];
$member_pages  = ['users.php','add_member.php','view_number.php','view_member_date.php','view_topup_date.php'];
$payment_pages = ['payment_daily_profit.php','payment_endorsement.php','payment_hierarchical.php','payment_matching.php'];
$funds_pages   = ['fund_request_current.php', 'fund_request_previous.php'];
$withdraw_pages= ['withdraw_request_current.php','withdraw_request_previous.php','withdraw_request_old.php','withdraw_qr_payment.php'];
$support_pages = ['support_tickets.php'];
$admin_ctrl_pages = ['manage_admin_control.php', 'manage_own_admin_control.php'];

$reports_open  = in_array($current_page, $reports_pages) ? 'open' : '';
$tools_open    = in_array($current_page, $tools_pages) ? 'open' : '';
$member_open   = in_array($current_page, $member_pages) ? 'open' : '';
$payment_open  = in_array($current_page, $payment_pages) ? 'open' : '';
$funds_open    = in_array($current_page, $funds_pages) ? 'open' : '';
$withdraw_open = in_array($current_page, $withdraw_pages) ? 'open' : '';
$admin_ctrl_open = in_array($current_page, $admin_ctrl_pages) ? 'open' : '';
?>
<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<aside class="admin-sidebar" id="adminSidebar">

  <div class="sb-logo">
    <img src="<?= BASE_URL ?>/logo.png" alt="Logo" style="background:rgba(255,255,255,0.9); padding:4px; border-radius:8px;" onerror="this.style.display='none'">
    <div class="sb-logo-text">Infinite<span>Grow</span></div>
  </div>

  <div class="sb-profile">
    <div class="sb-avatar"><?= h($initials) ?></div>
    <div class="sb-profile-info">
      <div class="sb-profile-name"><?= h($admin_name) ?></div>
      <div class="sb-profile-role">● Super Admin</div>
    </div>
  </div>

  <nav class="sb-nav">

    <a href="dashboard.php" class="<?= $current_page==='dashboard.php'?'active':'' ?>">
      <span class="nav-icon">📊</span><span class="nav-label">Dashboard</span>
    </a>

    <!-- Accordion: Manage Member -->
    <div class="sb-group <?= $member_open ?>" id="grp-members">
      <button class="sb-group-btn <?= $member_open ? 'active' : '' ?>" onclick="toggleGroup('grp-members')">
        <span class="nav-icon">👥</span>
        <span class="nav-label">Manage Member</span>
      </button>
      <div class="sb-group-children">
        <a href="users.php" class="<?= $current_page==='users.php'?'active':'' ?>"><span class="nav-label">» View Member</span></a>
        <a href="add_member.php" class="<?= $current_page==='add_member.php'?'active':'' ?>"><span class="nav-label">» Add New Member</span></a>
        <a href="view_number.php" class="<?= $current_page==='view_number.php'?'active':'' ?>"><span class="nav-label">» View Number</span></a>
        <a href="view_member_date.php" class="<?= $current_page==='view_member_date.php'?'active':'' ?>"><span class="nav-label">» View Member (Date-wise)</span></a>
        <a href="view_topup_date.php" class="<?= $current_page==='view_topup_date.php'?'active':'' ?>"><span class="nav-label">» View Topup (Date-wise)</span></a>
      </div>
    </div>

    <a href="binary_tree.php" class="<?= $current_page==='binary_tree.php'?'active':'' ?>">
      <span class="nav-icon" style="font-size:1rem">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="4" r="2"/><circle cx="4" cy="20" r="2"/><circle cx="20" cy="20" r="2"/>
          <line x1="12" y1="6" x2="12" y2="12"/>
          <line x1="12" y1="12" x2="4" y2="18"/>
          <line x1="12" y1="12" x2="20" y2="18"/>
        </svg>
      </span>
      <span class="nav-label">Binary Tree</span>
    </a>

    <a href="investments.php" class="<?= $current_page==='investments.php'?'active':'' ?>">
      <span class="nav-icon">📈</span><span class="nav-label">User Trades</span>
    </a>

    <a href="transfers.php" class="<?= $current_page==='transfers.php'?'active':'' ?>">
      <span class="nav-icon">🔄</span><span class="nav-label">P2P Transfers</span>
    </a>

    <!-- Accordion: Manage Fund Request -->
    <div class="sb-group <?= $funds_open ?>" id="grp-funds">
      <button class="sb-group-btn <?= $funds_open ? 'active' : '' ?>" onclick="toggleGroup('grp-funds')">
        <span class="nav-icon">💳</span>
        <span class="nav-label">Manage Fund Request</span>
        <?php if ($pending_deps > 0): ?><span class="sb-badge warning" style="margin-left:auto;margin-right:8px"><?= $pending_deps ?></span><?php endif; ?>
      </button>
      <div class="sb-group-children">
        <a href="fund_request_current.php" class="<?= $current_page==='fund_request_current.php'?'active':'' ?>">
          <span class="nav-label">» Current Fund Request</span>
          <?php if ($pending_deps > 0): ?><span class="sb-badge warning" style="margin-left:auto"><?= $pending_deps ?></span><?php endif; ?>
        </a>
        <a href="fund_request_previous.php" class="<?= $current_page==='fund_request_previous.php'?'active':'' ?>">
          <span class="nav-label">» Previous Fund Request</span>
        </a>
      </div>
    </div>

    <!-- Accordion: Manage Payment -->
    <div class="sb-group <?= $payment_open ?>" id="grp-payments">
      <button class="sb-group-btn <?= $payment_open ? 'active' : '' ?>" onclick="toggleGroup('grp-payments')">
        <span class="nav-icon">💰</span>
        <span class="nav-label">Manage Payment</span>
      </button>
      <div class="sb-group-children">
        <a href="payment_daily_profit.php" class="<?= $current_page==='payment_daily_profit.php'?'active':'' ?>"><span class="nav-label">» View Daily Profit</span></a>
        <a href="payment_endorsement.php" class="<?= $current_page==='payment_endorsement.php'?'active':'' ?>"><span class="nav-label">» Endorsement Referral</span></a>
        <a href="payment_hierarchical.php" class="<?= $current_page==='payment_hierarchical.php'?'active':'' ?>"><span class="nav-label">» Hierarchical Revenue</span></a>
        <a href="payment_matching.php" class="<?= $current_page==='payment_matching.php'?'active':'' ?>"><span class="nav-label">» Matching Bonus</span></a>
      </div>
    </div>

    <!-- Accordion: Manage Withdraw Request -->
    <div class="sb-group <?= $withdraw_open ?>" id="grp-withdraw">
      <button class="sb-group-btn <?= $withdraw_open ? 'active' : '' ?>" onclick="toggleGroup('grp-withdraw')">
        <span class="nav-icon">💸</span>
        <span class="nav-label">Manage Withdraw Request</span>
        <?php if ($pending_wds > 0): ?><span class="sb-badge" style="margin-left:auto;margin-right:8px"><?= $pending_wds ?></span><?php endif; ?>
      </button>
      <div class="sb-group-children">
        <a href="withdraw_request_current.php" class="<?= $current_page==='withdraw_request_current.php'?'active':'' ?>">
          <span class="nav-label">» Current Withdraw Request</span>
          <?php if ($pending_wds > 0): ?><span class="sb-badge" style="margin-left:auto"><?= $pending_wds ?></span><?php endif; ?>
        </a>
        <a href="withdraw_request_previous.php" class="<?= $current_page==='withdraw_request_previous.php'?'active':'' ?>"><span class="nav-label">» Previous Withdraw Request</span></a>
        <a href="withdraw_request_old.php" class="<?= $current_page==='withdraw_request_old.php'?'active':'' ?>"><span class="nav-label">» Previous Withdraw Request(Old)</span></a>
        <a href="withdraw_qr_payment.php" class="<?= $current_page==='withdraw_qr_payment.php'?'active':'' ?>"><span class="nav-label">» Previous QR Payment</span></a>
      </div>
    </div>

    <!-- Direct: Support Tickets -->
    <a href="support_tickets.php" class="sb-item <?= $current_page==='support_tickets.php'?'active':'' ?>">
      <span class="nav-icon">💬</span>
      <span class="nav-label">Support Tickets</span>
      <?php if ($pending_tickets > 0): ?><span class="sb-badge" style="margin-left:auto;background:#ef4444"><?= $pending_tickets ?></span><?php endif; ?>
    </a>

    <!-- Accordion: Manage Admin Control -->
    <div class="sb-group <?= $admin_ctrl_open ?>" id="grp-admin-ctrl">
      <button class="sb-group-btn <?= $admin_ctrl_open ? 'active' : '' ?>" onclick="toggleGroup('grp-admin-ctrl')">
        <span class="nav-icon">⚙️</span>
        <span class="nav-label">Manage Admin Control</span>
      </button>
      <div class="sb-group-children">
        <a href="manage_admin_control.php" class="<?= $current_page==='manage_admin_control.php'?'active':'' ?>">
          <span class="nav-label">» Admin Control</span>
        </a>
        <a href="manage_own_admin_control.php" class="<?= $current_page==='manage_own_admin_control.php'?'active':'' ?>">
          <span class="nav-label">» Manage Own Admin Control</span>
        </a>
      </div>
    </div>
    <!-- Accordion: Reports -->
    <div class="sb-group <?= $reports_open ?>" id="grp-reports">
      <button class="sb-group-btn <?= $reports_open ? 'active' : '' ?>" onclick="toggleGroup('grp-reports')">
        <span class="nav-icon">📈</span>
        <span class="nav-label">Reports</span>
      </button>
      <div class="sb-group-children">
        <a href="reports.php" class="<?= $current_page==='reports.php'?'active':'' ?>">
          <span class="nav-label">» Income Reports</span>
        </a>
      </div>
    </div>

    <!-- Accordion: Admin Tools -->
    <div class="sb-group <?= $tools_open ?>" id="grp-tools">
      <button class="sb-group-btn <?= $tools_open ? 'active' : '' ?>" onclick="toggleGroup('grp-tools')">
        <span class="nav-icon">🛠️</span>
        <span class="nav-label">Admin Tools</span>
      </button>
      <div class="sb-group-children">
        <a href="admins.php"       class="<?= $current_page==='admins.php'?'active':'' ?>"><span class="nav-label">» Manage Admins</span></a>
        <a href="contacts.php"     class="<?= $current_page==='contacts.php'?'active':'' ?>"><span class="nav-label">» Contact Messages</span></a>
        <a href="notices.php"      class="<?= $current_page==='notices.php'?'active':'' ?>"><span class="nav-label">» Manage Notice Board</span></a>
        <a href="token_rate.php"   class="<?= $current_page==='token_rate.php'?'active':'' ?>"><span class="nav-label">» Set Token Rate</span></a>
        <a href="wallet_history.php" class="<?= $current_page==='wallet_history.php'?'active':'' ?>"><span class="nav-label">» Manual Wallet History</span></a>
        <a href="salary_status.php" class="<?= $current_page==='salary_status.php'?'active':'' ?>"><span class="nav-label">» Set Salary Status</span></a>
      </div>
    </div>

    <a href="settings.php" class="<?= $current_page==='settings.php'?'active':'' ?>">
      <span class="nav-icon">⚙️</span><span class="nav-label">Settings</span>
    </a>

  </nav>

  <div class="sb-footer">
    <a href="../logout.php"><span class="nav-icon">🚪</span><span class="nav-label">Logout</span></a>
  </div>

</aside>

<script>
// ── Sidebar Toggle ─────────────────────────────────────
function toggleSidebar() {
  const sb = document.getElementById('adminSidebar');
  const mc = document.querySelector('.main-content');
  const ov = document.getElementById('sidebarOverlay');
  if (window.innerWidth <= 900) {
    sb.classList.toggle('open');
    ov.classList.toggle('show');
  } else {
    sb.classList.toggle('collapsed');
    if (mc) mc.classList.toggle('expanded');
  }
}
function closeSidebar() {
  document.getElementById('adminSidebar').classList.remove('open');
  document.getElementById('sidebarOverlay').classList.remove('show');
}

// ── Accordion ──────────────────────────────────────────
function toggleGroup(id) {
  const sb = document.getElementById('adminSidebar');
  if (sb.classList.contains('collapsed')) {
    // If clicked while collapsed, force open the sidebar first
    toggleSidebar();
  }
  
  // Close other groups if needed (optional)
  // document.querySelectorAll('.sb-group').forEach(g => { if(g.id !== id) g.classList.remove('open'); });

  const grp = document.getElementById(id);
  grp.classList.toggle('open');
}

// ── Back to Top & Footer ─────
(function() {
  // Scroll to top button
  var btn = document.createElement('button');
  btn.className = 'scroll-to-top';
  btn.innerHTML = '<span style="font-size:1.8rem;line-height:0;margin-top:6px">^</span>';
  btn.setAttribute('title', 'Back to top');
  btn.setAttribute('aria-label', 'Back to top');
  document.body.appendChild(btn);

  window.addEventListener('scroll', function() {
    btn.classList.toggle('show', window.scrollY > 300);
  });
  btn.addEventListener('click', function() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });

  // Footer
  document.addEventListener('DOMContentLoaded', function() {
    var mc = document.querySelector('.main-content');
    if (mc && !mc.querySelector('.admin-footer')) {
      var f = document.createElement('div');
      f.className = 'admin-footer';
      f.innerHTML = 'Copyright &copy; 2026 <strong>INFINITYGROW</strong>. Designed by <strong>INFINITYGROW</strong>. All rights reserved.';
      mc.appendChild(f);
    }

    // Theme Toggle
    var topbar = document.querySelector('.topbar');
    if (topbar) {
      var rightDiv = topbar.querySelector('.topbar-right');
      if (!rightDiv) {
          rightDiv = document.createElement('div');
          rightDiv.className = 'topbar-right';
          rightDiv.style.display = 'flex';
          rightDiv.style.alignItems = 'center';
          rightDiv.style.gap = '12px';
          topbar.appendChild(rightDiv);
      }
      var themeBtn = document.createElement('button');
      themeBtn.className = 'btn btn-outline btn-sm';
      themeBtn.style.padding = '4px 8px';
      themeBtn.style.fontSize = '1.1rem';
      themeBtn.innerHTML = '🌞';
      themeBtn.title = 'Toggle Theme';
      
      const currentTheme = localStorage.getItem('theme') || 'dark';
      if (currentTheme === 'light') {
          document.documentElement.setAttribute('data-theme', 'light');
          themeBtn.innerHTML = '🌙';
      }

      themeBtn.addEventListener('click', function(e) {
          e.preventDefault();
          let theme = document.documentElement.getAttribute('data-theme');
          if (theme === 'light') {
              document.documentElement.removeAttribute('data-theme');
              localStorage.setItem('theme', 'dark');
              themeBtn.innerHTML = '🌞';
          } else {
              document.documentElement.setAttribute('data-theme', 'light');
              localStorage.setItem('theme', 'light');
              themeBtn.innerHTML = '🌙';
          }
      });
      rightDiv.prepend(themeBtn);
    }
  });
})();
</script>
