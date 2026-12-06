<?php
declare(strict_types=1);
// Run only on a local demo database; never overwrites existing accounts.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/app/common/db.php';
$db = db(); $password = bin2hex(random_bytes(12)); $hash = password_hash($password, PASSWORD_DEFAULT);
try {
    $db->beginTransaction();
    $q=$db->prepare('INSERT INTO admins (login_id,password,actived_flag) VALUES (?,?,1)'); $q->execute(['demo_admin',$hash]);
    $q=$db->prepare('INSERT INTO users (email,password,name,status) VALUES (?,?,?,1)'); $q->execute(['demo@example.test',$hash,'Demo User']);
    $db->commit();
    echo "Admin: demo_admin\nUser: demo@example.test\nTemporary demo password: $password\n";
} catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); fwrite(STDERR, "Không tạo được tài khoản; kiểm tra kết nối hoặc tài khoản đã tồn tại.\n"); exit(1); }
