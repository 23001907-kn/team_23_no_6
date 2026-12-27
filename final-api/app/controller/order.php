<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php'; require_once __DIR__.'/common.php'; require_once __DIR__.'/../model/order.php';
api_init(); $method=require_method(['GET','POST']); $actor=current_identity(); if (!$actor) throw new ApiException(401,'Vui lòng đăng nhập.');
$action=$_GET['action'] ?? ''; $model=new OrderModel(db());
if ($method==='GET') {
    if (isset($_GET['id'])) json_response(true,'Chi tiết đơn hàng',$model->detail(positive_integer($_GET['id'],'id'),$actor));
    if ($actor['role']!=='user') throw new ApiException(403,'Chỉ người dùng được truy cập danh sách này.');
    $page=pagination_params(['page'=>$_GET['page'] ?? 1,'per_page'=>$_GET['per_page'] ?? 10]); if (!in_array($page['per_page'],[10,20],true)) throw new ApiException(422,'Số dòng không hợp lệ.');
    $status=isset($_GET['status']) && $_GET['status']!=='' ? positive_integer($_GET['status'],'status') : null;
    if ($status!==null && !in_array($status,[1,2,3,9],true)) throw new ApiException(422,'Trạng thái không hợp lệ.');
    json_response(true,'Đơn hàng',$model->listForUser((int)$actor['id'],$status,$page['per_page'],$page['offset']));
}
require_csrf(); $data=read_json_body();
if ($action==='validate') { if ($actor['role']!=='user') throw new ApiException(403,'Chỉ người dùng được đặt hàng.'); $model->validateDelivery($data); json_response(true,'Thông tin hợp lệ.'); }
if ($action==='checkout') { if ($actor['role']!=='user') throw new ApiException(403,'Chỉ người dùng được đặt hàng.'); $result=$model->checkout($actor,$data); json_response(true,$result['mail_sent']?'Đặt hàng thành công.':'Đặt hàng thành công; chưa gửi được email.',$result,201); }
if ($action==='transition') { $id=positive_integer($data['id'] ?? null,'id'); $to=positive_integer($data['status'] ?? null,'status'); $reason=$data['reason'] ?? ''; if (!is_string($reason)) throw new ApiException(422,'Ghi chú không hợp lệ.'); if (mb_strlen(trim($reason))>255) throw new ApiException(422,'Không nhập quá 255 ký tự.',['reason'=>'Không nhập quá 255 ký tự.']); $sent=$model->transition($id,$actor,$to,trim($reason)); json_response(true,$sent?'Đã cập nhật đơn hàng.':'Đã cập nhật đơn hàng; chưa gửi được email.',['mail_sent'=>$sent]); }
throw new ApiException(404,'Không tìm thấy chức năng.');
