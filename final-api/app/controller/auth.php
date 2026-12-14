<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/auth.php';
api_init();
auth_start();
$action = $_GET['action'] ?? 'session';
if ($action === 'csrf') { require_method(['GET']); json_response(true, 'CSRF token', ['token' => csrf_token()]); }
if ($action === 'session') { require_method(['GET']); json_response(true, 'Session', current_identity()); }
require_method(['POST']);
require_csrf();
if ($action === 'logout') {
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $params['path'], 'domain' => $params['domain'], 'secure' => $params['secure'], 'httponly' => $params['httponly'], 'samesite' => $params['samesite']]);
    session_destroy();
    json_response(true, 'Đã đăng xuất.');
}
if ($action !== 'login') throw new ApiException(404, 'Không tìm thấy chức năng.');
// A failed attempt must not leave an earlier authenticated identity in this session.
unset($_SESSION['admin'], $_SESSION['user']);
$input = read_json_body();
$login = $input['login'] ?? ''; $password = $input['password'] ?? '';
if (!is_string($login) || !is_string($password) || trim($login) === '' || $password === '') throw new ApiException(422, 'Vui lòng nhập tài khoản và mật khẩu.');
if (mb_strlen(trim($login)) < 4) throw new ApiException(422, 'Hãy nhập tài khoản tối thiểu 4 ký tự.');
if (mb_strlen($password) < 6) throw new ApiException(422, 'Hãy nhập mật khẩu tối thiểu 6 ký tự.');
$q = db()->prepare('SELECT id, password, status FROM users WHERE email = ?'); $q->execute([trim($login)]); $row = $q->fetch(); $role = 'user';
if (!$row) { $role = 'admin'; $q = db()->prepare('SELECT id, password, actived_flag FROM admins WHERE login_id = ?'); $q->execute([trim($login)]); $row = $q->fetch(); }
if (!$row || !password_verify($password, $row['password'])) throw new ApiException(401, 'Tài khoản hoặc mật khẩu không đúng.');
if ($role === 'user' && (int) $row['status'] === 0) throw new ApiException(403, 'Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.');
if ($role === 'user' && (int) $row['status'] !== 1) throw new ApiException(403, 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.');
if ($role === 'admin' && (int) $row['actived_flag'] !== 1) throw new ApiException(401, 'Tài khoản hoặc mật khẩu không đúng.');
session_regenerate_id(true); $_SESSION = [$role => ['id' => (int) $row['id'], 'logged_in_at' => date('Y-m-d H:i')]];
if ($role === 'user') { $q = db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?'); $q->execute([$row['id']]); }
json_response(true, 'Đăng nhập thành công.', current_identity());
