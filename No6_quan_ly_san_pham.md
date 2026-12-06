# No6 — Quản lý sản phẩm (mini shop)

> Đặc tả chức năng đề No6, sinh bởi `tools/no6_san_pham.py`. Bố cục giống các đề khác: mỗi mục `##` là một màn hình.
> Bản giao diện (màu sắc, bố cục màn hình): [No6_quan_ly_san_pham.html](No6_quan_ly_san_pham.html).

## folder

**QUẢN LÝ SẢN PHẨM (MINI SHOP)**

Đặc tả chức năng: giao diện, điều kiện kiểm tra, thao tác và ánh xạ dữ liệu.

Hệ thống có 2 loại tài khoản, lưu ở 2 bảng riêng, dùng chung **một màn hình đăng nhập** (giống các đề khác):

- **Admin** (bảng `admins`): tạo sẵn bằng SQL, không có màn hình đăng ký. Quản lý danh mục, sản phẩm, **đơn hàng** (đổi trạng thái giao hàng, hủy đơn có hoàn kho), xem báo cáo bán hàng, quản lý user.
- **User** (bảng `users`): tự đăng ký, phải bấm liên kết trong email xác nhận thì tài khoản mới được kích hoạt. Mua hàng: thêm vào giỏ, đặt hàng, xem / **hủy đơn** của mình.

Phân quyền kiểm tra **phía server** ở đầu mỗi trang / API: session admin và session user tách riêng (`$_SESSION['admin']`, `$_SESSION['user']`). Trang mua hàng xem được khi chưa đăng nhập; giỏ hàng / đặt hàng / đơn hàng bắt buộc đăng nhập user. Tên màn hình có tiền tố **[Admin]** / **[User]** theo quyền được vào.

**Vòng đời đơn hàng:**

| Trạng thái | Ai chuyển | Sang trạng thái | Tồn kho |
|---|---|---|---|
| 1 Mới đặt | (tạo khi user đặt hàng) | — | Trừ khi đặt hàng |
| 1 Mới đặt | Admin: Xác nhận giao hàng | 2 Đang giao | — |
| 1 Mới đặt | User hoặc admin: Hủy đơn | 9 Đã hủy | **Cộng lại** |
| 2 Đang giao | Admin: Hoàn tất | 3 Hoàn tất | — |
| 2 Đang giao | Admin: Hủy đơn (giao không thành công) | 9 Đã hủy | **Cộng lại** |
| 3 Hoàn tất / 9 Đã hủy | — | (kết thúc, không đổi nữa) | — |

Mỗi lần đổi trạng thái ghi 1 dòng `order_histories` và gửi email báo user.

Luồng nhập liệu nhiều bước: NHẬP THÔNG TIN → XÁC NHẬN THÔNG TIN → HOÀN TẤT.

**Danh mục nội dung:**

- DB — Cấu trúc dữ liệu và các điểm cần xác nhận
- No1.Login + Home
- No2.[Admin] Danh mục > tìm kiếm
- No3.[Admin] Danh mục > Đăng ký
- No4.[Admin] Danh mục > Sửa
- No5.[Admin] Sản phẩm > tìm kiếm
- No6.[Admin] Sản phẩm > Đăng ký
- No7.[Admin] Sản phẩm > Sửa
- No8.[Admin] Đơn hàng > tìm kiếm
- No9.[Admin] Đơn hàng > Chi tiết
- No10.[Admin] Báo cáo bán hàng
- No11.[Admin] Quản lý user > tìm kiếm
- No12.[User] Đăng ký
- No13.[User] Kích hoạt email
- No14.[User] Hồ sơ
- No15.[User] Mua hàng > tìm kiếm
- No16.[User] Giỏ hàng
- No17.[User] Đặt hàng
- No18.[User] Đơn hàng của tôi
- BATCH — Xóa user chưa kích hoạt (cron)

## DB

### CẤU TRÚC DỮ LIỆU — QUẢN LÝ SẢN PHẨM

#### admins

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | login_id | varchar(20) |  |  | o |  |
| 3 | password | varchar(255) |  |  |  | password_hash() |
| 4 | actived_flag | int(1) | 1 |  |  | 0: Khóa; 1: Hoạt động |
| 5 | updated | datetime |  |  |  |  |
| 6 | created | datetime |  |  |  |  |

#### categories

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | name | varchar(50) |  |  | o | Tên danh mục |
| 3 | sort_order | int(3) | 0 |  |  | Thứ tự hiển thị |
| 4 | visible_flag | int(1) | 1 |  |  | 1: Hiển thị ở trang mua hàng; 0: Ẩn |
| 5 | updated | datetime |  |  |  |  |
| 6 | created | datetime |  |  |  |  |

#### products

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | name | varchar(100) |  |  | o | Tên sản phẩm |
| 3 | category_id | int(10) |  |  |  | categories.id |
| 4 | description | text |  |  |  | Mô tả |
| 5 | quantity | int(10) | 0 |  |  | Số lượng tồn kho |
| 6 | price | int(10) |  |  |  | Giá bán (đồng) |
| 7 | avatar | varchar(250) |  |  |  | Tên tệp ảnh trong web/avatar |
| 8 | updated | datetime |  |  |  |  |
| 9 | created | datetime |  |  |  |  |

#### carts

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | user_id | int(10) |  |  |  | users.id |
| 3 | product_id | int(10) |  |  |  | products.id; cặp (user_id, product_id) không trùng |
| 4 | quantity | int(10) | 1 |  |  | Số lượng trong giỏ |
| 5 | updated | datetime |  |  |  |  |
| 6 | created | datetime |  |  |  |  |

#### orders

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | order_code | varchar(20) |  |  | o | Mã đơn: OD + Ymd + '-' + 4 số, vd OD20261124-0001 |
| 3 | user_id | int(10) |  |  |  | users.id |
| 4 | receiver_name | varchar(50) |  |  |  | Người nhận |
| 5 | phone | varchar(15) |  |  |  | Số điện thoại |
| 6 | address | varchar(250) |  |  |  | Địa chỉ giao hàng |
| 7 | note | varchar(500) |  |  |  | Ghi chú |
| 8 | total_amount | int(12) |  |  |  | Tổng tiền (đồng) |
| 9 | status | int(1) | 1 |  |  | 1: Mới đặt; 2: Đang giao; 3: Hoàn tất; 9: Đã hủy |
| 10 | cancel_reason | varchar(255) |  |  |  | Lý do hủy (khi status = 9) |
| 11 | cancelled_by | int(1) |  |  |  | 1: User tự hủy; 2: Admin hủy |
| 12 | updated | datetime |  |  |  |  |
| 13 | created | datetime |  |  |  |  |

#### order_details

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | order_id | int(10) |  |  |  | orders.id |
| 3 | product_id | int(10) |  |  |  | products.id |
| 4 | product_name | varchar(100) |  |  |  | Tên sản phẩm tại thời điểm đặt |
| 5 | price | int(10) |  |  |  | Giá tại thời điểm đặt |
| 6 | quantity | int(10) |  |  |  | Số lượng đặt |
| 7 | created | datetime |  |  |  |  |

#### order_histories

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | order_id | int(10) |  |  |  | orders.id |
| 3 | from_status | int(1) |  |  |  | Trạng thái trước (NULL khi tạo đơn) |
| 4 | to_status | int(1) |  |  |  | Trạng thái sau |
| 5 | actor_type | int(1) |  |  |  | 1: User; 2: Admin |
| 6 | actor_id | int(10) |  |  |  | users.id hoặc admins.id |
| 7 | note | varchar(255) |  |  |  | Ghi chú / lý do |
| 8 | created | datetime |  |  |  |  |

#### users

| STT | Tên trường | Kiểu dữ liệu | Mặc định | Khóa chính | Khóa duy nhất | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | id | int(10) | 1 | o |  | Tự động tăng |
| 2 | email | varchar(100) |  |  | o | Dùng để đăng nhập. User tự đăng ký: bắt buộc |
| 3 | password | varchar(255) |  |  |  | password_hash(); không lưu mật khẩu gốc |
| 4 | name | varchar(50) |  |  |  | Tên hiển thị |
| 5 | avatar | varchar(250) |  |  |  | Tên tệp ảnh trong web/avatar; rỗng = ảnh mặc định |
| 6 | status | int(1) | 0 |  |  | 0: Chưa kích hoạt; 1: Hoạt động; 2: Bị khóa |
| 7 | activation_token | varchar(64) |  |  |  | bin2hex(random_bytes(32)); rỗng sau khi kích hoạt |
| 8 | token_expired | datetime |  |  |  | Hạn link kích hoạt = thời điểm đăng ký + 24 giờ |
| 9 | last_login | datetime |  |  |  | Lần đăng nhập gần nhất |
| 10 | reset_requested | int(1) | 0 |  |  | 1: user đang yêu cầu cấp lại mật khẩu; 0: không có yêu cầu |
| 11 | reset_requested_at | datetime |  |  |  | Thời điểm yêu cầu cấp lại mật khẩu gần nhất |
| 12 | updated | datetime |  |  |  |  |
| 13 | created | datetime |  |  |  | Thời điểm đăng ký (batch dùng trường này) |

### ĐỐI CHIẾU NGHIỆP VỤ

Các quyết định thiết kế đã chọn cho đề quản lý sản phẩm:

