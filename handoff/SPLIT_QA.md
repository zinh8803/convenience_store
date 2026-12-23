# Phân bổ hàng thiếu theo SKU và lô

1. Kho nhận báo thiếu trong [Điều chuyển kho](http://127.0.0.1:5173/admin/transfers). Mở phiếu Chờ xử lý thiếu bằng tài khoản quản lý kho gửi. Người báo thiếu không được tự duyệt.
2. Chọn **Chia theo SKU và lô**. Mỗi dòng cần đối chiếu có ba ô Nhận tiếp, Trả kho gửi, Thất thoát. Để trống tương đương 0. Nút phân bổ nhanh điền toàn bộ số thiếu của một dòng vào một ô và xóa hai ô khác.
3. Đối chiếu từng dòng và ghi căn cứ xử lý. Hệ thống chỉ cho lưu khi tổng ba ô đúng bằng phần chưa xử lý của dòng đó. Xác nhận một lần cho toàn bộ phiếu.
4. Kho gửi chỉ nhận lại hàng đã được kiểm đếm trả về. Phần thất thoát đã xuất trước đó nên không trừ lần thứ hai. Kho nhận chỉ được nhận thêm phần Nhận tiếp. Khi chưa còn dòng nào chờ nhận, phiếu có cả hàng trả và hàng mất hiển thị Đã đối chiếu.

Ví dụ phiếu thử QA-FM01-SPLIT

| Dòng hàng | Thiếu | Nhận tiếp | Trả kho | Thất thoát |
|---|---:|---:|---:|---:|
| FM-007 | 6 | 3 | 2 | 1 |
| QA-LOT · QA-FM01-MILK | 4 | 0 | 4 | 0 |
| QA-LOT · QA-FM01-SECOND | 3 | 0 | 0 | 3 |

Sau đối chiếu, kho đích chỉ còn nhận thêm 3 sản phẩm FM-007. Hai lô cùng SKU được xử lý độc lập. Nếu tiếp tục thiếu, báo thiếu lần nữa trên phần còn lại. Lịch sử và số lượng lũy kế của từng dòng vẫn được giữ.

## Kiểm thử và vận hành

- Quyền xử lý vẫn là `admin.inventory.transfers.resolve` tại kho gửi. Các phương án áp dụng toàn phiếu cũ vẫn sử dụng được. API nhận `decision=split`, phiên bản phiếu, ghi chú và danh sách gồm item_id, resume_qty, returned_qty, lost_qty cho từng dòng còn thiếu. Dùng mã dòng để phân biệt các lô cùng SKU.
- [TransferSplitSeeder](../api/database/seeders/TransferSplitSeeder.php) chỉ chạy khi APP_ENV là testing, sau StoreSampleSeeder, BranchStaffSeeder và BranchOperationsSeeder. Ba tuyến FM01 → FM02, FM02 → FM03, FM03 → FM01 có một phiếu thử mỗi tuyến. Các phiếu này không được nạp vào store_data.
- [TransferSplitTest](../api/tests/Feature/TransferSplitTest.php) kiểm tra quyền của 11 vai trò, phân bổ nhiều SKU và lô, gửi lại yêu cầu, dữ liệu thiếu hoặc sai, hoàn tác toàn phiếu, điều chỉnh tồn và đối chiếu nhiều lần. Chạy từ api bằng `php -d extension=pdo_sqlite vendor/bin/phpunit --filter TransferSplitTest`.
- Edge kiểm tra trên giao diện điện thoại và desktop, từ phân bổ, nhận nốt, xem lịch sử bằng tài khoản chỉ đọc đến các cách xử lý toàn phiếu cũ.
- Migration 000020 thêm returned_qty và lost_qty trên từng dòng hàng. Web dùng Laravel với MySQL store_data hiện tại. Dữ liệu cũ bao gồm các phiếu mẫu đã có trước đợt này.
- SQLite đạt 64 ca với 2.531 assertions. Hai ca mới đạt 180 assertions trên MySQL riêng. Xác minh 32 tài khoản qua API web trên store_data. Web đạt lint, kiểm tra kiểu, 4 test và build.\n