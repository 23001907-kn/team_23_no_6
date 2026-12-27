# Checkpoint T2

Cập nhật ngày 21/12/2026. Phân công: [docs/phan-cong.md](phan-cong.md).

## Kiểm tra bổ sung 22/12/2026 — phần A

- No5–No7: đã thêm màn hình tìm kiếm, đăng ký, sửa và API quản trị sản phẩm; cần tiếp tục nghiệm thu đầy đủ đặc tả và tích hợp với giỏ hàng, đặt hàng của C.
- Đã chạy thành công kiểm thử tích hợp sản phẩm với database riêng, kiểm thử trình duyệt cho luồng tạo/sửa/xóa, kiểm thử API T5 tài khoản và báo cáo, kiểm thử biên T5, kiểm thử trình duyệt T5 và batch. Hồi quy T2: 29 kiểm tra PASS; kiểm thử biên T4: 11 kiểm tra PASS. PHP lint và frontend build thành công.
- Chưa hoàn tất kiểm thử đồng thời, đầy đủ điều kiện biên và toàn bộ hồi quy No1–No18; chưa chứng minh gửi email thật. Không xem đây là nghiệm thu cuối cùng.
- Báo cáo tồn kho thấp: seed sau PR #4 có thêm sản phẩm; API đã được đối chiếu với SQL và đặc tả, kỳ vọng test được cập nhật.
- Theo yêu cầu nghiệm thu A/B ngày 22/12: No8 đã có danh sách, lọc, phân trang và tổng tiền; API đối chiếu SQL và luồng trình duyệt đã PASS. Liên kết dẫn tới trang chi tiết chỉ đọc sử dụng API hiện có; các thao tác xử lý của No9 vẫn do C hoàn thiện.
- No2–No4 đã qua kiểm thử API và trình duyệt cho luồng tạo/sửa/xóa. Hai request tạo sản phẩm trùng đồng thời đã được thử với hai PHP server: chỉ một bản ghi, không có ảnh mồ côi. Luồng API danh mục → sản phẩm → giỏ → đặt hàng → chuyển trạng thái → báo cáo đã được thử trên database riêng, bao gồm danh mục ẩn và giá lưu trong đơn.
- Hồi quy sau No8: T2 29/29, biên T4 11/11, kiểm thử DB và SMTP giả T4 9/9; test T5 API, biên báo cáo và trình duyệt, batch, No8 API/trình duyệt, No2–No4 API/trình duyệt và luồng tích hợp A/B/C đã PASS. Email gửi tới hộp thư thật chưa được kiểm chứng.
- Đối chiếu SQL độc lập đã kiểm tra số đơn và doanh thu từng tháng, các KPI, top sản phẩm và tồn kho thấp; thử hai request hủy cùng đơn qua hai PHP server xác nhận chỉ một thao tác thành công và hoàn kho một lần.
- Với fixture được tạo bởi test SMTP giả T4, đã kiểm tra tài khoản chưa kích hoạt không đăng nhập được, kích hoạt hợp lệ, token không dùng lại được và đăng nhập sau kích hoạt.

## Audit database và tích hợp bổ sung

- Không kết nối được cấu hình mặc định `127.0.0.1:3306/final_course`; chưa xác định được database dùng chung thực tế, do đó chưa đối chiếu được schema hay dữ liệu của database đó. Không thay đổi database dùng chung.
- MariaDB riêng ở cổng 13428: import mới schema/seed thành công; kiểm tra 8 bảng, cột, PK, 7 FK, khóa unique, InnoDB/UTF-8 và các kiểm tra mồ côi / tổng đơn / lịch sử trên database test đều PASS. Không áp dụng migration.
- Hai user đặt đồng thời sản phẩm cuối: một thành công, một rollback, tồn kho không âm. Tiêm lỗi DB sau upload sản phẩm: không có bản ghi hoặc ảnh mồ côi; ảnh quá giới hạn và sai MIME bị từ chối.
- Header hiển thị tổng số lượng giỏ và cập nhật sau thêm, tăng, giảm, xóa và đặt hàng; đã kiểm thử trình duyệt với thêm/tăng/giảm.
- Upload dùng chung đã chỉnh về JPG/JPEG/PNG/GIF tối đa 2MB, kiểm tra phần mở rộng và MIME; test quyền, CSRF, ảnh sai định dạng, quá giới hạn và GIF đã PASS. Thay đổi này bỏ hỗ trợ WebP/giới hạn 5MB trước đây; những bên gọi endpoint cũ cần được thông báo.
- Tích hợp No15/No1: khách bấm thêm giỏ được chuyển sang đăng nhập và trở lại URL cửa hàng ban đầu; test trình duyệt đã PASS sau sửa tại API client/layout/đăng nhập dùng chung. No9 admin chỉ có giao diện chi tiết đọc, chưa có thao tác xử lý.
- `INT(12)` trong MariaDB vẫn có giới hạn số nguyên 32-bit có dấu; đơn lớn hơn 2.147.483.647 đồng bị giới hạn bởi schema/logic hiện hành. Đặc tả ghi `int(12)` nhưng giá và số lượng có thể tạo tổng lớn hơn; cần giảng viên/nhóm thống nhất trước khi chuẩn bị migration. Chưa thay đổi schema.

