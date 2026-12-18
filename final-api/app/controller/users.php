<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/../common/mail.php';
require_once __DIR__.'/../common/avatar.php';
require_once __DIR__.'/common.php';
api_init(); $method=require_method(['GET','POST']); require_role('admin'); if ($method==='POST') require_csrf();
$db=db();
if ($method==='GET') {
    $keyword=search_keyword($_GET); $status=$_GET['status'] ?? ''; $reset=$_GET['reset'] ?? '0';
    if (!is_string($status) || !in_array($status,['','0','1','2'],true) || !in_array($reset,['0','1'],true)) throw new ApiException(422,'Bộ lọc không hợp lệ.');
    $page=pagination_params(['page'=>$_GET['page'] ?? 1,'per_page'=>$_GET['per_page'] ?? 10]);
    if (!in_array($page['per_page'],[10,20],true)) throw new ApiException(422,'Số dòng phải là 10 hoặc 20.');
    $where=" WHERE (email LIKE :email ESCAPE '!' OR name LIKE :name ESCAPE '!')"; $params=[];
    $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$keyword).'%'; $params=[':email'=>$pattern,':name'=>$pattern];
    if ($status!=='') { $where.=' AND status=:status'; $params[':status']=(int)$status; }
    if ($reset==='1') $where.=' AND reset_requested=1';
    $q=$db->prepare('SELECT COUNT(*) FROM users'.$where); $q->execute($params); $total=(int)$q->fetchColumn();
    $q=$db->prepare('SELECT id,email,name,avatar,status,created,reset_requested,reset_requested_at FROM users'.$where.' ORDER BY created DESC,id DESC LIMIT :lim OFFSET :off');
    foreach ($params as $k=>$v) $q->bindValue($k,$v,is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR);
    $q->bindValue(':lim',$page['per_page'],PDO::PARAM_INT); $q->bindValue(':off',$page['offset'],PDO::PARAM_INT); $q->execute();
    json_response(true,'Danh sách user',['items'=>$q->fetchAll(),'total'=>$total]);
}
$data=read_json_body(); $id=positive_integer($data['id'] ?? null,'id'); $action=$data['action'] ?? '';
if (!is_string($action) || !in_array($action,['lock','unlock','delete','reset'],true)) throw new ApiException(422,'Thao tác không hợp lệ.');
$db->beginTransaction();
try {
    $q=$db->prepare('SELECT id,email,name,avatar,status,reset_requested FROM users WHERE id=? FOR UPDATE'); $q->execute([$id]); $user=$q->fetch();
    if (!$user) throw new ApiException(404,'Không tìm thấy user.');
    if ($action==='lock' || $action==='unlock') {
        $old=$action==='lock'?1:2; $new=$action==='lock'?2:1;
        $q=$db->prepare('UPDATE users SET status=? WHERE id=? AND status=?'); $q->execute([$new,$id,$old]);
        if (!$q->rowCount()) throw new ApiException(409,'Trạng thái tài khoản đã thay đổi.');
    } elseif ($action==='delete') {
        $q=$db->prepare('SELECT id FROM orders WHERE user_id=? LIMIT 1'); $q->execute([$id]);
        if ($q->fetch()) throw new ApiException(409,'User đã có đơn hàng, không thể xóa. Hãy khóa tài khoản.');
        $q=$db->prepare('DELETE FROM carts WHERE user_id=?'); $q->execute([$id]);
        $q=$db->prepare('DELETE FROM users WHERE id=?'); $q->execute([$id]);
    } else {
        if ((int)$user['reset_requested']!==1) throw new ApiException(409,'Yêu cầu reset đã được xử lý.');
        $sets=['ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz','0123456789']; $password='';
        foreach ($sets as $set) $password.=$set[random_int(0,strlen($set)-1)];
        $all=implode('',$sets); for ($i=3;$i<10;$i++) $password.=$all[random_int(0,strlen($all)-1)];
        for ($i=9;$i>0;$i--) { $j=random_int(0,$i); [$password[$i],$password[$j]]=[$password[$j],$password[$i]]; }
        $q=$db->prepare('UPDATE users SET password=?,reset_requested=0 WHERE id=? AND reset_requested=1'); $q->execute([password_hash($password,PASSWORD_DEFAULT),$id]);
        if (!$q->rowCount()) throw new ApiException(409,'Yêu cầu reset đã được xử lý.');
        if (!send_mail($user['email'],'[Mini Shop] Mật khẩu mới của bạn',"Xin chào {$user['name']},\nTheo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.\nMật khẩu mới: $password\nHãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.\nNếu bạn không yêu cầu, hãy liên hệ quản trị viên.")) throw new ApiException(503,'Không gửi được email, vui lòng thử lại.');
    }
    $db->commit();
} catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); if ($e instanceof PDOException && $e->getCode()==='23000') throw new ApiException(409,'User đã có đơn hàng, không thể xóa. Hãy khóa tài khoản.'); throw $e; }
if ($action==='delete') remove_orphaned_avatar($db, $user['avatar']);
json_response(true,$action==='reset' ? 'Đã gửi mật khẩu mới tới '.$user['email'].'.' : 'Đã cập nhật tài khoản.');
