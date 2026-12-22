# Audit A/B — 22/12/2026 (chưa hoàn tất)

## Chuẩn bị phát hành

- `tools/run-ab-audit.cjs` tạo MariaDB mới với data directory riêng, snapshot mã/test và manifest SHA-256, cổng riêng, API có nonce, frontend kiểm tra đích API và SMTP giả. Mỗi script nhận DB seed và API riêng; cách chạy được ghi tại `tests/README.md`. Kết quả chạy lệnh thống nhất cần được xem trong `results.json` của lượt tương ứng; các lần audit trước không thay thế kết quả đó.
- Lượt cuối với fixture độc lập: **36 PASS, 0 FAIL, 0 BLOCKED, 0 NOT RUN** theo script; kết quả và manifest tại `.runtime/suite-1797916900246-d47fc2ad/`. Đây là trạng thái script, không tính hai blocker nghiệm thu bên ngoài bộ script. Mã nghiệp vụ được snapshot một lần; dependency frontend được dùng từ `frontend/node_modules` hiện có.
- Phương án cột, migration và rollback có tiền kiểm trong `docs/phuong-an-bigint.md`; chỉ thử DDL trên `audit_bigint_probe`, chưa sửa schema nhóm hay code C. Đối chiếu DB nhóm và email thật tiếp tục BLOCKED; thông tin cần cung cấp và cách kiểm tra ở `docs/kiem-tra-db-email-nhom.md`.
- Sự cố cổng 5173: nội dung Vite trả về cấu hình API `http://127.0.0.1:18011/app/controller`; có hai tiến trình PHP trên cổng này. `.runtime/review-php2-error.log` ghi lúc 11:41:26–27 tạo danh mục ID 4, sửa rồi xóa thành công. Metadata chỉ đọc trên `127.0.0.1:13316/review_20261221` cho thấy không còn `Browser Category AB`, bảng có 3 dòng và AUTO_INCREMENT 5. Điều này phù hợp với log và tên môi trường review, nhưng không xác định chắc biến DB của tiến trình PHP; chưa thể kết luận database bị tác động chỉ dựa vào trùng khớp. Dấu vết có thể còn là bộ đếm ID tăng, không tự khôi phục/xóa.
- Git: `HEAD` bằng `origin/main` ở `78d281e`; 10 commit chênh lệch là so với `origin/dev/namvk`, không phải 10 commit mới so với `origin/main`. Diff PR với main chỉ gồm thay đổi working tree cộng những file mới untracked được chọn đưa vào commit. `.runtime` và `frontend/dist` được ignore. Các file source/test mới phải được đưa vào commit một cách có chọn lọc; chưa stage thêm hoặc push/merge.

## Bổ sung: chạy lại sau audit ban đầu

Đã chạy đủ **36/36 script `.cjs`** trên cùng mã ứng dụng trong workspace và các database MariaDB cô lập được seed riêng theo yêu cầu fixture: **36 PASS, 0 FAIL còn lại, 0 NOT RUN** tính theo script; không cộng số assertion thành tổng test case. Hai mục nghiệm thu bên ngoài script vẫn **BLOCKED**: email thật và đối chiếu database dùng chung. Các script chạy theo nhiều nhóm/database, không phải một lần chạy liên tục duy nhất; một bản sao API cho trình duyệt được thêm các origin localhost thử nghiệm vào CORS, mã nghiệp vụ giữ nguyên. Do đó kết quả không chứng minh khả năng chạy toàn bộ suite bằng một lệnh hay mọi điều kiện biên của đặc tả.

T2: 29/29; T4 boundary: 11/11; T4 database/SMTP giả: 9/9. Trình duyệt Edge: danh mục tạo/xác nhận/sửa/xóa; sản phẩm tạo/xác nhận/sửa/xóa, lọc/phân trang; đơn hàng tìm kiếm/lọc/xem chi tiết; hồ sơ/báo cáo; luồng xuyên suốt từ danh mục đến báo cáo đều PASS. Các thao tác đổi trạng thái của luồng xuyên suốt gọi API C, không phải UI No9. Kiểm thử email giả không chứng minh gửi thư thật.

