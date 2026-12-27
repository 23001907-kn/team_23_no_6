<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/auth.php';

api_init();
require_method(['POST']);
$type = $_POST['type'] ?? '';
if (!is_string($type) || !in_array($type, ['product', 'avatar'], true)) {
    throw new ApiException(422, 'Loại ảnh không hợp lệ.');
}
require_role($type === 'product' ? 'admin' : 'user');
require_csrf();
$file = $_FILES['file'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
    throw new ApiException(422, 'Không nhận được ảnh hợp lệ.');
}
if (($file['size'] ?? 0) < 1 || $file['size'] > 2 * 1024 * 1024) {
    throw new ApiException(422, 'Ảnh phải có dung lượng từ 1 byte đến 2 MB.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
$allowed = ['jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg', 'png'=>'image/png', 'gif'=>'image/gif'];
$originalName = $file['name'] ?? '';
$extension = is_string($originalName) ? strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) : '';
$dimensions = @getimagesize($file['tmp_name']);
if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime || !$dimensions || ($dimensions['mime'] ?? '') !== $mime || $dimensions[0] > 10000 || $dimensions[1] > 10000) {
    throw new ApiException(422, 'Avatar phải là ảnh jpg, jpeg, png hoặc gif.');
}
$directory = dirname(__DIR__, 2) . '/web/avatar';
if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
    throw new ApiException(500, 'Không thể lưu ảnh.');
}
$name = bin2hex(random_bytes(24)) . '.' . $extension;
if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $name)) {
    error_log('Image upload failed while moving uploaded file.');
    throw new ApiException(500, 'Không thể lưu ảnh.');
}
json_response(true, 'Đã tải ảnh lên.', ['filename' => $name, 'url' => '/web/avatar/' . $name], 201);
