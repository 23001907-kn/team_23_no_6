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
if ($action === 'logout') { $_SESSION = []; session_regenerate_id(true); json_response(true, 'Đã đăng xuất.'); }
if ($action !== 'login') throw new ApiException(404, 'Không tìm thấy chức năng.');
$input = read_json_body();
$login = $input['login'] ?? ''; $password = $input['password'] ?? '';
if (!is_string($login) || !is_string($password) || trim($login) === '' || $password === '') throw new ApiException(422, 'Vui lòng nhập tài khoản và mật khẩu.');
$q = db()->prepare('SELECT id, password, status FROM users WHERE email = ?'); $q->execute([trim($login)]); $row = $q->fetch(); $role = 'user';
if (!$row) { $role = 'admin'; $q = db()->prepare('SELECT id, password, actived_flag FROM admins WHERE login_id = ?'); $q->execute([trim($login)]); $row = $q->fetch(); }
if (!$row || !password_verify($password, $row['password'])) throw new ApiException(401, 'Tài khoản hoặc mật khẩu không đúng.');
if ((int) $row[$role === 'user' ? 'status' : 'actived_flag'] !== 1) throw new ApiException(403, 'Tài khoản chưa hoạt động hoặc đã bị khóa.');
session_regenerate_id(true); $_SESSION = [$role => ['id' => (int) $row['id']]];
if ($role === 'user') { $q = db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?'); $q->execute([$row['id']]); }
json_response(true, 'Đăng nhập thành công.', current_identity());
