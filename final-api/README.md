# Backend PHP – No6

Backend nằm riêng trong thư mục này. `app/common` chứa các hàm chung và session, `app/controller` chứa các endpoint, còn `app/model/announcement.php` là model mẫu của starter.

## Chạy cục bộ

Chuẩn bị PHP 8.6.x với PDO MySQL, mbstring và fileinfo, cùng MySQL/MariaDB. Tạo database rỗng, import `../sql/schema.sql` và `../sql/seed.sql` theo hướng dẫn ở [README gốc](../README.md). Cấu hình kết nối bằng các biến môi trường `SHOP_DB_*` trước khi chạy PHP; tránh commit mật khẩu.

Từ thư mục `final-api`, chạy:

```powershell
php -S 127.0.0.1:8000
```

Seed đã tạo sẵn tài khoản demo; xem README gốc. `create-demo.php` chỉ dành cho database chưa có tài khoản demo và không ghi đè dữ liệu.

Các endpoint tài khoản gồm `auth.php`, `account.php`, `register.php`, `users.php` và `profile.php`; `report.php` là báo cáo admin. Các endpoint nằm trong `app/controller/`. API kiểm tra quyền bằng session ở phía server; request thay đổi cần CSRF. Xem [README gốc](../README.md) về cấu hình email và các giới hạn tích hợp còn lại.

`announcement.php` là API mẫu của starter, yêu cầu admin và CSRF khi ghi; endpoint cần bảng `announcements` riêng, không có trong schema No6, nên chưa sử dụng được với schema hiện tại.
## Xóa tài khoản chưa kích hoạt

Chỉ chạy trên database đã cấu hình qua `SHOP_DB_*`. Kiểm tra trước bằng `php batch/delete_inactive_users.php --dry-run`, sau đó chạy `php batch/delete_inactive_users.php`. Batch chỉ chạy CLI, xóa tài khoản chưa kích hoạt quá một ngày không có đơn hàng, xử lý avatar sau commit và ghi `batch/log/delete_inactive_users.log`.

Đặc tả yêu cầu chạy mỗi giờ tại phút 0. Lịch chưa được cài đặt; khi người vận hành cho phép, cấu hình cron `0 * * * * /đường/dẫn/php /đường/dẫn/final-api/batch/delete_inactive_users.php` hoặc Windows Task Scheduler chạy PHP với đường dẫn tuyệt đối tới script, lặp mỗi giờ. Bảo đảm tiến trình được lập lịch nhận đúng biến `SHOP_DB_*` và có quyền ghi thư mục log/ảnh. Thử `--dry-run` trên database đích trước khi bật lịch.