Hai sửa đổi test: `ab-full-browser.cjs` chờ nội dung chi tiết tải xong trước khi kiểm tra; `checkout-concurrency.cjs` kiểm tra giỏ thua cuộc còn nguyên rồi dọn đúng fixture đó. Đã chạy lại liên tiếp checkout đồng thời → tích hợp A/B/C → kiểm tra tính toàn vẹn trên database seed mới: 3 PASS. Các test khác đã chạy trước hai sửa đổi giới hạn trong script này.

Lưu ý sự cố môi trường: cổng 5173 đã có frontend cũ; hai lượt trình duyệt đầu vô tình trỏ tới tiến trình đó, không dùng làm bằng chứng. Test danh mục tạo và xóa fixture của chính nó; nguồn DB của tiến trình cũ chưa được xác nhận, do đó không thể khẳng định nó là DB audit. Những lượt hợp lệ sau đó dùng cổng riêng và DB `audit_final_browser`.

Kiểm tra bổ sung unique: `admins.login_id`, `users.email`, `categories.name`, `products.name`, `orders.order_code`, `carts(user_id,product_id)` và PK của cả tám bảng. Bảy FK: products→categories RESTRICT; carts→users CASCADE, carts→products RESTRICT; orders→users RESTRICT; order_details→orders RESTRICT, order_details→products SET NULL; order_histories→orders RESTRICT. Tất cả ghi nhận từ metadata DB cô lập, không đại diện DB nhóm.

Review Git: 10 commit gồm 4 merge, 6 commit thường; các commit thường chứa thay đổi giao diện No15 của C, No2–No4 và tài liệu, không chỉ phần A/B. Quét tên file tracked/untracked cho dữ liệu phiên, log, private key, database và mẫu secret code không phát hiện file tương ứng ngoài `.env.example` được theo dõi; `.runtime` được ignore. Đây là quét theo mẫu, không chứng minh vắng mọi bí mật. Các file untracked cần được chọn đưa vào PR có chủ đích; chưa stage, commit, push hay merge trong lượt audit này.

Ma trận phía dưới vẫn đánh dấu “một phần” vì nó chỉ tóm tắt nhóm yêu cầu, chưa chứng minh từng câu đặc tả hay email thật/database thật; riêng bằng chứng browser trước đó nay đã được chạy lại như nêu trên.

Phạm vi đối chiếu: `No6_quan_ly_san_pham.md`, mục No6 của `assigne_list.md`, mã trong workspace và các kiểm thử nêu dưới đây. Trạng thái “một phần” không khẳng định mọi yêu cầu chi tiết đã được nghiệm thu. Email thật là bắt buộc; batch và biểu đồ là nâng cao. No9 và No15–No18 thuộc C.

