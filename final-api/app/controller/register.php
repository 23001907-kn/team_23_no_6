<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/../common/mail.php';
require_once __DIR__.'/../common/avatar.php';
api_init(); require_method(['POST']); require_csrf();
$email=$_POST['email'] ?? ''; $name=$_POST['name'] ?? ''; $password=$_POST['password'] ?? ''; $confirm=$_POST['confirm'] ?? ''; $errors=[];
if (!is_string($email) || trim($email)==='') $errors['email']='Hãy nhập email.';
elseif (mb_strlen(trim($email))>100) $errors['email']='Không nhập quá 100 ký tự.';
elseif (!filter_var(trim($email),FILTER_VALIDATE_EMAIL)) $errors['email']='Email không đúng định dạng.';
if (!is_string($name) || trim($name)==='') $errors['name']='Hãy nhập tên hiển thị.';
elseif (mb_strlen(trim($name))>50) $errors['name']='Không nhập quá 50 ký tự.';
if (!is_string($password) || $password==='') $errors['password']='Hãy nhập mật khẩu.';
elseif (strlen($password)<8 || strlen($password)>32) $errors['password']='Mật khẩu từ 8 đến 32 ký tự.';
elseif (!preg_match('/[a-zA-Z]/',$password) || !preg_match('/[0-9]/',$password)) $errors['password']='Mật khẩu phải có cả chữ và số.';
if (!is_string($confirm) || $confirm==='') $errors['confirm']='Hãy nhập lại mật khẩu.';
elseif ($confirm!==$password) $errors['confirm']='Mật khẩu nhập lại không khớp.';
$file=$_FILES['avatar'] ?? null; $extension='';
if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
    if (($file['error'] ?? -1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '') || ($file['size'] ?? 0)<1 || $file['size']>2*1024*1024) $errors['avatar']='Avatar không hợp lệ hoặc vượt quá 2MB.';
    else {
        $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION)); $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); $allowed=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif']; $size=@getimagesize($file['tmp_name']);
        if (!isset($allowed[$ext]) || $allowed[$ext]!==$mime || !$size || ($size['mime'] ?? '')!==$mime) $errors['avatar']='Avatar phải là ảnh jpg, jpeg, png hoặc gif.'; else $extension=$ext;
    }
}
if ($errors) throw new ApiException(422,'Kiểm tra thông tin.',$errors);
$email=trim($email); $name=trim($name); $db=db();
$q=$db->prepare('SELECT id FROM users WHERE email=? AND NOT (status=0 AND created < NOW() - INTERVAL 1 DAY)'); $q->execute([$email]);
if ($q->fetch()) throw new ApiException(409,'Email đã được đăng ký.',['email'=>'Email đã được đăng ký.']);
if (($_GET['action'] ?? '')==='validate') json_response(true,'Thông tin hợp lệ.');
$base=getenv('SHOP_FRONTEND_URL') ?: 'http://127.0.0.1:5173';
if (!filter_var($base,FILTER_VALIDATE_URL) || !in_array(parse_url($base,PHP_URL_SCHEME),['http','https'],true)) throw new ApiException(500,'Chưa cấu hình địa chỉ ứng dụng hợp lệ.');
$newAvatar=''; $oldAvatar=''; $db->beginTransaction();
try {
    $q=$db->prepare('SELECT id,avatar,status,created < NOW() - INTERVAL 1 DAY AS expired FROM users WHERE email=? FOR UPDATE'); $q->execute([$email]); $old=$q->fetch();
    if ($old) {
        if ((int)$old['status']!==0 || !(int)$old['expired']) throw new ApiException(409,'Email đã được đăng ký.',['email'=>'Email đã được đăng ký.']);
        $q=$db->prepare('DELETE FROM users WHERE id=? AND status=0 AND created < NOW() - INTERVAL 1 DAY'); $q->execute([$old['id']]); $oldAvatar=$old['avatar'];
    }
    if ($extension!=='') {
        $newAvatar=bin2hex(random_bytes(24)).'.'.$extension; $path=dirname(__DIR__,2).'/web/avatar/'.$newAvatar;
        if (!move_uploaded_file($file['tmp_name'],$path)) throw new ApiException(500,'Không thể lưu avatar.');
    }
    $token=bin2hex(random_bytes(32));
    $q=$db->prepare('INSERT INTO users (email,password,name,avatar,status,activation_token,token_expired) VALUES (?,?,?,?,0,?,DATE_ADD(NOW(), INTERVAL 1 DAY))');
    $q->execute([$email,password_hash($password,PASSWORD_DEFAULT),$name,$newAvatar,$token]);
    $link=rtrim($base,'/').'/activate?token='.$token;
    if (!send_mail($email,'[Mini Shop] Kích hoạt tài khoản',"Xin chào $name,\nBạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ):\n$link\nNếu bạn không đăng ký, hãy bỏ qua email này.")) throw new ApiException(503,'Không gửi được email kích hoạt, vui lòng thử lại sau.');
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack(); if ($newAvatar!=='') @unlink(dirname(__DIR__,2).'/web/avatar/'.$newAvatar);
    if ($e instanceof PDOException && $e->getCode()==='23000') throw new ApiException(409,'Email đã được đăng ký.',['email'=>'Email đã được đăng ký.']); throw $e;
}
remove_orphaned_avatar($db, $oldAvatar);
json_response(true,'Đăng ký thành công. Vui lòng kiểm tra email kích hoạt.',null,201);
