<?php
$_GET['tab'] = 'view';
$_GET['id'] = 3;
$_SESSION['user_id'] = 3;
ob_start();
require 'user/support.php';
$html = ob_get_clean();
echo substr($html, strpos($html, '<div class="info-panel">'), 500);
