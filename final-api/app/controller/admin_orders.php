<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/common.php';
api_init(); require_method(['GET']); require_role('admin');
$page=pagination_params(['page'=>$_GET['page'] ?? 1,'per_page'=>$_GET['per_page'] ?? 10]);
if (!in_array($page['per_page'],[10,20],true)) throw new ApiException(422,'Số dòng phải là 10 hoặc 20.');
$keyword=search_keyword($_GET); $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$keyword).'%';
$where=" FROM orders o JOIN users u ON u.id=o.user_id WHERE (o.order_code LIKE :q1 ESCAPE '!' OR u.email LIKE :q2 ESCAPE '!' OR u.name LIKE :q3 ESCAPE '!' OR o.receiver_name LIKE :q4 ESCAPE '!' OR o.phone LIKE :q5 ESCAPE '!')";
$params=['q1'=>$pattern,'q2'=>$pattern,'q3'=>$pattern,'q4'=>$pattern,'q5'=>$pattern];
$statuses=$_GET['status'] ?? (isset($_GET['all_status']) ? [] : ['1','2']); if (!is_array($statuses)) throw new ApiException(422,'Trạng thái không hợp lệ.');
if (count($statuses)>4) throw new ApiException(422,'Trạng thái không hợp lệ.');
foreach ($statuses as $status) if (!is_string($status) || !in_array($status,['1','2','3','9'],true)) throw new ApiException(422,'Trạng thái không hợp lệ.');
$statuses=array_values(array_unique($statuses)); if ($statuses) { $keys=[]; foreach ($statuses as $i=>$status) { $keys[]=':s'.$i; $params['s'.$i]=(int)$status; } $where.=' AND o.status IN ('.implode(',',$keys).')'; }
foreach (['from','to'] as $field) { $value=$_GET[$field] ?? ''; if (!is_string($value)) throw new ApiException(422,'Ngày đặt không hợp lệ.'); if ($value!=='') { $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value); if (!$date || $date->format('Y-m-d')!==$value) throw new ApiException(422,'Ngày đặt không hợp lệ.',[$field=>'Ngày đặt không hợp lệ.']); $params[$field]=$value.($field==='from'?' 00:00:00':' 23:59:59'); $where.=$field==='from'?' AND o.created>=:from':' AND o.created<=:to'; } }
if (isset($params['from'],$params['to']) && $params['from']>$params['to']) throw new ApiException(422,'Ngày đặt từ phải trước hoặc bằng ngày đặt đến.');
$db=db(); $q=$db->prepare('SELECT COUNT(*) total,COALESCE(SUM(CASE WHEN o.status<>9 THEN o.total_amount ELSE 0 END),0) amount'.$where); $q->execute($params); $summary=$q->fetch();
$q=$db->prepare('SELECT o.id,o.order_code,o.created,o.receiver_name,o.phone,o.total_amount,o.status,u.name customer_name,u.email,COALESCE((SELECT SUM(d.quantity) FROM order_details d WHERE d.order_id=o.id),0) item_count'.$where.' ORDER BY o.created ASC,o.id ASC LIMIT :lim OFFSET :off');
foreach ($params as $key=>$value) $q->bindValue(':'.$key,$value,is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR); $q->bindValue(':lim',$page['per_page'],PDO::PARAM_INT); $q->bindValue(':off',$page['offset'],PDO::PARAM_INT); $q->execute();
json_response(true,'Đơn hàng',['items'=>$q->fetchAll(),'total'=>(int)$summary['total'],'amount'=>(int)$summary['amount']]);
