# FreshMart · Giao hàng nội bộ

Ứng dụng một màn hình dùng Expo SDK 58, Laravel và dữ liệu chi nhánh của web.

## Chạy cục bộ

1. Từ `api`, chạy `php artisan migrate` với cơ sở dữ liệu đã cấu hình. Migration `2026_12_26_000022_shipper_operations` bổ sung ca, phiên, phiên bản chuyến, nhật ký và xử lý chênh lệch. Không cần seed lại.
2. Chạy `php artisan serve --host=127.0.0.1 --port=8000`. Web quản trị chạy từ `web` bằng `pnpm dev`.
3. Từ `apps/app-shiper`, chạy `pnpm install --frozen-lockfile`, sau đó `pnpm web`. Mở [app](http://127.0.0.1:8081). Metro chuyển tiếp API tới Laravel trên máy. Nếu chạy lại sau khi đổi nhánh, khởi động lại Metro.
4. Muốn nhận cảnh báo tự động, cấu hình Laravel scheduler chạy mỗi phút. Lệnh riêng `php artisan store:dispatch-alerts` tạo thông báo nội bộ cho người có quyền điều phối cùng chi nhánh sau 3 phút, tối đa một lần trên mỗi phiên bản. Danh sách admin cũng hiển thị cờ quá hạn khi tải lại.

## Kiểm tra một chuyến

- Dùng tài khoản `shipper.fm01@freshmart.test` với mã chi nhánh `FM01`, hoặc đổi cả hai sang FM02 / FM03. Mật khẩu local nằm trong `api/storage/app/branch-qa.md`. Trên local hoặc testing, mã thử hiện sau khi nhập đúng mật khẩu. Vận hành thật cần cấu hình mail gửi mã. Ứng dụng không gửi SMS.
- Chọn **Vào ca** rồi **Sẵn sàng**. Đơn mới tự mở khi quầy đóng gói đơn giao đang soạn. Đơn cũ đã phân công có thể tiếp tục trên web. Muốn chuyển sang app, đóng gói rồi chọn **Mở lại cho app** và ghi lý do trước khi xuất hàng.
- Shipper nhận chuyến. Quầy dùng tài khoản quản lý chi nhánh tương ứng ở [Giao hàng và COD](http://127.0.0.1:5173/admin/deliveries), nhập mã, số túi và xác nhận niêm phong. Sau bước này, chọn **Đồng bộ** trên app.
- Khách đăng nhập web, mở lại đơn để đọc mã giao thay đổi theo khung 10 phút. Shipper xác nhận đúng số tiền. Có thể gửi ảnh riêng để quản lý xem và duyệt. Khi mất kết nối hãy đồng bộ trước, không thu lại tiền. Máy chỉ lưu thông tin đối chiếu thao tác, không lưu OTP.
- Nếu giao không thành, báo sự cố. Quản lý xác nhận lịch mới hoặc yêu cầu mang hàng về, kiểm đếm và chọn nhập lại đúng lô hay loại bỏ. Nếu mất quyền giữa ca, quản lý đối chiếu hàng và COD trước khi điều phối lại.
- Quầy lọc ca, kiểm từng khoản COD, ghi số thực nhận. Nếu thiếu, phải ghi cách xử lý và duyệt trước khi kết ca. Số thực nhận ban đầu vẫn được giữ.

## Kiểm tra kỹ thuật

- `pnpm lint`, `pnpm typecheck`, `pnpm test`, `pnpm exec expo export --platform all`.
- Trong `api`, chạy `php -d extension=pdo_sqlite vendor/bin/phpunit --filter PhaseTwoTest` nếu PHP chưa bật SQLite. Bộ kiểm thử tạo dữ liệu riêng. Không chạy lệnh đặt lại dữ liệu trên store_data.
- Trên thiết bị thật, dùng bản development build, đặt `EXPO_PUBLIC_API_URL` thành địa chỉ HTTPS của API có thể truy cập từ máy, không kèm `/api/v1`. Thiết bị dùng SecureStore để giữ refresh token. Bản web chỉ giữ phiên trong bộ nhớ.
- Đăng ký và vô hiệu hóa token thiết bị đã có API. Gửi push thật cần cấu hình nền tảng và dịch vụ gửi. Cần xác minh camera, lưu khóa và nhận thông báo trên máy thật trước khi phát hành.
