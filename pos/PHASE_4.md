# FreshMart · Quầy POS

## Khởi động

- Laravel dùng MySQL hiện tại. Chạy `php artisan migrate` trong api để thêm migration 000024 nếu chưa có. Không cần seed lại. Dùng Laravel ở 127.0.0.1 cổng 8000 và Vite ở 127.0.0.1 cổng 5173. Trong web chạy `pnpm install --frozen-lockfile` và `pnpm dev`.
- Mở [quầy](http://127.0.0.1:5173/pos) hoặc chọn **Mở POS** trong quản trị. [Màn hình khách](http://127.0.0.1:5173/pos/display) dùng phiên ghép riêng. Khi dùng trình duyệt nên dùng một hồ sơ trống cho màn hình khách.
- Windows cần .NET 10 Desktop và WebView2 Runtime. Chạy `dotnet run --project pos/Store.Pos.csproj` từ gốc dự án. Nút **Mở màn hình khách** tạo cửa sổ riêng, kéo sang màn hình phụ. Tham số `--display` mở trực tiếp màn hình phụ. Hai cửa sổ dùng thư mục dữ liệu WebView2 riêng.
- Có thể xuất bản bằng `dotnet publish pos/Store.Pos.csproj -c Release --artifacts-path .runtime/build -o .runtime/pos-phase4`. Bản Windows vẫn cần máy chủ web và API ở các địa chỉ trên.

## Bán hàng

1. Quản lý chọn đúng chi nhánh và đăng ký mã máy trong **Máy & ca**. Thu ngân đăng nhập bằng tài khoản được phân công tại chi nhánh, chọn máy và khai tiền đầu ca. Ví dụ tài khoản mẫu ở FM01 là `quanly.fm01@freshmart.test` và `thungan.fm01@freshmart.test`. Đổi hậu tố thành fm02 hoặc fm03 ở cửa hàng tương ứng.
2. Tạo mã ghép dùng một lần, nhập trên màn hình khách trong hai phút. Ghép lại sẽ ngắt màn hình cũ. Chỉ cho khách xem màn hình phụ.
3. Quét mã vạch hoặc nhập SKU và nhấn Enter. Dùng nút tăng, giảm hoặc xóa. Nhập số điện thoại hoặc mã khách, kiểm tra tên đã che. Áp dụng voucher, điểm sau khi chốt số lượng. Thay đổi hàng hoặc thành viên sẽ bỏ ưu đãi nhập tay để tính lại. Khách lấy mã dùng điểm trong thông báo của tài khoản, hiệu lực ba phút.
4. Nhập tiền mặt hoặc chọn nhận vừa đủ. QR và thẻ chỉ mô phỏng trong môi trường local và testing. Quản lý mở cùng máy, kiểm tra tham chiếu và số tiền rồi xác nhận mô phỏng. QR chứa dữ liệu thử, không dùng chuyển tiền thật. Trước xác nhận, thu ngân có thể chuyển về tiền mặt mà vẫn giữ điểm và voucher. Sau xác nhận, giỏ bị khóa. Thu ngân đồng bộ rồi xác nhận thu hoặc quản lý chọn **Hủy xác nhận mô phỏng** để sửa giỏ.
5. Khi mất mạng, dừng thanh toán giỏ trực tuyến. Nếu đã nạp bảng giá và giỏ trống, có thể tạo [phiếu tiền mặt ngoại tuyến](../feature/PHASE_5_EXTENSIONS.md#pos). Kiểm tra lại giỏ và biên nhận khi kết nối trở lại. Nếu mất phản hồi trong lúc vẫn có mạng, giao diện thử lại một lần với cùng khóa thao tác. Không quét lại trước khi kiểm tra.
6. **Biên nhận** lưu bản chụp khi bán. In tạo nhật ký yêu cầu, lỗi in có thể ghi nhận riêng. Trình duyệt không xác nhận được giấy đã ra khỏi máy. Tra mã đơn trong chi nhánh để in lại hoặc nhập số lượng và lý do trả. Quản lý khác người yêu cầu duyệt hoàn. Hàng trả được cách ly. Đơn POS thanh toán tiền mặt phải hoàn tại quầy để ghi nhận khoản chi đúng ca.
7. **Sổ quỹ** tổng hợp đầu ca, bán và hoàn tiền mặt, thu chi và các khoản COD đã thực nhận được chọn nộp quỹ. Không cộng QR hoặc thẻ. Đóng ca khi giỏ trống. Thiếu hoặc thừa cần lý do và quản lý khác người mở, người đóng ca duyệt. Đăng xuất không tự đóng ca.

## Quyền và kiểm thử

Quyền bán dựa trên `admin.payments.record` tại chi nhánh đang làm việc. Quản lý cần thêm quyền đối soát COD và hoàn tiền, hoặc quyền quản trị toàn chuỗi. Mở ca luôn cần hồ sơ nhân viên tại chi nhánh. Các thao tác ghi kiểm tra phiên, máy, ca, phiên bản và khóa yêu cầu. API chính nằm dưới `/api/v1/counter`.

Trong api, dùng `php -d extension=pdo_sqlite vendor/bin/phpunit --filter PhaseFourTest` với SQLite trong bộ nhớ. Không chạy bộ kiểm thử ghi dữ liệu lên store_data. Trong web, chạy `pnpm lint && pnpm typecheck && pnpm test && pnpm build`.

Chưa nghiệm thu máy in, máy quét vật lý, thiết bị thẻ hoặc nhà cung cấp thanh toán thật. Phiếu ngoại tuyến chờ máy chủ xác nhận sau khi có mạng.
