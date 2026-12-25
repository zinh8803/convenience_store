# Review

- [x] PR #1 · Phiên, phân quyền, thu hồi token và số lượng trả hàng.
- [x] PR #2 · Demo, payload, tồn kho, ID đơn và phiếu trả.
- [x] API · Kho ảnh dùng chung cho sản phẩm, SKU, bài viết và banner.
- [x] PR #4 · Đồng bộ ảnh SKU, chống gắn trùng và giữ ảnh tĩnh khi rollback.

## Tích hợp Web

- [x] Thay cơ sở dữ liệu trình duyệt và tài khoản demo bằng API Laravel.
- [x] Nối Web mua hàng, quản trị, kho, CMS và kiểm tra báo giá lúc tạo đơn.
- [x] Kiểm thử cookie, CSRF, giỏ, đơn, trả hàng và quản trị với SQLite cô lập.
- [ ] Xác nhận trên MySQL có dữ liệu nghiệp vụ, kiểm tra giao nhận, COD và thanh toán thực tế.
- [x] Nạp StoreSampleSeeder và kiểm tra danh mục, đăng nhập, đơn khách và quản trị trên MySQL.

## Nghiệm thu CMS và bán hàng

- [x] Đối chiếu Phase 1, kiểm thử Edge và API, ghi nhận kết quả trong handoff/CMS_COMMERCE_QA.md.
- [x] Chặn đặt SKU đã ngừng bán từ giỏ cũ.
- [x] Chặn hoàn tất đơn giao tận nơi khi chưa có bằng chứng giao.
- [x] Phát hiện xung đột phiên bản giỏ.
- [x] Đồng bộ quy tắc hiển thị phản hồi khi ẩn bình luận cha.

## Bổ sung và kiểm thử Phase 1

- [x] Thêm migration 000017 và 000018, quản trị CMS, banner, phiên bản, trang tĩnh và kiểm duyệt.
- [x] Mở rộng danh mục, vùng và giờ nhận đơn, tồn theo lô, mã giảm, điểm, thanh toán local, giao nhận, trả hàng và tác vụ nền.
- [x] Kiểm tra đơn 74.000₫, hoàn 24.000₫, mốc 13 giờ, tranh món cuối, timeout và thu muộn. PHPUnit 36 test với 998 assertions. Web đạt lint, typecheck, 4 test và build. Edge kiểm tra mua hàng và 20 mục Admin.
- [ ] Hoàn tất các tiêu chí còn mở trong handoff/CMS_COMMERCE_QA.md, gồm sandbox, OTP ngoài local và nghiệm thu theo vai trò.

## Admin, hiệu năng Web và kiểm thử API

- [x] Thiết kế lại dashboard quản trị, điều hướng, lọc và danh sách thu gọn. Kiểm tra Edge desktop và mobile.
- [x] Tải riêng Admin, giảm gọi API và truy vấn danh mục, đóng gói font local. Web đạt lint, typecheck, 4 test và build.
- [x] Kiểm thử quyền, phiên, CSRF, giới hạn đăng nhập và danh mục. PHPUnit đạt 41 test, 1.113 assertions. Xem handoff/UI_API_QA.md.

- [x] Kiểm thử thao tác 20 mục Admin trên Edge, phân quyền 3 chi nhánh qua API, sửa lỗi và chạy lại SQLite, MySQL và web. Xem [báo cáo](handoff/ADMIN_20_QA.md).

- [x] CRUD ngành hàng, thương hiệu, đơn vị và hạng thành viên. Phân quyền kho, thanh toán, doanh thu theo chi nhánh và kiểm thử lại 20 mục Admin.

- [x] Tạo 32 tài khoản kiểm thử, 11 vai trò chi nhánh và kiểm tra đăng nhập web, phạm vi quyền trên MySQL local.

- [x] Admin điều chuyển kho liên chi nhánh, xuất và nhận có chứng từ, dữ liệu vận hành mẫu và kiểm thử 32 tài khoản. Xem [kết quả](handoff/TRANSFER_QA.md).

