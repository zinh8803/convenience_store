# Kiểm thử 20 mục Admin

Nhánh `codex/full-feature-test`. Phạm vi gồm 20 mục đã mở ở đợt trước và màn hình Giá bán và tồn kho để kiểm tra phân quyền. Thử các thao tác trên Edge với Laravel 8001 và SQLite tách biệt. Không dùng dữ liệu cửa hàng để ghi thử. Bộ [AdminWorkflowTest](../api/tests/Feature/AdminWorkflowTest.php) chạy cùng [StoreAccessTest](../api/tests/Feature/StoreAccessTest.php), [PhaseOneTest](../api/tests/Feature/PhaseOneTest.php), [ImageLibraryTest](../api/tests/Feature/ImageLibraryTest.php) và [CmsCommerceTest](../api/tests/Feature/CmsCommerceTest.php).

## Các ca đã chạy

Các thao tác trên cùng dòng có thể được kiểm tra ở những lớp khác nhau. Cột Edge ghi những thao tác đã thực hiện trực tiếp qua giao diện. Cột API bao gồm giới hạn của hợp đồng hiện tại. Các thao tác PATCH và DELETE không hỗ trợ đã được gửi tới API trong môi trường cô lập và nhận 404 hoặc 405. Không thêm xóa cứng vào chứng từ, giao dịch hoặc dữ liệu có liên kết.

| # | Mục | Edge | API và giới hạn |
|---|---|---|---|
| 1 | Sản phẩm | Tạo, đổi tên, giữ hãng và danh mục khi sửa | Tạo hai SKU, giữ số 0 đầu barcode, bật ở A, tắt ở B, ngừng bán sản phẩm. Không xóa cứng |
| 2 | Ngành hàng | Tạo, sửa, xóa | Kiểm tra slug trùng, đọc lại. Đã xác minh PATCH, DELETE và 404 sau khi xóa |
| 3 | Thương hiệu | Tạo, sửa, xóa | Bỏ trống trạng thái, kiểm tra trùng. Đã xác minh PATCH, DELETE và 404 sau khi xóa |
| 4 | Đơn vị | Tạo, sửa, xóa | Kiểm tra trùng sau chuẩn hóa mã. Đã xác minh PATCH, DELETE và 404 sau khi xóa |
| 5 | Kho ảnh | Tải PNG lên | Dùng chung ảnh, gỡ liên kết riêng, từ chối tệp không hợp lệ. Không xóa ảnh gốc qua Admin |
| 6 | Hạng thành viên | Tạo, sửa, xóa | Kiểm tra mã, thứ hạng trùng. Đã xác minh PATCH, DELETE và 404 sau khi xóa |
| 7 | Chuyên mục | Tạo, sửa, xóa mục trống | Chặn tự làm cha và xóa mục còn bài |
| 8 | Banner | Tạo, sửa, giữ ảnh và chi nhánh, xóa | Thay ảnh, lọc theo chi nhánh, chặn ngày kết thúc trước ngày bắt đầu kể cả chỉ sửa một mốc |
| 9 | Trang tĩnh | Tạo và sửa | Nháp, đăng, lưu trữ, kiểm tra truy cập công khai. Không xóa cứng |
| 10 | Báo cáo vi phạm | Ẩn bình luận, đóng báo cáo, tải lại xác nhận đã biến mất | Khách gửi báo cáo, chặn phản hồi có cha bị ẩn, trả 404 khi đóng ID không tồn tại |
| 11 | Bài viết | Tạo nháp, sửa, giữ chuyên mục | Hẹn giờ, đăng, khôi phục bản cũ, lưu trữ. Không xóa cứng |
| 12 | Bình luận | Duyệt rồi ẩn | Kiểm tra quyền kiểm duyệt, phản hồi một cấp và ẩn theo cha |
| 13 | Doanh thu | Đối chiếu 49.000 + 35.000 + 35.000 = 119.000₫ tại Bến Nghé sau hai lượt đặt đơn thử | Chỉ tính đơn hoàn tất, không cộng đôi thanh toán. Báo cáo chỉ đọc |
| 14 | Cảnh báo hạn dùng | Đọc đúng mã lô vừa nhập | Loại lô không còn tồn, xác nhận lô còn hàng sắp hết hạn. Chỉ đọc |
| 15 | Kiểm kê | Duyệt phiếu do người khác lập | Tạo, điều chỉnh tồn, chặn tự duyệt, duyệt trùng, trùng dòng, thiếu số lượng và sai lô |
| 16 | Thanh toán | Ghi nhận lệch tiền, kiểm tra cảnh báo và xác nhận lại đúng 35.000₫ | Tham chiếu trùng, sai số tiền, thanh toán muộn và hoàn. Không chuyển tiền thật |
| 17 | Sự kiện thanh toán | Tìm lại sự kiện theo mã đối soát | Kiểm tra không ghi trùng. Nhật ký chỉ đọc |
| 18 | Phân công | Gán người vào chi nhánh, ngừng phân công, kiểm tra lại trên cùng phiên | Gán lại không làm mất mã nhân viên, không tự kích hoạt lại phân công đã tắt |
| 19 | Vai trò | Tạo quyền, tạo vai trò, gán quyền xem | Gỡ quyền, chặn gán quyền toàn chuỗi vào chi nhánh. Không xóa cứng |
| 20 | Đơn hàng | Xác nhận và hoàn tất đơn nhận tại quầy đã trả tiền | Kiểm tra chi nhánh, trạng thái không hợp lệ, hủy, giao hàng có bằng chứng. Không xóa đơn |

