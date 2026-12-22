# No6 – Mini Shop

Mini Shop dùng PHP Session, Vue 3, Vue Router và MySQL. Đặc tả và phân công nằm tại `No6_quan_ly_san_pham.md` và `assigne_list.md`; [checklist](docs/checkpoint.md), [phân công](docs/phan-cong.md).

## Cấu trúc

- `final-api/`: starter PHP và các controller xác thực, danh mục, sản phẩm.
- `frontend/`: frontend Vue/Vite.
- `sql/`: schema tám bảng và dữ liệu sản phẩm mẫu.
- `docs/`: phân công và trạng thái kiểm thử.

Hướng dẫn riêng: [backend](final-api/README.md) và [frontend](frontend/README.md).

## Yêu cầu và cấu hình

Theo yêu cầu: PHP 8.6.x với PDO MySQL, mbstring và fileinfo; Node 26.x, Vue 3.5.47 và MySQL/MariaDB. Đã kiểm tra bằng PHP 8.6.0, Node 26.14.0 và MariaDB 10.4.32 trên môi trường thử nghiệm. `.runtime/` không được đưa vào Git; mỗi thành viên cần tự cài các runtime và bật các extension PHP trên máy mình.

`final-api/app/common/db.php` mặc định dùng host `127.0.0.1`, port `3306`, database `final_course`, user `root`, mật khẩu rỗng. Đặt biến môi trường `SHOP_DB_HOST`, `SHOP_DB_PORT`, `SHOP_DB_NAME`, `SHOP_DB_USER`, `SHOP_DB_PASSWORD` trước khi khởi động PHP nếu cấu hình máy khác mặc định; không commit mật khẩu. Đặt frontend và backend cùng hostname `127.0.0.1` để cookie session hoạt động đúng; origin mặc định được starter cho phép là cổng 5173.

## Import và dữ liệu demo

Tạo một database MySQL mới, rỗng có tên `final_course`, sau đó tại thư mục gốc chạy (điều chỉnh đường dẫn tới `mysql.exe`):

```powershell
mysql -u root -p --default-character-set=utf8mb4 final_course < sql/schema.sql
mysql -u root -p --default-character-set=utf8mb4 final_course < sql/seed.sql
```

Trong PowerShell, nếu toán tử `<` không được hỗ trợ, dùng `cmd /c "mysql -u root -p --default-character-set=utf8mb4 final_course < sql\schema.sql"` và tương tự với `seed.sql`. Luôn giữ `--default-character-set=utf8mb4`: thiếu tùy chọn này, client trên Windows đọc tệp bằng bảng mã console (cp850) và lưu sai chữ tiếng Việt. Hai file không xóa dữ liệu nhưng chỉ dành cho database mới; không import lại vào database có dữ liệu. Đã kiểm tra import trên MariaDB 10.4.32 vào database thử nghiệm mới.

Seed tạo sẵn tài khoản dùng **chỉ cho môi trường thử nghiệm** với mật khẩu `MiniShopDemo2026`: admin `demo_admin`, user `demo@example.test` và `demo2@example.test`. `inactive@example.test` chưa kích hoạt; `locked@example.test` bị khóa. Mật khẩu lưu trong DB dưới dạng hash PHP. Không dùng các tài khoản này trên môi trường thật. Không chạy `create-demo.php` sau seed vì tài khoản demo đã tồn tại.

## Chạy

Từ `final-api`: `php -S 127.0.0.1:8000`. Nếu PHP/XAMPP không ghi được session hoặc tệp upload vào `C:\xampp\tmp`, dùng PowerShell `php -d "session.save_path=$env:TEMP" -d "upload_tmp_dir=$env:TEMP" -d display_errors=0 -S 127.0.0.1:8000`. Từ `frontend`: `npm install`, rồi `npm run dev -- --host 127.0.0.1`. Nếu PowerShell chặn `npm.ps1`, dùng `npm.cmd`. Sao chép `.env.example` thành `.env.local` nếu cần cấu hình URL API. Mở địa chỉ Vite hiển thị trên terminal. `npm run build` tạo bản build.

Đăng nhập bằng tài khoản demo, kiểm tra danh mục admin và trang mua hàng; bấm đăng xuất rồi kiểm tra lại quyền. Kết quả kiểm thử nền tảng được ghi trong [phân công và kiểm thử](docs/phan-cong.md).

## Thành phần dùng chung

- `auth.php?action=session|csrf|login|logout`: session và mã CSRF. Các controller dùng `require_role('admin')` hoặc `require_role('user')` từ `app/common/auth.php`.
- `app/common/mail.php`: `send_mail($to, $subject, $body)` trả `true` chỉ khi transport PHP chấp nhận thư; không đảm bảo thư đã tới hộp nhận.
- `upload.php`: POST multipart với `type=product` (admin) hoặc `type=avatar` (user), trường tệp `file`, header CSRF. Trả `filename` và `url`; lưu tại `final-api/web/avatar`. Giới hạn 2 MB, JPG/JPEG/PNG/GIF, kiểm tra phần mở rộng và MIME; controller nghiệp vụ phải lưu tên tệp vào DB. Cấu hình web server không thực thi script trong thư mục ảnh (Apache có `.htaccess`; server khác cần quy tắc tương đương). Tệp upload không được commit.
- `frontend/src/services/api.js`: `api(path, options)` sử dụng cookie, tự lấy CSRF cho request thay đổi, hỗ trợ JSON và `FormData`; lỗi chứa `status` và `fields` khi server trả về.
- Header cửa hàng và quản trị đặt tại `frontend/src/layouts/`; frontend dùng cùng hostname với backend để cookie hoạt động.

Thư được gửi qua `mail()` của PHP nếu máy chủ đã cấu hình mail transport thật và biến môi trường `SHOP_MAIL_FROM` chứa địa chỉ gửi hợp lệ. Trên Windows/XAMPP cần cấu hình SMTP hoặc sendmail tương ứng trong PHP; không lưu mật khẩu vào repository. Nếu gửi thất bại, mã trả trạng thái thất bại; đặt hàng hoặc đổi trạng thái đã commit vẫn tồn tại. Chưa kiểm thử gửi thư thật.

Đặt `SHOP_FRONTEND_URL` thành URL công khai của frontend để tạo liên kết kích hoạt trong email (mặc định `http://127.0.0.1:5173`). Có thể cấu hình kết nối database bằng các biến `SHOP_DB_HOST`, `SHOP_DB_PORT`, `SHOP_DB_NAME`, `SHOP_DB_USER`, `SHOP_DB_PASSWORD`; khi không đặt, ứng dụng dùng cấu hình mặc định nêu trên. Không commit thông tin xác thực.

## Giới hạn

Danh sách sản phẩm và đơn hàng admin đã có; trang chi tiết đơn hàng hiện chỉ đọc, các thao tác xử lý No9 cần hoàn thiện. Gửi email thật chưa được xác nhận. Starter announcement cần bảng riêng không thuộc tám bảng No6; chưa tạo bảng này. Endpoint mẫu yêu cầu quyền admin và CSRF khi ghi, nhưng chưa hoạt động nếu không có bảng riêng.
