# Giao diện và kiểm thử API

Xem thêm [kết quả kiểm thử 20 mục Admin mới nhất](ADMIN_20_QA.md).

Nhánh `codex/full-feature-test`. Tham khảo [shadcn/ui](https://ui.shadcn.com/examples/dashboard), [Tabler](https://tabler.io/admin-template) cho thanh bên, chỉ số và danh sách. Tham khảo [Shopify Local](https://themes.shopify.com/themes/local/presets/local) cho cửa hàng, [web.dev](https://web.dev/articles/optimize-inp) cho độ phản hồi và [OWASP](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) cho kiểm soát truy cập.

## Giao diện

Admin dùng thanh bên theo nhóm, tìm chức năng, bộ lọc chi nhánh và thời gian, biểu đồ và liên kết tới từng đơn. Giá trị hoàn tất là tổng đơn có trạng thái completed trước khi trừ hoàn tiền. Biểu đồ chi nhánh tính cả đơn chưa hoàn tất, loại đơn đã hủy. Chi nhánh hiển thị theo tên trong dữ liệu đơn được phép xem. Các danh sách dài hiển thị 15 bản ghi mỗi lượt, API vẫn tải hết các trang để tìm kiếm và tổng hợp.

Web dùng font Be Vietnam Pro đóng gói local. Danh mục giá, tồn thông thường truy vấn theo lô SKU. SKU quản lý hạn dùng vẫn dùng quy tắc FEFO riêng. Tách mã Admin, tải dữ liệu phiên, địa chỉ, đơn và tin theo trang. File JS chính sau build 314,08 kB, nén gzip 94,47 kB. Admin riêng 45,55 kB, gzip 14,64 kB.

## Kiểm thử

- Tại web chạy `pnpm lint && pnpm typecheck && pnpm test && pnpm build`. Đạt đủ, gồm 4 test. Git diff --check sạch.
- Tại api chạy `php -d extension=pdo_sqlite vendor/bin/phpunit`. Đạt 41 test, 1.113 assertions. [Bộ mới](../api/tests/Feature/StoreAccessTest.php) có 5 test, 115 assertions về quyền khách, quản trị, cô lập tài khoản, thu hồi, hết hạn, khóa tài khoản, ẩn SKU đã tắt, giá và tồn khớp giữa danh sách và chi tiết, giới hạn truy vấn và giới hạn đăng nhập. HTTP thực trên Laravel 8001 trả 419 khi thiếu CSRF ở web/login.
- Giới hạn đăng nhập dùng chung web và mobile, 10 yêu cầu/phút cho một định danh trên cùng IP và 60/phút cho một IP. Áp dụng cả lần thành công. Phản hồi 429 giữ Retry-After. Đăng ký giới hạn 10/phút, refresh 60/phút. Dữ liệu qua ApiSession gửi no-store. Đây là kiểm thử hồi quy phòng vệ local, chưa đánh giá cấu hình production hoặc thực hiện kiểm toán độc lập.
- Edge 1280×720 và 390×844. Đọc 14 SKU và bài trên MySQL qua API 8000. Thao tác ghi chạy trên SQLite 8001 riêng. Đăng ký, địa chỉ, bình luận, đặt và hủy đơn 36.500₫, chặn khách vào Admin, mở 20 mục, tạo và đọc trang tĩnh. Xác nhận lọc chi nhánh, mở đơn từ dashboard, mở thao tác SKU, tìm menu trên điện thoại. Không tràn ngang toàn trang trên các màn hình đo.
- Từ lúc điều hướng đến khi thấy banner trang chủ hoặc chỉ số Admin trên Edge local với Vite, trước sửa lần lượt khoảng 3,00 và 2,68 giây, lượt đo cuối 1,80 và 1,70 giây. Dùng dữ liệu thử và máy chủ PHP local, thời gian có thể dao động. Đếm đúng đường dẫn /api/v1 ở lần cuối được 4 yêu cầu trang chủ khách, 3 yêu cầu Admin, 6 yêu cầu danh mục khi đăng nhập. Số đếm sơ bộ ban đầu dùng chuỗi /api/ nên tính cả module mã nguồn Vite. Chưa đo Core Web Vitals production.
