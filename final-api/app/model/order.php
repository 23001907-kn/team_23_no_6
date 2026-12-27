<?php
declare(strict_types=1);
require_once __DIR__.'/../common/mail.php';
class OrderModel {
    public function __construct(private PDO $db) {}
    public function listForUser(int $uid, ?int $status, int $limit, int $offset): array {
        $where=' WHERE o.user_id=:uid'; $params=['uid'=>$uid];
        if ($status !== null) { $where.=' AND o.status=:status'; $params['status']=$status; }
        $q=$this->db->prepare('SELECT COUNT(*) FROM orders o'.$where); $q->execute($params); $total=(int)$q->fetchColumn();
        $q=$this->db->prepare('SELECT o.id,o.order_code,o.total_amount,o.status,o.created,COALESCE((SELECT SUM(d.quantity) FROM order_details d WHERE d.order_id=o.id),0) AS item_count FROM orders o'.$where.' ORDER BY o.created DESC,o.id DESC LIMIT :lim OFFSET :off');
        foreach ($params as $key=>$value) $q->bindValue(':'.$key,$value,PDO::PARAM_INT); $q->bindValue(':lim',$limit,PDO::PARAM_INT); $q->bindValue(':off',$offset,PDO::PARAM_INT); $q->execute();
        return ['items'=>$q->fetchAll(),'total'=>$total];
    }
    public function detail(int $id, array $actor): array {
        $q=$this->db->prepare('SELECT o.id,o.order_code,o.user_id,o.receiver_name,o.phone,o.address,o.note,o.total_amount,o.status,o.cancel_reason,o.cancelled_by,o.created,u.name AS customer_name,u.email FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?'); $q->execute([$id]); $order=$q->fetch();
        if (!$order || ($actor['role']==='user' && (int)$order['user_id']!==(int)$actor['id'])) throw new ApiException(404,'Đơn hàng không tồn tại.');
        $admin=$actor['role']==='admin';
        // Admins also see the current stock, so they know what a cancellation will return.
        $q=$this->db->prepare('SELECT d.product_name,d.price,d.quantity,p.quantity AS stock FROM order_details d LEFT JOIN products p ON p.id=d.product_id WHERE d.order_id=? ORDER BY d.id'); $q->execute([$id]);
        $order['items']=array_map(static function (array $item) use ($admin): array { if (!$admin) unset($item['stock']); return $item; }, $q->fetchAll());
        // actor_id points to admins or users depending on actor_type; only admins see who it was.
        $q=$this->db->prepare('SELECT h.from_status,h.to_status,h.actor_type,h.note,h.created,CASE h.actor_type WHEN 2 THEN a.login_id ELSE cu.email END AS actor_name FROM order_histories h LEFT JOIN admins a ON h.actor_type=2 AND a.id=h.actor_id LEFT JOIN users cu ON h.actor_type=1 AND cu.id=h.actor_id WHERE h.order_id=? ORDER BY h.created,h.id'); $q->execute([$id]);
        $order['history']=array_map(static function (array $row) use ($admin): array { if (!$admin) unset($row['actor_name']); return $row; }, $q->fetchAll()); return $order;
    }
    public function validateDelivery(array $input): array {
        $data=[]; $errors=[];
        foreach (['receiver_name'=>50,'phone'=>15,'address'=>250,'note'=>500] as $key=>$max) {
            $value=$input[$key] ?? ''; if (!is_string($value)) { $errors[$key]='Dữ liệu không hợp lệ.'; continue; }
            $value=trim($value); if (($key !== 'note' && $value === '') || mb_strlen($value)>$max) $errors[$key]='Thông tin bắt buộc hoặc vượt độ dài cho phép.'; $data[$key]=$value;
        }
        if (isset($data['phone']) && !preg_match('/^0[0-9]{9,10}$/D',$data['phone'])) $errors['phone']='Số điện thoại phải có 10–11 chữ số và bắt đầu bằng 0.';
        if ($errors) throw new ApiException(422,'Kiểm tra thông tin giao hàng.',$errors);
        return $data;
    }
    public function checkout(array $user, array $input): array {
        $data=$this->validateDelivery($input);
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('SELECT c.id,c.quantity,p.id AS product_id,p.name,p.price,p.quantity AS stock,k.visible_flag FROM carts c JOIN products p ON p.id=c.product_id JOIN categories k ON k.id=p.category_id WHERE c.user_id=? ORDER BY p.id FOR UPDATE'); $q->execute([$user['id']]); $items=$q->fetchAll();
            if (!$items) throw new ApiException(422,'Giỏ hàng đang trống.');
            $total=0;
            foreach ($items as $item) { if ((int)$item['visible_flag']!==1 || (int)$item['quantity']<1 || (int)$item['stock']<(int)$item['quantity']) throw new ApiException(409,'Sản phẩm không còn đủ hàng hoặc đã bị ẩn.'); $total+=(int)$item['price']*(int)$item['quantity']; }
            if ($total>2147483647) throw new ApiException(422,'Tổng tiền vượt giới hạn.');
            $code=null;
            for ($attempt=0;$attempt<30;$attempt++) {
                $candidate='OD'.date('Ymd').'-'.str_pad((string)random_int(0,9999),4,'0',STR_PAD_LEFT);
                try { $q=$this->db->prepare('INSERT INTO orders(order_code,user_id,receiver_name,phone,address,note,total_amount,status) VALUES(?,?,?,?,?,?,?,1)'); $q->execute([$candidate,$user['id'],$data['receiver_name'],$data['phone'],$data['address'],$data['note'],$total]); $code=$candidate; break; }
                catch (PDOException $e) { if ($e->getCode() !== '23000') throw $e; }
            }
            if ($code===null) throw new ApiException(503,'Không tạo được mã đơn hàng, vui lòng thử lại.');
            $id=(int)$this->db->lastInsertId();
            $stock=$this->db->prepare('UPDATE products SET quantity=quantity-? WHERE id=? AND quantity>=?');
            $detail=$this->db->prepare('INSERT INTO order_details(order_id,product_id,product_name,price,quantity) VALUES(?,?,?,?,?)');
            foreach ($items as $item) { $stock->execute([$item['quantity'],$item['product_id'],$item['quantity']]); if ($stock->rowCount()!==1) throw new ApiException(409,'Tồn kho đã thay đổi.'); $detail->execute([$id,$item['product_id'],$item['name'],$item['price'],$item['quantity']]); }
            $q=$this->db->prepare('INSERT INTO order_histories(order_id,from_status,to_status,actor_type,actor_id,note) VALUES(?,NULL,1,1,?,?)'); $q->execute([$id,$user['id'],'Mới đặt']);
            $q=$this->db->prepare('DELETE FROM carts WHERE user_id=?'); $q->execute([$user['id']]); $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
        $sent=send_mail($user['email'],'Xác nhận đơn hàng '.$code,'Đơn hàng '.$code.' đã được tạo. Tổng tiền: '.$total.' đồng.');
        return ['id'=>$id,'order_code'=>$code,'mail_sent'=>$sent];
    }
    public function transition(int $id, array $actor, int $to, string $reason): bool {
        $this->db->beginTransaction();
        try {
            if (!in_array($to,[2,3,9],true)) throw new ApiException(422,'Trạng thái không hợp lệ.');
            if ($to===9 && $reason==='') throw new ApiException(422,'Hãy nhập lý do hủy.',['reason'=>'Hãy nhập lý do hủy.']);
            $q=$this->db->prepare('SELECT o.*,u.email,u.name AS customer_name FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=? FOR UPDATE'); $q->execute([$id]); $order=$q->fetch();
            if (!$order || ($actor['role']==='user' && (int)$order['user_id']!==(int)$actor['id'])) throw new ApiException(404,'Đơn hàng không tồn tại.');
            $from=(int)$order['status']; $cancel=$to===9;
            if ($actor['role']==='user' && (!$cancel || $from!==1)) throw new ApiException(409,'Không thể hủy đơn này.');
            if ($actor['role']==='admin' && !(($from===1 && in_array($to,[2,9],true)) || ($from===2 && in_array($to,[3,9],true)))) throw new ApiException(409,'Trạng thái đơn đã thay đổi, hãy tải lại trang.');
            $q=$this->db->prepare('UPDATE orders SET status=?,cancel_reason=?,cancelled_by=? WHERE id=? AND status=?'); $q->execute([$to,$cancel?$reason:null,$cancel?($actor['role']==='user'?1:2):null,$id,$from]); if ($q->rowCount()!==1) throw new ApiException(409,'Trạng thái đơn đã thay đổi, hãy tải lại trang.');
            if ($cancel) { $q=$this->db->prepare('SELECT product_id,quantity FROM order_details WHERE order_id=? AND product_id IS NOT NULL ORDER BY product_id'); $q->execute([$id]); $update=$this->db->prepare('UPDATE products SET quantity=quantity+? WHERE id=?'); foreach ($q->fetchAll() as $item) $update->execute([$item['quantity'],$item['product_id']]); }
            $q=$this->db->prepare('INSERT INTO order_histories(order_id,from_status,to_status,actor_type,actor_id,note) VALUES(?,?,?,?,?,?)'); $q->execute([$id,$from,$to,$actor['role']==='user'?1:2,$actor['id'],$reason]); $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
        $code=$order['order_code'];
        $news=[2=>"Đơn $code đang được giao.",3=>"Đơn $code đã giao thành công.",9=>"Đơn $code đã bị hủy."][$to];
        $body="Xin chào {$order['customer_name']},\n\n$news\n".($reason!=='' ? ($cancel?'Lý do hủy: ':'Ghi chú: ').$reason."\n" : '')."\nMini Shop";
        return send_mail($order['email'],"[Mini Shop] $news",$body);
    }
}
