# Kiểm thử tài khoản trên môi trường cô lập

## Chạy toàn bộ A/B trên Windows

```powershell
.\.runtime\node26\node.exe tools\run-ab-audit.cjs
```

Bộ chạy chụp một bản mã ứng viên và SHA-256, tự tạo MariaDB/data directory mới dưới `.runtime`, bản sao API/frontend, session, SMTP giả và cổng localhost mới. Mỗi script dùng DB seed và API riêng; fixture cho kích hoạt và báo cáo trình duyệt được tạo riêng, không phụ thuộc script trước. Bộ chạy xác nhận data directory của MariaDB, dấu nhận diện API và địa chỉ API trong Vite trước khi cho test chạy; không nhận URL hay database có sẵn từ người gọi. Không bao giờ dùng lệnh này với database nhóm.

Điều kiện: MariaDB/XAMPP tại `C:\xampp\mysql\bin`, PHP 8.6 có `mbstring`, `pdo_mysql`, `fileinfo` ở `.runtime/php86`, Node 26, dependency frontend đã cài, Microsoft Edge và `playwright-core`. Có thể chỉ định đường dẫn công cụ bằng `AUDIT_MYSQL_BIN`, `AUDIT_PHP`, `AUDIT_PHP_EXT`, `AUDIT_BROWSER`, `PLAYWRIGHT_CORE`. Kết quả từng script và manifest lưu trong `.runtime/suite-*/`; thư mục này được ignore. Kết quả PASS không bao gồm email thật hoặc đối chiếu DB nhóm.

Chỉ chạy với database thử nghiệm riêng đã import `sql/schema.sql` và `sql/seed.sql`, PHP và frontend test đang chạy. Các script không khởi tạo hoặc xóa database và không dùng cho dữ liệu thật. Cài Playwright Core riêng ngoài dependency sản phẩm, rồi đặt biến môi trường trong PowerShell:

```powershell
$env:PLAYWRIGHT_CORE = 'C:\duong-dan\node_modules\playwright-core'
$env:TEST_BROWSER = 'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe'
$env:TEST_DEMO_PASSWORD = '<mật khẩu seed thử nghiệm>'
$env:TEST_WEB_URL = 'http://127.0.0.1:5173'
$env:TEST_API_URL = 'http://127.0.0.1:18001/app/controller'
.\.runtime\node26\node.exe tests\regression-t2.cjs
.\.runtime\node26\node.exe tests\t4-boundaries.cjs
```

`regression-t2.cjs` kiểm tra ưu tiên user nếu đặt thêm `TEST_COLLISION_LOGIN` thành email có đồng thời bản ghi user và admin trong database thử nghiệm, với cùng mật khẩu thử nghiệm. `t4-boundaries.cjs` yêu cầu thêm một user chưa kích hoạt có token gồm 64 chữ `a` đã hết hạn và tài khoản `demo@example.test` có `reset_requested = 1`. Những fixture này phải được tạo riêng trong DB test trước khi chạy. Không đặt mật khẩu thật trong script hoặc commit session, email hay database test.

Các script là một phần của kế hoạch kiểm thử, không tự chứng minh các trường hợp không được chúng kiểm tra, bao gồm email thật và đánh giá trực quan responsive.

## Các kiểm thử bổ sung T4/T5

### Kiểm thử A/B bổ sung

Chỉ chạy trên database mới, riêng và bản sao API riêng: `categories-integration.cjs`, `products-integration.cjs`, `admin-orders-integration.cjs`, `report-sql-integration.cjs` và `ab-shop-integration.cjs` dùng `TEST_API_URL`, `TEST_MYSQL`, `TEST_DB`, `TEST_DB_PORT`, `TEST_DEMO_PASSWORD`; kiểm thử sản phẩm thêm `TEST_AVATAR_DIR`. Các test tạo, sửa hoặc xóa dữ liệu, riêng test đơn hàng và đối chiếu báo cáo chỉ đọc. `products-concurrency.cjs` và `order-concurrency.cjs` cần thêm `TEST_API_URL_2`: hai PHP server riêng cùng dùng database và thư mục ảnh test. Các script `categories-browser.cjs`, `products-browser.cjs`, `admin-orders-browser.cjs` dùng `TEST_WEB_URL`, `TEST_BROWSER`, `PLAYWRIGHT_CORE` và `TEST_DEMO_PASSWORD`; chúng thao tác dữ liệu test, không chạy trên demo hoặc dữ liệu nhóm.

`activation-integration.cjs` chạy sau `t4-database.cjs` trên fixture của test đó. `users-integration.cjs` cần hai API cùng DB test: `TEST_API_URL` cấu hình SMTP giả thành công và `TEST_API_URL_2` cấu hình gửi thất bại. Các kiểm thử này không xác nhận thư đến hộp nhận thật.

`db-integrity.cjs`, `products-failure-boundaries.cjs` yêu cầu database test có tên bắt đầu `audit_`; test ảnh tạo và xóa trigger giả lập lỗi trên database đó, tuyệt đối không chạy trên database nhóm. `checkout-concurrency.cjs` dùng hai PHP server cùng database riêng để thử đơn cuối. `cart-header-browser.cjs` sửa giỏ test; `guest-add-browser.cjs` tái hiện yêu cầu chuyển khách tới đăng nhập của No15.

`profile-failure-boundaries.cjs` cũng dùng trigger trên database `audit_` để kiểm tra rollback ảnh hồ sơ. `announcement-authorization.cjs` kiểm tra phân quyền/CSRF và phản hồi khi thiếu bảng mẫu; `account-validation.cjs` kiểm tra thông báo email; `login-collision.cjs` tạo và xóa fixture cùng tên user/admin trong database `audit_`. `products-search-boundaries.cjs` đối chiếu bộ lọc với SQL.

Chỉ chạy trên **database mới, riêng**, nhập schema và seed, và một bản sao `final-api` riêng (kể cả `web/avatar`). Các script tạo, sửa và xóa fixture, thay đổi mật khẩu demo và ảnh; không dùng trên dữ liệu nhóm. Đặt `TEST_MYSQL` là đường dẫn `mysql.exe`, `TEST_DB`, `TEST_DB_PORT`, `TEST_API_URL` (URL tới `app/controller`), `TEST_DEMO_PASSWORD` và `TEST_AVATAR_DIR` là thư mục ảnh trong bản sao API. Chạy `t5-account-report.cjs` và `t5-boundaries.cjs` bằng Node trong `.runtime/`; dùng database seed mới cho mỗi lần chạy. `t5-browser.cjs` dùng thêm `PLAYWRIGHT_CORE`, `TEST_BROWSER` và `TEST_WEB_URL`, và cần các fixture báo cáo do `t5-boundaries.cjs` tạo.

`t4-database.cjs` cần database seed riêng và hai PHP server cùng trỏ tới bản sao API và database đó: server SMTP giả thành công và server cấu hình mail thất bại. Đặt thêm `TEST_SUCCESS_PORT`, `TEST_FAILURE_PORT` và `TEST_AVATAR_DIR`. Đây là kiểm thử transport local, không chứng minh email đã đến hộp thư thật.

`batch-boundaries.cjs` cần database seed mới khác và bản sao API riêng. Đặt `TEST_PHP`, `TEST_PHP_EXT`, `TEST_API_ROOT`, `TEST_AVATAR_DIR`, `TEST_MYSQL`, `TEST_DB` và `TEST_DB_PORT`. Chạy bằng Node; script thực thi batch PHP với `--dry-run` và sau đó xóa fixture trong database thử nghiệm.
