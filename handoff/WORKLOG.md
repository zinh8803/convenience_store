Đã sửa bốn lỗi nghiệm thu. Bộ Acceptance đạt 4 test, 31 assertions và được đưa vào phpunit.xml. Đang mở rộng Phase 1.

# Review PR #1

Bổ sung 4 test hồi quy cookie, mobile, quyền chi nhánh và trả hàng. Cả 4 đạt (34 assertions) với SQLite in-memory qua php -d extension=pdo_sqlite vendor/bin/phpunit --filter ReviewTest trong api/.

API đạt 11 test, 585 assertions trên SQLite.

# Review PR #2

Web đạt lint, typecheck, 3 test Node và build với Node 22.22.3.

## Kho ảnh dùng chung

Migration dữ liệu cũ, API upload và tái sử dụng ảnh. 16 test API đạt với 660 assertions trên SQLite, gồm 5 test ảnh. MySQL 8.0.30 tạm đã chạy migrate, rollback một bước và migrate lại thành công. Không thay đổi store_data.

## Sửa review PR #4
Tái hiện cả ba lỗi trên bản cũ. Bổ sung 4 test hồi quy, gồm dừng rollback trước khi sửa schema nếu mất ảnh. PHPUnit đạt 20 test, 713 assertions với SQLite in-memory. MySQL 8.0.30 tạm xác nhận hai tiến trình chỉ tạo một liên kết cho mỗi phạm vi (ảnh chung và SKU), rollback giữ đúng SHA-256 và migrate lại thành công. Không dùng store_data.

## Tích hợp Web trên codex/full-feature-test

Đã bỏ dữ liệu mẫu, tích hợp cookie, CSRF, phân quyền, danh mục theo chi nhánh, giỏ, địa chỉ, đơn, trả hàng, CMS và quản trị. Laravel kiểm tra tổng tiền mà khách xác nhận trước khi tạo đơn. Đã thêm test hồi quy cookie, giỏ, báo giá, thay đổi tổng, tạo đơn, lịch sử và hủy đơn.

Web đạt pnpm lint, typecheck, test (3 test) và build. PHPUnit đạt 21 test, 737 assertions. Kiểm tra trên Edge qua Laravel với SQLite riêng gồm đăng ký, đăng nhập, địa chỉ, giao tận nơi, hủy, đặt lại tại quầy, xác nhận, hoàn tất, gửi và duyệt trả, đăng bài, bình luận, kiểm duyệt, nhập kho, giá, tạo chi nhánh, khuyến mãi, từ chối mã sai, áp mã hợp lệ và điều chỉnh điểm. Không ghi dữ liệu nghiệp vụ thử vào store_data.
Edge xác nhận lưu cấu hình, chuyển chi nhánh và trở lại giỏ cũ. Đã dừng Laravel kiểm thử cổng 8001. Proxy Web 5173 tới API 8000 trả health ok và danh sách chi nhánh trống.

## Dữ liệu mẫu MySQL

Đã chạy StoreSampleSeeder trên store_data theo yêu cầu mới. Tạo tài khoản, địa chỉ, điểm, 3 chi nhánh, 5 nhóm, 14 SKU, phiếu nhập, 42 số dư kho, 2 đơn, CMS và FRESH10. Chạy lần hai không nhân đôi. Edge hiển thị 14/14 ảnh và hai tài khoản đều đăng nhập, xem đúng hai đơn và đăng xuất thành công.

## Kiểm thử CMS và bán hàng

Đã đối chiếu Phase 1, thử trên Edge với MySQL và SQLite cô lập, thêm 3 test tích hợp và 4 ca nghiệm thu. Web qua lint, typecheck, 3 test và build. PHPUnit mặc định đạt 24 test, 797 assertions. Bốn ca nghiệm thu riêng đều phát hiện lỗi qua hai lần chạy. Xem [chi tiết](CMS_COMMERCE_QA.md).

## Bổ sung và kiểm thử Phase 1

- [x] Thêm migration 000017 và 000018, quản trị CMS, banner, phiên bản, trang tĩnh và kiểm duyệt.
- [x] Mở rộng danh mục, vùng và giờ nhận đơn, tồn theo lô, mã giảm, điểm, thanh toán local, giao nhận, trả hàng và tác vụ nền.
- [x] Kiểm tra đơn 74.000₫, hoàn 24.000₫, mốc 13 giờ, tranh món cuối, timeout và thu muộn. PHPUnit 36 test với 998 assertions. Web đạt lint, typecheck, 4 test và build. Edge kiểm tra mua hàng và 20 mục Admin.
- [ ] Hoàn tất các tiêu chí còn mở trong handoff/CMS_COMMERCE_QA.md, gồm sandbox, OTP ngoài local và nghiệm thu theo vai trò.

## Admin, hiệu năng Web và kiểm thử API

- [x] Thiết kế lại dashboard quản trị, điều hướng, lọc và danh sách thu gọn. Kiểm tra Edge desktop và mobile.
- [x] Tải riêng Admin, giảm gọi API và truy vấn danh mục, đóng gói font local. Web đạt lint, typecheck, 4 test và build.
- [x] Kiểm thử quyền, phiên, CSRF, giới hạn đăng nhập và danh mục. PHPUnit đạt 41 test, 1.113 assertions. Xem handoff/UI_API_QA.md.

