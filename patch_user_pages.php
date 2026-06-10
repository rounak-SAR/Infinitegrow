<?php
$files = ['deposit.php', 'transactions.php', 'wallet.php', 'profile.php', 'my_tree.php'];
foreach ($files as $file) {
    $path = "user/$file";
    if (!file_exists($path)) continue;
    $content = file_get_contents($path);
    
    // Replace CSS
    $content = str_replace('<link rel="stylesheet" href="../assets/css/main.css">', '', $content);
    $content = str_replace('<link rel="stylesheet" href="../assets/css/user.css">', '<link rel="stylesheet" href="../assets/css/dashboard_fixed.css">', $content);
    
    // Replace layout wrappers
    $content = str_replace('<div class="panel-wrap">', '<div class="app-shell">', $content);
    $content = str_replace('<div class="main-content">', '<div class="app-main"><div class="dash-container">', $content);
    
    // Replace old topbar with something simpler or just hide the hamburger if it conflicts
    // We can just add CSS inside the page to make old elements look decent
    $content = str_replace('<button class="hamburger"', '<button class="mob-menu" style="display:inline-block;margin-right:15px;background:#333;color:#fff;border:none;padding:5px 10px;border-radius:4px"', $content);
    $content = str_replace('onclick="toggleSidebar()"', 'onclick="document.getElementById(\'appSidebar\').classList.toggle(\'open\')"', $content);
    
    file_put_contents($path, $content);
}
echo "Patched files.";
