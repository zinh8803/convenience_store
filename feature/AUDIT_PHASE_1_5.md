# Rà soát 5 Phase · 25/12/2026

Nền dev `440afe0` sau PR #9. Đối chiếu [kế hoạch](NGHIEP_VU_VA_KE_HOACH_TRIEN_KHAI.md) với code và kiểm thử. VERIFY giữ các bước nghiệm thu còn phụ thuộc môi trường vận hành. Bảng ghi phạm vi đã rà soát, không cam kết mọi tổ hợp thao tác đều được chạy trên từng thiết bị.

| Mã | Phạm vi | Kết quả cục bộ và giới hạn |
|---|---|---|
| P1-01 | Khởi động, hợp đồng kết nối | Laravel, Vite và 2 bản Expo web gọi API QA. Build web và POS đạt. |
| P1-02 | Web khách và admin | Edge trên giao diện di động và desktop, giới hạn trang theo quyền và xử lý phiên. |
| P1-03 | Quyền theo kênh | Ma trận quyền, đọc chi tiết trái chi nhánh và tài khoản kiêm nhiệm. |
| P1-04 | Tài khoản | Đăng ký, xác minh, OTP, mất mật khẩu, thu hồi phiên và lỗi CSRF. Chờ kênh gửi thật. |
| P1-05 | Chi nhánh và nhân sự | Lịch nghỉ, vùng giao, địa chỉ, phân công và quyền. Tìm theo tên, GPS hoặc tọa độ. Chưa có dịch vụ chuyển địa chỉ tự do thành tọa độ. |
| P1-06 | CMS | Phiên bản bài, xuất bản, bình luận, báo cáo, banner riêng từng cửa hàng. |
| P1-07 | Danh mục | SKU, barcode, giá và tình trạng bán khi đổi cửa hàng. |
| P1-08 | Kho | Hạn lô, đặt giữ, tranh món cuối, kiểm kê, điều chuyển, nhận một phần và chia thiếu theo SKU. |
| P1-09 | Ưu đãi | Mốc hết hạn, tranh mã cuối, đơn 74.000 đồng, điểm và hạng. |
| P1-10 | Giỏ và địa chỉ | Đổi chi nhánh, giữ giỏ cũ, cảnh báo giá mới và món hết hàng, báo giá lại. |
| P1-11 | Chốt đơn | Thử lại khi mất phản hồi, xung đột khóa và tranh tồn trên MySQL. |
| P1-12 | Thu tiền | COD, chuyển khoản và sự kiện mô phỏng, hết hạn và thu muộn. Chờ đối tác. |
| P1-13 | Quầy đơn | Lọc đơn, chuyển trạng thái, hủy, theo dõi số tiền cần hoàn. |
| P1-14 | Điều phối | Giao việc, bàn giao, bằng chứng, đối soát tiền đã thu và thiếu. |
| P1-15 | Sau mua | Lịch sử hoàn tiền, trả một phần 24.000 đồng, điểm, chống hoàn trùng. |
| P1-16 | Báo cáo và tác vụ nền | Giới hạn chi nhánh, tổng thu và hoàn. Sự kiện lỗi không chặn các sự kiện sau. |
| P1-17 | Nghiệm thu web | Kết quả bên dưới. Giữ điều kiện phát hành cho dịch vụ ngoài. |
| P2-01 | Phiên shipper | Đổi token đồng thời, thiết bị, ca và thu hồi. Chờ SecureStore, push thật. |
| P2-02 | Nhận đơn | Hai người tranh đơn trả 200 và 409. Kiểm tra chéo chi nhánh và bàn giao. |
| P2-03 | Giao hàng | Mất phản hồi, giao lại, bằng chứng và COD. Chờ camera thật. |
| P3-01 | Phiên khách | Đổi tài khoản, địa chỉ, CMS và thu hồi phiên. Chờ SecureStore thật. |
| P3-02 | Mua trên app | Báo giá, điểm, đặt lại khi mất phản hồi, thanh toán mô phỏng. Chờ ví thật. |
| P3-03 | Chăm sóc | Theo dõi đơn, hỗ trợ, yêu cầu trả và thông báo. Chờ push thật. |
| P4-01 | Máy POS | Đăng ký, ghép màn hình và ca. Chờ bộ máy thật. |
| P4-02 | Bán tại quầy | Quét, tranh tồn với web, mất phản hồi thu tiền, hoàn và in lại. Chờ ngoại vi thật. |
| P4-03 | Đóng ca | Quỹ dự kiến 1.950.000 đồng, đếm 1.940.000 đồng, lý do và phê duyệt độc lập. |
| P5-01 | Đối tác | Bốn kênh mô phỏng, thu muộn, hoàn từng phần, phân trang và đối soát. Chờ sandbox. |
| P5-02 | Vận hành | Theo dõi đơn chậm, hàng đợi, bằng chứng, Redis, tải đọc và khôi phục. Chờ đo trên hạ tầng đích. |
| P5-03 | Liên kênh | Kiểm thử web, app, POS và đối soát trong QA. Chờ nghiệm thu kênh thật. |

