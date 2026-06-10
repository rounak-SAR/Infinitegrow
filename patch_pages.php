<?php
// Patch script v2 — handles inline single-line script blocks too
$pages = [
    'user/profile.php',
    'user/transactions.php',
    'user/my_tree.php',
    'user/deposit.php',
];

// Patterns to replace (both multiline and single-line variants)
$patterns = [
    // multiline variant
    "<script>\nfunction toggleSidebar() { document.querySelector('.sidebar').classList.toggle('open'); }\n</script>",
    // single-line variant
    "<script>function toggleSidebar() { document.querySelector('.sidebar').classList.toggle('open'); }</script>",
];
$replacement = "<?php include __DIR__ . '/partials/panel_js.php'; ?>";

foreach ($pages as $f) {
    $c = file_get_contents($f);
    if ($c === false) { echo "SKIP: $f\n"; continue; }

    $changed = false;

    // 1. Replace known script patterns
    foreach ($patterns as $pattern) {
        if (strpos($c, $pattern) !== false) {
            $c = str_replace($pattern, $replacement, $c);
            $changed = true;
            echo "  Script replaced: $f\n";
        }
    }

    // 2. Add data-theme if missing
    if (strpos($c, 'data-theme') === false) {
        $c = str_replace('<html lang="en">', '<html lang="en" data-theme="dark">', $c);
        $changed = true;
        echo "  data-theme added: $f\n";
    }

    // 3. Fix topbar wrapper
    if (strpos($c, 'class="topbar-left"') === false) {
        // Replace old topbar inner div style
        $c = str_replace(
            '<div style="display:flex;align-items:center;gap:14px">',
            '<div class="topbar-left">',
            $c
        );
        $changed = true;
    }

    file_put_contents($f, $c);
    echo "Done: $f\n";
}

echo "\nAll pages patched!\n";
