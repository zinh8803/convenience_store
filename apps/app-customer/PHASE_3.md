# FreshMart · App khách hàng

## Chạy local

1. Chạy Laravel trên 127.0.0.1 cổng 8000. Migration 000023 thêm bảng tùy chọn thông báo. Giữ nguyên dữ liệu hiện có, không cần seed lại.
2. Chạy Vite của web ở cổng 5173 để phục vụ ảnh /sample/.
3. Trong apps/app-customer chạy `pnpm install --frozen-lockfile`, sau đó `pnpm web`. Mở http://127.0.0.1:8082/. Metro chuyển các yêu cầu /api/v1 đến Laravel. Khi triển khai bản web tĩnh cần cấu hình proxy tương ứng và chuyển các đường dẫn app về index.html.
4. Trên thiết bị, đặt EXPO_PUBLIC_API_URL và EXPO_PUBLIC_STOREFRONT_URL thành các origin HTTPS mà thiết bị truy cập được, bỏ phần /api/v1. Dùng development build để thử push và scheme freshmart. Địa chỉ loopback trên điện thoại trỏ về chính điện thoại.

## Luồng nghiệm thu

- Đăng nhập qua /auth/customer/login. App dùng audience customer_mobile. Chỉ giữ access token trong bộ nhớ. Bản native lưu refresh token và khóa tra cứu đơn đang chờ trong SecureStore. Bản web cần đăng nhập lại sau khi tải lại trang.
- Chọn chi nhánh, tìm SKU, thêm vào giỏ. Sửa giỏ từ web rồi thử đặt bằng báo giá cũ. Đồng bộ và lấy lại báo giá trước khi đặt. Thử mã giảm, OTP dùng điểm, nhận tại cửa hàng và giao tận nơi.
- Khi mất phản hồi đặt hàng, đồng bộ để tìm đơn theo khóa của tài khoản. Mở `freshmart://payment-return?order_id=16` với mã đơn thực tế. Chỉ API của chủ đơn xác nhận kết quả. Ví local_simulator cần thu ngân đúng chi nhánh ghi nhận thanh toán.
- Theo dõi đơn qua bước đóng gói, giao hàng, xác nhận OTP, thu và đối soát COD. Thử hỗ trợ, yêu cầu trả hàng và xem hoàn tiền. Kiểm tra nhận thông báo giao dịch riêng với tiếp thị.
- Thu hồi phiên từ web, đưa app về nền và mở lại. Thử đổi tài khoản rồi mở liên kết đơn cũ. Không hiển thị đơn của tài khoản trước.

## Kiểm tra

Chạy `pnpm lint && pnpm typecheck && pnpm test && pnpm build` trong thư mục app. Chạy `php artisan test` trong api với cơ sở dữ liệu kiểm thử tách biệt. PhaseThreeTest kiểm tra quyền, báo giá, yêu cầu lặp và luồng giao hàng.

Đã kiểm tra trên Edge, Laravel với SQLite và MySQL riêng. Đã xuất bundle web, iOS và Android. Còn nghiệm thu trên máy thật, nhận push khi ứng dụng đóng, SMS và thanh toán qua nhà cung cấp.