## Kiểm thử theo vai trò

FM01, FM02 và FM03 đều có quản lý, người xem, xử lý đơn, kho, duyệt kho, thu ngân, hoàn tiền, đối soát, báo cáo và shipper. Thử thêm tài khoản kiêm nhiệm, điều chuyển, admin và khách. Kiểm tra cả quyền được cấp và thao tác phải bị từ chối. Các luồng ghi dùng đúng vai trò nghiệp vụ.

| Bộ chạy | Kết quả |
|---|---|
| Laravel SQLite | 116 bài, 3.703 xác nhận đạt |
| Laravel MySQL riêng | 115/116 lượt đầu. Cập nhật bài kiểm tra gián đoạn, chạy lại cả PhaseOneWebTest đạt 8/8, 106 xác nhận. Không còn ca lỗi đã biết. |
| Edge và MySQL | 1.749 kiểm tra admin, 1.881 kiểm tra quyền, 749 kiểm tra quyền POS, 381 kiểm tra quyền đối tác, 48 thao tác nghiệp vụ, 27 kiểm tra chia thiếu |
| Web và thư viện dùng chung | Lint, typecheck, build web đạt. 6 bài web và 8 bài thư viện đạt |
| App khách và shipper | Lint, typecheck, 6 và 2 bài đạt. Export Expo mọi nền tảng. Thử luồng trên bản web bằng Edge |
| POS | Publish WPF Release đạt. Edge qua 42 kiểm tra quầy và 13 kiểm tra mất phản hồi, ngắt Redis |
| Đối tác | MoMo, ZaloPay, thẻ và ngân hàng mô phỏng. Xử lý 8 khoản hoàn qua 2 lượt worker vẫn giữ đúng 8. Kiểm tra lịch sử khách và lọc admin trước và sau xử lý |
| Vận hành | 195 lượt đọc QA, p95 lần lượt 104/78/287 ms ở mức đồng thời 1/4/8. Sao lưu 0,845 giây, khôi phục 3,906 giây, đối chiếu khớp 112 bảng |

MySQL dùng bản chạy tạm thay cấu hình SQLite ép cứng trong bộ test và cô lập dữ liệu giữa các bài. Kịch bản Edge chạy bên ngoài repo. Không ghi vào store_data. Đã dừng dịch vụ QA và xóa thư mục dữ liệu MySQL tạm.

## Cách kiểm tra phần mới

- Từ api chạy `php -d extension=pdo_sqlite vendor/bin/phpunit` với DB_CONNECTION=sqlite và DB_DATABASE=:memory:. Các ca mới nằm trong AccountSecurityTest, PhaseOneWebTest và PhaseFiveTest.
- Trong local, bật `STAFF_OTP_REQUIRED=true` để kiểm tra đăng nhập nhân viên. Dùng `php artisan store:local-otp <identifier> <purpose>` sau khi yêu cầu mã. Các mục đích gồm verify_phone, verify_email, reset_password và staff_login. Mã dùng một lần trong 5 phút, tối đa 5 lần nhập và 3 lần gửi mỗi 5 phút cho một tài khoản và mục đích.
- Web gọi POST /api/v1/me/verify với channel và otp ở bước xác nhận. POST /api/v1/auth/recover nhận identifier. POST /api/v1/auth/reset nhận identifier, otp, password và password_confirmation. Chỉ đặt lại qua liên hệ đã xác minh, ưu tiên email. Thu hồi các phiên, token làm mới và đăng ký push sau khi đổi mật khẩu.
- Ngoài local/testing, OTP nhân viên bắt buộc. Cần cấu hình kênh mail thật và địa chỉ nhân viên trước khi triển khai. Chưa có SMS cho tài khoản chỉ dùng điện thoại. Mã gửi qua email khác với TOTP bằng ứng dụng xác thực.
- Tại Thanh toán, xem đơn hủy còn phải hoàn, đang xử lý hoặc đã hoàn đủ. Số cần hoàn trừ cả khoản đã hoàn và khoản đang chờ. Nhân viên có quyền tạo yêu cầu, hệ thống không tự chuyển tiền khi hủy.
- Chạy store:process theo lịch. Lỗi ghi thông báo được hoàn tác, chờ 1, 2, 4, 8 phút trước các lần tiếp theo. Sau lần lỗi thứ 5, kiểm tra số thất bại tại Đối soát và vận hành cùng log máy chủ. Điều tra nguyên nhân trước khi xử lý lại.

## Điều kiện còn lại

Cần thử tích hợp thật cho email, SMS, push, ví và thanh toán, thử thiết bị di động, máy quầy và ngoại vi, xác nhận tải và phục hồi trên môi trường triển khai. Các đề xuất nguyên liệu, cân, tách lốc, chuyển kho nâng cao, giao đối tác, hóa đơn và POS offline vẫn chờ duyệt theo [Phase 5](PHASE_5.md).