| Mục | Yêu cầu chính và mã | Bằng chứng | Trạng thái |
|---|---|---|---|
| No1 | Đăng nhập chung, phân quyền, home, quên mật khẩu; `auth.php`, `account.php`, `Login.vue` | `login-collision`, `account-validation`, `regression-t2` | Một phần: chưa chứng minh mọi tổ hợp |
| No2 | Danh mục tìm kiếm, lọc, phân trang, xóa; `categories.php`, `Categories.vue` | `categories-integration`; browser trước đó | Một phần |
| No3 | Danh mục đăng ký, xác nhận, kiểm tra trùng/ẩn; `categories.php`, `CategoryForm.vue` | `categories-integration`; browser trước đó | Một phần |
| No4 | Danh mục sửa, xác nhận, không trùng; cùng form và API No3 | `categories-integration`; browser trước đó | Một phần |
| No5 | Sản phẩm tìm kiếm theo danh mục/giá/kho, xóa; `admin_products.php`, `Products.vue` | `products-integration`, `products-search-boundaries`; browser trước đó | Một phần |
| No6 | Tạo sản phẩm, xác nhận, kiểm tra ảnh và tồn kho; `admin_products.php`, `ProductForm.vue` | `products-integration`, `products-concurrency`, `products-failure-boundaries`; browser trước đó | Một phần |
| No7 | Sửa sản phẩm, giữ/thay ảnh; cùng API và form No6 | `products-integration`, `products-failure-boundaries`; browser trước đó | Một phần |
| No8 | Đơn hàng tìm kiếm, lọc trạng thái/ngày và tổng không gồm đơn hủy; `admin_orders.php`, `AdminOrders.vue` | `admin-orders-integration`, `admin-orders-date-boundaries`; browser trước đó | Một phần |
| No10 | Doanh thu theo ngày hoàn tất, thẻ, top 5, tồn thấp; `report.php`, `Reports.vue` | `report-sql-integration` đối chiếu SQL; browser trước đó | Một phần |
| No11 | Quản lý user, khóa/mở/xóa/reset và email; `users.php`, `Users.vue` | `users-integration`, `t4-database`, `t4-boundaries` đã chạy lại; email thật chưa xác nhận | Chặn email thật |
| No12 | Đăng ký, xác nhận, gửi liên kết; `register.php`, `Register.vue` | `t4-database` qua SMTP giả đã chạy lại | Chặn email thật |
| No13 | Kích hoạt một lần và hết hạn; `account.php`, `ActivateAccount.vue` | `activation-integration`, `activation-concurrency`, `t4-boundaries` đã chạy lại | Một phần: chưa xác nhận email thật |
| No14 | Hồ sơ, ảnh, đổi mật khẩu; `profile.php`, `Profile.vue` | `profile-failure-boundaries`, `password-concurrency`; browser trước đó | Một phần |
| Batch | Xóa user chưa kích hoạt quá hạn, dry-run; `batch/delete_inactive_users.php` | `batch-boundaries` đã chạy lại | Nâng cao; test PASS, cron triển khai thực tế chưa kiểm tra |

Đối chiếu chi tiết nhóm B, theo phạm vi các test có bằng chứng:

| Màn | Điều kiện/thao tác đã đối chiếu | Bằng chứng thực thi |
|---|---|---|
| No2 | Quyền admin và CSRF; từ khóa, tìm kiếm; phân trang; xóa có xác nhận và bảo vệ danh mục còn sản phẩm | `categories-integration`, `categories-browser` |
| No3 | Tên bắt buộc/độ dài/trùng, thứ tự 0–999, trạng thái ẩn/hiện; bước xác nhận, quay lại giữ giá trị và lưu | `categories-integration`, `categories-browser` |
| No4 | Nạp bản ghi, sửa tên/thứ tự/ẩn hiện, kiểm tra trùng loại trừ chính bản ghi, xác nhận và cập nhật | `categories-integration`, `categories-browser` |
| No5 | Lọc tên/mô tả, danh mục, giá và ba mức kho; thứ tự, phân trang, quyền; xóa hàng đã nằm trong đơn bị từ chối | `products-search-boundaries`, `products-search-browser`, `products-integration` |
| No6 | Tên, danh mục, mô tả, tồn 0–99999, giá 1.000–100.000.000; ảnh đúng MIME/phần mở rộng và ≤2 MB; xác nhận/quay lại/lưu; đồng thời tên trùng | `products-integration`, `products-browser`, `products-concurrency`, `products-failure-boundaries` |
| No7 | Nạp ID, sửa dữ liệu, giữ ảnh khi không chọn, thay ảnh, rollback lỗi DB và không để ảnh mới mồ côi | `products-integration`, `products-browser`, `products-failure-boundaries` |
| No8 | Mặc định trạng thái 1/2, chọn tất cả, từ khóa, ngày đầu/cuối bao gồm cả biên, tổng không tính đơn hủy, thứ tự/phân trang và link chi tiết | `admin-orders-integration`, `admin-orders-date-boundaries`, `admin-orders-browser` |

Các mô tả này là phạm vi đã được test và đối chiếu, không tuyên bố mọi tổ hợp trường hay mọi câu thông báo trong đặc tả đều đã được xác minh.

## Lần chạy audit ban đầu (lịch sử)

