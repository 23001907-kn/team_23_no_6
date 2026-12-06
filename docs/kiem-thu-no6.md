# Đối chiếu yêu cầu No6

Trạng thái kiểm thử: **PASS** = đã kiểm thử thực tế; **FAIL** = đã thử và thất bại; **NOT TESTED** = chưa kiểm thử được. “Có mã” không đồng nghĩa chức năng đã hoàn thành.

| Yêu cầu | Mã liên quan | Trạng thái và phạm vi |
|---|---|---|
| Login, session, logout, phân quyền | `final-api/app/common/auth.php`, `app/controller/auth.php`, `frontend/src/views/Login.vue` | NOT TESTED với DB; chưa đủ header/home theo đặc tả |
| CSRF session | `final-api/app/common/auth.php`, `frontend/src/services/api.js` | PASS: HTTP localhost từ chối token thiếu/sai và chấp nhận token hợp lệ tới validation login; API announcement gốc chưa áp dụng |
| Danh mục tìm/thêm/xóa/sửa | `final-api/app/controller/categories.php`, `frontend/src/views/Categories.vue` | NOT TESTED với DB; đã có mã |
| Sản phẩm admin tìm/thêm/sửa/xóa, ảnh | `frontend/src/router/index.js` | NOT TESTED; chưa triển khai, trang placeholder |
| Tìm đơn và chi tiết admin | `frontend/src/router/index.js` | NOT TESTED; chưa triển khai giao diện và API đọc |
| Thay đổi trạng thái, hủy, hoàn kho | `final-api/app/model/order.php`, `app/controller/order.php` | NOT TESTED với DB và cạnh tranh; chưa có giao diện |
| Báo cáo | `frontend/src/router/index.js` | NOT TESTED; chưa triển khai |
| Quản lý user, khóa, reset mật khẩu | `frontend/src/router/index.js` | NOT TESTED; chưa triển khai |
| Yêu cầu quên mật khẩu | `final-api/app/model/account.php`, `app/controller/account.php` | NOT TESTED với DB; chưa có giao diện |
| Đăng ký, gửi email kích hoạt | — | NOT TESTED; chưa triển khai |
| Kích hoạt token | `final-api/app/model/account.php`, `app/controller/account.php` | NOT TESTED với DB; chưa có giao diện |
| Hồ sơ và đổi mật khẩu | `final-api/app/model/account.php`, `app/controller/account.php` | NOT TESTED; mới có API đổi mật khẩu, chưa có giao diện |
| Trang mua hàng | `final-api/app/controller/products.php`, `frontend/src/views/Shop.vue` | NOT TESTED với DB; có mã bộ lọc và sắp xếp, thiếu ảnh |
| Giỏ hàng | `final-api/app/model/cart.php`, `app/controller/cart.php`, `frontend/src/views/Cart.vue` | NOT TESTED với DB; có mã thao tác theo user |
| Đặt hàng, trừ kho và lịch sử | `final-api/app/model/order.php`, `app/controller/order.php`, `frontend/src/views/Cart.vue` | NOT TESTED với DB; có mã transaction, chưa xác minh đồng thời |
| Đơn hàng của tôi, chi tiết, hủy | `final-api/app/model/order.php`, `app/controller/order.php`, `frontend/src/views/MyOrders.vue` | NOT TESTED với DB; có mã danh sách, chi tiết và hủy |
| Gửi email thật | `final-api/app/common/mail.php` | NOT TESTED; cần cấu hình mail transport PHP và `SHOP_MAIL_FROM`; chưa có SMTP module riêng, không giả báo thành công |
| Cú pháp PHP | Các tệp `final-api/**/*.php` | PASS trên PHP 8.2.12, không chứng minh tương thích PHP 8.6 |
| Build Vue và tích hợp | `frontend/` | NOT TESTED; Node hiện tại 24.15.0 khác yêu cầu 26.x, chưa cài dependencies |
| Schema và seed | `sql/schema.sql`, `sql/seed.sql` | NOT TESTED trên MySQL; chưa có đơn hàng mẫu |

Không triển khai các mục nâng cao: cron, biểu đồ, CSV, nhiều ảnh, popup nâng cao và thanh toán online. Starter announcement dùng bảng riêng không thuộc tám bảng, các thao tác ghi của starter chưa có phân quyền; không triển khai endpoint này công khai.
