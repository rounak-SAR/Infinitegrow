<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$code = $_GET['code'] ?? '';
if ($code) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email_vcode=?");
    $stmt->execute([$code]);
    $uid = $stmt->fetchColumn();
    if ($uid) {
        $pdo->prepare("UPDATE users SET email_verified=1, email_vcode=NULL WHERE id=?")->execute([$uid]);
        echo "<script>alert('Email successfully verified!'); window.location.href='profile.php';</script>";
        exit;
    }
}
echo "<script>alert('Invalid or expired verification link.'); window.location.href='profile.php';</script>";

