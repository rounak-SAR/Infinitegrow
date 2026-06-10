<?php
$dir = 'c:/xampp/htdocs/Infinitegrow/admin/';
$files = glob($dir . '*.php');
foreach ($files as $file) {
    $content = file_get_contents($file);
    if (strpos($content, 'function toggleSidebar() { document.querySelector(\'.sidebar\').classList.toggle(\'open\'); }') !== false) {
        $content = str_replace('<script>
function toggleSidebar() { document.querySelector(\'.sidebar\').classList.toggle(\'open\'); }
</script>', '', $content);
        $content = str_replace('<script>function toggleSidebar() { document.querySelector(\'.sidebar\').classList.toggle(\'open\'); }</script>', '', $content);
        $content = str_replace('function toggleSidebar() { document.querySelector(\'.sidebar\').classList.toggle(\'open\'); }', '', $content);
        file_put_contents($file, $content);
        echo "Fixed $file\n";
    }
}