- **Gửi email**: Hàm dùng chung trong app/common/mail.php. Môi trường XAMPP cần cấu hình SMTP (hoặc dùng hộp thư thử nghiệm như Mailtrap). Gửi lỗi thì ghi error_log(), không in lỗi chi tiết ra màn hình.
- **Giá trong đơn hàng**: order_details lưu lại tên và giá tại thời điểm đặt, để sau này sửa giá sản phẩm không làm sai đơn cũ.
- **Trừ tồn kho**: Trừ khi đặt hàng thành công (không trừ khi thêm vào giỏ). Đặt hàng chạy trong 1 transaction; UPDATE products SET quantity = quantity - :qty WHERE id = :id AND quantity >= :qty, nếu không cập nhật được dòng nào thì rollback.
- **Đổi trạng thái đơn**: Chỉ đi theo đúng bảng vòng đời (không nhảy cóc, không quay lại). Câu UPDATE có điều kiện trạng thái hiện tại (… WHERE id = :id AND status = :cu) và kiểm tra rowCount() để 2 người thao tác cùng lúc không đổi trạng thái 2 lần.
- **Hủy đơn và hoàn kho**: Trong 1 transaction: UPDATE orders → status = 9; với từng order_details: UPDATE products SET quantity = quantity + :qty (sản phẩm đã bị xóa thì bỏ qua); INSERT order_histories; commit. User chỉ hủy được đơn Mới đặt của chính mình; admin hủy được đơn Mới đặt / Đang giao.
- **Doanh thu**: Báo cáo tính doanh thu theo đơn **Hoàn tất** (theo ngày hoàn tất trong order_histories). Đơn đang xử lý hiển thị riêng, đơn hủy không tính.
- **Thanh toán**: Không quản lý thanh toán (coi như thanh toán khi nhận hàng). Chỉ có trạng thái giao hàng.
- **Danh mục ẩn**: Sản phẩm thuộc danh mục ẩn không hiện ở trang mua hàng và không thêm vào giỏ / đặt hàng được.
- **Admin / user**: admin dùng bảng admins, tạo sẵn bằng SQL, không có màn hình đăng ký. User thường tự đăng ký, lưu ở bảng users. Session tách riêng: $_SESSION['admin'] và $_SESSION['user']; trang của admin không nhận session user và ngược lại.
- **Kích hoạt email**: user tự đăng ký có status = 0, chỉ đăng nhập được sau khi bấm link trong email (token dùng 1 lần, hạn 24 giờ). Batch mỗi giờ xóa user status = 0 đăng ký quá 1 ngày.
- **Mật khẩu user**: password_hash() / password_verify(). Bảng admins giữ cơ chế cũ của đề.
- **Quên mật khẩu**: user chỉ gửi yêu cầu (bật cờ users.reset_requested), hệ thống KHÔNG tự gửi email. Gửi yêu cầu bao nhiêu lần cũng chỉ là 1 cờ. Admin bấm Reset mật khẩu ở màn hình quản lý user thì mới sinh mật khẩu ngẫu nhiên, gửi email cho user và tắt cờ (nút Reset biến mất).
- **Xem ảnh trong danh sách**: ở mọi bảng danh sách có ảnh (avatar, ảnh sản phẩm / thiết bị...), bấm vào ảnh thì mở popup xem ảnh cỡ lớn ngay trên màn hình (không chuyển trang); popup có nút Đóng / × để đóng, bấm ra ngoài cũng đóng.
- **Khóa tài khoản**: status = 2. Mỗi request của user đọc lại status từ DB, bị khóa thì hủy session ngay (không đợi đăng xuất).

## No1.Login + Home

### LOGIN + HOME

### ĐĂNG NHẬP

> **Màn hình mẫu:** Người dùng · Mật khẩu · Đăng nhập

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống. Nếu admin đã đăng nhập (có $_SESSION['admin']), chuyển thẳng sang TRANG CHỦ ADMIN.

Không có link đăng ký: tài khoản admin được tạo sẵn trong bảng admins.

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Người dùng | Ô nhập văn bản |  | Bắt buộc<br>Tối thiểu 4 ký tự | "Hãy nhập login id"<br>"Hãy nhập login id tối thiểu 4 ký tự" |  |
| 2 | Mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Tối thiểu 6 ký tự<br>Kiểm tra tồn tại | "Hãy nhập password"<br>"Hãy nhập mật khẩu tối thiểu 6 ký tự"<br>"login id hoặc password không đúng" | User nhập email, admin nhập login_id. Xem mục Phân quyền khi đăng nhập. |

#### 2) Đặc tả thao tác

##### 2.1) Đăng nhập

Khi nhấn Đăng nhập, gửi biểu mẫu và validate phía PHP theo phần Đặc tả giao diện.

Không có lỗi: gọi session_regenerate_id(true), lưu id và login_id vào $_SESSION['admin'], lưu thời điểm đăng nhập, chuyển sang TRANG CHỦ (ADMIN) — xem mục Phân quyền khi đăng nhập.

Có lỗi: hiển thị lỗi phía trên item có lỗi và hiển thị lại giá trị Người dùng đã nhập (không hiển thị lại mật khẩu).

#### Phân quyền khi đăng nhập

Hệ thống có 2 loại tài khoản nhưng dùng **chung một màn hình ĐĂNG NHẬP** (màn hình này):

| Loại | Bảng | Nhập ở ô Người dùng | Sau khi đăng nhập |
|---|---|---|---|
| User | users | email | Lưu $_SESSION['user'] (id, email, name, avatar, role = 'user'); chuyển sang TRANG CHỦ (USER) |
| Admin | admins | login_id | Lưu $_SESSION['admin'] (id, login_id, role = 'admin'); chuyển sang TRANG CHỦ (ADMIN) |

Thứ tự kiểm tra khi nhấn Đăng nhập (sau khi validate bắt buộc / độ dài):

| Bước | Xử lý | Kết quả |
|---|---|---|
| 1 | **Luôn tìm trong bảng users trước**: SELECT … FROM users WHERE email = :login | Có bản ghi → sang bước 2. Không có → bước 3 |
| 2 | password_verify(mật khẩu, users.password); đúng thì kiểm tra users.status | status = 1: đăng nhập với **quyền user**. status = 0: “Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email.” status = 2: “Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.” Sai mật khẩu: “Tài khoản hoặc mật khẩu không đúng.” (không thử tiếp bảng admins) |
| 3 | Tìm trong bảng admins: WHERE login_id = :login AND actived_flag = 1, rồi kiểm tra mật khẩu theo cơ chế của bảng admins | Đúng: đăng nhập với **quyền admin**. Sai / không có: “Tài khoản hoặc mật khẩu không đúng.” |

- Đăng nhập thành công: session_regenerate_id(true); với user thì UPDATE users.last_login.
- Mọi màn hình kiểm tra quyền **phía server** ở đầu trang: màn hình của admin chỉ nhận $_SESSION['admin'], màn hình của user chỉ nhận $_SESSION['user']. Sai quyền hoặc chưa đăng nhập: chuyển về màn hình ĐĂNG NHẬP. Không dựa vào việc ẩn menu ở giao diện.
- Với user, mỗi request đọc lại users.status; khác 1 thì hủy session và chuyển về ĐĂNG NHẬP.
- Không để lộ tài khoản thuộc bảng nào: thông báo sai luôn là “Tài khoản hoặc mật khẩu không đúng.”

> **Ghi chú:** Trong thực tế, người ta **không gộp** màn hình đăng nhập của user và admin làm một vì lý do bảo mật (trang quản trị thường tách URL riêng, giới hạn IP / VPN, bật xác thực 2 bước, không để lộ đường vào trang quản trị cho người dùng thường, và tránh việc dò tài khoản admin qua form đăng nhập công khai). Ở đề này gộp chung một màn hình đăng nhập **để luyện phần phân quyền** (kiểm tra bảng nào trước, lưu quyền vào session, chặn truy cập sai quyền).

### TRANG CHỦ (ADMIN)

> **Màn hình mẫu:** [Header phải: avatar tròn · admin001 ▾ → Logout] · Danh mục · Sản phẩm · Đơn hàng · Báo cáo · Tìm kiếm · Thêm mới

#### 1) Đặc tả giao diện

Thông tin người đăng nhập nằm ở **góc phải header** của màn hình (không còn hiển thị trong thân trang):

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Avatar | Hình ảnh tròn 32 × 32 px | Admin không có ảnh đại diện: luôn dùng icon mặc định | Chưa có ảnh: icon mặc định hình người màu xám mờ (kiểu Facebook) |
| 2 | Tên đăng nhập | Nút (mở menu con) | admins.login_id | Bấm vào tên: mở / đóng menu con; bấm ra ngoài thì đóng |
| 3 | Thời gian đăng nhập | Nhãn hiển thị (dòng đầu menu con) | Thời điểm đăng nhập thành công, định dạng Y-m-d H:i |  |
| 4 | Logout | Mục menu con |  | Xóa $_SESSION['admin'], chuyển về màn hình ĐĂNG NHẬP |

Menu con của admin chỉ có Logout (không có My Profile vì tài khoản admin được cấu hình trực tiếp trong DB).

#### 2) Đặc tả thao tác

Các link di chuyển đến các màn hình [Admin]: Quản lý user, Danh mục, Sản phẩm, Đơn hàng, Báo cáo bán hàng.

Các màn hình [Admin] yêu cầu đăng nhập admin. Truy cập trực tiếp URL khi chưa đăng nhập: chuyển về màn hình ĐĂNG NHẬP. Session user không có quyền vào các màn hình này.

Đăng xuất: xóa $_SESSION['admin'] và chuyển về màn hình ĐĂNG NHẬP.

### TRANG CHỦ (USER)

> **Màn hình mẫu:** [Header phải: avatar tròn · user001 ▾ → My Profile / Logout] · Mua hàng · Đơn hàng · Tài khoản

#### 1) Đặc tả giao diện

Bố cục giống TRANG CHỦ (ADMIN). Khác biệt:

| STT | Mục | TRANG CHỦ (ADMIN) | TRANG CHỦ (USER) |
|---|---|---|---|
| 1 | Tên login ở header | admins.login_id (vd admin001) | users.name (vd user001) |
| 2 | Avatar ở header | icon mặc định | web/avatar/{users.avatar}; rỗng thì icon mặc định |
| 3 | Menu con ở header | Chỉ có Logout | My Profile (chuyển sang màn hình User > Hồ sơ) và Logout |
| 4 | Menu Quản lý user | Có | **Không có** |

Menu của TRANG CHỦ (USER) chỉ gồm các màn hình user được phép vào: [User] Mua hàng, Giỏ hàng, Đặt hàng (từ giỏ hàng), Đơn hàng của tôi và Hồ sơ. Các màn hình [Admin] (danh mục, sản phẩm, đơn hàng, báo cáo, quản lý user) không hiển thị và tự chặn quyền phía server. Đăng nhập user thành công khi đang ở trang mua hàng (bấm Thêm vào giỏ lúc chưa đăng nhập) thì quay lại đúng trang đó.