## Kiểm tra tiếp tục — bảo vệ API và ảnh

- Endpoint starter `announcement.php` đã yêu cầu admin và CSRF cho ghi; kiểm thử khách/user và request thiếu CSRF đều bị từ chối. Bảng announcements không thuộc schema No6 nên endpoint trả 404 có kiểm soát khi bảng chưa được cấu hình.
- Test tiêm lỗi INSERT và UPDATE sản phẩm và UPDATE hồ sơ xác nhận không lưu ảnh mồ côi, giữ ảnh cũ khi rollback. Đã đối chiếu bộ lọc sản phẩm với SQL độc lập.
- Thông báo server cho email rỗng hoặc sai định dạng ở màn quên mật khẩu đã khớp đặc tả; test validation PASS.
- Chạy lại luồng trình duyệt danh mục → sản phẩm → mua hàng → giỏ → đặt hàng → admin tìm kiếm/chi tiết → báo cáo: PASS trên DB riêng; chuyển trạng thái dùng API vì giao diện xử lý No9 chưa hoàn thiện. Cài mới frontend bằng `npm ci` và build trên bản sao sạch: PASS.
- Kiểm thử hai request đổi mật khẩu và hai request kích hoạt đồng thời: mỗi trường hợp chỉ một thao tác thành công; session đổi mật khẩu được cấp ID mới. Đã thử khoảng ngày No8 ở đúng 00:00:00 và 23:59:59, đồng thời xác nhận tổng tiền loại đơn hủy.

## Môi trường và dữ liệu

- [x] Đọc đặc tả và bảng phân công; xác nhận dùng `final-api`.
- [x] Viết schema tám bảng và dữ liệu mẫu: tài khoản demo (mật khẩu hash), 18 sản phẩm, 12 đơn hàng trải 12 tháng đủ 4 trạng thái.
- [x] Import schema, seed và kiểm tra database thực tế trên MariaDB 10.4.32 (XAMPP), dùng `--default-character-set=utf8mb4`.
- [x] Cài dependencies và build frontend (`npm install`, `vite build` thành công).
- [ ] Cài đúng phiên bản công nghệ được yêu cầu — **một phần**: Node 26.x và Vue 3.5.47 đúng yêu cầu. Vũ Khánh Nam báo đã kiểm thử trên PHP 8.6.0 (PR #3); máy Ngô Việt Hoàng đang dùng PHP 8.2.12 của XAMPP.

## Chức năng T2

| Thành viên | Chức năng T2 | Trạng thái |
|---|---|---|
| Vũ Khánh Nam (A) | No1 đăng nhập/đăng xuất, quyền phía server, khung trang chủ admin và user | Xong, đã merge vào `main` (PR #3) |
| Ngô Việt Hoàng (C) | No2 Danh mục > tìm kiếm, No3 Danh mục > Đăng ký (kèm No4 Sửa); No15 Mua hàng > xem và tìm sản phẩm mẫu | Xong, chờ merge (PR #4) |

## Kiểm thử

- [x] Login hai vai trò, tài khoản chưa kích hoạt / bị khóa, sai mật khẩu, đăng xuất — kiểm thử qua HTTP với session thật.
- [x] Phân quyền chéo phía server: chưa đăng nhập trả 401, user gọi API admin (danh mục, quản lý user) trả 403.
- [x] API danh mục: 19 trường hợp (lỗi nhập, trùng tên khi đăng ký và sửa, ID không tồn tại, chặn xóa danh mục còn sản phẩm).
- [x] API sản phẩm trang mua hàng: 14 trường hợp (lọc, sắp xếp whitelist, phân trang, lỗi giá, danh mục ẩn không hiển thị).
- [x] Tích hợp Vue–PHP–MySQL chạy được trên trình duyệt (đăng nhập, mua hàng, đặt và hủy đơn).
- [ ] Chạy thử toàn bộ kịch bản demo T2 trên trình duyệt và kiểm tra responsive.

## Còn lại trước khi nộp T2

- [ ] Merge PR #4 vào `main`.
- [ ] Tập demo: đăng nhập admin → danh mục (tìm, đăng ký, sửa, xóa) → đăng xuất → trang mua hàng (tìm, lọc, sắp xếp) → đăng nhập user → thử vào trang admin bị chặn.

## Ghi chú

- Gửi email thật chưa cấu hình; T2 chưa yêu cầu email, nhưng là mục bắt buộc ở T4.
- Starter announcement cần bảng `announcements` không thuộc tám bảng của No6; endpoint này chỉ dùng trong môi trường thử nghiệm cô lập.
