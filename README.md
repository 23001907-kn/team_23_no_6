# No6 – Mini Shop

Khung checkpoint T2 dùng PHP Session, Vue 3, Vue Router và MySQL. Đặc tả và phân công nằm tại `No6_quan_ly_san_pham.md` và `assigne_list.md`; [checklist](docs/checkpoint.md), [phân công](docs/phan-cong.md).

## Cấu trúc

- `final-api/`: starter PHP và các controller xác thực, danh mục, sản phẩm.
- `frontend/`: frontend Vue/Vite.
- `sql/`: schema tám bảng và dữ liệu sản phẩm mẫu.
- `docs/`: phân công và trạng thái kiểm thử.

Hướng dẫn riêng: [backend](final-api/README.md) và [frontend](frontend/README.md).

## Yêu cầu và cấu hình

Theo yêu cầu: PHP 8.6.x với PDO MySQL và mbstring; Node 26.x, Vue 3.5.47 và MySQL. Môi trường đã kiểm tra có PHP 8.2.12, Node 24.15.0 và MariaDB 10.4.32; chưa xác nhận các phiên bản yêu cầu hoặc ứng dụng chạy đầy đủ.

Starter `final-api/app/common/db.php` hiện cấu hình host `127.0.0.1`, port `3306`, database `final_course`, user `root`, mật khẩu rỗng. Cấu hình phù hợp máy của bạn trước khi chạy, không commit mật khẩu. Đặt frontend và backend cùng hostname `127.0.0.1` để cookie session hoạt động đúng; origin mặc định được starter cho phép là cổng 5173.

## Import và dữ liệu demo

Tạo một database MySQL mới, rỗng có tên `final_course`, sau đó tại thư mục gốc chạy (điều chỉnh đường dẫn tới `mysql.exe`):

```powershell
mysql -u root -p final_course < sql/schema.sql
mysql -u root -p final_course < sql/seed.sql
```

Trong PowerShell, nếu toán tử `<` không được hỗ trợ, dùng `cmd /c "mysql -u root -p final_course < sql\schema.sql"` và tương tự với `seed.sql`. Hai file không xóa dữ liệu nhưng chỉ dành cho database mới; không import lại vào database có dữ liệu. Cấu trúc đã được chuẩn bị nhưng chưa kiểm thử trên MySQL.

Tạo tài khoản demo bằng `php final-api/create-demo.php`. Lệnh in mật khẩu ngẫu nhiên một lần: admin `demo_admin`, user `demo@example.test`. Chỉ dùng cho database demo cục bộ; lưu mật khẩu tạm an toàn, không commit đầu ra. Lệnh không ghi đè tài khoản có sẵn.

## Chạy

Từ `final-api`: `php -S 127.0.0.1:8000`. Từ `frontend`: `npm install`, rồi `npm run dev -- --host 127.0.0.1`. Nếu PowerShell chặn `npm.ps1`, dùng `npm.cmd`. Sao chép `.env.example` thành `.env.local` nếu cần cấu hình URL API. Mở địa chỉ Vite hiển thị trên terminal. `npm run build` tạo bản build.

Đăng nhập bằng tài khoản demo được tạo, kiểm tra danh mục admin và trang mua hàng; bấm đăng xuất rồi kiểm tra lại quyền. Đây là hướng dẫn dự kiến, chưa phải kết quả kiểm thử. Xem [đối chiếu và kiểm thử từng yêu cầu](docs/kiem-thu-no6.md).

Thư được gửi qua `mail()` của PHP nếu máy chủ đã cấu hình mail transport thật và biến môi trường `SHOP_MAIL_FROM` chứa địa chỉ gửi hợp lệ. Trên Windows/XAMPP cần cấu hình SMTP hoặc sendmail tương ứng trong PHP; không lưu mật khẩu vào repository. Nếu gửi thất bại, mã trả trạng thái thất bại; đặt hàng hoặc đổi trạng thái đã commit vẫn tồn tại. Chưa kiểm thử gửi thư thật.

## Giới hạn

Màn hình sản phẩm mẫu, tìm/tạo/xóa danh mục và session đã có mã nhưng chưa kiểm thử tích hợp. Các trang T4/T5 là placeholder. Starter announcement cần bảng riêng không thuộc tám bảng No6; chưa tạo bảng này. Endpoint announcement gốc cho phép sửa dữ liệu và chưa có phân quyền, chỉ dùng trong môi trường thử nghiệm cô lập.
