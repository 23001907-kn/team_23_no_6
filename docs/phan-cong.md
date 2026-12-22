# Phân công No6

## Thành viên

| Vai trò | Thành viên | Màn hình phụ trách |
|---|---|---|
| **A — tài khoản, phân quyền, sản phẩm và báo cáo** | Vũ Khánh Nam | No1 Login + Home, No5–No7 Sản phẩm (tìm kiếm / đăng ký / sửa), No10 Báo cáo, No11 Quản lý user, No12 Đăng ký, No13 Kích hoạt email, No14 Hồ sơ |
| **C — danh mục, mua hàng và xử lý đơn** | Ngô Việt Hoàng | No2–No4 Danh mục (tìm kiếm / đăng ký / sửa), No8 Đơn hàng > tìm kiếm, No9 Đơn hàng > Chi tiết, No15 Mua hàng, No16 Giỏ hàng, No17 Đặt hàng, No18 Đơn hàng của tôi |

## Màn hình theo người

| Màn hình | Người làm | Mốc | Trạng thái |
|---|---|---|---|
| No1 Login + Home | Vũ Khánh Nam | T2 / T4 | T2 xong; quên mật khẩu đã có (T4) |
| No11 Quản lý user | Vũ Khánh Nam | T4 | Đã có |
| No12 Đăng ký + email kích hoạt, No13 Kích hoạt | Vũ Khánh Nam | T4 | Đã có; chờ cấu hình email thật |
| No14 Hồ sơ, No10 Báo cáo | Vũ Khánh Nam | T5 | Đã có code trong workspace; các kiểm thử API và trình duyệt T5 đã chạy, chưa hoàn tất nghiệm thu toàn diện |
| No2 Danh mục > tìm kiếm | Ngô Việt Hoàng | T2 | Xong (PR #4) |
| No3 Danh mục > Đăng ký | Ngô Việt Hoàng | T2 | Xong (PR #4) |
| No4 Danh mục > Sửa | Ngô Việt Hoàng | T4 | Xong (PR #4) |
| No5–No7 Sản phẩm > tìm kiếm / đăng ký / sửa | Vũ Khánh Nam | T4 | Đã có code trong workspace; đã chạy kiểm thử API, trình duyệt và một số luồng tích hợp |
| No8 Đơn hàng > tìm kiếm | Ngô Việt Hoàng | T4 | Đã có code trong workspace; đã đối chiếu SQL và kiểm thử trình duyệt; liên kết chi tiết hiện chỉ đọc |
| No15 Mua hàng > tìm kiếm | Ngô Việt Hoàng | T2 / T4 | T2 xong (PR #4); còn ô số lượng mua và chuyển sang đăng nhập (T4) |
| No16 Giỏ hàng, No17 Đặt hàng | Ngô Việt Hoàng | T4 | Có chức năng chính; cần hoàn thiện theo đặc tả và email |
| No9 Đơn hàng > Chi tiết (admin) | Ngô Việt Hoàng | T4 | Có API; chưa có giao diện |
| No18 Đơn hàng của tôi | Ngô Việt Hoàng | T5 | Có chức năng chính; cần hoàn thiện theo đặc tả |

## File dùng chung — đề xuất, CHỜ NHÓM XÁC NHẬN

| Thành phần | Đường dẫn | Đề xuất phụ trách chính | Người sử dụng | Trạng thái và lưu ý |
|---|---|---|---|---|
| SQL và dữ liệu mẫu | `sql/schema.sql`, `sql/seed.sql` | Vũ Khánh Nam | Cả nhóm | Import một lần vào DB thử nghiệm rỗng, dùng `--default-character-set=utf8mb4`; thay đổi schema cần cả nhóm thống nhất. |
| Authentication và quyền | `final-api/app/common/auth.php`, `final-api/app/controller/auth.php` | Vũ Khánh Nam | Cả nhóm | Session và role phía server; controller nghiệp vụ phải tự yêu cầu đúng quyền. |
| Email | `final-api/app/common/mail.php` | Vũ Khánh Nam | Cả nhóm | Cần mail transport thật và `SHOP_MAIL_FROM`; chưa kiểm thử gửi thật. |
| Upload ảnh | `final-api/app/controller/upload.php`, `final-api/web/avatar/.htaccess` | Vũ Khánh Nam | Cả nhóm | Ảnh sản phẩm yêu cầu admin, avatar yêu cầu user; endpoint trả tên tệp, chưa tự gắn ảnh vào bản ghi. Định dạng jpg/jpeg/png/gif, tối đa 2MB theo đặc tả. |
| Header Vue | `frontend/src/layouts/ShopLayout.vue`, `frontend/src/layouts/AdminLayout.vue` | Vũ Khánh Nam | Cả nhóm | Hai layout dùng chung theo khu vực; cần kiểm tra responsive trên trình duyệt. |
| API client | `frontend/src/services/api.js` | Ngô Việt Hoàng | Cả nhóm | Gửi cookie và CSRF; giữ hợp đồng API hiện có. |

Người phụ trách trong bảng là **đề xuất**, chưa phải phân công chính thức. Starter DB, JSON/CORS, phân trang, validate và announcement tiếp tục được giữ và dùng chung.

## Review chéo

Vũ Khánh Nam review phần của Ngô Việt Hoàng; Ngô Việt Hoàng review phần của Vũ Khánh Nam. Mỗi pull request vào `main` cần 1 approve.

## Kiểm thử nền tảng ngày 14/12/2026

| Kiểm tra | Kết quả | Ghi chú |
|---|---|---|
| Import schema và seed | PASS | MariaDB 10.4.32 trên database tạm rỗng; 1 admin, 4 user, 4 sản phẩm, 12 đơn, 24 lịch sử. |
| Khóa ngoại và trạng thái | PASS | Schema có 7 ràng buộc khóa ngoại; đơn trải 12 tháng, mỗi trạng thái 1/2/3/9 có 3 đơn. |
| PHP kết nối MySQL | PASS | PHP 8.2.12, kết nối database tạm. Chưa thử phiên bản PHP yêu cầu của nhóm. |
| Login/logout và quyền API | PASS | Admin/user đăng nhập, logout xóa identity, thiếu session trả 401, user gọi API admin trả 403; user chưa kích hoạt/bị khóa nhận thông báo riêng. |
| Upload | PASS | Admin upload PNG, user upload avatar thành công; user upload sản phẩm bị từ chối và tệp PHP giả bị từ chối. Chưa kiểm tra cấu hình Apache thực tế. |
| Cookie, CORS | PASS | Kiểm tra qua HTTP client với cookie jar và origin 5173. Chưa kiểm tra tích hợp thực sự trong trình duyệt. |
| API mẫu announcement | KHÔNG ÁP DỤNG | Schema No6 không có bảng announcements; endpoint trả 404 khi thiếu bảng, yêu cầu quyền admin và CSRF cho thao tác ghi. |
| `npm run build` | PASS | Build Vite; chưa kiểm tra trực quan toàn bộ responsive. |
| Gửi email thật | NOT RUN | Chưa cấu hình transport và hộp thư thử nghiệm. |
