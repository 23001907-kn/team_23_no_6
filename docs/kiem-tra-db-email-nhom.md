# Kế hoạch đối chiếu database và email thật

## Database dùng chung — BLOCKED

C cần cho biết host, port, tên DB, phiên bản MySQL/MariaDB, SQL mode, phiên bản schema/migration và cung cấp metadata read-only cho tám bảng `admins`, `users`, `categories`, `products`, `carts`, `orders`, `order_details`, `order_histories`. Cần `SHOW CREATE TABLE` từng bảng, bao gồm kiểu/signed/null/default/collation, PK, unique, index, FK và hành động khi xóa/cập nhật. Nếu không cấp kết nối, C có thể xuất riêng DDL đã loại thông tin nhạy cảm. Không cần gửi mật khẩu trong chat.

So sánh với `sql/schema.sql` trên bản sao: tám bảng/cột, kiểu, constraint, charset, timezone và SQL mode; rà lại các truy vấn của `cart.php`, `order.php`, `app/model/order.php`, sản phẩm, báo cáo và tài khoản. Đối chiếu tính toàn vẹn bằng SELECT read-only được nhóm chấp thuận. Chỉ nghiệm thu schema và giao dịch sau khi chạy test trên bản sao được seed, không chạy script ghi fixture, trigger hoặc migration vào DB nhóm.

## Email thật — BLOCKED

Nhóm cần SMTP/mail relay thử nghiệm được phép sử dụng, địa chỉ gửi hợp lệ, cách PHP `mail()` trên máy chủ chuyển tiếp tới relay, và hộp thư nhận thử có người được ủy quyền kiểm tra. Cung cấp bí mật qua cơ chế cấu hình kín của môi trường, không lưu vào Git hay log. `SHOP_MAIL_FROM` chỉ là địa chỉ From; hàm `mail.php` không tự cung cấp SMTP authentication/TLS. `docs/email-test.md` mô tả thiết lập môi trường, cần kiểm tra với quản trị viên server.

Trên dữ liệu test: gửi thư kích hoạt; kiểm tra đúng người nhận, URL, hết hạn và dùng một lần; admin reset mật khẩu và xác nhận thư; C kiểm tra thông báo đặt/đổi trạng thái đơn. Thử relay thất bại và quan sát rollback/thông báo theo nghiệp vụ. Không coi `mail()` trả thành công hay SMTP giả nhận lệnh là bằng chứng thư thực sự đến hộp nhận.