## Phân quyền theo chi nhánh

- Quản trị toàn chuỗi đọc được cả 20 mục. Nhân viên thử nghiệm mỗi chi nhánh chỉ được cấp quyền đơn hàng. 19 mục còn lại trả 403 với các tài khoản này. Phải cấp quyền riêng cho kho, thanh toán và doanh thu. Vai trò shipper có luồng được phân công riêng.
- Dữ liệu đầu mỗi ca API có 1 đơn chi nhánh 1, 1 đơn chi nhánh 2, 0 đơn chi nhánh 3. Kiểm tra danh sách mặc định, lọc sang nơi khác, xem theo ID, cập nhật theo ID, quyền khác nhau giữa hai nơi, lịch bắt đầu tương lai, thu hồi quyền và ngừng phân công.
- Edge dùng hai phiên độc lập. Tài khoản được phép xem ở Thảo Điền thấy duy nhất đơn thuộc chi nhánh này, không thấy nút xác nhận, không mở được Thanh toán. Sau khi quản trị viên ngừng phân công, phiên cũ bị chặn khi tải lại Admin. API kiểm tra quyền mỗi yêu cầu. Màn hình đã mở không nhận cập nhật tức thì qua WebSocket.
- Ca đóng báo cáo ban đầu đọc trạng thái trước khi React tải lại. Đã kiểm tra bản ghi resolved_at, chờ mục bị gỡ khỏi DOM rồi tải lại danh sách và xác nhận không còn báo cáo.

## Danh mục và quyền chi nhánh bổ sung

- Ngành hàng, thương hiệu, đơn vị và hạng thành viên dùng chung toàn chuỗi. PATCH cho phép sửa từng trường. DELETE trả 204 nếu xóa thành công và 422 khi đang có liên kết. Đã thử chặn xóa ngành hàng có con, ngành hàng và thương hiệu gắn sản phẩm, đơn vị gắn SKU và hạng thành viên có lịch sử. Kiểm tra vòng lặp cha con và mã đơn vị cũ viết hoa.
- Trong Vai trò, chọn Tạo mã quyền nếu chưa có mã. Chọn quyền gợi ý, lưu, rồi cập nhật quyền cho vai trò phạm vi Chi nhánh. Tại Phân công chọn nhân viên, chi nhánh và vai trò tương ứng. Không tự cấp quyền mới cho nhân viên hiện có.
- Mỗi quyền có tập chi nhánh riêng. API đối chiếu vị trí kho, cả hai đầu chuyển kho hoặc đơn hàng của thanh toán. Thử ở 3 chi nhánh với tài khoản chỉ đọc, thử một người có quyền khác nhau tại 2 nơi, kiểm tra lọc chéo chi nhánh, ghi sổ khi chỉ có quyền tạo, duyệt, ghi nhận và hoàn tiền đúng hoặc sai nơi. Thu hồi quyền có hiệu lực ở yêu cầu tiếp theo.
- Edge kiểm tra nhân viên chỉ đọc tại Bến Nghé. Thấy 14 dòng tồn, 1 dòng doanh thu, các thanh toán, sự kiện, cảnh báo và phiếu kiểm kê của chi nhánh. Không có nút nhập kho, duyệt, ghi nhận và hoàn tiền. Khi ngừng phân công, tải lại bị chặn. Một tài khoản khác lập được phiếu kiểm kê từ màn hình tồn kho nhưng không có nút duyệt hoặc nhập hàng. Đã đổi bộ lọc báo cáo từ Thảo Điền sang Bến Nghé và đối chiếu doanh thu.
- Báo cáo theo chi nhánh là Doanh thu gồm cả tiền hoàn và COD. Báo cáo vi phạm thuộc kiểm duyệt nội dung chung. Thông tin gốc của lô dùng chung cho nhiều kho, chỉ cấp quyền cập nhật ở cấp toàn chuỗi.

| Chức năng | Mã quyền |
|---|---|
| Tồn kho và hạn dùng | admin.inventory.balances, admin.inventory.alerts |
| Kiểm kê | admin.inventory.stock_counts.index, admin.inventory.stock_counts.store, admin.inventory.stock_counts.approve |
| Chứng từ kho | admin.inventory.documents.index, admin.inventory.documents.store, admin.inventory.documents.post. Nhập và ghi sổ ngay cần cả store và post |
| Điều chuyển | admin.inventory.transfers.index, admin.inventory.transfers.store |
| Thanh toán | admin.payments.index, admin.payments.record, admin.payments.events, admin.refunds.store |
| Doanh thu | admin.sales.report |

## Chạy lại

Trong api chạy `php -d extension=pdo_sqlite vendor/bin/phpunit --filter AdminWorkflowTest` cho 14 ca, 729 assertions. Chạy `php -d extension=pdo_sqlite vendor/bin/phpunit` cho toàn bộ 55 ca, 1.859 assertions. Trong web chạy `pnpm lint && pnpm typecheck && pnpm test && pnpm build` đạt đủ, gồm 4 test Node. Kiểm thử Edge là lượt kiểm tra trên máy local với dữ liệu thử, không nằm trong pnpm test.

MySQL dùng schema tạm độc lập với dữ liệu mẫu. Đạt 14 ca, 728 assertions. Sau khi thêm kiểm tra chống xóa hạng có lịch sử, chạy lại riêng ca danh mục đạt 62 assertions. Các ca này cũng nằm trong bộ SQLite.