Ứng viên API được sao chép từ workspace vào `.runtime/final-audit-api`. MariaDB 10.4.32 cô lập, cổng 13428; schema/seed import mới vào `audit_final_20261222` và `audit_final_ab`. Không dùng database nhóm. Một lần chạy 19 script: 18 PASS và `ab-shop-integration` FAIL do test checkout đồng thời để lại giỏ chứa sản phẩm hết hàng. Chạy lại riêng script đó trên DB seed mới: PASS. Tổng theo **19 script duy nhất** sau chạy lại: 19 PASS, 0 FAIL còn tái hiện trong các script đó; đây không phải kết quả toàn bộ bộ test. Các script browser, T2/T4/T5 và batch chưa chạy lại trong phiên audit này. Email thật và schema database nhóm BLOCKED do thiếu môi trường/thông tin. Không có số lượng test case tổng đáng tin cậy cho các mục chưa chạy.

Ban đầu PHP thiếu extension mbstring nên 18 script phụ thuộc API trả lỗi 500; cấu hình lại extension trên máy chủ test và chạy lại. Để đạt yêu cầu chạy toàn bộ theo một chuỗi cần cô lập fixture của từng script, gồm giỏ hàng còn lại sau `checkout-concurrency`.

## Database và tích hợp

`db-integrity.cjs` kiểm tra 8 bảng admins, users, categories, products, carts, orders, order_details, order_histories; danh sách cột, PK, 7 FK, unique cặp giỏ, InnoDB/utf8mb4 và các kiểm tra mồ côi/tổng đơn/lịch sử/tồn âm trên dữ liệu test: PASS. Script này không chứng minh toàn bộ unique hoặc constraint trên database nhóm. `order_histories.actor_id` đa hình nên không có FK tới cả hai bảng actor; nhiều điều kiện giá/trạng thái được kiểm tra ở ứng dụng.

Checkout và hủy đơn đồng thời trên hai PHP server: mỗi trường hợp một thao tác thành công, tồn không âm và không hoàn kho hai lần. Đã kiểm tra snapshot tên/giá qua `ab-shop-integration`. Không áp dụng migration.

Đặc tả cho phép giá sản phẩm 1.000–100.000.000 đồng, số lượng 0–99.999. Giá đơn vị vừa INT có dấu nhưng 22 sản phẩm giá tối đa đã thành 2.200.000.000 đồng, vượt 2.147.483.647. `orders.total_amount INT(12)` vẫn là INT 32-bit; `order.php` hiện từ chối tổng vượt giới hạn. Cần thống nhất với C/giảng viên về giới hạn đơn hay kiểu BIGINT, tác động các phép nhân/tổng, tương thích client và kế hoạch migration/rollback trước khi sửa schema.

Để đối chiếu DB nhóm, C cần cung cấp host, port, tên DB, phiên bản MySQL/MariaDB, bản `SHOW CREATE TABLE` cho cả 8 bảng (bao gồm index/FK/collation), SQL mode, phiên bản schema/migration và quyền đọc metadata qua kênh phù hợp. Không gửi mật khẩu trong chat hoặc commit. Chưa so sánh được schema thực tế.

## Git và giới hạn

Nhánh `dev/namvk` ahead `origin/dev/namvk` 10 commit, gồm 4 merge và 6 commit thường; chứa cả thay đổi của C. Có thay đổi staged, unstaged và untracked; các file API/màn hình/test mới hiện untracked và sẽ không tự có trong PR. `.runtime` được ignore, chứa DB, session, log và dữ liệu thử; không đưa vào PR. `git diff --check` cho staged và unstaged PASS. Dò mẫu thông tin xác thực chưa thay thế được review từng diff và lịch sử commit; các chuỗi mật khẩu thấy trong test/seed là fixture demo, vẫn cần phân biệt với thông tin thật. Chưa push/merge. Chưa thể kết luận sẵn sàng tạo PR cho tới khi hoàn tất kiểm thử lại, đối chiếu DB và email thật, rà soát diff/lịch sử và xử lý giới hạn tiền với nhóm.
