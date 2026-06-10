<?php
// admin/partials/topbar.php — Reusable top navigation bar
// Usage: include with $page_title and optional $page_sub defined
?>
<div class="topbar">
  <div class="topbar-left">
    <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">☰</button>
    <div class="topbar-title">
      <h1><?= h($page_title ?? 'Dashboard') ?></h1>
      <p><?= h($page_sub ?? date('l, d F Y')) ?></p>
    </div>
  </div>
  <div class="topbar-right">
    <?php if (($pending_deps ?? 0) > 0): ?>
      <a href="deposits.php" class="btn btn-sm btn-danger">⚠️ <?= $pending_deps ?> Deposits</a>
    <?php endif; ?>
    <?php if (($pending_wds ?? 0) > 0): ?>
      <a href="withdrawals.php" class="btn btn-sm btn-outline">💸 <?= $pending_wds ?> Withdraw</a>
    <?php endif; ?>
    <a href="settings.php" class="btn btn-sm btn-outline" title="Settings">⚙️</a>
  </div>
</div>
