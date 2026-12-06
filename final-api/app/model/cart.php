<?php
declare(strict_types=1);
class CartModel {
    public function __construct(private PDO $db) {}
    public function list(int $user): array {
        $q=$this->db->prepare('SELECT c.id,c.product_id,c.quantity,p.name,p.price,p.avatar,p.quantity AS stock,k.visible_flag FROM carts c JOIN products p ON p.id=c.product_id JOIN categories k ON k.id=p.category_id WHERE c.user_id=? ORDER BY c.id DESC');
        $q->execute([$user]); return $q->fetchAll();
    }
    public function add(int $user, int $product, int $quantity): void {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT p.quantity FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND c.visible_flag=1 FOR UPDATE'); $q->execute([$product]); $stock=$q->fetchColumn();
            if ($stock === false) throw new ApiException(404,'Sản phẩm không tồn tại hoặc đã ẩn.');
            $q=$this->db->prepare('SELECT quantity FROM carts WHERE user_id=? AND product_id=? FOR UPDATE'); $q->execute([$user,$product]); $old=$q->fetchColumn();
            if ((int)$stock < $quantity + ($old === false ? 0 : (int)$old)) throw new ApiException(422,'Số lượng vượt quá tồn kho.');
            if ($old === false) { $q=$this->db->prepare('INSERT INTO carts(user_id,product_id,quantity) VALUES(?,?,?)'); $q->execute([$user,$product,$quantity]); }
            else { $q=$this->db->prepare('UPDATE carts SET quantity=? WHERE user_id=? AND product_id=?'); $q->execute([(int)$old+$quantity,$user,$product]); }
            $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }
    public function update(int $user, int $id, int $quantity): void {
        $q=$this->db->prepare('UPDATE carts c JOIN products p ON p.id=c.product_id JOIN categories k ON k.id=p.category_id SET c.quantity=? WHERE c.id=? AND c.user_id=? AND p.quantity>=? AND k.visible_flag=1');
        $q->execute([$quantity,$id,$user,$quantity]);
        if (!$q->rowCount()) { $q=$this->db->prepare('SELECT c.quantity FROM carts c JOIN products p ON p.id=c.product_id JOIN categories k ON k.id=p.category_id WHERE c.id=? AND c.user_id=? AND p.quantity>=? AND k.visible_flag=1'); $q->execute([$id,$user,$quantity]); if ($q->fetchColumn() === false) throw new ApiException(422,'Giỏ hàng không tồn tại hoặc số lượng không hợp lệ.'); }
    }
    public function remove(int $user, int $id): void { $q=$this->db->prepare('DELETE FROM carts WHERE id=? AND user_id=?'); $q->execute([$id,$user]); if (!$q->rowCount()) throw new ApiException(404,'Không tìm thấy mục giỏ hàng.'); }
}
