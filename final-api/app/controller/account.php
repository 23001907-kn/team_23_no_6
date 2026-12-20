<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php'; require_once __DIR__.'/../model/account.php';
api_init(); require_method(['POST']); require_csrf(); $input=read_json_body(); $action=$_GET['action'] ?? ''; $model=new AccountModel(db());
if ($action==='request-reset') {
    $email=$input['email'] ?? '';
    if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL) || mb_strlen(trim($email))>100) throw new ApiException(422,'Email không hợp lệ.',['email'=>'Email không hợp lệ.']);
    auth_start(); $now=time();
    $attempts=array_values(array_filter($_SESSION['reset_request_times'] ?? [], static fn($t) => is_int($t) && $t > $now-600));
    if (count($attempts)>=5) { $_SESSION['reset_request_times']=$attempts; throw new ApiException(429,'Vui lòng thử lại sau.'); }
    $attempts[]=$now; $_SESSION['reset_request_times']=$attempts;
    $model->requestReset(trim($email));
    json_response(true,'Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.');
}
if ($action==='activate') { $token=$input['token'] ?? ''; if (!is_string($token)) throw new ApiException(422,'Token không hợp lệ.'); $model->activate($token); json_response(true,'Tài khoản đã được kích hoạt.'); }
if ($action==='password') { $user=require_role('user'); $current=$input['current'] ?? ''; $new=$input['password'] ?? ''; if (!is_string($current) || !is_string($new)) throw new ApiException(422,'Mật khẩu không hợp lệ.'); $model->changePassword((int)$user['id'],$current,$new); session_regenerate_id(true); json_response(true,'Đã đổi mật khẩu.'); }
throw new ApiException(404,'Không tìm thấy chức năng.');
