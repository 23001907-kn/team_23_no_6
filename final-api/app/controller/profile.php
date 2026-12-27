<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/../common/avatar.php';
api_init();
$method=require_method(['GET','POST']);
$user=require_role('user');
if ($method==='GET') json_response(true,'Thông tin hồ sơ.',$user);
require_csrf();
$name=$_POST['name'] ?? '';
if (!is_string($name) || trim($name)==='') throw new ApiException(422,'Hãy nhập tên hiển thị.',['name'=>'Hãy nhập tên hiển thị.']);
if (mb_strlen(trim($name))>50) throw new ApiException(422,'Không nhập quá 50 ký tự.',['name'=>'Không nhập quá 50 ký tự.']);
$file=$_FILES['avatar'] ?? null; $new='';
if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) {
    if (($file['error'] ?? -1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '') || ($file['size'] ?? 0)<1 || $file['size']>2*1024*1024) throw new ApiException(422,'Avatar không hợp lệ hoặc vượt quá 2MB.');
    $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION)); $allowed=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']); $size=@getimagesize($file['tmp_name']);
    if (!isset($allowed[$ext]) || $allowed[$ext]!==$mime || !$size || ($size['mime'] ?? '')!==$mime) throw new ApiException(422,'Avatar phải là ảnh jpg, jpeg, png hoặc gif.');
    $new=bin2hex(random_bytes(24)).'.'.$ext;
    if (!move_uploaded_file($file['tmp_name'],dirname(__DIR__,2).'/web/avatar/'.$new)) throw new ApiException(500,'Không thể lưu avatar.');
}
$db=db();
try {
    $db->beginTransaction();
    $q=$db->prepare('SELECT avatar FROM users WHERE id=? AND status=1 FOR UPDATE'); $q->execute([$user['id']]); $old=$q->fetchColumn();
    if ($old===false) throw new ApiException(401,'Vui lòng đăng nhập.');
    $q=$db->prepare('UPDATE users SET name=?, avatar=? WHERE id=? AND status=1'); $q->execute([trim($name),$new ?: $old,$user['id']]);
    $db->commit();
} catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); if ($new!=='') @unlink(dirname(__DIR__,2).'/web/avatar/'.$new); throw $e; }
$_SESSION['user']['name']=trim($name); $_SESSION['user']['avatar']=$new ?: $old;
if ($new!=='') remove_orphaned_avatar($db,(string)$old);
json_response(true,'Đã cập nhật hồ sơ.',current_identity());
