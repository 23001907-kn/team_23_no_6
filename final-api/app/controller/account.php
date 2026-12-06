<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php'; require_once __DIR__.'/../model/account.php';
api_init(); require_method(['POST']); require_csrf(); $input=read_json_body(); $action=$_GET['action'] ?? ''; $model=new AccountModel(db());
if ($action==='request-reset') { $email=$input['email'] ?? ''; if (!is_string($email)) throw new ApiException(422,'Email không hợp lệ.'); $model->requestReset(trim($email)); json_response(true,'Nếu tài khoản hợp lệ, yêu cầu đã được ghi nhận.'); }
if ($action==='activate') { $token=$input['token'] ?? ''; if (!is_string($token)) throw new ApiException(422,'Token không hợp lệ.'); $model->activate($token); json_response(true,'Tài khoản đã được kích hoạt.'); }
if ($action==='password') { $user=require_role('user'); $current=$input['current'] ?? ''; $new=$input['password'] ?? ''; if (!is_string($current) || !is_string($new)) throw new ApiException(422,'Mật khẩu không hợp lệ.'); $model->changePassword((int)$user['id'],$current,$new); session_regenerate_id(true); json_response(true,'Đã đổi mật khẩu.'); }
throw new ApiException(404,'Không tìm thấy chức năng.');
