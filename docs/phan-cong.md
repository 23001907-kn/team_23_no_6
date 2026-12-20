# Phân công No6

Theo `assigne_list.md` do nhóm cung cấp:

- **A — tài khoản, phân quyền và báo cáo:** T2 đăng nhập, đăng xuất, kiểm tra quyền và khung trang chủ. Các phần tài khoản bổ sung thuộc T4; hồ sơ và báo cáo thuộc T5.
- **B — danh mục và sản phẩm:** T2 tìm kiếm và đăng ký danh mục; sửa danh mục, sản phẩm và tìm kiếm đơn hàng thuộc T4.
- **C — mua hàng và xử lý đơn:** T2 xem và tìm sản phẩm mẫu; bộ lọc đầy đủ, giỏ hàng, đặt hàng và xử lý đơn thuộc T4; đơn hàng của tôi thuộc T5.

Tên từng thành viên chưa được cung cấp; xem tài liệu gốc để biết đầy đủ phạm vi.

## File dùng chung — đề xuất, CHỜ NHÓM XÁC NHẬN

| Thành phần | Đường dẫn | Đề xuất phụ trách chính | Người sử dụng | Trạng thái và lưu ý |
|---|---|---|---|---|
| SQL và dữ liệu mẫu | `sql/schema.sql`, `sql/seed.sql` | A | A, B, C | Import một lần vào DB thử nghiệm rỗng; thay đổi schema cần cả nhóm thống nhất. |
| Authentication và quyền | `final-api/app/common/auth.php`, `final-api/app/controller/auth.php` | A | A, B, C | Session và role phía server; controller nghiệp vụ phải tự yêu cầu đúng quyền. |
| Email | `final-api/app/common/mail.php` | A | A, C | Cần mail transport thật và `SHOP_MAIL_FROM`; chưa kiểm thử gửi thật. |
| Upload ảnh | `final-api/app/controller/upload.php`, `final-api/web/avatar/.htaccess` | B | A, B | Ảnh sản phẩm yêu cầu admin, avatar yêu cầu user; endpoint trả tên tệp, chưa tự gắn ảnh vào bản ghi. |
| Header Vue | `frontend/src/layouts/ShopLayout.vue`, `frontend/src/layouts/AdminLayout.vue` | A | A, B, C | Hai layout dùng chung theo khu vực; cần kiểm tra responsive trên trình duyệt. |
| API client | `frontend/src/services/api.js` | C | A, B, C | Gửi cookie và CSRF; giữ hợp đồng API hiện có. |

Các chữ A/B/C trong bảng là **đề xuất**, chưa phải phân công chính thức. Starter DB, JSON/CORS, phân trang, validate và announcement tiếp tục được giữ và dùng chung.

## Kiểm thử nền tảng ngày 14/12/2026

| Kiểm tra | Kết quả | Ghi chú |
|---|---|---|
| Import schema và seed | PASS | MariaDB 10.4.32 trên database tạm rỗng; 1 admin, 4 user, 4 sản phẩm, 12 đơn, 24 lịch sử. |
| Khóa ngoại và trạng thái | PASS | Schema có 7 ràng buộc khóa ngoại; đơn trải 12 tháng, mỗi trạng thái 1/2/3/9 có 3 đơn. |
| PHP kết nối MySQL | PASS | PHP 8.2.12, kết nối database tạm. Chưa thử phiên bản PHP yêu cầu của nhóm. |
| Login/logout và quyền API | PASS | Admin/user đăng nhập, logout xóa identity, thiếu session trả 401, user gọi API admin trả 403; user chưa kích hoạt/bị khóa nhận thông báo riêng. |
| Upload | PASS | Admin upload PNG, user upload avatar thành công; user upload sản phẩm bị từ chối và tệp PHP giả bị từ chối. Chưa kiểm tra cấu hình Apache thực tế. |
| Cookie, CORS | PASS | Kiểm tra qua HTTP client với cookie jar và origin 5173. Chưa kiểm tra tích hợp thực sự trong trình duyệt. |
| API mẫu announcement | FAIL | Trả 500 vì schema No6 không có bảng announcements; endpoint starter không thay đổi và không có phân quyền, chỉ chạy trong môi trường thử nghiệm cô lập. |
| `npm run build` | PASS | Build Vite; chưa kiểm tra trực quan toàn bộ responsive. |
| Gửi email thật | NOT RUN | Chưa cấu hình transport và hộp thư thử nghiệm. |