- [x] Nhận điều chuyển nhiều đợt, báo thiếu, mở lại, trả kho gửi, chốt thất thoát. Xác minh 32 tài khoản trên store_data. [Kết quả](handoff/RECEIPT_QA.md).

- [x] Chia phần thiếu theo SKU và lô trong cùng lần đối chiếu, thử 11 vai trò và giữ dữ liệu cũ trên store_data. [Chi tiết](handoff/SPLIT_QA.md).

- [x] Rà soát P1-01 đến P1-17, bổ sung các luồng CMS và bán hàng trên web, kiểm thử theo vai trò tại local. [Báo cáo](handoff/PHASE_ONE_WEB_QA.md).

- [x] Thử Edge và MySQL theo vai trò, sửa tranh lượt ưu đãi và kiểm kê lô, hoàn thiện quản lý mã, kiểm tra gián đoạn worker và đưa web về store_data. [Chi tiết](handoff/PHASE_ONE_MYSQL.md).

- [x] Review PR #5, sửa và kiểm thử hạn lô, cổng thanh toán, đơn vị trả hàng và khóa chống tạo đơn trùng.

## Phase 2 · codex/phase-2-shipper từ dev 0d86206

- [x] Phiên, ca, phân quyền, nhận đơn, bàn giao, sự cố và COD trên API và giao diện.
- [x] Kiểm thử SQLite, MySQL, Edge, xuất gói Expo. Xem LOG-0009.
- [ ] Nghiệm thu camera, lưu phiên và thông báo trên máy thật.
- [x] Review PR #6 · Đóng phân công khi hủy, kiểm tra quyền duyệt thiếu COD theo chi nhánh, ngăn tự đối soát, giới hạn hẹn giao lại trong ca. Dùng mật khẩu ngẫu nhiên cho fixture.

## Phase 3 · codex/phase-3-customer · aaef4cf

- [x] Phiên riêng, địa chỉ, giỏ, báo giá ký và đơn app qua Laravel. Đã chạy kiểm thử chéo khách và shipper trên MySQL riêng. Đã kiểm tra giao diện và mất phản hồi khi thu COD.
- [x] LOG-0011 · App khách dùng phiên riêng, giỏ chung với web, báo giá ký, tra cứu đơn khi mất mạng, theo dõi giao, hỗ trợ, trả hàng và tùy chọn thông báo.
- [x] Laravel đạt 92 bài với 3.062 kiểm tra trên mỗi hệ SQLite và MySQL riêng. Edge đạt 3.630 kiểm tra quyền với 32 tài khoản tại FM01–FM03. Web đạt 5 bài, shared 8, app shipper 2 và app khách 4. Lint, kiểm tra kiểu, build web và Expo export ba nền tảng đạt. Đã kiểm tra lại danh mục ở ba chi nhánh trên store_data.
- [ ] Nghiệm thu máy thật iOS và Android, push, SMS và ví bên ngoài.
- [x] Review PR #7 · Đồng bộ các yêu cầu làm mới phiên, dừng đặt hàng khi đổi tài khoản, xác định kênh bán theo phiên và thống nhất cách tính báo giá khi bỏ trống phương thức nhận hàng. Đã tái hiện 4 lỗi trước khi sửa. SQLite đạt 94 bài với 3.078 kiểm tra. PhaseThreeTest trên MySQL riêng đạt 6 bài với 118 kiểm tra. App khách đạt 6 bài, lint, kiểm tra kiểu và xuất bundle web, Android, iOS.

## Phase 4 · codex/phase-4-pos · 82a1133

