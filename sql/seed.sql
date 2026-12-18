-- Run once after schema.sql in a new, explicitly selected database.
INSERT INTO categories (name, sort_order, visible_flag) VALUES ('Văn phòng phẩm',10,1), ('Thiết bị máy tính',20,1), ('Danh mục ẩn',30,0);
INSERT INTO products (name,category_id,description,quantity,price) SELECT 'Bút bi',id,'Bút viết văn phòng',120,5000 FROM categories WHERE name='Văn phòng phẩm';
INSERT INTO products (name,category_id,description,quantity,price) SELECT 'Chuột không dây',id,'Chuột máy tính',18,320000 FROM categories WHERE name='Thiết bị máy tính';

-- Demo credentials only: password_hash('MiniShopDemo2026', PASSWORD_BCRYPT).
INSERT INTO admins (login_id,password,actived_flag) VALUES ('demo_admin','$2y$10$FbxUOD1cbPqfgwLoddfNo.bCUAjB06LK2DITBCYhP51iugKW9cOpK',1);
INSERT INTO users (email,password,name,status) VALUES
('demo@example.test','$2y$10$FbxUOD1cbPqfgwLoddfNo.bCUAjB06LK2DITBCYhP51iugKW9cOpK','Khách hàng mẫu',1),
('demo2@example.test','$2y$10$FbxUOD1cbPqfgwLoddfNo.bCUAjB06LK2DITBCYhP51iugKW9cOpK','Khách hàng thứ hai',1),
('inactive@example.test','$2y$10$FbxUOD1cbPqfgwLoddfNo.bCUAjB06LK2DITBCYhP51iugKW9cOpK','Chưa kích hoạt',0),
('locked@example.test','$2y$10$FbxUOD1cbPqfgwLoddfNo.bCUAjB06LK2DITBCYhP51iugKW9cOpK','Tài khoản bị khóa',2);
INSERT INTO products (name,category_id,description,quantity,price) SELECT 'Sổ tay',id,'Sổ ghi chú',4,45000 FROM categories WHERE name='Văn phòng phẩm';
INSERT INTO products (name,category_id,description,quantity,price) SELECT 'Bàn phím',id,'Bàn phím máy tính',0,450000 FROM categories WHERE name='Thiết bị máy tính';
INSERT INTO carts (user_id,product_id,quantity) SELECT u.id,p.id,2 FROM users u JOIN products p ON p.name='Bút bi' WHERE u.email='demo@example.test';

-- Twelve months, including all four order states; history records each transition.
INSERT INTO orders (order_code,user_id,receiver_name,phone,address,total_amount,status,cancel_reason,cancelled_by,created,updated)
SELECT CONCAT('OD',DATE_FORMAT(DATE_SUB(CURRENT_TIMESTAMP,INTERVAL n.n MONTH),'%Y%m%d'),'-',LPAD(n.n,4,'0')),u.id,u.name,'0900000000','Địa chỉ mẫu',5000,
       CASE MOD(n.n,4) WHEN 0 THEN 1 WHEN 1 THEN 2 WHEN 2 THEN 3 ELSE 9 END,
       CASE WHEN MOD(n.n,4)=3 THEN 'Đơn mẫu đã hủy' ELSE NULL END,
       CASE WHEN MOD(n.n,4)=3 THEN 1 ELSE NULL END,
       DATE_SUB(CURRENT_TIMESTAMP,INTERVAL n.n MONTH),DATE_SUB(CURRENT_TIMESTAMP,INTERVAL n.n MONTH)
FROM (SELECT 0 n UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10 UNION ALL SELECT 11) n
JOIN users u ON u.email=CASE WHEN MOD(n.n,2)=0 THEN 'demo@example.test' ELSE 'demo2@example.test' END;
INSERT INTO order_details (order_id,product_id,product_name,price,quantity,created)
SELECT o.id,p.id,p.name,5000,1,o.created FROM orders o JOIN products p ON p.name='Bút bi';
INSERT INTO order_histories (order_id,from_status,to_status,actor_type,actor_id,note,created)
SELECT id,NULL,1,1,user_id,'Đặt hàng',created FROM orders;
INSERT INTO order_histories (order_id,from_status,to_status,actor_type,actor_id,note,created)
SELECT o.id,1,2,2,a.id,'Đang giao',o.created FROM orders o JOIN admins a ON a.login_id='demo_admin' WHERE o.status IN (2,3);
INSERT INTO order_histories (order_id,from_status,to_status,actor_type,actor_id,note,created)
SELECT o.id,2,3,2,a.id,'Hoàn tất',o.created FROM orders o JOIN admins a ON a.login_id='demo_admin' WHERE o.status=3;
INSERT INTO order_histories (order_id,from_status,to_status,actor_type,actor_id,note,created)
SELECT id,1,9,1,user_id,'Đơn mẫu đã hủy',created FROM orders WHERE status=9;
