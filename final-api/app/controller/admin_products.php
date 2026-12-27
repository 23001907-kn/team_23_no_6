<?php
declare(strict_types=1);
require_once __DIR__.'/../common/auth.php';
require_once __DIR__.'/../common/avatar.php';
require_once __DIR__.'/common.php';
api_init(); $method=require_method(['GET','POST','DELETE']); require_role('admin');
$db=db(); if ($method!=='GET') require_csrf();
if ($method==='GET') {
    if (($_GET['action'] ?? '')==='categories') json_response(true,'Danh mục',$db->query('SELECT id,name,visible_flag FROM categories ORDER BY sort_order,id')->fetchAll());
    if (isset($_GET['id'])) { $id=positive_integer($_GET['id'],'id'); $q=$db->prepare('SELECT * FROM products WHERE id=?'); $q->execute([$id]); $row=$q->fetch(); if (!$row) throw new ApiException(404,'Không tìm thấy sản phẩm.'); json_response(true,'Sản phẩm',$row); }
    $page=pagination_params(['page'=>$_GET['page'] ?? 1,'per_page'=>$_GET['per_page'] ?? 10]); if (!in_array($page['per_page'],[10,20],true)) throw new ApiException(422,'Số dòng phải là 10 hoặc 20.');
    $keyword=search_keyword($_GET); $pattern='%'.str_replace(['!','%','_'],['!!','!%','!_'],$keyword).'%';
    $where=" FROM products p JOIN categories c ON c.id=p.category_id WHERE (p.name LIKE :q1 ESCAPE '!' OR p.description LIKE :q2 ESCAPE '!')"; $params=['q1'=>$pattern,'q2'=>$pattern];
    if (isset($_GET['category']) && $_GET['category']!=='') { $params['category']=positive_integer($_GET['category'],'category'); $where.=' AND p.category_id=:category'; }
    foreach (['min'=>'Giá từ phải là số nguyên dương.','max'=>'Giá đến phải là số nguyên dương.'] as $field=>$message) if (isset($_GET[$field]) && $_GET[$field]!=='') { $v=filter_var($_GET[$field],FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>2147483647]]); if ($v===false) throw new ApiException(422,$message,[$field=>$message]); $params[$field]=$v; $where.=$field==='min'?' AND p.price>=:min':' AND p.price<=:max'; }
    $stock=$_GET['stock'] ?? ''; if (!is_string($stock) || !in_array($stock,['','1','2','3'],true)) throw new ApiException(422,'Tình trạng kho không hợp lệ.'); if ($stock==='1') $where.=' AND p.quantity>10'; elseif ($stock==='2') $where.=' AND p.quantity BETWEEN 1 AND 10'; elseif ($stock==='3') $where.=' AND p.quantity=0';
    $q=$db->prepare('SELECT COUNT(*)'.$where); $q->execute($params); $total=(int)$q->fetchColumn();
    $q=$db->prepare('SELECT p.*,c.name category'.$where.' ORDER BY p.id DESC LIMIT :lim OFFSET :off'); foreach ($params as $k=>$v) $q->bindValue(':'.$k,$v,is_int($v)?PDO::PARAM_INT:PDO::PARAM_STR); $q->bindValue(':lim',$page['per_page'],PDO::PARAM_INT); $q->bindValue(':off',$page['offset'],PDO::PARAM_INT); $q->execute(); json_response(true,'Sản phẩm',['items'=>$q->fetchAll(),'total'=>$total]);
}
if ($method==='DELETE') {
    $id=positive_integer($_GET['id'] ?? null,'id'); $db->beginTransaction();
    try { $q=$db->prepare('SELECT avatar FROM products WHERE id=? FOR UPDATE'); $q->execute([$id]); $avatar=$q->fetchColumn(); if ($avatar===false) throw new ApiException(404,'Không tìm thấy sản phẩm.'); $q=$db->prepare('SELECT COUNT(*) FROM order_details WHERE product_id=?'); $q->execute([$id]); if ((int)$q->fetchColumn()) throw new ApiException(409,'Sản phẩm đã có trong đơn hàng, không thể xóa. Hãy đặt số lượng về 0 để ngừng bán.'); $q=$db->prepare('DELETE FROM carts WHERE product_id=?'); $q->execute([$id]); $q=$db->prepare('DELETE FROM products WHERE id=?'); $q->execute([$id]); $db->commit(); } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); throw $e; }
    remove_orphaned_avatar($db,(string)$avatar); json_response(true,'Đã xóa sản phẩm.');
}
$id=isset($_GET['id']) ? positive_integer($_GET['id'],'id') : null; $errors=[];
$name=$_POST['name'] ?? ''; $description=$_POST['description'] ?? '';
if (!is_string($name) || trim($name)==='') $errors['name']='Hãy nhập tên sản phẩm.'; elseif (mb_strlen(trim($name))>100) $errors['name']='Không nhập quá 100 ký tự.';
if (!is_string($description) || trim($description)==='') $errors['description']='Hãy nhập mô tả.'; elseif (mb_strlen(trim($description))>1000) $errors['description']='Không nhập quá 1000 ký tự.';
$category=filter_var($_POST['category_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); if ($category===false || $category===null) $errors['category_id']='Hãy chọn danh mục.'; else { $q=$db->prepare('SELECT id FROM categories WHERE id=?'); $q->execute([$category]); if (!$q->fetch()) $errors['category_id']='Danh mục không hợp lệ.'; }
foreach (['quantity'=>[0,99999,'Số lượng phải là số nguyên từ 0 đến 99999.'],'price'=>[1000,100000000,'Giá bán phải là số nguyên từ 1.000 đến 100.000.000 (đồng).']] as $key=>[$min,$max,$msg]) { $value=$_POST[$key] ?? ''; if (!is_string($value) || $value==='' || !preg_match('/^\d+$/D',$value) || strlen($value)>10 || (int)$value<$min || (int)$value>$max) $errors[$key]=$value==='' ? ($key==='quantity'?'Hãy nhập số lượng.':'Hãy nhập giá bán.') : $msg; }
if ($id!==null) { $q=$db->prepare('SELECT id FROM products WHERE id=?'); $q->execute([$id]); if (!$q->fetch()) throw new ApiException(404,'Không tìm thấy sản phẩm.'); }
if (!isset($errors['name'])) { $q=$db->prepare('SELECT id FROM products WHERE name=? AND id<>?'); $q->execute([trim($name),$id ?? 0]); if ($q->fetch()) $errors['name']='Tên sản phẩm đã tồn tại.'; }
$file=$_FILES['avatar'] ?? null; $hasFile=$file && ($file['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE; $ext='';
if (!$hasFile && $id===null) $errors['avatar']='Hãy chọn avatar.';
if ($hasFile) { $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION)); $allowed=['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif']; if (($file['error'] ?? -1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '') || ($file['size'] ?? 0)<1 || $file['size']>2*1024*1024) $errors['avatar']='Avatar không hợp lệ hoặc vượt quá 2MB.'; elseif (!isset($allowed[$ext]) || (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])!==$allowed[$ext] || ((@getimagesize($file['tmp_name']))['mime'] ?? '')!==$allowed[$ext]) $errors['avatar']='Avatar phải là ảnh jpg, jpeg, png hoặc gif.'; }
if ($errors) throw new ApiException(422,'Kiểm tra thông tin.',$errors);
if (($_GET['action'] ?? '')==='validate') json_response(true,'Thông tin hợp lệ.');
$new=''; if ($hasFile) { $new=bin2hex(random_bytes(24)).'.'.$ext; if (!move_uploaded_file($file['tmp_name'],dirname(__DIR__,2).'/web/avatar/'.$new)) throw new ApiException(500,'Không thể lưu avatar.'); }
try { $db->beginTransaction(); if ($id!==null) { $q=$db->prepare('SELECT avatar FROM products WHERE id=? FOR UPDATE'); $q->execute([$id]); $old=$q->fetchColumn(); if ($old===false) throw new ApiException(404,'Không tìm thấy sản phẩm.'); $q=$db->prepare('UPDATE products SET name=?,category_id=?,description=?,quantity=?,price=?,avatar=? WHERE id=?'); $q->execute([trim($name),$category,trim($description),(int)$_POST['quantity'],(int)$_POST['price'],$new ?: $old,$id]); } else { $old=''; $q=$db->prepare('INSERT INTO products(name,category_id,description,quantity,price,avatar) VALUES(?,?,?,?,?,?)'); $q->execute([trim($name),$category,trim($description),(int)$_POST['quantity'],(int)$_POST['price'],$new]); $id=(int)$db->lastInsertId(); } $db->commit(); } catch (Throwable $e) { if ($db->inTransaction()) $db->rollBack(); if ($new!=='') @unlink(dirname(__DIR__,2).'/web/avatar/'.$new); if ($e instanceof PDOException && $e->getCode()==='23000') { $q=$db->prepare('SELECT id FROM products WHERE name=? AND id<>?'); $q->execute([trim($name),$id ?? 0]); if ($q->fetch()) throw new ApiException(409,'Tên sản phẩm đã tồn tại.',['name'=>'Tên sản phẩm đã tồn tại.']); throw new ApiException(409,'Danh mục không hợp lệ.',['category_id'=>'Danh mục không hợp lệ.']); } throw $e; }
if ($new!=='' && $old!=='') remove_orphaned_avatar($db,(string)$old); json_response(true,'Đã lưu sản phẩm.',['id'=>$id]);
