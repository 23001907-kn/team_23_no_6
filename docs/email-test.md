# Cấu hình gửi email thật cho kiểm thử T4

Chỉ dùng hộp thư gửi và hộp thư nhận được chủ sở hữu cho phép. Không gửi mật khẩu qua chat hoặc commit vào Git.

1. Trong Google Account, bật xác minh hai bước và tạo App Password nếu tài khoản hỗ trợ. Xem [hướng dẫn của Google](https://support.google.com/accounts/answer/185833). Tài khoản trường hoặc công ty có thể không cho phép App Password.
2. Sao chép `docs/sendmail.ini.example` vào `.runtime/sendmail/sendmail.ini`. Tự nhập địa chỉ Gmail vào `auth_username` và `force_sender`, rồi nhập App Password vào `auth_password`. `.runtime/` đã nằm trong `.gitignore`.
3. Sao chép `sendmail.exe`, `libeay32.dll`, `ssleay32.dll` từ `C:\xampp\sendmail` vào `.runtime/sendmail/` nếu chưa có. Không sao chép `sendmail.ini` có sẵn của XAMPP.
4. Đặt `SHOP_MAIL_FROM` bằng cùng địa chỉ gửi và `SHOP_FRONTEND_URL` bằng URL frontend mà máy nhận có thể truy cập. Chạy PHP với cấu hình DB và extension của dự án, thêm `-d "sendmail_path=<đường-dẫn-tuyệt-đối-tới-sendmail.exe> -t"`, thay phần trong ngoặc nhọn bằng đường dẫn trên máy mình. PHP phải được khởi động lại sau khi đổi cấu hình.
5. Cho biết địa chỉ **hộp thư nhận thử nghiệm được phép sử dụng** và xác nhận đã cấu hình xong; không gửi App Password. Sau khi thử, người nhận cần xác nhận thư thực sự đã vào hộp thư. Việc SMTP chấp nhận thư không chứng minh thư đã được nhận.

Gmail sử dụng `smtp.gmail.com`, STARTTLS cổng 587 và xác thực ([Google](https://support.google.com/mail/answer/7104828)). PHP `mail()` cần một transport hỗ trợ TLS và xác thực; chỉ đặt `SMTP` và `smtp_port` không cung cấp thông tin đăng nhập. Bản sendmail đi kèm XAMPP có thể không tương thích TLS của nhà cung cấp hiện tại; nếu kết nối thất bại cần kiểm tra transport, không tắt xác minh bảo mật. Không bật debug log chứa thông tin xác thực.
