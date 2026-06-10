<?php
require_once __DIR__ . '/../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();
require_user_login();
header("Location: wallet.php?tab=withdraw");
exit;
