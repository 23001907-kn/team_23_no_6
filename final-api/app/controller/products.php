<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/api.php'; require_once __DIR__ . '/../common/db.php'; require_once __DIR__ . '/common.php';
api_init(); require_method(['GET']); $keyword=search_keyword($_GET); $page=pagination_params(['page'=>$_GET['page'] ?? 1,'per_page'=>$_GET['per_page'] ?? 10]);
if (!in_array($page['per_page'], [10,20], true)) throw new ApiException(422,'Số dòng phải là 10 hoặc 20.');
$pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$keyword).'%';
$where=" FROM products p JOIN categories c ON c.id=p.category_id WHERE c.visible_flag=1 AND (p.name LIKE :q1 ESCAPE '!' OR p.description LIKE :q2 ESCAPE '!')";
$q=db()->prepare('SELECT COUNT(*)'.$where); $q->execute(['q1'=>$pattern,'q2'=>$pattern]); $total=(int)$q->fetchColumn();
$q=db()->prepare('SELECT p.id,p.name,p.description,p.quantity,p.price,p.avatar,c.name AS category'.$where.' ORDER BY p.id DESC LIMIT :lim OFFSET :off');
$q->bindValue(':q1',$pattern); $q->bindValue(':q2',$pattern); $q->bindValue(':lim',$page['per_page'],PDO::PARAM_INT); $q->bindValue(':off',$page['offset'],PDO::PARAM_INT); $q->execute(); json_response(true,'Sản phẩm',['items'=>$q->fetchAll(),'total'=>$total]);