## Kiểm thử 20 mục Admin

Sửa kiểm tra mã trùng, trạng thái thương hiệu, lịch banner, liên kết CMS, kiểm kê, cảnh báo lô, hiệu lực phân công và kiểm tra quyền theo chi nhánh. Web giữ lựa chọn khi sửa, giới hạn menu và thao tác theo quyền, hiển thị kết quả đối soát. Edge đã thử cả 20 mục. SQLite đạt 52 ca với 1.496 assertions, MySQL riêng đạt lại 11 ca mới với 383 assertions. Web đạt lint, typecheck, 4 test và build. Xem [ma trận thao tác và giới hạn](ADMIN_20_QA.md).

## Hoàn thiện bốn danh mục và quyền chi nhánh

Đã bổ sung PATCH và DELETE, chặn xóa bản ghi đang dùng, ngăn vòng lặp ngành hàng và kiểm tra mã cũ viết hoa. Đã tách phạm vi từng quyền, kiểm tra kho và đơn hàng liên quan, lọc theo chi nhánh trên Admin. Edge đã thử 20 mục và quyền trên trang tồn kho. SQLite đạt 55 ca với 1.859 assertions, 14 ca Admin đạt trên MySQL riêng. Web đạt lint, typecheck, 4 test và build. [Ma trận kiểm thử và mã quyền](ADMIN_20_QA.md).

## Tài khoản kiểm thử chi nhánh

BranchStaffSeeder đã tạo 30 tài khoản đơn chi nhánh, 2 tài khoản liên chi nhánh và 34 phân công. Xác minh đăng nhập web và quyền trên MySQL local, đăng xuất từng phiên. 29 ca đạt ngay, 3 ca chỉ đọc đạt khi sửa số quyền kỳ vọng từ 11 thành 10 trong bước xác minh. PHPUnit đạt 56 ca, 1.872 assertions. Xem [hướng dẫn](BRANCH_STAFF.md).

## Điều chuyển kho liên chi nhánh

Đã thêm giao diện Admin, quyền theo kho gửi và kho nhận, giao dịch cập nhật tồn cùng chứng từ và mẫu cho 3 chi nhánh. Sửa kiểm tra khả dụng theo lô và kiểu số tiền tổng hợp khi chạy trên MySQL. SQLite đạt 59 ca, 2.155 assertions. MySQL riêng đạt 3 ca mới với 275 assertions. Xác minh 32 tài khoản qua API web và luồng chính trên Edge. Web đạt lint, typecheck, 4 test và build. [Báo cáo điều chuyển](TRANSFER_QA.md).

## Nhận một phần và đối chiếu thiếu hàng

Thêm lịch sử từng đợt và quyền xử lý ở kho gửi. Sáu phiếu thử chỉ được tạo ở môi trường testing. Migration 000019 đã áp dụng trên store_data, giữ 9 phiếu và số dư cũ. SQLite đạt 62 ca với 2.351 assertions, MySQL riêng đạt 3 ca với 194 assertions. Web đạt lint, typecheck, 4 test và build. Đã thử Edge và xác minh 32 tài khoản qua API. [Chi tiết](RECEIPT_QA.md).

## Đối chiếu nhiều phương án theo SKU và lô

Migration 000020 và giao diện phân bổ đã hoàn tất. Giữ nguyên 9 phiếu và 45 dòng số dư trên store_data. Ba phiếu thử mới chỉ nạp ở môi trường testing. API đạt 64 ca, 2.531 assertions, hai ca phân bổ đạt 180 assertions trên MySQL riêng. Edge kiểm tra nhận tiếp, trả kho, chốt mất, lịch sử và cách xử lý cả phiếu cũ. Xác minh 32 tài khoản qua API web. Web đạt lint, typecheck, 4 test và build. [Hướng dẫn](SPLIT_QA.md).

## Kiểm thử hai web Phase 1

Bổ sung duyệt bài, SKU, giá, hỗ trợ, đóng gói, giao hàng, đối soát, bằng chứng, phục hồi đơn và CSV. Laravel 70 ca với 2.632 kiểm tra, MySQL riêng 6 ca với 66 kiểm tra, phục hồi 104 bảng, web đạt lint, typecheck, 4 test và build. Xác minh 32 tài khoản trên store_data. [Báo cáo](PHASE_ONE_WEB_QA.md).

## Hồi quy MySQL và Edge

Hai lượt kiểm tra 32 tài khoản đạt 2.862 yêu cầu. Sáu vòng tranh lượt mã đúng. Thử dừng và khôi phục worker không lặp 47 thông báo. Laravel 72 ca, 2.673 kiểm tra. MySQL riêng 8 ca, 101 kiểm tra. Web qua lint, typecheck, 4 test và build. [Chi tiết](PHASE_ONE_MYSQL.md).

## Review PR #5

Tái hiện bốn lỗi trên 4b7c651 rồi bổ sung PrFiveRegressionTest. Laravel đạt 76 ca, 2.710 kiểm tra. Bốn ca mới đạt 37 kiểm tra trên MySQL riêng. Edge dùng hai phiên cùng gửi đơn với một khóa và nhận cùng ID. Giao diện chặn trả nửa sản phẩm nguyên chiếc và trả một sản phẩm thành công. Web qua lint, typecheck, 5 test và build. Pint đạt trên các tệp đã sửa.
