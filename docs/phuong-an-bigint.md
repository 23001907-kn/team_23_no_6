# Phương án mở rộng tổng tiền — bản nháp, chưa áp dụng

Đặc tả No6 cho `products.price` từ 1.000 đến 100.000.000 đồng và `products.quantity` từ 0 đến 99.999. Một dòng có thể đạt 9.999.900.000.000 đồng; 22 sản phẩm giá tối đa đã vượt `INT` có dấu. `INT(12)` vẫn có giới hạn 2.147.483.647. `OrderModel::checkout()` hiện trả 422 khi tổng vượt giới hạn này. Không giả định giảng viên đã cho phép đổi schema.

## Phạm vi cột và phép tính

| Mục | Hiện tại | Phương án |
|---|---|---|
| `products.price` | INT, tối đa theo đặc tả 100 triệu | Giữ INT nếu giữ giới hạn đơn giá |
| `order_details.price` | INT, snapshot đơn giá | Giữ INT cùng giới hạn đơn giá |
| `products.quantity`, `carts.quantity`, `order_details.quantity` | INT | Giữ INT nếu giữ giới hạn số lượng |
| `orders.total_amount` | INT có dấu | Đề xuất BIGINT có dấu NOT NULL |
| Thành tiền, tổng giỏ, SUM, doanh thu, trung bình | Biểu thức SQL/PHP/JS, không có cột riêng | Kiểm tra ép kiểu và giới hạn tổng trước nhân/cộng; kiểm tra mọi API báo cáo và định dạng UI |

BIGINT có dấu vẫn có giới hạn 9.223.372.036.854.775.807. PHP phải chạy 64-bit; JavaScript `Number` chỉ biểu diễn chính xác số nguyên tới 9.007.199.254.740.991. Cần quyết định giới hạn tổng theo nghiệp vụ và cách truyền decimal string nếu có thể vượt giới hạn chính xác của JS; không chỉ đổi cột rồi bỏ kiểm tra tràn. Trên MariaDB/MySQL, cần xác nhận kiểu biểu thức `SUM`, nhân giá × lượng, PHP/PDO và JSON qua test biên trên phiên bản thực tế. Các màn giỏ hàng, checkout, chi tiết, danh sách admin/user, báo cáo, email và export nếu có đều cần kiểm tra.

## Migration dự kiến sau khi nhóm và giảng viên thống nhất

Chỉ dùng trên bản sao sau khi kiểm tra `SHOW CREATE TABLE orders`, loại signed/null/default, phiên bản DB, SQL mode, backup và kế hoạch khóa bảng/gián đoạn. Lưu ý `ALTER TABLE` có thể tự commit, không được coi là rollback transaction. Migration chỉ đổi cột tổng; phải triển khai cùng thay đổi code C và test biên tương ứng, chưa có trong bản nháp này.

```sql
ALTER TABLE orders MODIFY COLUMN total_amount BIGINT NOT NULL;
```

Trước/sau: đối chiếu số dòng, tổng và min/max, snapshot tên/giá, FK, lịch sử, checkout/rollback/hủy đồng thời và báo cáo; thử 2.147.483.647, 2.147.483.648, giá × lượng lớn, giới hạn JS và ngưỡng được thống nhất. Không chạy DDL chỉ dựa vào file này.

Thử trên DB mới cô lập `audit_bigint_probe` (MariaDB 10.4.32): chuyển sang BIGINT thành công; một dòng thử 2.147.483.648 lưu được trong transaction và truy vấn tiền kiểm rollback đếm 1; sau ROLLBACK dữ liệu, truy vấn đếm 0 và ALTER về `int(12)` thành công. Đây chỉ kiểm tra DDL và tiền kiểm, chưa kiểm tra ứng dụng khi nhận tổng lớn hoặc migration thực tế.

## Rollback dự kiến

Ngừng ghi mới trước khi kiểm tra và giữ backup đã khôi phục thử. Chỉ rollback kiểu khi `SELECT COUNT(*) FROM orders WHERE total_amount < -2147483648 OR total_amount > 2147483647` trả 0 và không có ghi đồng thời; nếu khác 0 **không thu hẹp**, giữ BIGINT và xử lý dữ liệu/ứng dụng theo phương án được duyệt, không cắt hay làm tròn tiền. Xác nhận lại schema gốc vì cấu hình thật có thể khác bản repo:

```sql
ALTER TABLE orders MODIFY COLUMN total_amount INT(12) NOT NULL;
```

Đồng bộ rollback code C/API/UI và kiểm tra lại trước khi mở ghi. Chưa thực hiện migration hoặc rollback trên bất kỳ database dùng chung nào.
