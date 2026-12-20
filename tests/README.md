# Kiểm thử tài khoản trên môi trường cô lập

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
