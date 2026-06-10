<?php
// ============================================================
// includes/auth.php — Session Guards & Helpers
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Guard: require logged-in user ──────────────────────────
function require_user_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php?msg=login_required');
        exit;
    }
}

// ── Guard: require logged-in admin ────────────────────────
function require_admin_login(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/login.php?msg=login_required');
        exit;
    }
}

// ── Redirect if already logged in ─────────────────────────
function redirect_if_user_logged_in(): void {
    if (!empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/user/dashboard.php');
        exit;
    }
}

function redirect_if_admin_logged_in(): void {
    if (!empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    }
}

// ── Get current user data ──────────────────────────────────
function current_user(PDO $pdo): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

// ── Flash messages ─────────────────────────────────────────
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
