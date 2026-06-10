<?php
// ============================================================
// api/core/response.php - Standardized API Response Helper
// ============================================================
function api_success($data = [], string $message = 'OK'): void {
    header('Content-Type: application/json');
    echo json_encode(['status' => 'success', 'message' => $message, 'data' => $data]);
    exit;
}
function api_error(string $message = 'Error', int $code = 400): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => $message, 'data' => null]);
    exit;
}
function api_auth(): array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) api_error('Unauthorized', 401);
    return ['user_id' => (int)$_SESSION['user_id']];
}
function api_admin_auth(): array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['admin_id'])) api_error('Unauthorized', 401);
    return ['admin_id' => (int)$_SESSION['admin_id']];
}
