-- Run once after schema.sql in a new, explicitly selected database.
INSERT INTO categories (name, sort_order, visible_flag) VALUES ('Văn phòng phẩm',10,1), ('Thiết bị máy tính',20,1), ('Danh mục ẩn',30,0);
INSERT INTO products (name,category_id,description,quantity,price) SELECT 'Bút bi',id,'Bút viết văn phòng',120,5000 FROM categories WHERE name='Văn phòng phẩm';
INSERT INTO products (name,category_id,description,quantity,price) SELECT 'Chuột không dây',id,'Chuột máy tính',18,320000 FROM categories WHERE name='Thiết bị máy tính';
