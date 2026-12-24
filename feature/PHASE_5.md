# Phase 5 · Đối tác và vận hành chuỗi

Nhánh `codex/phase-5-partners` từ `dev` tại `c8526fb`. Mức nghiệm thu hiện tại là VERIFY trên máy phát triển. Chưa phê duyệt nhận tiền thật.

## Cách vận hành

- Cài migration `2026_12_29_000025_partner_operations`. Giữ nguyên dữ liệu kinh doanh. Chỉ bổ sung quyền `admin.partners.reconcile` cho vai trò mẫu đối soát cũ nếu tên, phạm vi và hai quyền khớp chính xác. Vai trò tùy chỉnh cần được quản trị chuỗi cấp quyền riêng.
- Đăng nhập và mở [Đối soát & vận hành](http://127.0.0.1:5173/admin/partners). Chọn FM01 để thử trước. Bật từng kênh, tải lại cửa hàng, đặt đơn lấy tại quầy. Thử lần lượt MoMo, ZaloPay, ngân hàng, thẻ. Các kênh này chỉ mô phỏng trong local và testing, mặc định tắt, không yêu cầu nhập số thẻ. COD và chuyển khoản cũ độc lập.
- Trong Thanh toán, thu ngân ghi nhận thành công hoặc thất bại với mã tham chiếu duy nhất. Đối chiếu số tiền trước khi xác nhận. Thu sai số tiền không chuyển trạng thái sang đã thu. Tiền về sau hủy mở sai lệch cần hoàn.
- Người có quyền hoàn vào Thanh toán hoặc Trả hàng, chọn khoản thu thành công của đơn đã hủy hoặc phiếu trả đã duyệt. Số đang chờ cũng trừ vào hạn mức. Khi gọi POST /api/v1/admin/refunds cho kênh đối tác mô phỏng, gửi header Idempotency-Key riêng cho từng lần hoàn (tối đa 120 byte). Nếu mất phản hồi, dùng lại khóa với cùng thanh toán, người yêu cầu, số tiền, lý do và phiếu trả. Đổi nội dung trên cùng khóa trả 409. Chỉ đóng cảnh báo tiền về sau hủy khi đã hoàn thành công đủ số tiền. Chạy `php artisan store:partner-refunds` trong api để xử lý một lần hoặc chạy Laravel Scheduler cho lịch mỗi phút. Nếu tác vụ lỗi, khoản hoàn vẫn chờ và lần chạy sau thử lại. Kiểm tra mã hoàn trước khi thao tác tiếp. Chỉ cập nhật điểm của phiếu trả khi hoàn thành công.
- Nhân viên đối soát nhập mã lô và tối đa 200 dòng theo thứ tự loại (payment hoặc refund), mã tham chiếu, số tiền, phí nguyên VND. Tiền ròng bằng tổng thu trừ tổng hoàn và toàn bộ phí. Gửi lại cùng nội dung và mã lô trả lại lô cũ. Dòng trùng hoặc phí vượt số tiền hủy cả lượt nhập. Đối chiếu theo các dòng được gửi. Danh sách “Chưa có trong lô đối soát” hiển thị từng khoản thu và hoàn thành công chưa được nhập, theo thứ tự cũ nhất trước, 25 dòng mỗi trang. Đối chiếu với ngày chốt sao kê trước khi kết luận thiếu. Khoản đã nhập nhưng lệch số tiền chuyển sang danh sách sai lệch.
- Sai lệch gán cho người nhập lô hoặc người ghi nhận sự kiện. Quản lý chi nhánh nhận xử lý trường hợp tồn đọng. Đối chiếu chứng từ và ghi kết quả trước khi đóng. Đóng sai lệch chỉ lưu ghi chú, không phát sinh thu hoặc hoàn. Khi cần hỗ trợ, chuyển quản trị chuỗi mã chi nhánh, mã đơn, lô và thời gian. Không gửi OTP hay dữ liệu thẻ.
- Quyền xem cần `admin.payments.events`. Quyền nhập lô cần thêm `admin.partners.reconcile` hoặc quyền quản lý. Quyền quản lý yêu cầu đồng thời ghi nhận thu, duyệt COD và hoàn. Quản trị chuỗi có toàn quyền. API xác minh phân công đang hiệu lực của chính chi nhánh trên mỗi yêu cầu.
- Bảng theo dõi cập nhật 30 giây, cache 15 giây theo cơ sở dữ liệu và chi nhánh. Cảnh báo đơn chờ, đã xác nhận hoặc đang chuẩn bị không cập nhật trong 15 phút. Kiểm tra hàng đợi sự kiện đơn đến hạn, tệp bị thiếu trong các đường dẫn chứng từ đã ghi và khoản hoàn chờ. Giao bằng OTP có thể không có tệp. Nếu lỗi cache, đọc trực tiếp. Giám sát thêm log scheduler và thời gian xử lý tại cửa hàng.
- Chỉ mở tiếp FM02 và FM03 sau khi kiểm tra lô, hoàn, phân quyền, tải và đơn chậm ở FM01. Khi có sự cố, tắt kênh ở chi nhánh bị ảnh hưởng, giữ COD, tiếp tục đối soát đơn cũ và xử lý hoàn chờ. Nếu quay về mã dev, giữ ba bảng và lịch sử mới, xuất danh sách tiền treo cho quản lý trước khi dừng worker. Không dùng migrate:fresh trên dữ liệu đang vận hành.

## Thử ngắt cache bảng theo dõi

Cài dependency bằng composer install trong api. Để dùng Redis riêng cho bảng theo dõi, đặt PARTNER_CACHE_STORE=redis và REDIS_CLIENT=predis trong môi trường thử, cấu hình REDIS_HOST và REDIS_PORT trỏ tới Redis thử nghiệm chỉ lắng nghe local. Giữ CACHE_STORE=database để giới hạn tần suất và khóa lịch chạy vẫn có thể hoạt động độc lập. Bỏ PARTNER_CACHE_STORE để dùng cache mặc định.

Trước khi ngắt, xác nhận trường health.cache bằng true khi gọi GET /api/v1/partners?branch_id=1 bằng tài khoản được phân quyền. Dừng đúng tiến trình Redis dành riêng cho QA, kiểm tra lại cùng API trả 200 và health.cache bằng false. Thử thao tác POS, kiểm tra in lại và đóng ca. Sau khi khởi động lại Redis, tải lại màn hình và xác nhận health.cache bằng true. Kết quả chỉ áp dụng khi Redis làm cache cho bảng theo dõi. Không suy rộng sang toàn bộ hàng đợi, session hoặc cơ chế khóa dùng Redis.

## Review PR #9

Đã tái hiện và sửa hai lỗi liên quan đến hoàn một phần và đóng sai lệch tiền về muộn. Sau sửa, SQLite đạt 112 bài với 3.590 kiểm tra. MySQL QA đạt 26 bài với 631 kiểm tra cho PhaseOneTest, PhaseFourTest và PhaseFiveTest. Web đạt 6 bài, lint, typecheck và build.

## Kiểm thử cục bộ trước review

- Laravel 110 bài, 3.564 kiểm tra trên mỗi bộ SQLite và MySQL 8. Bản chạy MySQL dùng bản sao bộ test với bootstrap riêng để thay cấu hình SQLite cố định và kiểm tra đúng tên DB thử. Web 6 bài, shared 8, app khách 6 và shipper 2. Lint, typecheck, build web, Expo export và WPF Release thành công.

- Edge với API Laravel và MySQL QA riêng. Ma trận admin 1.749 lượt, quyền 1.881, nghiệp vụ 48, quyền POS 749, quyền đối tác 381 (32 tài khoản chi nhánh và liên chi nhánh, khách và admin). Các nhóm bao gồm quản lý, chỉ đọc, xử lý đơn, kho, duyệt, thu ngân, hoàn tiền, đối soát, báo cáo, shipper, điều chuyển và kiêm nhiệm. Kiểm tra cả yêu cầu trái chi nhánh. Đã chạy lại bộ có một lần đăng nhập quá hạn.
- Edge kiểm tra bật tắt bốn kênh tại ba cửa hàng, nhập lô và đóng sai lệch. Kiểm tra trang rộng 390 và 1.280 px. App khách trên web tạo và hủy đơn bốn kênh. Chạy CMS, địa chỉ, ví, điểm, đặt hàng, shipper, nhận tại quầy, điều chuyển thiếu hàng chia ba phương án (27 lượt), POS và màn hình khách (42 lượt), gửi lại thao tác khi mất phản hồi (11 lượt).
- Thử đọc trang chủ và bảng theo dõi qua bốn tiến trình PHP cục bộ. 1, 4 và 8 luồng gửi 15, 60 và 120 yêu cầu. p95 tương ứng 96, 89 và 124 ms. 0 lỗi, tối đa 221 ms. Chưa phải thử tải sản xuất kéo dài hay tải ghi thực tế.
- Diễn tập MySQL 8 trên QA, mysqldump single transaction, phục hồi vào tên DB mới, so CHECKSUM TABLE EXTENDED toàn bộ 112 bảng và kiểm tra một tệp chứng từ tổng hợp. Sao lưu 1,199 giây. Phục hồi 3,873 giây, 4,127 giây gồm xác minh. Khi triển khai cần sao lưu đồng bộ cả kho tệp riêng, cấu hình và DB, kiểm tra khả năng đọc chứng từ, tổng giao dịch và tồn kho trước khi đổi kết nối. Số đo QA chưa xác lập cam kết phục hồi cho dữ liệu thật.

## Đối chiếu ca nghiệp vụ và phiên

| Ca | Kết quả và phạm vi |
| --- | --- |
| T01 | PHP kiểm tra hẹn đăng, duyệt, lưu trữ. Edge kiểm tra CMS. Chưa đồng bộ đồng hồ hai giao diện tại thời điểm xuất bản. |
| T02 | Edge web và app khách báo giá 35.000 → 88.000 đồng, một món hết hàng. Từ chối giữ nguyên giỏ, xác nhận mở giỏ riêng, không tự sao chép sản phẩm. |
| T03 | Cố định giờ Việt Nam 12h59 đến 13h00. Từ chối chốt mã hết hạn, giỏ còn hiệu lực, báo giá lại không giảm. |
| T04 | POS và web tranh đơn vị cuối, chỉ web thành công. PHP kiểm tra thêm chiều POS giữ trước app. |
| T05 | Hai tài khoản có báo giá hợp lệ, gửi đồng thời qua hai cổng API cho mã còn một lượt, đúng một đơn hưởng mã. |
| T06 | Hai shipper FM02 nhận cùng chuyến, một 200 và một 409. Kiểm tra trái chi nhánh riêng. Đã sửa khóa chéo khi mở ca đồng thời. |
| T07 | Bốn kênh mô phỏng, lặp giao dịch, thu dư, thất bại, tiền đến sau hạn và hoàn một phần. Chưa có webhook nhà cung cấp. |
| T08 | Bài mẫu cơm trưa kiểm tra hoàn 24.000 đồng, phục hồi 6 điểm và đảo 1 điểm tích. Worker được chạy lặp. |
| T09 | Chặn đổi điểm thiếu OTP, xác nhận bằng OTP và kiểm tra sổ quỹ. |
| T10 | Kiểm tra giao COD, bàn giao, tiền thiếu và duyệt độc lập. |
| T11 | Kiểm tra cấm đổi chi nhánh, tách quyền lập và duyệt. |
| T12 | Đã ngắt Redis riêng trong lúc bán ở FM01. Dashboard đọc trực tiếp, POS gửi lại quét và thanh toán, kết nối lại màn hình, gọi in qua phần mềm và đóng ca. Xác nhận dùng cache lại sau khởi động. Chưa thử máy in vật lý. |
| A01 | Web tải lại, gọi me, kiểm tra dữ liệu phiên và cookie. |
| A02 | Edge gửi ghi thiếu CSRF trả 419. |
| A03 | Kiểm tra gom yêu cầu refresh đồng thời của app khách và shipper bằng Node. |
| A04 | PHPUnit kiểm tra tái dùng refresh chỉ vô hiệu phiên bị ảnh hưởng. Hai yêu cầu refresh đồng thời cho 200 và 401. |
| A05 | Thu hồi từ trình duyệt, kiểm tra quyền truy cập và làm mới phiên. Chưa xác minh push thật. |
| A06 | Thu hồi các máy khác rồi đăng nhập mới và thu hồi tất cả. |
| A07 | API kiểm tra quyền sở hữu phiên, tách quyền khách và nhân viên. |
| A08 | Thu hồi, refresh và đăng xuất đồng thời. Kiểm tra token cũ và token mới nếu đã cấp. Khóa phiên trước token và trả 401 SESSION_REVOKED cho phiên đã thu hồi. |
| A09 | PHP kiểm tra lặp khóa tạo đơn và từ chối đổi nội dung. App kiểm tra tìm lại đơn khi mất phản hồi. |
| A10 | Hai người tranh nhận, thử mất phản hồi giao hàng và kiểm tra COD. |
| A11 | Mất phản hồi quét và thanh toán, gửi lại an toàn, kiểm tra màn hình khách. |
| A12 | Kiểm tra bỏ phản hồi phiên cũ khi đổi người dùng, xóa thành viên khi bỏ món cuối. |

## Điều kiện phát hành

Còn thiếu hợp đồng, tài khoản sandbox, xác minh chữ ký webhook, luồng thanh toán và hoàn do đối tác xác nhận, biểu phí và sao kê thật. Cần kiểm tra dịch vụ OTP, push, thiết bị quầy, ứng dụng trên thiết bị vật lý và diễn tập mất kết nối Redis trong môi trường có cấu hình tương ứng. Giữ tất cả kênh mới tắt ngoài môi trường thử. Chỉ phát hành sau khi người phụ trách tài chính xác nhận đối soát, nhân sự vận hành chốt ngưỡng cảnh báo, tải và phục hồi.

## Danh mục cần quyết định riêng

| Đề xuất | Cần xác định trước khi duyệt |
| --- | --- |
| Định mức nguyên liệu | Phiên bản công thức, hao hụt và lô tiêu hao |
| Bán cân ký | Cân, đơn vị, độ chính xác và làm tròn |
| Tách lốc | Quy đổi SKU, giá vốn và truy vết lô |
| Chuyển kho mở rộng | Giữ luồng điều chuyển hiện có, đánh giá thêm vận chuyển nhiều chặng và chi phí |
| Giao đối tác | Phạm vi giao, bàn giao COD và tranh chấp |
| Hóa đơn | Nhà cung cấp, phát hành, điều chỉnh và lưu trữ |
| POS offline | Giới hạn bán, xung đột tồn, đồng bộ và xử lý thanh toán khi kết nối lại |
