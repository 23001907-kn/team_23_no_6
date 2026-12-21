<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/api.php'; require_once __DIR__ . '/../common/db.php'; require_once __DIR__ . '/common.php';
api_init(); require_method(['GET']);
if (($_GET['action'] ?? '')==='categories') { $q=db()->query('SELECT id,name FROM categories WHERE visible_flag=1 ORDER BY sort_order,id'); json_response(true,'Danh mục',$q->fetchAll()); }
$keyword=search_keyword($_GET); $page=pagination_params(['page'=>$_GET['page'] ?? 1,'per_page'=>$_GET['per_page'] ?? 10]);
if (!in_array($page['per_page'], [10,20], true)) throw new ApiException(422,'Số dòng phải là 10 hoặc 20.');
$pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$keyword).'%';
$where=" FROM products p JOIN categories c ON c.id=p.category_id WHERE c.visible_flag=1 AND (p.name LIKE :q1 ESCAPE '!' OR p.description LIKE :q2 ESCAPE '!')";
$params=['q1'=>$pattern,'q2'=>$pattern];
if (isset($_GET['category']) && $_GET['category']!=='') { $category=is_string($_GET['category']) ? filter_var($_GET['category'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]) : false; if ($category===false) throw new ApiException(422,'Danh mục không hợp lệ.',['category'=>'Danh mục không hợp lệ.']); $params['category']=$category; $where.=' AND p.category_id=:category'; }
// Messages follow spec No15 §1.1; each error is keyed by the query field it belongs to.
$priceErrors=[];
foreach (['min'=>['min_price','Giá từ phải là số nguyên dương.'],'max'=>['max_price','Giá đến phải là số nguyên dương.']] as $field=>[$parameter,$message]) if (isset($_GET[$field]) && $_GET[$field]!=='') { $value=is_string($_GET[$field]) ? filter_var($_GET[$field],FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>2147483647]]) : false; if ($value===false) { $priceErrors[$field]=$message; continue; } $params[$parameter]=$value; $where.=$field==='min'?' AND p.price>=:min_price':' AND p.price<=:max_price'; }
if (!$priceErrors && isset($params['min_price'],$params['max_price']) && $params['min_price']>$params['max_price']) $priceErrors['max']='Giá từ phải nhỏ hơn hoặc bằng giá đến.';
if ($priceErrors) throw new ApiException(422,'Kiểm tra điều kiện tìm kiếm.',$priceErrors);
// Whitelist: the client sends a key, never SQL; unknown keys are rejected.
$sorts=['new'=>'p.id DESC','price_asc'=>'p.price ASC,p.id DESC','price_desc'=>'p.price DESC,p.id DESC','name'=>'p.name ASC,p.id DESC']; $sort=$_GET['sort'] ?? 'new'; if (!is_string($sort) || !isset($sorts[$sort])) throw new ApiException(422,'Kiểu sắp xếp không hợp lệ.',['sort'=>'Kiểu sắp xếp không hợp lệ.']);
$q=db()->prepare('SELECT COUNT(*)'.$where); $q->execute($params); $total=(int)$q->fetchColumn();
$q=db()->prepare('SELECT p.id,p.name,p.description,p.quantity,p.price,p.avatar,c.name AS category'.$where.' ORDER BY '.$sorts[$sort].' LIMIT :lim OFFSET :off');
foreach ($params as $key=>$value) $q->bindValue(':'.$key,$value,is_int($value)?PDO::PARAM_INT:PDO::PARAM_STR); $q->bindValue(':lim',$page['per_page'],PDO::PARAM_INT); $q->bindValue(':off',$page['offset'],PDO::PARAM_INT); $q->execute(); json_response(true,'Sản phẩm',['items'=>$q->fetchAll(),'total'=>$total]);
