<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
api_init(); require_method(['GET']); require_role('admin');
$from=$_GET['from'] ?? date('Y-m',strtotime('first day of -11 months')); $to=$_GET['to'] ?? date('Y-m');
if (!is_string($from) || !is_string($to) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$from) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D',$to) || substr($from,0,4)==='0000' || substr($to,0,4)==='0000') throw new ApiException(422,'Hãy chọn tháng hợp lệ.');
$start=new DateTimeImmutable($from.'-01'); $last=new DateTimeImmutable($to.'-01');
if ($start>$last) throw new ApiException(422,'Từ tháng phải trước hoặc bằng đến tháng.');
if ($start->modify('+23 months')<$last) throw new ApiException(422,'Chỉ xem tối đa 24 tháng.');
$end=$last->modify('+1 month'); $params=[$start->format('Y-m-d'),$end->format('Y-m-d')]; $db=db();
// One completion timestamp per order prevents duplicated history rows from multiplying totals.
$completed="SELECT order_id, MIN(created) AS completed FROM order_histories WHERE to_status=3 GROUP BY order_id";
$q=$db->prepare("SELECT DATE_FORMAT(h.completed,'%Y-%m') month, SUM(o.total_amount) revenue, COUNT(*) count FROM orders o JOIN ($completed) h ON h.order_id=o.id WHERE o.status=3 AND h.completed>=? AND h.completed<? GROUP BY month"); $q->execute($params); $sales=[]; foreach($q as $row) $sales[$row['month']]=$row;
$q=$db->prepare("SELECT DATE_FORMAT(created,'%Y-%m') month,COUNT(*) count,SUM(status=9) cancelled FROM orders WHERE created>=? AND created<? GROUP BY month"); $q->execute($params); $placed=[]; foreach($q as $row) $placed[$row['month']]=$row;
$months=[]; $revenue=[]; $orders=[]; $total=0; $count=0; $cancelled=0; $completedCount=0;
for($d=$start;$d<$end;$d=$d->modify('+1 month')) { $m=$d->format('Y-m'); $months[]=$m; $revenue[]=(int)($sales[$m]['revenue'] ?? 0); $orders[]=(int)($placed[$m]['count'] ?? 0); $total+=(int)($sales[$m]['revenue'] ?? 0); $completedCount+=(int)($sales[$m]['count'] ?? 0); $count+=(int)($placed[$m]['count'] ?? 0); $cancelled+=(int)($placed[$m]['cancelled'] ?? 0); }
$q=$db->prepare("SELECT d.product_id, MAX(d.product_name) name, SUM(d.quantity) quantity, SUM(d.quantity*d.price) revenue FROM order_details d JOIN orders o ON o.id=d.order_id JOIN ($completed) h ON h.order_id=o.id WHERE o.status=3 AND h.completed>=? AND h.completed<? GROUP BY d.product_id ORDER BY quantity DESC, name ASC LIMIT 5"); $q->execute($params); $top=$q->fetchAll();
$low=$db->query('SELECT id,name,quantity FROM products WHERE quantity BETWEEN 0 AND 10 ORDER BY quantity,name')->fetchAll();
$pending=(int)$db->query('SELECT COUNT(*) FROM orders WHERE status IN (1,2)')->fetchColumn();
json_response(true,'Báo cáo bán hàng.',['months'=>$months,'revenue'=>$revenue,'orders'=>$orders,'kpi'=>['revenue'=>$total,'orders'=>$count,'cancellation_rate'=>$count ? $cancelled*100/$count : 0,'average_order_value'=>$completedCount ? $total/$completedCount : 0,'pending'=>$pending],'top_products'=>$top,'low_stock'=>$low]);
