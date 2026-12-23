# Nhận hàng nhiều đợt và xử lý chênh lệch

Mở [Điều chuyển kho](http://127.0.0.1:5173/admin/transfers). Dùng [tài khoản theo chi nhánh](BRANCH_STAFF.md).

## Kho nhận

1. Chọn phiếu Đang chuyển hoặc Nhận một phần. Nhập số lượng vừa kiểm đếm từng SKU và lô, không nhập tổng lũy kế. Dòng để trống được tính là 0. Có thể dùng Điền đủ số còn lại.
2. Nếu hàng còn đang đi, bấm Nhận một phần. Chỉ số thực nhận tăng tồn tại đích. Kho gửi đã trừ hàng khi xuất. Các lần nhận tiếp theo dùng cùng mã phiếu.
3. Nếu xác định thiếu, chọn Báo thiếu và ghi lý do. Có thể báo thiếu toàn bộ ngay cả khi chưa nhận được hàng. Phiếu tạm dừng nhận trong lúc đối chiếu.

## Kho gửi

Quyền `admin.inventory.transfers.resolve` thuộc quản lý kho gửi trong bộ vai trò mẫu. Người báo thiếu không tự xử lý, kể cả khi có quyền tại hai nơi. Tài khoản điều chuyển mẫu vẫn có thể nhận và báo thiếu ở nơi được phân công nhưng không chốt chênh lệch.

| Cách xử lý | Ảnh hưởng |
|---|---|
| Cho nhận tiếp | Mở lại phiếu, không tự nhập kho. Bên nhận kiểm đếm và ghi đợt tiếp theo |
| Hàng đã về kho gửi | Cộng phần thiếu vào kho gửi theo từng SKU và lô sau khi xác nhận đã kiểm đếm hàng trả về |
| Xác nhận thất thoát | Đóng phiếu, ghi phần mất vào lịch sử, không trừ tồn kho gửi lần thứ hai |

Có thể áp dụng một quyết định cho cả phiếu hoặc [chia phần thiếu theo SKU và lô](SPLIT_QA.md) trong một lần đối chiếu. Lịch sử ghi người thao tác, thời gian, lý do, số lượng và chứng từ nếu có biến động tồn. Phiếu đã nhận trước migration không có lịch sử chi tiết từng đợt.

## Dữ liệu và kiểm thử

API dùng MySQL local `store_data`. Migration 000019 thêm bảng stock_transfer_events. So sánh trước và sau cập nhật xác nhận 9 phiếu, 45 dòng số dư và số dư theo lô không đổi, tổng số đơn không đổi. Không tạo giao dịch nhận hàng thử trên database này. Dữ liệu mẫu đã có trước đó vẫn được giữ lại.

[TransferReceiptSeeder](../api/database/seeders/TransferReceiptSeeder.php) dành riêng cho kiểm thử. Sau StoreSampleSeeder, BranchStaffSeeder và BranchOperationsSeeder, tạo 6 phiếu có mã QA-FM01/02/03 với hậu tố PART và SHORT. Mỗi phiếu xuất 5, nhận 2, còn 3. Các tuyến FM01 → FM02, FM02 → FM03 và FM03 → FM01.

- [TransferReceiptTest](../api/tests/Feature/TransferReceiptTest.php) kiểm tra nhận nhiều đợt, báo thiếu, thu hồi hàng về kho gửi, thất thoát, kiểm tra phiên bản phiếu, phân quyền theo hai đầu kho, dòng trùng, sai lô, số lượng không hợp lệ, nhiều SKU, hoàn tác khi một dòng lỗi và chặn tự xử lý. Chạy lại trong api bằng `php -d extension=pdo_sqlite vendor/bin/phpunit --filter TransferReceiptTest`.
- SQLite đạt 62 ca với 2.351 assertions. MySQL riêng chạy lại 3 ca TransferReceiptTest đạt 194 assertions. Bộ kiểm thử đầy đủ gồm các luồng kho, đơn hàng, thanh toán, hoàn tiền, giao hàng và báo cáo theo vai trò.
- Edge trên dữ liệu tách biệt đã thử nhận đợt tiếp, báo thiếu, mở lại, nhận đủ, trả hàng, chốt thất thoát và xem lịch sử với quyền chỉ đọc. Phiếu có một lượt nhận từ seeder nên sau bốn thao tác mới lịch sử có năm sự kiện.
- Đăng nhập qua API web trên store_data đạt 32/32 tài khoản, kiểm tra quyền xử lý chênh lệch, quyền xem phiếu, giới hạn chi nhánh và đăng xuất. Web đạt lint, typecheck, 4 test và build.
