# Tài khoản mẫu theo chi nhánh

Đăng nhập tại [Tài khoản](http://127.0.0.1:5173/tai-khoan), sau đó mở [Admin](http://127.0.0.1:5173/admin). Đăng xuất trước khi đổi vai trò. Dùng cửa sổ riêng tư để thử hai người cùng lúc.

Danh sách email và mật khẩu riêng trên máy nằm ở `api/storage/app/branch-qa.md`. Tệp này được Git bỏ qua. Không đưa mật khẩu vào commit. Các thao tác ghi sẽ thay đổi dữ liệu local.

Mỗi vai trò trong bảng có một tài khoản ở mỗi chi nhánh. Ghép tên đăng nhập với `.fm01@freshmart.test` cho Bến Nghé, `.fm02@freshmart.test` cho Thảo Điền hoặc `.fm03@freshmart.test` cho Võ Thị Sáu.

| Tên đăng nhập | Quyền cần thử |
|---|---|
| quanly | 22 quyền vận hành của chi nhánh. Không quản trị nhân sự, danh mục hay CMS toàn chuỗi |
| xem | Chỉ đọc đơn, kho, thanh toán và doanh thu |
| don | Xem danh sách, chi tiết, cập nhật trạng thái đơn |
| kho | Xem tồn, lô, phiếu, lập kiểm kê, nhập và ghi sổ kho |
| duyet | Xem kho, duyệt phiếu kiểm kê do người khác lập |
| thungan | Xem thanh toán và sự kiện, ghi nhận tiền |
| hoan | Xem thanh toán và sự kiện, hoàn tiền hợp lệ |
| doisoat | Xem thanh toán và sự kiện, không ghi nhận hoặc hoàn tiền |
| baocao | Chỉ xem doanh thu, tiền hoàn và COD |
| shipper | Chỉ xem giao hàng đang được giao cho chính mình. Danh sách có thể trống |

Hai tài khoản dùng nhiều chi nhánh

- `kiemnhiem@freshmart.test` quản lý FM01, chỉ đọc FM02, không có quyền FM03. Thử đổi bộ lọc chi nhánh và so sánh các nút thao tác.
- `chuyenkho@freshmart.test` xem tồn và xem, lập phiếu chuyển kho giữa FM01 và FM02. Dùng [Điều chuyển kho](http://127.0.0.1:5173/admin/transfers) để lập phiếu giữa FM01 và FM02, xuất, nhận và hủy nháp theo quyền từng đầu kho. Không được lập phiếu sang FM03. Xem [quy trình và dữ liệu mẫu](TRANSFER_QA.md).

Thử quy trình kiểm kê bằng `kho.fm01@freshmart.test` ở Giá bán và tồn kho → chọn SKU → Kiểm kê SKU. Sau đó đăng nhập `duyet.fm01@freshmart.test` để xem phiếu. Đối chiếu bằng `duyet.fm02@freshmart.test` để xác nhận không thấy phiếu này. Duyệt phiếu sẽ cập nhật số tồn thực tế.

## Khởi tạo trên máy local mới

Trong thư mục api, sau khi có ba chi nhánh từ StoreSampleSeeder, chạy `php artisan db:seed --class=BranchStaffSeeder`. Seeder chỉ chạy ở local hoặc testing. Chạy lại giữ nguyên mật khẩu và bổ sung quyền điều chuyển cho các cấu hình mẫu cũ khớp, bao gồm [xử lý báo thiếu](RECEIPT_QA.md) dành cho quản lý. Nếu tài khoản hoặc vai trò trùng nhưng cấu hình khác, kiểm tra lại trước khi xử lý. Mật khẩu sinh ngẫu nhiên chỉ lưu lần tạo đầu trên local.