#### 2) Đặc tả thao tác

Các link di chuyển đến màn hình tương ứng. Logout: xóa $_SESSION['user'], chuyển về màn hình ĐĂNG NHẬP.

### QUÊN MẬT KHẨU (USER)

> **Màn hình mẫu:** Email · Gửi yêu cầu · Đăng nhập

#### 0) Trạng thái khởi tạo

Không cần đăng nhập. Hiển thị biểu mẫu trống.

Màn hình này KHÔNG gửi email. Chỉ ghi nhận yêu cầu để admin xử lý ở màn hình quản lý user (admin bấm Reset mật khẩu thì hệ thống mới sinh mật khẩu ngẫu nhiên và gửi email).

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Ô nhập văn bản |  | Bắt buộc<br>Đúng định dạng email | "Hãy nhập email."<br>"Email không đúng định dạng." |  |

#### 2) Đặc tả thao tác

##### 2.1) Gửi yêu cầu

Validate phía PHP. Hợp lệ thì tìm users theo email:

| STT | Trường hợp | Xử lý |
|---|---|---|
| 1 | Có user, status = 1 | UPDATE users SET reset_requested = 1, reset_requested_at = NOW(). Đã có yêu cầu trước đó thì chỉ cập nhật thời điểm — vẫn là 1 yêu cầu |
| 2 | Không có user / chưa kích hoạt / bị khóa | Không xử lý gì |

Cả 2 trường hợp đều hiển thị cùng một thông báo: “Đã ghi nhận yêu cầu. Nếu email đã đăng ký, mật khẩu mới sẽ được gửi tới email sau khi quản trị viên xác nhận.” (không để lộ email có tồn tại hay không).

Chống gửi liên tục: cùng phiên gửi quá 5 lần trong 10 phút thì báo “Vui lòng thử lại sau.”


## No2.[Admin] Danh mục > tìm kiếm

### DANH MỤC > TÌM KIẾM

> **Màn hình mẫu:** Từ khóa

