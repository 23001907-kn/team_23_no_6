# Frontend Vue – No6

Frontend nằm riêng trong thư mục này. `src/views` chứa các trang, `src/components` chứa thành phần chung, `src/router` cấu hình điều hướng và `src/services` gọi API PHP.

## Chạy cục bộ

Chuẩn bị Node 26.x và backend theo [hướng dẫn backend](../final-api/README.md). Trong thư mục `frontend`, chạy:

```powershell
npm.cmd install
npm.cmd run dev -- --host 127.0.0.1
```

Mở địa chỉ Vite hiển thị trong terminal. API mặc định là `http://127.0.0.1:8000/app/controller`; có thể sao chép `.env.example` thành `.env.local` để thay đổi. Dùng cùng hostname cho hai ứng dụng để cookie session hoạt động. Build bằng `npm.cmd run build`.

Các trang tài khoản, hồ sơ, báo cáo, danh mục, sản phẩm và danh sách đơn hàng đã kết nối API và được kiểm thử trên database thử nghiệm. Trang chi tiết đơn hàng admin hiện chỉ đọc; thao tác xử lý No9 cần hoàn thiện. Build đã chạy thành công.
