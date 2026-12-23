# Tích hợp Web và Laravel trên codex/full-feature-test

Đã sửa 4 lỗi nghiệm thu và đưa Acceptance vào PHPUnit mặc định. API đạt 64 test, 2.531 assertions. [Phân bổ theo SKU và lô](SPLIT_QA.md) đã được kiểm tra trên ba tuyến chi nhánh. Đã bổ sung [nhận hàng nhiều đợt và xử lý thiếu](RECEIPT_QA.md), thử trên dữ liệu riêng và giữ API Laravel dùng store_data. Đã thêm [điều chuyển kho và dữ liệu mẫu](TRANSFER_QA.md), xác minh 32/32 tài khoản qua API web và thử xuất, nhận bằng hai quản lý trên Edge. MySQL local đã có 32 [tài khoản mẫu theo chi nhánh](BRANCH_STAFF.md), 11 vai trò chi nhánh và 34 phân công. Đã hoàn tất thêm, sửa, xóa bốn danh mục và phân quyền kho, thanh toán, doanh thu theo từng chi nhánh. Đã kiểm thử [20 mục Admin](ADMIN_20_QA.md) trên Edge và phân quyền 3 chi nhánh qua API. 14 ca Admin cũng đạt trên MySQL riêng. Admin có dashboard, menu theo nhóm và bộ lọc. Web tải riêng mã Admin và dữ liệu từng trang. Xem [kiểm thử giao diện và bảo mật](UI_API_QA.md). Web đạt lint, typecheck, 4 test và build. [Báo cáo QA](CMS_COMMERCE_QA.md) ghi phạm vi thực tế và phần chờ nghiệm thu Phase 1.

MySQL store_data ở 127.0.0.1:3307 đã áp dụng đến migration 000020. Dữ liệu gốc của StoreSampleSeeder gồm 3 chi nhánh, 14 SKU, 42 số dư kho, 2 đơn, 3 bài, 1 banner và mã FRESH10. Sau khi nạp dữ liệu nghiệp vụ, MySQL local có 15 đơn, 9 phiếu điều chuyển, 3 lô và 3 phiếu kiểm kê. Web 5173 dùng /api/v1 qua proxy tới Laravel 8000, đăng nhập cookie và CSRF. Xem web/README.md để chạy scheduler. Đã dừng máy chủ SQLite 8001 và dọn schema MySQL tạm sau kiểm thử tranh món cuối.

Tiếp theo cần kiểm chứng sandbox thanh toán và chữ ký webhook, OTP ngoài local, thử E2E theo vai trò và các tiêu chí còn mở trong báo cáo. Chưa phát hành.

## Lịch sử trước tích hợp

# PR #1 · API

Web dùng cookie và CSRF. Mobile dùng Bearer token 15 phút. Quyền theo tên route, chain_admin có quyền toàn chuỗi. Vai trò chi nhánh chỉ được cấp admin.orders.index, admin.orders.show và admin.orders.status. Cần kiểm tra tranh chấp giao dịch trên MySQL.

# PR #2 · Web

Web demo dùng dữ liệu mẫu. Chỉ kiểm tra health của API. Chưa chạy E2E giữa hai nhánh.

## Kho ảnh API

Đã triển khai resources và resource_links cho sản phẩm, SKU, bài viết và banner. Xem api/IMAGE_LIBRARY.md. Migration 000016 chưa áp dụng trên store_data vì 127.0.0.1:3307 từ chối kết nối.

## PR #4
Đã sửa ảnh chi tiết SKU, gắn ảnh lặp và rollback ảnh upload. Xem api/IMAGE_LIBRARY.md để giữ thư mục public/catalog-images khi hạ phiên bản.

## Rà soát CMS và thương mại điện tử Phase 1

Đã áp dụng migration 000021 và cập nhật quyền quản lý mẫu. Web local dùng Laravel và MySQL store_data. Còn kiểm thử cạnh tranh trên MySQL, worker và tích hợp ngoài trước khi duyệt phát hành. [Báo cáo](PHASE_ONE_WEB_QA.md).

## Nghiệm thu Edge và MySQL

Đã xử lý tranh mã, kiểm kê theo lô, vòng đời khuyến mãi và mã. Thử gián đoạn worker và quyền ở 3 chi nhánh. Đã dọn QA và xác minh store_data. Chờ tích hợp bên ngoài theo P1-12. [Chi tiết](PHASE_ONE_MYSQL.md).

## PR #5 vào dev

Đã sửa bốn lỗi về hạn lô theo múi giờ chi nhánh, số lượng trả theo đơn vị, cổng thanh toán chưa hỗ trợ và khóa chống tạo đơn trùng. Không có migration mới. Đã dọn MySQL thử và kiểm tra lại store_data.
