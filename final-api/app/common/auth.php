<?php
declare(strict_types=1);
require_once __DIR__ . '/api.php';
require_once __DIR__ . '/db.php';
function auth_start(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
        if (!session_start()) {
            error_log('Unable to start session; check PHP session storage permissions.');
            throw new ApiException(500, 'Không thể khởi tạo phiên đăng nhập.');
        }
    }
}
function current_identity(): ?array {
    auth_start();
    foreach (['admin', 'user'] as $role) {
        if (!isset($_SESSION[$role]['id'])) continue;
        $table = $role === 'admin' ? 'admins' : 'users';
        $columns = $role === 'admin' ? 'id, login_id, actived_flag' : 'id, email, name, avatar, status';
        $q = db()->prepare("SELECT $columns FROM $table WHERE id = ?");
        $q->execute([$_SESSION[$role]['id']]);
        $record = $q->fetch();
        if (!$record || (int) $record[$role === 'admin' ? 'actived_flag' : 'status'] !== 1) { unset($_SESSION[$role]); return null; }
        unset($record['actived_flag'], $record['status']);
        return $record + ['role' => $role, 'logged_in_at' => $_SESSION[$role]['logged_in_at'] ?? null];
    }
    return null;
}
function require_role(string $role): array {
    $identity = current_identity();
    if ($identity === null) throw new ApiException(401, 'Vui lòng đăng nhập.');
    if ($identity['role'] !== $role) throw new ApiException(403, 'Bạn không có quyền truy cập.');
    return $identity;
}
/** A synchronizer token protects all session-bound state changes, including login. */
function csrf_token(): string {
    auth_start();
    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}
function require_csrf(): void {
    auth_start();
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($provided) || !isset($_SESSION['csrf']) || !is_string($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $provided)) {
        throw new ApiException(403, 'Phiên xác thực không hợp lệ. Vui lòng tải lại trang.');
    }
}
