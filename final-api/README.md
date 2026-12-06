# Backend PHP – No6

Backend nằm riêng trong thư mục này. `app/common` chứa các hàm chung và session, `app/controller` chứa các endpoint, còn `app/model/announcement.php` là model mẫu của starter.

## Chạy cục bộ

Chuẩn bị PHP 8.6.x với PDO MySQL và mbstring, cùng MySQL. Tạo database rỗng, import `../sql/schema.sql` và `../sql/seed.sql` theo hướng dẫn ở [README gốc](../README.md). Cấu hình kết nối trong `app/common/db.php`, tránh commit mật khẩu.

Từ thư mục `final-api`, chạy:

```powershell
php create-demo.php
php -S 127.0.0.1:8000
```

Lệnh đầu tạo hai tài khoản demo và in mật khẩu ngẫu nhiên một lần; chỉ chạy trên database demo mới. Không chạy lại nếu tài khoản đã tồn tại.

Các endpoint T2: `app/controller/auth.php?action=login|logout|session`, `app/controller/categories.php` và `app/controller/products.php`. Danh mục yêu cầu session admin; tìm sản phẩm được công khai. Các chức năng còn lại chưa được triển khai đầy đủ và chưa kiểm thử tích hợp.

`announcement.php` là API mẫu của starter, cần bảng `announcements` riêng và chưa có phân quyền. Không sử dụng với dữ liệu quan trọng hoặc đưa trực tiếp lên môi trường công khai.