#### Số danh mục tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Tên danh mục | Thứ tự | Số sản phẩm | Hiển thị | Thao tác |
|---|---|---|---|---|---|
| 1 | Văn phòng phẩm | 10 | 28 | <span class="tg ok">Hiển thị</span> |  |
| 2 | Thiết bị máy tính | 20 | 31 | <span class="tg ok">Hiển thị</span> |  |
| 3 | Phụ kiện điện thoại | 30 | 14 | <span class="tg ok">Hiển thị</span> |  |
| 4 | Đồ gia dụng | 40 | 12 | <span class="tg ok">Hiển thị</span> |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ categories và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Tên danh mục | Nhãn hiển thị | categories.name |  |
| 4 | Thứ tự | Nhãn hiển thị | categories.sort_order |  |
| 5 | Số sản phẩm | Nhãn hiển thị | COUNT products thuộc danh mục |  |
| 6 | Hiển thị | Nhãn hiển thị | nhãn Hiển thị / Đang ẩn theo categories.visible_flag |  |
| 7 | Xóa | nút |  | Thực hiện chức năng xóa |
| 8 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng categories cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Từ khóa | gần đúng ( LIKE %% ) | categories.name |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa danh mục {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Không cho xóa danh mục còn sản phẩm: “Danh mục đang có sản phẩm, không thể xóa. Hãy chuyển sản phẩm sang danh mục khác hoặc ẩn danh mục.”

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa danh mục. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No3.[Admin] Danh mục > Đăng ký

### DANH MỤC > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Tên danh mục · Thứ tự hiển thị · Hiển thị

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Tên danh mục | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 50 ký tự<br>Không trùng | Hãy nhập tên danh mục.<br>Không nhập quá 50 ký tự.<br>Tên danh mục đã tồn tại. | Kiểm tra trùng theo categories.name (khi sửa: loại trừ chính bản ghi đang sửa). |
| 2 | Thứ tự hiển thị | Ô nhập số |  | Bắt buộc<br>Số nguyên từ 0 đến 999 | Hãy nhập thứ tự hiển thị.<br>Thứ tự phải là số nguyên từ 0 đến 999. | Số nhỏ hiển thị trước (danh sách chọn ở màn hình sản phẩm và mua hàng). |
| 3 | Hiển thị | Ô chọn (1 ô) | Mặc định: chọn | Không bắt buộc |  | Bỏ chọn: ẩn danh mục và **toàn bộ sản phẩm thuộc danh mục** khỏi trang mua hàng (admin vẫn quản lý bình thường; sản phẩm đang nằm trong giỏ thì không đặt hàng được). |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Tên danh mục · Thứ tự hiển thị · Hiển thị

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Tên danh mục | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Thứ tự hiển thị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Hiển thị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | categories | name / sort_order | giá trị các item tương ứng |
| 2 | categories | visible_flag | 1 nếu chọn Hiển thị, ngược lại 0 |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công danh mục. · Trở về trang chủ


## No4.[Admin] Danh mục > Sửa

### DANH MỤC > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Tên danh mục · Thứ tự hiển thị · Hiển thị

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Tên danh mục | Ô nhập văn bản | categories.name | Bắt buộc<br>Tối đa 50 ký tự<br>Không trùng | Hãy nhập tên danh mục.<br>Không nhập quá 50 ký tự.<br>Tên danh mục đã tồn tại. | Kiểm tra trùng theo categories.name (khi sửa: loại trừ chính bản ghi đang sửa). |
| 2 | Thứ tự hiển thị | Ô nhập số | categories.sort_order | Bắt buộc<br>Số nguyên từ 0 đến 999 | Hãy nhập thứ tự hiển thị.<br>Thứ tự phải là số nguyên từ 0 đến 999. | Số nhỏ hiển thị trước (danh sách chọn ở màn hình sản phẩm và mua hàng). |
| 3 | Hiển thị | Ô chọn (1 ô) | categories.visible_flag | Không bắt buộc |  | Bỏ chọn: ẩn danh mục và **toàn bộ sản phẩm thuộc danh mục** khỏi trang mua hàng (admin vẫn quản lý bình thường; sản phẩm đang nằm trong giỏ thì không đặt hàng được). |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Tên danh mục · Thứ tự hiển thị · Hiển thị

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Tên danh mục | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Thứ tự hiển thị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Hiển thị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | categories | name / sort_order | giá trị các item tương ứng |
| 2 | categories | visible_flag | 1 nếu chọn Hiển thị, ngược lại 0 |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công danh mục. · Trở về trang chủ


## No5.[Admin] Sản phẩm > tìm kiếm

### SẢN PHẨM > TÌM KIẾM

> **Màn hình mẫu:** Từ khóa · Danh mục · Giá từ · Giá đến · Tình trạng kho

#### Số sản phẩm tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Ảnh | Tên sản phẩm | Danh mục | Giá bán | Số lượng | Cập nhật | Thao tác |
|---|---|---|---|---|---|---|---|
| 1 | (ảnh) | Bút bi Thiên Long TL-027 | Văn phòng phẩm | 5.000 đ | 120 | 2026-11-01 10:00 |  |
| 2 | (ảnh) | Vở kẻ ngang 200 trang | Văn phòng phẩm | 18.000 đ | 45 | 2026-11-02 10:07 |  |
| 3 | (ảnh) | Balo laptop 15.6 inch | Thiết bị máy tính | 450.000 đ | 0 | 2026-11-03 10:14 |  |
| 4 | (ảnh) | Chuột không dây Logitech M331 | Thiết bị máy tính | 320.000 đ | 18 | 2026-11-04 10:21 |  |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy các bản ghi từ products (JOIN categories) và hiển thị theo đặc tả kết quả tìm kiếm. Sắp xếp giảm dần theo ID bản ghi.

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  |
| 2 | Danh mục | Danh sách chọn | categories |  |  |
| 3 | Giá từ | Ô nhập số |  | Không bắt buộc; số nguyên ≥ 1 | "Giá từ phải là số nguyên dương." |
| 4 | Giá đến | Ô nhập số |  | Không bắt buộc; số nguyên ≥ 1 | "Giá đến phải là số nguyên dương." |
| 5 | Tình trạng kho | Danh sách chọn | {1: Còn hàng, 2: Sắp hết, 3: Hết hàng} |  |  |

##### 1.2) Kết quả tìm kiếm

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện tìm kiếm |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần của bản ghi |  |
| 3 | Ảnh | Nhãn hiển thị | ảnh web/avatar/{products.avatar} |  |
| 4 | Tên sản phẩm | Nhãn hiển thị | products.name |  |
| 5 | Danh mục | Nhãn hiển thị | categories.name của products.category_id |  |
| 6 | Giá bán | Nhãn hiển thị | products.price, định dạng 1.000.000 đ |  |
| 7 | Số lượng | Nhãn hiển thị | products.quantity |  |
| 8 | Cập nhật | Nhãn hiển thị | products.updated, định dạng Y-m-d H:i |  |
| 9 | Xóa | nút |  | Thực hiện chức năng xóa |
| 10 | Sửa | nút |  | Thực hiện chức năng edit |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

Khi nhấn Tìm kiếm, gửi bộ lọc và truy vấn bảng products cùng các bảng liên quan theo điều kiện bên dưới. Trường bỏ trống thì không lọc theo trường đó.

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Từ khóa | gần đúng ( LIKE %% ) | products.name hoặc products.description |
| 2 | Danh mục | chính xác ( = ) | products.category_id |
| 3 | Giá từ | lớn hơn hoặc bằng ( >= ) | products.price |
| 4 | Giá đến | nhỏ hơn hoặc bằng ( <= ) | products.price |
| 5 | Tình trạng kho | Còn hàng: > 10; Sắp hết: 1–10; Hết hàng: = 0 | products.quantity |

##### 2.1) Xóa

Khi nhấn Xóa, hiển thị hộp thoại: “Bạn có chắc chắn muốn xóa sản phẩm {thông tin bản ghi được chọn}?”

Nếu nhấn Cancel: sẽ đóng hộp thoại và ko xử lý gì

Nếu chọn OK, xóa bản ghi được chọn trong DB và tải lại danh sách.

Không cho xóa sản phẩm đã có trong đơn hàng (có bản ghi trong order_details): hiển thị “Sản phẩm đã có trong đơn hàng, không thể xóa. Hãy đặt số lượng về 0 để ngừng bán.”

Khi xóa sản phẩm: xóa các bản ghi carts của sản phẩm đó và xóa tệp ảnh trong web/avatar.

##### 2.2) Sửa

Khi nhấn Sửa, chuyển sang màn hình sửa sản phẩm. Truyền ID bản ghi được chọn trên URL để tải đúng dữ liệu.


## No6.[Admin] Sản phẩm > Đăng ký

### SẢN PHẨM > ĐĂNG KÝ

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Tên sản phẩm · Danh mục · Mô tả · Số lượng · Giá bán · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Các giá trị của danh mục: tất cả categories, sắp theo sort_order.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Tên sản phẩm | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự<br>Không trùng | Hãy nhập tên sản phẩm.<br>Không nhập quá 100 ký tự.<br>Tên sản phẩm đã tồn tại. | Kiểm tra trùng theo products.name (khi sửa: loại trừ chính bản ghi đang sửa). |
| 2 | Danh mục | Danh sách chọn | categories, sắp theo sort_order | Bắt buộc<br>Giá trị phải có trong bảng categories | Hãy chọn danh mục.<br>Danh mục không hợp lệ. | Hiển thị categories.name (kể cả danh mục đang ẩn), giá trị gửi lên là categories.id. |
| 3 | Mô tả | Ô nhập nhiều dòng |  | Bắt buộc<br>Tối đa 1000 ký tự | Hãy nhập mô tả.<br>Không nhập quá 1000 ký tự. |  |
| 4 | Số lượng | Ô nhập số |  | Bắt buộc<br>Số nguyên từ 0 đến 99999 | Hãy nhập số lượng.<br>Số lượng phải là số nguyên từ 0 đến 99999. | Số lượng tồn kho. 0 = hết hàng (vẫn hiển thị ở trang mua hàng nhưng không cho thêm vào giỏ). |
| 5 | Giá bán | Ô nhập số |  | Bắt buộc<br>Số nguyên từ 1.000 đến 100.000.000 | Hãy nhập giá bán.<br>Giá bán phải là số nguyên từ 1.000 đến 100.000.000 (đồng). | Đơn vị: đồng. Hiển thị dạng 320.000 đ. |
| 6 | Avatar | Chọn tệp |  | Bắt buộc khi đăng ký; khi sửa được bỏ trống (giữ ảnh cũ)<br>Định dạng jpg, jpeg, png, gif<br>Dung lượng tối đa 2MB | Hãy chọn avatar.<br>Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. | Kiểm tra cả phần mở rộng và kiểu MIME thật của tệp. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Tên sản phẩm · Danh mục · Mô tả · Số lượng · Giá bán · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Tên sản phẩm | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Danh mục | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Mô tả | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Số lượng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Giá bán | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 6 | Avatar | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | products | name | giá trị của item "Tên sản phẩm" |
| 2 | products | category_id | ID danh mục được chọn |
| 3 | products | description | giá trị của item "Mô tả" |
| 4 | products | quantity | giá trị của item "Số lượng" |
| 5 | products | price | giá trị của item "Giá bán" |
| 6 | products | avatar | tên tệp mới (vd uniqid() + phần mở rộng); tệp lưu trong web/avatar. Khi sửa mà không chọn ảnh: giữ giá trị cũ; chọn ảnh mới: xóa tệp cũ |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã đăng ký thành công sản phẩm. · Trở về trang chủ


## No7.[Admin] Sản phẩm > Sửa

### SẢN PHẨM > SỬA

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Tên sản phẩm · Danh mục · Mô tả · Số lượng · Giá bán · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu với các giá trị tương ứng trong DB của bản ghi được chọn (ID truyền trên URL). Nếu ID không tồn tại, quay về màn hình tìm kiếm.

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Các giá trị của danh mục: tất cả categories, sắp theo sort_order.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Tên sản phẩm | Ô nhập văn bản | products.name | Bắt buộc<br>Tối đa 100 ký tự<br>Không trùng | Hãy nhập tên sản phẩm.<br>Không nhập quá 100 ký tự.<br>Tên sản phẩm đã tồn tại. | Kiểm tra trùng theo products.name (khi sửa: loại trừ chính bản ghi đang sửa). |
| 2 | Danh mục | Danh sách chọn | products.category_id | Bắt buộc<br>Giá trị phải có trong bảng categories | Hãy chọn danh mục.<br>Danh mục không hợp lệ. | Hiển thị categories.name (kể cả danh mục đang ẩn), giá trị gửi lên là categories.id. |
| 3 | Mô tả | Ô nhập nhiều dòng | products.description | Bắt buộc<br>Tối đa 1000 ký tự | Hãy nhập mô tả.<br>Không nhập quá 1000 ký tự. |  |
| 4 | Số lượng | Ô nhập số | products.quantity | Bắt buộc<br>Số nguyên từ 0 đến 99999 | Hãy nhập số lượng.<br>Số lượng phải là số nguyên từ 0 đến 99999. | Số lượng tồn kho. 0 = hết hàng (vẫn hiển thị ở trang mua hàng nhưng không cho thêm vào giỏ). |
| 5 | Giá bán | Ô nhập số | products.price | Bắt buộc<br>Số nguyên từ 1.000 đến 100.000.000 | Hãy nhập giá bán.<br>Giá bán phải là số nguyên từ 1.000 đến 100.000.000 (đồng). | Đơn vị: đồng. Hiển thị dạng 320.000 đ. |
| 6 | Avatar | Chọn tệp | products.avatar | Bắt buộc khi đăng ký; khi sửa được bỏ trống (giữ ảnh cũ)<br>Định dạng jpg, jpeg, png, gif<br>Dung lượng tối đa 2MB | Hãy chọn avatar.<br>Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. | Kiểm tra cả phần mở rộng và kiểu MIME thật của tệp. |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Tên sản phẩm · Danh mục · Mô tả · Số lượng · Giá bán · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Tên sản phẩm | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Danh mục | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Mô tả | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Số lượng | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Giá bán | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 6 | Avatar | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Cập nhật bản ghi được chọn (UPDATE). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | products | name | giá trị của item "Tên sản phẩm" |
| 2 | products | category_id | ID danh mục được chọn |
| 3 | products | description | giá trị của item "Mô tả" |
| 4 | products | quantity | giá trị của item "Số lượng" |
| 5 | products | price | giá trị của item "Giá bán" |
| 6 | products | avatar | tên tệp mới (vd uniqid() + phần mở rộng); tệp lưu trong web/avatar. Khi sửa mà không chọn ảnh: giữ giá trị cũ; chọn ảnh mới: xóa tệp cũ |

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Bạn đã cập nhật thành công sản phẩm. · Trở về trang chủ


## No8.[Admin] Đơn hàng > tìm kiếm

### ĐƠN HÀNG > TÌM KIẾM

> **Màn hình mẫu:** Từ khóa · Trạng thái · Ngày đặt từ · Ngày đặt đến · Tìm kiếm · [Danh sách đơn] · Chi tiết

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Mặc định lọc trạng thái Mới đặt + Đang giao (đơn cần xử lý), sắp ngày đặt tăng dần (đơn cũ nhất lên đầu để xử lý trước). Phân trang 10 / 20 dòng.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  | Mã đơn, email / tên khách hàng, người nhận, số điện thoại |
| 2 | Trạng thái | Ô chọn (chọn nhiều) | Chọn sẵn Mới đặt, Đang giao |  |  | Không chọn = tất cả |
| 3 | Ngày đặt từ / đến | Ô chọn ngày |  | Từ ≤ Đến | Ngày đặt từ phải trước hoặc bằng ngày đặt đến. |  |

##### 1.2) Kết quả tìm kiếm

| STT | Tên trường | Nguồn dữ liệu |
|---|---|---|
| 1 | Số đơn tìm thấy + dòng tổng | Số đơn; tổng tiền các đơn thỏa điều kiện (không tính đơn Đã hủy) |
| 2 | Mã đơn | orders.order_code — link sang Chi tiết |
| 3 | Ngày đặt | orders.created (Y-m-d H:i) |
| 4 | Khách hàng | users.name, users.email |
| 5 | Người nhận / SĐT | orders.receiver_name, orders.phone |
| 6 | Số SP | SUM(order_details.quantity) |
| 7 | Tổng tiền | orders.total_amount |
| 8 | Trạng thái | nhãn màu theo orders.status |
| 9 | Chi tiết | nút |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Từ khóa | gần đúng ( LIKE %% ) | orders.order_code, users.email, users.name, orders.receiver_name, orders.phone |
| 2 | Trạng thái | IN (các ô được chọn) | orders.status |
| 3 | Ngày đặt từ / đến | >= 00:00:00 / <= 23:59:59 | orders.created |

##### 2.1) Chi tiết

Chuyển sang [Admin] Đơn hàng > Chi tiết (ID trên URL).


## No9.[Admin] Đơn hàng > Chi tiết

### ĐƠN HÀNG > CHI TIẾT

> **Màn hình mẫu:** Thông tin đơn · Khách hàng · Giao tới · [Bảng sản phẩm] · [Lịch sử trạng thái] · Các nút đổi trạng thái theo trạng thái hiện tại · Popup hủy đơn

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Lấy orders theo ID trên URL, JOIN users; order_details; order_histories sắp thời gian tăng dần. ID không tồn tại: về Đơn hàng > tìm kiếm với thông báo “Đơn hàng không tồn tại.”

#### 1) Đặc tả giao diện

| STT | Khối | Nội dung |
|---|---|---|
| 1 | Thông tin đơn | Mã đơn, ngày đặt, trạng thái (nhãn màu), tổng tiền; đơn hủy: lý do, ai hủy |
| 2 | Khách hàng / Giao tới | users.name, users.email · receiver_name, phone, address, note |
| 3 | Sản phẩm | order_details: tên, đơn giá, số lượng, thành tiền (giá tại thời điểm đặt); tồn kho hiện tại của sản phẩm (để admin biết khi hủy sẽ cộng lại) |
| 4 | Lịch sử trạng thái | order_histories: thời điểm, từ → sang, người thực hiện (admin login_id / email khách hàng), ghi chú |
| 5 | Nút thao tác | Mới đặt: **Xác nhận giao hàng**, **Hủy đơn**. Đang giao: **Hoàn tất**, **Hủy đơn**. Hoàn tất / Đã hủy: không có nút. Luôn có **Về danh sách** |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận giao hàng / Hoàn tất

Hộp thoại xác nhận, có ô Ghi chú không bắt buộc (vd mã vận đơn, tối đa 255 ký tự). fetch POST admin/order.php (action = next). Server: UPDATE orders SET status = :moi WHERE id = :id AND status = :cu (1 → 2 hoặc 2 → 3); rowCount() = 0 → “Trạng thái đơn đã thay đổi, hãy tải lại trang.”; INSERT order_histories (actor_type 2, actor_id = admin). Thành công: gửi email báo khách hàng “Đơn {mã} đang được giao / đã giao thành công”, tải lại khối trạng thái.

##### 2.2) Hủy đơn (popup)

Popup nhập **Lý do hủy** (bắt buộc, tối đa 255 ký tự). Chỉ cho đơn Mới đặt / Đang giao. Xử lý giống user hủy (transaction: đổi status = 9, cancelled_by = 2, cộng lại tồn kho, INSERT order_histories) nhưng điều kiện WHERE status IN (1, 2) và không cần user_id. Gửi email báo khách hàng kèm lý do.


## No10.[Admin] Báo cáo bán hàng

### BÁO CÁO BÁN HÀNG

> **Màn hình mẫu:** Từ tháng · Đến tháng · Xem · [Thẻ số liệu] · Doanh thu theo tháng · Số đơn theo tháng · Top 5 sản phẩm bán chạy · Sản phẩm sắp hết hàng

#### 0) Trạng thái khởi tạo

**Quyền: chỉ admin.** Kiểm tra $_SESSION['admin'] ở đầu trang (phía server); chưa đăng nhập hoặc đang là user thì chuyển về màn hình ĐĂNG NHẬP.

Mặc định 12 tháng gần nhất tính cả tháng hiện tại.

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Từ tháng / Đến tháng | Ô chọn tháng | 11 tháng trước / tháng hiện tại | Bắt buộc<br>Từ ≤ Đến<br>Không quá 24 tháng | Hãy chọn tháng.<br>Từ tháng phải trước hoặc bằng đến tháng.<br>Chỉ xem tối đa 24 tháng. |  |

| STT | Thành phần | Cách tính (chỉ trong khoảng tháng đã chọn) |
|---|---|---|
| 1 | Doanh thu | SUM(total_amount) đơn Hoàn tất, theo ngày hoàn tất (order_histories to_status = 3) |
| 2 | Số đơn đặt | COUNT orders theo ngày đặt (mọi trạng thái) |
| 3 | Tỷ lệ hủy | đơn Đã hủy / số đơn đặt × 100 |
| 4 | Giá trị đơn trung bình | Doanh thu / số đơn Hoàn tất |
| 5 | Đơn cần xử lý | COUNT đơn Mới đặt + Đang giao hiện tại (link sang Đơn hàng > tìm kiếm) |
| 6 | Biểu đồ cột: Doanh thu theo tháng | Đơn vị triệu đồng; tháng không có dữ liệu = 0 |
| 7 | Biểu đồ đường: Số đơn đặt theo tháng | 1 trục dọc, không gộp với doanh thu |
| 8 | Top 5 sản phẩm bán chạy | SUM(order_details.quantity) các đơn Hoàn tất, nhóm theo product_id; cột: tên, số lượng bán, doanh thu |
| 9 | Sản phẩm sắp hết hàng | products.quantity từ 1 đến 10 (kèm hết hàng = 0), sắp tăng dần; link Sửa sản phẩm |

#### 2) Đặc tả thao tác

Bấm Xem: fetch GET admin/report.php?from=Y-m&to=Y-m, trả JSON `{success, message, data: {months, revenue, orders, kpi, top_products, low_stock}}`; vẽ biểu đồ bằng Chart.js (CDN cdnjs, bản 4.4.1), đổi bộ lọc thì chart.destroy() rồi vẽ lại.


## No11.[Admin] Quản lý user > tìm kiếm

### QUẢN LÝ USER > TÌM KIẾM (ADMIN)

> **Màn hình mẫu:** Trạng thái · Từ khóa · Yêu cầu reset · Tìm kiếm

#### Số user tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Avatar | Email | Tên hiển thị | Trạng thái | Ngày đăng ký | Thao tác |
|---|---|---|---|---|---|---|
| 1 | (ảnh) | user01@example.com | Nguyễn Văn An | Chưa kích hoạt | 2026-11-25 08:00 | Xóa |
| 2 | (ảnh) | user02@example.com | Trần Văn Hoa | Chưa kích hoạt | 2026-11-25 09:07 | Xóa |
| 3 | (ảnh) | user03@example.com | Lê Văn Dung | Chưa kích hoạt | 2026-11-25 10:14 | Xóa |
| 4 | (ảnh) | user04@example.com | Phạm Thị Minh | Chưa kích hoạt | 2026-11-25 11:21 | Xóa |
| 5 | (ảnh) | user05@example.com | Hoàng Thị Hải | Bị khóa | 2026-11-05 12:28 | Mở khóa / Xóa |
| 6 | (ảnh) | user06@example.com | Vũ Thị Cường | Hoạt động | 2026-11-06 13:35 | Khóa / Xóa |
| 7 | (ảnh) | user07@example.com | Đặng Minh Lan | Hoạt động | 2026-11-07 14:42 | Reset mật khẩu / Khóa / Xóa |

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập admin. Lấy tất cả users, sắp xếp created giảm dần; phân trang 10 / 20 dòng.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Trạng thái | Danh sách chọn | {0: Chưa kích hoạt, 1: Hoạt động, 2: Bị khóa} |  |  | Bỏ trống = tất cả |
| 2 | Từ khóa | Ô nhập văn bản |  |  |  |  |
| 3 | Yêu cầu reset | Ô chọn | Không chọn |  |  | Chọn: chỉ lấy users có reset_requested = 1 |

##### 1.2) Kết quả tìm kiếm

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện |
| 2 | Avatar | Hình ảnh | web/avatar/{users.avatar} |
| 3 | Email | Nhãn hiển thị | users.email |
| 4 | Tên hiển thị | Nhãn hiển thị | users.name |
| 5 | Trạng thái | Nhãn hiển thị | tên của users.status |
| 6 | Ngày đăng ký | Nhãn hiển thị | users.created, Y-m-d H:i |
| 7 | Reset mật khẩu | nút | Chỉ hiển thị khi users.reset_requested = 1 (user yêu cầu nhiều lần vẫn chỉ 1 nút) |
| 8 | Khóa / Mở khóa | nút | Hoạt động: Khóa; Bị khóa: Mở khóa; Chưa kích hoạt: không hiển thị |
| 9 | Xóa | nút |  |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Trạng thái | chính xác ( = ) | users.status |
| 2 | Từ khóa | gần đúng ( LIKE %% ) | users.email hoặc users.name |
| 3 | Yêu cầu reset | chính xác ( = 1 ) khi được chọn | users.reset_requested |

##### 2.1) Khóa / Mở khóa

Khóa: hộp thoại “Bạn có chắc chắn muốn khóa tài khoản {email}?”; OK: UPDATE users.status = 2. User đang đăng nhập bị đăng xuất ở request kế tiếp và không đăng nhập lại được.

Mở khóa: hộp thoại “Mở khóa tài khoản {email}?”; OK: UPDATE users.status = 1.

Chỉ áp dụng cho user status 1 / 2; điều kiện UPDATE có kèm status hiện tại để tránh xử lý trùng.

##### 2.2) Xóa

Hộp thoại “Bạn có chắc chắn muốn xóa tài khoản {email}?”. Cancel: đóng hộp thoại. OK: kiểm tra ràng buộc bên dưới, xóa bản ghi users, xóa tệp avatar trong web/avatar, tải lại danh sách.

Không cho xóa user đã có đơn hàng (orders): “User đã có đơn hàng, không thể xóa. Hãy khóa tài khoản.” Khi xóa: xóa luôn carts của user.

##### 2.4) Reset mật khẩu

Chỉ hiển thị với user có reset_requested = 1. Hộp thoại “Cấp lại mật khẩu cho {email}? Mật khẩu mới sẽ được gửi qua email.”. OK: xử lý theo bảng dưới; xong tải lại danh sách — nút Reset mật khẩu không còn hiển thị.

| Bước | Xử lý |
|---|---|
| 1 | Sinh mật khẩu ngẫu nhiên 10 ký tự gồm chữ hoa, chữ thường, số (dùng random_int(), không dùng rand()) |
| 2 | beginTransaction; UPDATE users SET password = password_hash(mật khẩu mới), reset_requested = 0 WHERE id = :id AND reset_requested = 1 (không cập nhật được dòng nào = đã có admin khác xử lý: báo và dừng) |
| 3 | Gửi email mật khẩu mới (app/common/mail.php) |
| 4 | Gửi thành công: commit, báo “Đã gửi mật khẩu mới tới {email}.”. Gửi lỗi: rollBack (giữ nguyên mật khẩu cũ và cờ yêu cầu), ghi error_log(), báo “Không gửi được email, vui lòng thử lại.” |

Email mật khẩu mới

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email |
| 2 | Tiêu đề | [Mini Shop] Mật khẩu mới của bạn |
| 3 | Nội dung | Xin chào {name},<br>Theo yêu cầu của bạn, quản trị viên đã cấp lại mật khẩu.<br>Mật khẩu mới: {mật khẩu mới}<br>Hãy đăng nhập và đổi mật khẩu ngay tại màn hình Hồ sơ.<br>Nếu bạn không yêu cầu, hãy liên hệ quản trị viên. |

Mật khẩu gốc chỉ nằm trong biến tạm để gửi email; không lưu DB, không ghi log, không hiển thị cho admin.


## No12.[User] Đăng ký

### USER > ĐĂNG KÝ TÀI KHOẢN

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Email · Mật khẩu · Nhập lại mật khẩu · Tên hiển thị · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị biểu mẫu trống.

Không cần đăng nhập. User đang đăng nhập thì chuyển sang màn hình Hồ sơ.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 100 ký tự<br>Đúng định dạng email<br>Không trùng | Hãy nhập email.<br>Không nhập quá 100 ký tự.<br>Email không đúng định dạng.<br>Email đã được đăng ký. | Kiểm tra định dạng bằng filter_var(FILTER_VALIDATE_EMAIL). |
| 2 | Mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Từ 8 đến 32 ký tự<br>Có ít nhất 1 chữ và 1 số | Hãy nhập mật khẩu.<br>Mật khẩu từ 8 đến 32 ký tự.<br>Mật khẩu phải có cả chữ và số. |  |
| 3 | Nhập lại mật khẩu | Ô nhập mật khẩu |  | Bắt buộc<br>Giống Mật khẩu | Hãy nhập lại mật khẩu.<br>Mật khẩu nhập lại không khớp. | Không lưu vào DB. |
| 4 | Tên hiển thị | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 50 ký tự | Hãy nhập tên hiển thị.<br>Không nhập quá 50 ký tự. |  |
| 5 | Avatar | Chọn tệp |  | Không bắt buộc<br>Định dạng jpg, jpeg, png, gif<br>Dung lượng tối đa 2MB | Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. | Kiểm tra cả phần mở rộng và kiểu MIME thật. Lưu web/avatar với tên mới (uniqid()), DB chỉ lưu tên tệp. |

Trường hợp email đã tồn tại nhưng là tài khoản chưa kích hoạt và đã đăng ký quá 1 ngày (batch chưa kịp xóa): xóa bản ghi cũ (và tệp avatar cũ) rồi cho đăng ký lại, không báo trùng.

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Khi nhấn Xác nhận, gửi biểu mẫu và kiểm tra dữ liệu phía server (PHP) theo các điều kiện trong phần Đặc tả giao diện.

Nếu dữ liệu không hợp lệ, hiển thị thông báo lỗi tại trường tương ứng và giữ lại giá trị đã nhập.

Nếu dữ liệu hợp lệ, chuyển sang bước XÁC NHẬN THÔNG TIN.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Email · Mật khẩu · Nhập lại mật khẩu · Tên hiển thị · Avatar

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập ở bước NHẬP THÔNG TIN (chỉ đọc).

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu |
|---|---|---|---|
| 1 | Email | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 2 | Mật khẩu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 3 | Nhập lại mật khẩu | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 4 | Tên hiển thị | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |
| 5 | Avatar | Nhãn hiển thị | Giá trị đã nhập ở bước NHẬP THÔNG TIN |

#### 2) Đặc tả thao tác

##### 2.1) Đăng ký

Thêm bản ghi mới (INSERT). Trước khi lưu, kiểm tra lại các điều kiện không trùng; khi lưu thành công, chuyển sang bước HOÀN TẤT.

Quy tắc thêm dữ liệu (INSERT)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | users | email | giá trị của item "Email" |
| 2 | users | password | password_hash() của item "Mật khẩu" |
| 3 | users | name | giá trị của item "Tên hiển thị" |
| 4 | users | avatar | tên tệp mới trong web/avatar, hoặc rỗng nếu không chọn |
| 5 | users | status | 0 (chưa kích hoạt) |
| 6 | users | activation_token | bin2hex(random_bytes(32)) |
| 7 | users | token_expired | thời điểm hiện tại + 24 giờ |

Gửi email kích hoạt (sau khi INSERT thành công)

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email vừa đăng ký |
| 2 | Tiêu đề | [Mini Shop] Kích hoạt tài khoản |
| 3 | Nội dung | Xin chào {name},<br>Bạn vừa đăng ký tài khoản bằng email này. Bấm vào liên kết sau để kích hoạt (hiệu lực 24 giờ; quá hạn tài khoản sẽ bị xóa):<br>http://localhost/final-api/user/activate.php?token={activation_token}<br>Nếu bạn không đăng ký, hãy bỏ qua email này. |

Gửi email dùng hàm chung trong app/common/mail.php. Gửi thất bại: xóa bản ghi vừa INSERT, ghi error_log() và báo “Không gửi được email kích hoạt, vui lòng thử lại sau.” (không in lỗi chi tiết ra màn hình).

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Đăng ký thành công. Email kích hoạt đã được gửi tới {email}. Vui lòng bấm vào liên kết trong email trong vòng 24 giờ. · Đến trang đăng nhập


## No13.[User] Kích hoạt email

### USER > KÍCH HOẠT EMAIL

> **Màn hình mẫu:** Kích hoạt tài khoản thành công · Đăng nhập · Liên kết không hợp lệ · Liên kết đã hết hạn · Đăng ký lại

#### 0) Trạng thái khởi tạo

User mở link activate.php?token=... trong email. Lấy token từ $_GET['token'] và tìm users có activation_token = :token AND status = 0 (prepared statement). Không cần đăng nhập.

#### 1) Đặc tả giao diện

| STT | Trường hợp | Điều kiện | Hiển thị |
|---|---|---|---|
| 1 | Thành công | Tìm thấy bản ghi và token_expired ≥ thời điểm hiện tại | “Kích hoạt tài khoản thành công. Bạn có thể đăng nhập.” + link Đăng nhập |
| 2 | Không hợp lệ | Không có token, hoặc không tìm thấy (sai token / đã kích hoạt / đã bị batch xóa) | “Liên kết kích hoạt không hợp lệ hoặc đã được sử dụng.” |
| 3 | Hết hạn | Tìm thấy nhưng token_expired < thời điểm hiện tại | “Liên kết kích hoạt đã hết hạn. Vui lòng đăng ký lại.” + link Đăng ký |

#### 2) Đặc tả thao tác

##### 2.1) Kích hoạt (trường hợp 1)

Quy tắc cập nhật dữ liệu (UPDATE)

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | users | status | 1 |
| 2 | users | activation_token | "" (token chỉ dùng 1 lần) |
| 3 | users | token_expired | NULL |

##### 2.2) Hết hạn (trường hợp 3)

Không gửi lại link: tài khoản chưa kích hoạt quá 1 ngày sẽ bị batch xóa; user đăng ký lại bằng cùng email (xem No12 — trường hợp email cũ chưa kích hoạt quá 1 ngày).


## No14.[User] Hồ sơ

### USER > HỒ SƠ

### 1) THÔNG TIN TÀI KHOẢN

> **Màn hình mẫu:** Email · Tên hiển thị · Avatar · Cập nhật

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập user. Hiển thị thông tin của chính user đang đăng nhập (lấy id từ session, không nhận id trên URL).

Mở từ mục My Profile trong menu con ở góc phải header (bấm vào tên user).

Thông tin người đăng nhập nằm ở **góc phải header** của màn hình (không còn hiển thị trong thân trang):

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Avatar | Hình ảnh tròn 32 × 32 px | web/avatar/{users.avatar} | Chưa có ảnh: icon mặc định hình người màu xám mờ (kiểu Facebook) |
| 2 | Tên đăng nhập | Nút (mở menu con) | users.name | Bấm vào tên: mở / đóng menu con; bấm ra ngoài thì đóng |
| 3 | Thời gian đăng nhập | Nhãn hiển thị (dòng đầu menu con) | Thời điểm đăng nhập thành công, định dạng Y-m-d H:i |  |
| 4 | My Profile | Mục menu con |  | Chuyển sang màn hình Hồ sơ (màn hình này) |
| 5 | Logout | Mục menu con |  | Xóa $_SESSION['user'], chuyển về màn hình ĐĂNG NHẬP (No1) |

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Email | Nhãn hiển thị | users.email |  |  | Không cho đổi email |
| 2 | Tên hiển thị | Ô nhập văn bản | users.name | Bắt buộc<br>Tối đa 50 ký tự | Hãy nhập tên hiển thị.<br>Không nhập quá 50 ký tự. |  |
| 3 | Avatar | Chọn tệp | users.avatar (hiển thị ảnh hiện tại) | Không bắt buộc (bỏ trống = giữ ảnh cũ)<br>Định dạng jpg, jpeg, png, gif<br>Tối đa 2MB | Avatar phải là ảnh jpg, jpeg, png hoặc gif.<br>Avatar không vượt quá 2MB. |  |

#### 2) Đặc tả thao tác

##### 2.1) Cập nhật

Validate phía PHP. Hợp lệ: UPDATE users.name (và users.avatar nếu chọn ảnh mới, xóa tệp ảnh cũ), cập nhật lại $_SESSION['user'], hiển thị “Đã cập nhật hồ sơ.”

### 2) ĐỔI MẬT KHẨU

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Mật khẩu hiện tại | Ô nhập mật khẩu |  | Bắt buộc<br>Đúng mật khẩu hiện tại | "Hãy nhập mật khẩu hiện tại."<br>"Mật khẩu hiện tại không đúng." | password_verify() với users.password |
| 2 | Mật khẩu mới | Ô nhập mật khẩu |  | Bắt buộc<br>Từ 8 đến 32 ký tự<br>Có chữ và số<br>Khác mật khẩu hiện tại | "Hãy nhập mật khẩu mới."<br>"Mật khẩu từ 8 đến 32 ký tự."<br>"Mật khẩu phải có cả chữ và số."<br>"Mật khẩu mới phải khác mật khẩu hiện tại." |  |
| 3 | Nhập lại mật khẩu mới | Ô nhập mật khẩu |  | Bắt buộc<br>Giống Mật khẩu mới | "Hãy nhập lại mật khẩu mới."<br>"Mật khẩu nhập lại không khớp." |  |

#### 2) Đặc tả thao tác

##### 2.1) Đổi mật khẩu

Hợp lệ: UPDATE users.password = password_hash(mật khẩu mới), session_regenerate_id(true), hiển thị “Đã đổi mật khẩu.”


## No15.[User] Mua hàng > tìm kiếm

### MUA HÀNG > TÌM KIẾM

> **Màn hình mẫu:** Xin chào {name} · Giỏ hàng (n) · Đơn hàng · Đăng xuất · Từ khóa · Danh mục · Giá từ · Giá đến · Sắp xếp · Tìm kiếm

#### Số sản phẩm tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Ảnh | Tên sản phẩm | Danh mục | Giá bán | Còn lại | Thao tác |
|---|---|---|---|---|---|---|
| 1 | (ảnh) | Bút bi Thiên Long TL-027 | Văn phòng phẩm | 5.000 đ | 120 | [1] Thêm vào giỏ |
| 2 | (ảnh) | Vở kẻ ngang 200 trang | Văn phòng phẩm | 18.000 đ | 45 | [1] Thêm vào giỏ |
| 3 | (ảnh) | Balo laptop 15.6 inch | Thiết bị máy tính | 450.000 đ | Hết hàng | Hết hàng |
| 4 | (ảnh) | Chuột không dây Logitech M331 | Thiết bị máy tính | 320.000 đ | 18 | [1] Thêm vào giỏ |

#### 0) Trạng thái khởi tạo

Xem được khi chưa đăng nhập. Lấy products JOIN categories, **chỉ sản phẩm thuộc danh mục đang hiển thị** (categories.visible_flag = 1); sắp xếp mặc định Mới nhất (products.id giảm dần).

Có phân trang: mặc định 10 dòng / trang, cho chọn 10 hoặc 20 dòng / trang.

Phần đầu trang: đã đăng nhập user thì hiển thị avatar, “Xin chào {name}”, link Giỏ hàng (tổng số lượng trong carts), Đơn hàng, Đăng xuất; chưa đăng nhập thì hiển thị link Đăng nhập, Đăng ký.

#### 1) Đặc tả giao diện

##### 1.1) Bộ lọc tìm kiếm

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Từ khóa | Ô nhập văn bản |  |  |  |  |
| 2 | Danh mục | Danh sách chọn | categories đang hiển thị, sắp theo sort_order |  |  | Không chọn = tất cả |
| 3 | Giá từ | Ô nhập số |  | Không bắt buộc; số nguyên ≥ 0 | "Giá từ phải là số nguyên dương." |  |
| 4 | Giá đến | Ô nhập số |  | Không bắt buộc; số nguyên ≥ 0; ≥ Giá từ | "Giá đến phải là số nguyên dương."<br>"Giá từ phải nhỏ hơn hoặc bằng giá đến." |  |
| 5 | Sắp xếp | Danh sách chọn | {Mới nhất, Giá tăng dần, Giá giảm dần, Tên A → Z} |  |  | Giá trị gửi lên chỉ nhận trong danh sách cho phép (whitelist), không ghép trực tiếp vào ORDER BY. |

##### 1.2) Kết quả tìm kiếm

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Diễn giải |
|---|---|---|---|---|
| 1 | Số kết quả tìm kiếm | Nhãn hiển thị | Số bản ghi thỏa mãn điều kiện |  |
| 2 | STT | Nhãn hiển thị | Số thứ tự tăng dần |  |
| 3 | Ảnh | Hình ảnh | web/avatar/{products.avatar} |  |
| 4 | Tên sản phẩm | Nhãn hiển thị | products.name |  |
| 4 | Danh mục | Nhãn hiển thị | categories.name |  |
| 5 | Giá bán | Nhãn hiển thị | products.price, định dạng 1.000.000 đ |  |
| 6 | Còn lại | Nhãn hiển thị | products.quantity; = 0 thì hiển thị “Hết hàng” |  |
| 7 | Số lượng mua | Ô nhập số | 1 | Hết hàng: khóa ô nhập |
| 8 | Thêm vào giỏ | nút |  | Hết hàng: khóa nút |

#### 2) Đặc tả thao tác

##### 2.0) Tìm kiếm

| STT | biểu mẫu search | Kiểu so sánh | trường tương ứng trong DB |
|---|---|---|---|
| 1 | Từ khóa | gần đúng ( LIKE %% ) | products.name hoặc products.description |
| 1 | Danh mục | chính xác ( = ) | products.category_id (và categories.visible_flag = 1) |
| 2 | Giá từ | lớn hơn hoặc bằng ( >= ) | products.price |
| 3 | Giá đến | nhỏ hơn hoặc bằng ( <= ) | products.price |
| 4 | Sắp xếp | ORDER BY | Mới nhất: id DESC; Giá tăng dần: price ASC; Giá giảm dần: price DESC; Tên A → Z: name ASC |

##### 2.1) Thêm vào giỏ

Chưa đăng nhập user: chuyển sang màn hình ĐĂNG NHẬP (No1), đăng nhập xong quay lại trang này.

Đã đăng nhập: kiểm tra phía server theo bảng dưới; hợp lệ thì thêm vào carts và hiển thị “Đã thêm {tên sản phẩm} vào giỏ hàng.”, cập nhật số trên link Giỏ hàng.

| STT | Điều kiện kiểm tra | Thông báo lỗi |
|---|---|---|
| 1 | Số lượng mua là số nguyên ≥ 1 | Số lượng phải là số nguyên lớn hơn 0. |
| 2 | Sản phẩm còn tồn tại và thuộc danh mục đang hiển thị | Sản phẩm không tồn tại. |
| 3 | products.quantity > 0 | Sản phẩm đã hết hàng. |
| 4 | Số lượng mua + số lượng đã có trong giỏ ≤ products.quantity | Chỉ còn {còn lại} sản phẩm, trong giỏ đã có {trong giỏ}. |

Quy tắc lưu dữ liệu

| STT | Bảng | Trường | Giá trị lưu |
|---|---|---|---|
| 1 | carts | user_id, product_id | id user đang đăng nhập, id sản phẩm |
| 2 | carts | quantity | Chưa có trong giỏ: INSERT với số lượng mua. Đã có: UPDATE quantity = quantity + số lượng mua |


## No16.[User] Giỏ hàng

### GIỎ HÀNG

> **Màn hình mẫu:** Ảnh · Tên sản phẩm · Đơn giá · Số lượng (− / +) · Thành tiền · Xóa · Tổng cộng · Tiếp tục mua hàng · Đặt hàng

**Màn hình mẫu — bảng danh sách:**

| STT | Ảnh | Tên sản phẩm | Đơn giá | Số lượng | Thành tiền | Thao tác |
|---|---|---|---|---|---|---|
| 1 | (ảnh) | Chuột không dây Logitech M331 | 320.000 đ | − 1 + | 320.000 đ | Xóa |
| 2 | (ảnh) | Bút bi Thiên Long TL-027 | 5.000 đ | − 10 + | 50.000 đ | Xóa |
| 3 | (ảnh) | Bình giữ nhiệt 500ml | 175.000 đ | − 2 + | 350.000 đ | Xóa |
|  |  |  |  |  | Tổng cộng: 720.000 đ |  |

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập user; chưa đăng nhập thì chuyển sang màn hình ĐĂNG NHẬP (No1).

Lấy các bản ghi carts của user đang đăng nhập, JOIN products. Không phân trang.

Giỏ trống: hiển thị “Giỏ hàng chưa có sản phẩm.” + link Tiếp tục mua hàng, ẩn nút Đặt hàng.

Nếu số lượng trong giỏ > products.quantity hiện tại (do sản phẩm vừa được người khác mua): hiển thị cảnh báo đỏ “Chỉ còn {còn lại} sản phẩm” tại dòng đó và khóa nút Đặt hàng cho tới khi sửa lại.

#### 1) Đặc tả giao diện

Bấm vào ảnh trong danh sách: mở popup XEM ẢNH hiển thị ảnh cỡ lớn (ảnh gốc, không phải ảnh thu nhỏ) ngay trên màn hình; popup có nút Đóng và nút × ở góc phải, bấm ra ngoài popup cũng đóng.

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Ảnh | Hình ảnh | web/avatar/{products.avatar} |  |  |  |
| 2 | Tên sản phẩm | Nhãn hiển thị | products.name |  |  |  |
| 3 | Đơn giá | Nhãn hiển thị | products.price (giá hiện tại) |  |  |  |
| 4 | Số lượng | Ô nhập số + nút − / + | carts.quantity | Số nguyên từ 1 đến products.quantity | "Số lượng phải là số nguyên lớn hơn 0."<br>"Chỉ còn {còn lại} sản phẩm." | Nút − khóa khi số lượng = 1; nút + khóa khi số lượng = products.quantity. |
| 5 | Thành tiền | Nhãn hiển thị | Đơn giá × Số lượng |  |  |  |
| 6 | Tổng cộng | Nhãn hiển thị | Tổng các Thành tiền |  |  |  |

#### 2) Đặc tả thao tác

##### 2.1) Thay đổi số lượng (− / + / nhập trực tiếp)

Gửi yêu cầu cập nhật lên server; kiểm tra theo điều kiện ở mục 1 rồi UPDATE carts.quantity, tính lại Thành tiền và Tổng cộng. Có lỗi: giữ giá trị cũ và hiển thị thông báo tại dòng đó.

##### 2.2) Xóa

Hiển thị hộp thoại “Bạn có chắc chắn muốn xóa {tên sản phẩm} khỏi giỏ hàng?”. OK: DELETE bản ghi carts (điều kiện có cả user_id của người đang đăng nhập, không cho xóa giỏ của người khác) và tải lại giỏ hàng.

##### 2.3) Tiếp tục mua hàng

Chuyển về màn hình Mua hàng.

##### 2.4) Đặt hàng

Kiểm tra lại toàn bộ giỏ (số lượng ≤ tồn kho). Hợp lệ thì chuyển sang màn hình Đặt hàng.


## No17.[User] Đặt hàng

### ĐẶT HÀNG

### 1) NHẬP THÔNG TIN

> **Màn hình mẫu:** Người nhận · Số điện thoại · Địa chỉ giao hàng · Ghi chú · Danh sách sản phẩm trong giỏ · Tổng cộng

#### 0) Trạng thái khởi tạo

Bắt buộc đăng nhập user. Giỏ hàng trống thì chuyển về màn hình Giỏ hàng.

Hiển thị danh sách sản phẩm trong giỏ (chỉ đọc) và tổng tiền; Người nhận mặc định là tên hiển thị của user.

#### 1) Đặc tả giao diện

##### 1.1) Các trường thông tin

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Người nhận | Ô nhập văn bản | users.name | Bắt buộc<br>Tối đa 50 ký tự | Hãy nhập tên người nhận.<br>Không nhập quá 50 ký tự. |  |
| 2 | Số điện thoại | Ô nhập văn bản |  | Bắt buộc<br>10–11 chữ số, bắt đầu bằng 0 | Hãy nhập số điện thoại.<br>Số điện thoại không đúng định dạng. |  |
| 3 | Địa chỉ giao hàng | Ô nhập văn bản |  | Bắt buộc<br>Tối đa 250 ký tự | Hãy nhập địa chỉ giao hàng.<br>Không nhập quá 250 ký tự. |  |
| 4 | Ghi chú | Ô nhập nhiều dòng |  | Không bắt buộc<br>Tối đa 500 ký tự | Không nhập quá 500 ký tự. |  |

#### 2) Đặc tả thao tác

##### 2.1) Xác nhận

Validate phía PHP. Có lỗi: hiển thị lỗi tại trường tương ứng, giữ giá trị đã nhập. Không lỗi: chuyển sang XÁC NHẬN THÔNG TIN.

##### 2.2) Quay lại giỏ hàng

Chuyển về màn hình Giỏ hàng.

### 2) XÁC NHẬN THÔNG TIN

> **Màn hình mẫu:** Người nhận · Số điện thoại · Địa chỉ giao hàng · Ghi chú · Danh sách sản phẩm · Tổng cộng

#### 0) Trạng thái khởi tạo

Hiển thị các giá trị đã nhập (chỉ đọc) và danh sách sản phẩm, tổng tiền.

#### 2) Đặc tả thao tác

##### 2.1) Đặt hàng

Xử lý trong 1 transaction (beginTransaction / commit / rollBack):

| Bước | Xử lý | Lỗi |
|---|---|---|
| 1 | Với từng sản phẩm trong giỏ: UPDATE products SET quantity = quantity - :qty WHERE id = :id AND quantity >= :qty | Không cập nhật được dòng nào: rollback, quay về Giỏ hàng, báo “Sản phẩm {tên} chỉ còn {còn lại}.” |
| 2 | INSERT orders (order_code, user_id, receiver_name, phone, address, note, total_amount, status = 1) |  |
| 3 | INSERT order_details cho từng sản phẩm (product_name, price lấy tại thời điểm đặt) |  |
| 4 | INSERT order_histories (from_status NULL, to_status 1, actor_type 1, actor_id = user) và DELETE carts của user |  |
| 5 | commit | Lỗi bất kỳ ở bước 1–4: rollback, ghi error_log(), báo “Đặt hàng không thành công, vui lòng thử lại.” |

Gửi email xác nhận đơn hàng (sau khi commit)

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Người nhận | users.email của user đang đăng nhập |
| 2 | Tiêu đề | [Mini Shop] Xác nhận đơn hàng {order_code} |
| 3 | Nội dung | Xin chào {name},<br>Cảm ơn bạn đã đặt hàng. Mã đơn: {order_code}, ngày đặt: {created}.<br>Bảng sản phẩm: tên, đơn giá, số lượng, thành tiền; Tổng cộng.<br>Giao tới: {receiver_name} – {phone} – {address}. |

Gửi email lỗi: đơn hàng vẫn thành công; ghi error_log() và ở bước HOÀN TẤT ghi “Chưa gửi được email xác nhận.”

##### 2.2) Sửa lại

Quay lại bước NHẬP THÔNG TIN và giữ các giá trị đã nhập.

### 3) HOÀN TẤT

> **Màn hình mẫu:** Đặt hàng thành công. Mã đơn hàng: OD20261124-0001 · Email xác nhận đã được gửi tới {email}. · Xem đơn hàng · Tiếp tục mua hàng


## No18.[User] Đơn hàng của tôi

### ĐƠN HÀNG CỦA TÔI

> **Màn hình mẫu:** Trạng thái · Tìm kiếm · [Danh sách đơn] · Chi tiết · [Chi tiết đơn: thông tin giao hàng, sản phẩm, lịch sử trạng thái] · Hủy đơn (popup)

#### Số đơn hàng tìm thấy: XXX

**Màn hình mẫu — bảng danh sách:**

| STT | Mã đơn hàng | Ngày đặt | Số sản phẩm | Tổng tiền | Trạng thái | Thao tác |
|---|---|---|---|---|---|---|
| 1 | OD20261101-1000 | 2026-01-01 09:00 | 1 | 85.000 đ | Mới đặt | Chi tiết / Hủy |
| 2 | OD20261102-1037 | 2026-01-02 09:13 | 2 | 222.000 đ | Mới đặt | Chi tiết / Hủy |
| 3 | OD20261103-1074 | 2026-01-03 09:26 | 3 | 359.000 đ | Mới đặt | Chi tiết / Hủy |
| 4 | OD20261104-1111 | 2026-01-04 09:39 | 4 | 496.000 đ | Đang giao | Chi tiết |

#### 0) Trạng thái khởi tạo

**Quyền: chỉ user.** Kiểm tra $_SESSION['user'] và users.status = 1 ở đầu trang / API (phía server); chưa đăng nhập thì chuyển về ĐĂNG NHẬP. Chỉ thao tác trên dữ liệu của chính user (điều kiện user_id = :uid lấy từ session).

Chỉ lấy orders có user_id = user đang đăng nhập, sắp xếp ngày đặt giảm dần. Phân trang 10 / 20 dòng.

#### 1) Đặc tả giao diện

| STT | Tên trường | Kiểu dữ liệu | Giá trị ban đầu / Nguồn dữ liệu | Điều kiện kiểm tra | Thông báo lỗi | Diễn giải |
|---|---|---|---|---|---|---|
| 1 | Trạng thái | Danh sách chọn | {Tất cả, Mới đặt, Đang giao, Hoàn tất, Đã hủy} |  |  | Lọc theo orders.status |
| 2 | Mã đơn hàng | Nhãn hiển thị | orders.order_code |  |  |  |
| 3 | Ngày đặt | Nhãn hiển thị | orders.created, Y-m-d H:i |  |  |  |
| 4 | Số sản phẩm | Nhãn hiển thị | SUM(order_details.quantity) |  |  |  |
| 5 | Tổng tiền | Nhãn hiển thị | orders.total_amount |  |  |  |
| 6 | Trạng thái | Nhãn hiển thị | tên hiển thị của orders.status (nhãn màu) |  |  |  |
| 7 | Hủy đơn | nút |  |  |  | Chỉ hiện khi đơn đang Mới đặt |

#### 2) Đặc tả thao tác

##### 2.1) Chi tiết

Hiển thị khối CHI TIẾT ĐƠN HÀNG: thông tin giao hàng, bảng order_details (tên, đơn giá, số lượng, thành tiền) và **lịch sử trạng thái** (order_histories: thời điểm, từ → sang, người thực hiện là “Bạn” hoặc “Cửa hàng”, ghi chú). Kiểm tra đơn thuộc user đang đăng nhập; không thuộc thì báo “Đơn hàng không tồn tại.”

##### 2.2) Hủy đơn (popup)

Bấm Hủy đơn: mở popup chọn **Lý do hủy** (bắt buộc: Đặt nhầm / Muốn đổi sản phẩm / Muốn đổi địa chỉ / Tìm được giá tốt hơn / Khác — Khác thì phải nhập thêm, tối đa 255 ký tự). Bấm Xác nhận hủy: fetch POST shop/order_cancel.php (JSON).

Server: đơn phải thuộc user (user_id = :uid) và đang Mới đặt. Trong 1 transaction: UPDATE orders SET status = 9, cancel_reason, cancelled_by = 1 WHERE id = :id AND user_id = :uid AND status = 1 (rowCount() = 0 → rollback, báo “Đơn hàng đã được cửa hàng xử lý, không thể hủy.”); cộng lại tồn kho từng sản phẩm; INSERT order_histories (1 → 9, actor_type 1); commit. Thành công: đóng popup, cập nhật trạng thái dòng, gửi email xác nhận hủy cho user.


## BATCH.Xóa user chưa kích hoạt

### BATCH > XÓA USER CHƯA KÍCH HOẠT

Chương trình chạy nền (cron), không có giao diện.

| STT | Mục | Nội dung |
|---|---|---|
| 1 | Tệp | final-api/batch/delete_inactive_users.php |
| 2 | Lịch chạy | Mỗi giờ, phút 0. Linux: crontab `0 * * * * php /var/www/final-api/batch/delete_inactive_users.php`. Windows / XAMPP: Task Scheduler chạy `C:\xampp\php\php.exe C:\xampp\htdocs\final-api\batch\delete_inactive_users.php` mỗi 1 giờ |
| 3 | Cách chạy | Chỉ chạy bằng PHP CLI: đầu tệp kiểm tra php_sapi_name() !== 'cli' thì exit (không cho gọi qua trình duyệt) |
| 4 | Đối tượng | users có status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 5 | Nhật ký | Ghi 1 dòng mỗi lần chạy vào final-api/batch/log/delete_inactive_users.log: “Y-m-d H:i:s  deleted N users” hoặc “Y-m-d H:i:s  ERROR …” |

#### Xử lý

| Bước | Xử lý |
|---|---|
| 1 | Kết nối DB (app/common/db.php), beginTransaction |
| 2 | SELECT id, email, avatar FROM users WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 3 | DELETE FROM users WHERE status = 0 AND created < NOW() - INTERVAL 1 DAY |
| 4 | commit; sau đó xóa các tệp avatar (nếu có) trong web/avatar của những user vừa xóa |
| 5 | Ghi nhật ký số user đã xóa; exit(0) |
| 6 | Lỗi (try / catch PDOException): rollBack, ghi error_log() và nhật ký ERROR, exit(1) |

Điều kiện status = 0 nằm trong cả câu DELETE: user kích hoạt đúng lúc batch đang chạy không bị xóa nhầm.

Kiểm thử: tạo user status = 0 với created lùi 25 giờ, chạy `php delete_inactive_users.php` bằng tay, kiểm tra bản ghi đã bị xóa và nhật ký có dòng deleted 1 users.
