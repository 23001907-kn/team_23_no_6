<?php
declare(strict_types=1);
require_once __DIR__ . '/../common/auth.php';
require_once __DIR__ . '/common.php';
api_init(); $method = require_method(['GET', 'POST', 'PUT', 'DELETE']); require_role('admin');
if ($method !== 'GET') require_csrf();
if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = positive_integer($_GET['id'], 'id');
        $q = db()->prepare('SELECT id, name, sort_order, visible_flag FROM categories WHERE id = ?'); $q->execute([$id]);
        $category = $q->fetch(); if (!$category) throw new ApiException(404, 'Không tìm thấy danh mục.');
        json_response(true, 'Danh mục', $category);
    }
    $keyword = search_keyword($_GET); $page = pagination_params(['page' => $_GET['page'] ?? 1, 'per_page' => $_GET['per_page'] ?? 10]);
    if (!in_array($page['per_page'], [10, 20], true)) throw new ApiException(422, 'Số dòng phải là 10 hoặc 20.');
    $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
    $q = db()->prepare("SELECT COUNT(*) FROM categories WHERE name LIKE ? ESCAPE '!'"); $q->execute([$pattern]); $total = (int)$q->fetchColumn();
    $q = db()->prepare("SELECT c.id,c.name,c.sort_order,c.visible_flag,COUNT(p.id) AS product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id WHERE c.name LIKE :q ESCAPE '!' GROUP BY c.id,c.name,c.sort_order,c.visible_flag ORDER BY c.id DESC LIMIT :lim OFFSET :off");
    $q->bindValue(':q', $pattern); $q->bindValue(':lim', $page['per_page'], PDO::PARAM_INT); $q->bindValue(':off', $page['offset'], PDO::PARAM_INT); $q->execute(); json_response(true, 'Danh mục', ['items'=>$q->fetchAll(), 'total'=>$total]);
}
if ($method === 'DELETE') {
    $id = positive_integer($_GET['id'] ?? null, 'id');
    try { $q = db()->prepare('DELETE FROM categories WHERE id = ?'); $q->execute([$id]); } catch (PDOException $e) { if ($e->getCode() === '23000') throw new ApiException(409, 'Danh mục đang có sản phẩm, không thể xóa. Hãy chuyển sản phẩm sang danh mục khác hoặc ẩn danh mục.'); throw $e; }
    if (!$q->rowCount()) throw new ApiException(404, 'Không tìm thấy danh mục.'); json_response(true, 'Đã xóa danh mục.');
}
$data = read_json_body(); $name = $data['name'] ?? ''; $sort = $data['sort_order'] ?? null; $visible = $data['visible_flag'] ?? null; $errors = [];
// Messages follow spec No3/No4 §1.1 word for word.
if (!is_string($name) || trim($name) === '') $errors['name'] = 'Hãy nhập tên danh mục.';
elseif (mb_strlen(trim($name)) > 50) $errors['name'] = 'Không nhập quá 50 ký tự.';
if ($sort === null || (is_string($sort) && trim($sort) === '')) $errors['sort_order'] = 'Hãy nhập thứ tự hiển thị.';
elseif ((!is_int($sort) && !is_string($sort)) || filter_var(is_string($sort) ? trim($sort) : $sort, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]) === false) $errors['sort_order'] = 'Thứ tự phải là số nguyên từ 0 đến 999.';
else $sort = (int) (is_string($sort) ? trim($sort) : $sort);
if (!in_array($visible, [0, 1], true)) $errors['visible_flag'] = 'Trạng thái không hợp lệ.';
if ($errors) throw new ApiException(422, 'Kiểm tra thông tin.', $errors);
$id = $method === 'PUT' ? positive_integer($_GET['id'] ?? null, 'id') : null;
$q = db()->prepare('SELECT id FROM categories WHERE name = ? AND id <> ?'); $q->execute([trim($name), $id ?? 0]);
if ($q->fetch()) throw new ApiException(409, 'Tên danh mục đã tồn tại.', ['name'=>'Tên danh mục đã tồn tại.']);
if ($id !== null) { $q = db()->prepare('SELECT id FROM categories WHERE id = ?'); $q->execute([$id]); if (!$q->fetch()) throw new ApiException(404, 'Không tìm thấy danh mục.'); }
if (($_GET['action'] ?? '') === 'validate') json_response(true, 'Thông tin hợp lệ.');
if ($id !== null) {
    try { $q = db()->prepare('UPDATE categories SET name = ?, sort_order = ?, visible_flag = ? WHERE id = ?'); $q->execute([trim($name), $sort, $visible, $id]); }
    catch (PDOException $e) { if ($e->getCode() === '23000') throw new ApiException(409, 'Tên danh mục đã tồn tại.', ['name'=>'Tên danh mục đã tồn tại.']); throw $e; }
    json_response(true, 'Đã cập nhật danh mục.', ['id'=>$id]);
}
try { $q = db()->prepare('INSERT INTO categories (name,sort_order,visible_flag) VALUES (?,?,?)'); $q->execute([trim($name), $sort, $visible]); } catch (PDOException $e) { if ($e->getCode() === '23000') throw new ApiException(409, 'Tên danh mục đã tồn tại.', ['name'=>'Tên danh mục đã tồn tại.']); throw $e; }
json_response(true, 'Đã tạo danh mục.', ['id'=>(int)db()->lastInsertId()], 201);
