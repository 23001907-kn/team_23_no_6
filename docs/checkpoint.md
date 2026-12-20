# Checkpoint T2

Cập nhật ngày 21/12/2026. Phân công: [docs/phan-cong.md](phan-cong.md).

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
| Ngô Việt Hoàng (B) | No2 Danh mục > tìm kiếm, No3 Danh mục > Đăng ký (kèm No4 Sửa) | Xong, chờ merge (PR #4) |
| Ngô Việt Hoàng (C) | No15 Mua hàng > xem và tìm sản phẩm mẫu | Xong, chờ merge (PR #4) |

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
- [ ] Báo giảng viên việc thành viên B rời nhóm và cách chia phần B (Hoàng: No2–No4, No8; Nam: No5–No7).

## Ghi chú

- Gửi email thật chưa cấu hình; T2 chưa yêu cầu email, nhưng là mục bắt buộc ở T4.
- Starter announcement cần bảng `announcements` không thuộc tám bảng của No6; endpoint này chỉ dùng trong môi trường thử nghiệm cô lập.
