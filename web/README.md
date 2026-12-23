# FreshMart Web

React và Vite dùng Laravel tại `/api/v1`. Dữ liệu giao dịch nằm trong cơ sở dữ liệu cấu hình tại `api/.env`. Trình duyệt chỉ ghi nhớ mã chi nhánh đã chọn. Web không đọc lại bộ dữ liệu demo cũ.

## Chạy trên máy

Trong thư mục `api`, kiểm tra kết nối MySQL và chạy `php artisan migrate:status`. Khởi động Laravel bằng `php artisan serve --host=127.0.0.1 --port=8000`.

Trong thư mục `web`, chạy `pnpm install` nếu thiếu phụ thuộc, sau đó chạy `pnpm dev`. Mở http://127.0.0.1:5173 và để trống `VITE_API_BASE_URL`. Vite chuyển tiếp `/api` và `/sanctum` đến Laravel để trình duyệt dùng được cookie phiên và CSRF. Khi triển khai bản build, máy chủ Web cần chuyển tiếp hai đường dẫn này trên cùng tên miền.

## Dữ liệu và quyền

- Cửa hàng chỉ hiển thị chi nhánh đang hoạt động. SKU cần sản phẩm và biến thể hoạt động, liên kết mở bán tại chi nhánh và tồn khả dụng trong kho cho phép bán.
- Khách đăng nhập trước khi thêm hàng. Mỗi chi nhánh dùng giỏ riêng. API tính phí giao, mã giảm giá và tổng tiền. Khi giá thay đổi, khách cần kiểm tra lại báo giá.
- Tài khoản đăng ký trên Web là khách hàng. Truy cập `/admin` bằng nhân viên đã được phân quyền trong Laravel. Quyền thực tế được kiểm tra cho từng yêu cầu tại máy chủ.
- Web hỗ trợ ghi chú dòng hàng, COD, ghi nhận chuyển khoản và giả lập thanh toán local. OTP đổi điểm hiển thị trong môi trường local/testing. Không dùng giả lập để xác nhận giao dịch thực.
- Trong api, chạy `php artisan migrate` và mở riêng `php artisan schedule:work` để xử lý đơn quá hạn, thông báo mỗi phút và tính hạng hàng ngày. Có thể chạy một lượt bằng `php artisan store:process` hoặc `php artisan store:tiers`.
- Admin cấu hình giờ nhận đơn, ngày nghỉ, vùng giao tại chi nhánh. Khi dùng bán kính cần tọa độ chi nhánh và địa chỉ khách. Khuyến mãi SKU và phí giao đang hoạt động chưa gắn mã được áp dụng tự động. Cả hai chương trình phải cho phép cộng dồn để ghép giảm theo SKU và mã giảm đơn.
- Nhân viên giao hàng cần phân công đang hoạt động với vai trò `shipper` tại đúng chi nhánh. Đơn giao cần ảnh bằng chứng. Xem [báo cáo kiểm thử](../handoff/CMS_COMMERCE_QA.md).
- Khi cơ sở dữ liệu trống, Web hiển thị trạng thái trống. Không chạy seed hoặc đặt đơn thử trên dữ liệu kinh doanh.

## Kiểm tra

Chạy `pnpm lint`, `pnpm typecheck`, `pnpm test`, `pnpm build` trong `web`. Trong `api`, chạy `php -d extension=pdo_sqlite vendor/bin/phpunit` nếu PHP trên Windows chưa bật SQLite. Kiểm thử `test_storefront_cookie_cart_quote_checkout_history_and_cancel` sử dụng SQLite trong bộ nhớ.

## Nạp dữ liệu mẫu

Với cơ sở dữ liệu local riêng, chạy `php artisan db:seed --class=StoreSampleSeeder` trong `api`. Lần đầu lệnh in mật khẩu ngẫu nhiên cho admin@freshmart.test và khach@freshmart.test. Chạy lại khi đã có tài khoản quản trị mẫu sẽ giữ nguyên dữ liệu. Mã FRESH10 giảm 10% tối đa 30.000 đồng. Ảnh minh họa nằm tại `web/public/sample`.