- [x] Tách nhánh dev và chuẩn bị lưu phiên hiển thị, phiên bản giỏ, thao tác và biên nhận.
- [x] LOG-0013 · Thêm POS trên web và Windows, ghép màn hình, bán hàng dùng chung giá và tồn, điểm, trả hàng, in lại, nộp COD, kiểm quỹ và duyệt chênh lệch.
- [x] SQLite đạt 100 bài với 3.288 kiểm tra. MySQL riêng đạt 100 bài với 3.285 kiểm tra và sau bổ sung kiểm tra gửi lại biên nhận, chạy lại 6 bài POS với 201 kiểm tra. Edge đạt 3.630 kiểm tra quyền cũ, 749 kiểm tra quyền POS, 33 kiểm tra hai màn hình tại FM01–FM03.
- [ ] Nghiệm thu máy quét, in giấy, QR và thẻ với thiết bị và dịch vụ thật.
- [x] Review PR #8 · Chặn mở ca sai chi nhánh và hoàn tiền mặt POS ngoài sổ quỹ. Xóa liên kết thành viên khi bỏ món cuối. Khóa giỏ sau xác nhận QR/thẻ mô phỏng, chỉ quản lý được hủy xác nhận. Giữ điểm và voucher khi chuyển về tiền mặt trước xác nhận. SQLite đạt 105 bài với 3.354 kiểm tra. MySQL riêng đạt 11 bài POS với 267 kiểm tra. Edge đạt 14 kiểm tra tại FM02. Web đạt 5 bài, lint, typecheck và build.
- [x] Phase 5 · Tạo nhánh từ dev c8526fb và migration riêng cho cấu hình, lô và sai lệch.
- [x] Phase 5 · Nối đặt hàng web và app với API, thêm hoàn bất đồng bộ, phân quyền và đối soát theo lô.
- [x] Phase 5 · Đạt 107 bài mỗi hệ SQLite và MySQL, 381 lượt quyền đối tác, 195 yêu cầu tải. Đã phục hồi 112 bảng QA và kiểm tra bằng chứng.
- [x] Phase 5 · LOG-0015 · Đạt 110 bài và 3.524 kiểm tra mỗi bộ MySQL và SQLite. T02 web và app đạt. Còn nghiệm thu dịch vụ và thiết bị thật. Xem feature/PHASE_5.md.
- [x] Phase 5 · LOG-0016 · Đối soát hai chiều, kiểm tra phân trang, ngắt Redis QA khi bán POS. MySQL và SQLite mỗi bộ 110 bài, 3.564 kiểm tra.
- [x] LOG-0017 · Review PR #9, sửa hoàn lặp và đóng sai lệch trước khi hoàn đủ. SQLite 112 bài, MySQL QA 26 bài, web 6 bài và build đạt.
- [x] Rà soát 5 Phase · Nhánh codex/phase-1-5-audit từ dev 440afe0. Bổ sung xác minh liên hệ, OTP nhân viên và đặt lại mật khẩu.
- [x] Rà soát 5 Phase · Bổ sung số dư, lọc hoàn đơn hủy và lịch sử hoàn tiền. Thử lại thông báo độc lập và theo dõi lỗi theo chi nhánh.
- [x] Rà soát 5 Phase · Đã kiểm thử 29 đầu việc ở phạm vi local, SQLite 116/116, MySQL chạy lại nhóm lỗi đạt 8/8, Edge trên FM01–03, khôi phục khớp 112 bảng. Xem feature/AUDIT_PHASE_1_5.md.
- [x] Rà soát 5 Phase · Review PR #10 vào dev. Đã sửa mã cũ sau đổi liên hệ và lỗi gửi email khôi phục. SQLite đạt 118 bài, 3.712 xác nhận. Web đạt lint, typecheck, 6 bài và build.
- [x] Rà soát 5 Phase · Nhánh codex/phase-5-extensions từ 5319f63. Đã thêm nghiệp vụ kho, giao đối tác và hóa đơn mô phỏng, cân kg và hàng chờ tiền mặt POS. Đã nghiệm thu cục bộ.
- [x] Phase 5 mở rộng · FM01–03, 123/123 bài Laravel trên mỗi DB, Edge theo vai trò, khôi phục khớp 113 bảng. Xem [báo cáo](feature/PHASE_5_EXTENSIONS.md). Chưa tích hợp nhà cung cấp và thiết bị thật.
- [x] Review PR #11 · Sửa tách lốc trùng ID công thức, ngày lô theo chi nhánh, kiểm tra giá và tồn phiếu ngoại tuyến, bảo vệ hàng chờ khi đồng bộ và kết ca. SQLite 123 bài, 3.838 xác nhận. Web đạt lint, typecheck, 9 bài và build.
