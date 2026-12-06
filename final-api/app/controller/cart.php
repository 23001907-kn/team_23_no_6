<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php'; require_once __DIR__.'/common.php'; require_once __DIR__.'/../model/cart.php';
api_init(); $method=require_method(['GET','POST','PUT','DELETE']); $user=require_role('user'); if ($method !== 'GET') require_csrf();
$model=new CartModel(db()); $uid=(int)$user['id'];
if ($method === 'GET') json_response(true,'Giỏ hàng',$model->list($uid));
if ($method === 'DELETE') { $model->remove($uid,positive_integer($_GET['id'] ?? null,'id')); json_response(true,'Đã xóa khỏi giỏ hàng.'); }
$input=read_json_body(); $quantity=positive_integer($input['quantity'] ?? null,'quantity'); if ($quantity > 99999) throw new ApiException(422,'Số lượng quá lớn.');
if ($method === 'POST') $model->add($uid,positive_integer($input['product_id'] ?? null,'product_id'),$quantity);
else $model->update($uid,positive_integer($_GET['id'] ?? null,'id'),$quantity);
json_response(true,'Đã cập nhật giỏ hàng.');
