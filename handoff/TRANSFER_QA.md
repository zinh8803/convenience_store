# Điều chuyển kho và vận hành ba chi nhánh

[Đăng nhập](http://127.0.0.1:5173/tai-khoan) → [Hàng hóa · Điều chuyển kho](http://127.0.0.1:5173/admin/transfers). Xem [tài khoản theo vai trò](BRANCH_STAFF.md). Email và mật khẩu local lưu ở `api/storage/app/branch-qa.md`.

## Thử ngay

1. Dùng `chuyenkho@freshmart.test` để tạo phiếu từ Bến Nghé đến Thảo Điền. Thêm SKU, chọn lô nếu hàng có quản lý lô. Tồn khả dụng đã trừ hàng giữ cho đơn. Lưu nháp chưa làm thay đổi tồn.
2. Dùng `quanly.fm01@freshmart.test` để mở mã vừa tạo hoặc `QA-FM01-DRAFT`. Xác nhận xuất để trừ kho gửi. Phiếu chuyển sang Đang chuyển. Hủy chỉ áp dụng khi còn nháp.
3. Dùng `quanly.fm02@freshmart.test` xác nhận nhận hàng trên phiếu vừa xuất hoặc `QA-FM01-SENT`. Kiểm tra mục Giá bán và tồn kho. Mỗi lần xuất và nhận có chứng từ liên kết tới phiếu và dòng hàng.
4. Dùng `xem.fm01@freshmart.test` để đối chiếu chế độ chỉ đọc. `quanly.fm03@freshmart.test` không xem được phiếu giữa FM01 và FM02. Nhân viên kho chỉ làm nhập và kiểm kê, không tự điều chuyển.
5. Thử `kiemnhiem@freshmart.test` với quyền quản lý ở FM01 và chỉ đọc ở FM02. Tài khoản có thể xuất từ FM01, không được xác nhận nhận ở FM02 hay tự lập phiếu giữa hai nơi.

## Quyền và quy tắc

| Mã quyền sau admin.inventory.transfers. | Phạm vi |
|---|---|
| index | Xem phiếu có kho gửi hoặc kho nhận thuộc chi nhánh được cấp quyền. Chi nhánh đối tác hiện trên chính phiếu, không cấp quyền xem tồn đối tác |
| store | Lập phiếu khi có quyền ở cả hai chi nhánh. Giao diện dùng thêm admin.inventory.balances để đọc số khả dụng |
| dispatch | Xác nhận xuất ở kho gửi |
| receive | Xác nhận nhận ở kho đích |
| cancel | Hủy nháp ở kho gửi |

Có thể [nhận nhiều đợt, báo thiếu và đối chiếu](RECEIPT_QA.md). Kho gửi và kho nhận phải thuộc hai chi nhánh khác nhau. Quyền được kiểm tra lại ở API, phiếu được khóa khi đổi trạng thái. Không ghi trực tiếp chứng từ transfer_in hoặc transfer_out qua API chứng từ thông thường.

## Dữ liệu đã thêm vào store_data local

- 9 phiếu theo ba tuyến FM01 → FM02, FM02 → FM03, FM03 → FM01. Mỗi tuyến có một nháp, một đang chuyển và một đã nhận. Hàng đã xuất khỏi nguồn và chưa nhận ở đích vẫn đang trên đường.
- 12 đơn mới. Mỗi chi nhánh có một đơn hoàn tất, một đơn hủy chờ hoàn, một đơn tại quầy chờ xử lý và một đơn COD đã phân công shipper. Có một sự kiện thanh toán và một phiếu kiểm kê chờ duyệt ở mỗi nơi.
- SKU kho QA-LOT dùng riêng cho lô sữa mẫu. Có 3 lô hạn dùng từ 4 đến 6 ngày kể từ lúc nạp. Các đơn, phiếu và lô là dữ liệu thực trong database local, có ảnh hưởng tới tồn và báo cáo. Hạn giữ đơn và hạn dùng thay đổi theo thời gian.
- Khi cài mới, chạy StoreSampleSeeder, BranchStaffSeeder rồi BranchOperationsSeeder từ thư mục api bằng php artisan db:seed --class=TênSeeder. Không chạy migrate:fresh trên dữ liệu đang dùng. Seeder vận hành bỏ qua lần nạp lại khi thấy QA-FM01-DRAFT.

## Kiểm thử

- MySQL local qua web, 32/32 tài khoản đăng nhập, truy cập trang nghiệp vụ qua API, đối chiếu quyền điều chuyển và chặn truy cập quản lý vai trò, sau đó đăng xuất.
- Edge với Laravel và SQLite tách riêng, thử tạo phiếu hai dòng có lô, tìm mã, xuất và nhận bằng tài khoản khác nhau, quyền chỉ đọc, từ chối nhân viên kho, hủy nháp. Kiểm tra ở 1360 và 390 px.
- [BranchOperationsTest](../api/tests/Feature/BranchOperationsTest.php) kiểm tra các vai trò tại cả ba nơi. Có kiểm tra lập và duyệt kiểm kê, nhập hàng, ghi nhận tiền, đối soát, hoàn tiền, xử lý đơn, giao COD kèm bằng chứng và báo cáo. Bao gồm sai kho, lô, số lẻ, trùng dòng, thiếu hàng, giữ hàng, lặp thao tác, hủy và bảo toàn tồn. [BranchStaffTest](../api/tests/Feature/BranchStaffTest.php) kiểm tra riêng tài khoản kiêm nhiệm và chuyển kho.
- Từ api, chạy `php -d extension=pdo_sqlite vendor/bin/phpunit`. Từ web, chạy `pnpm lint && pnpm typecheck && pnpm test && pnpm build`. Các ca thay đổi trạng thái dùng dữ liệu thử riêng.
- SQLite đạt 59 ca, 2.155 assertions. MySQL riêng chạy lại 3 ca BranchOperationsTest đạt 275 assertions. Web đạt lint, typecheck, 4 test và build.\n