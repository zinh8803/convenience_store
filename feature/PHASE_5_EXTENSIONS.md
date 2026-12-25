# Vận hành mở rộng Phase 5

Nhánh `codex/phase-5-extensions` xuất phát từ `dev` tại `5319f63`. Mở **Quản trị → Vận hành cửa hàng** ở `/admin/extensions` hoặc **Mở POS** ở `/pos`.

## Cài đặt và dữ liệu

- Chạy migration Laravel 000026 trước khi dùng bản mới. Migration thêm nhật ký `branch_operations` và đơn vị `KG` nếu chưa có. Không chạy seed trên dữ liệu vận hành. Khi quay lui, lưu nhật ký trước khi gỡ bảng và giữ đơn vị kg nếu đã được SKU sử dụng.
- Trên MySQL QA trống trong môi trường testing, sau migration chạy lần lượt StoreSampleSeeder, BranchStaffSeeder, BranchOperationsSeeder và PhaseFiveExtensionSeeder. Seeder cuối bổ sung gạo QA-KG và trà chai QA-TEA tại FM01, FM02, FM03. Seeder này từ chối store_data.
- GET `/api/v1/extensions?branch_id=1` trả thao tác được cấp, dữ liệu phục vụ nhập liệu và nhật ký 40 dòng mỗi trang. Lọc theo `ref` và `page`. POST `/api/v1/extensions/{action}` yêu cầu branch_id, ref và key UUID. Khi gửi lại phải giữ nguyên khóa và nội dung. Khóa đã dùng cho thông tin khác trả 409.

## Quy trình tại cửa hàng

| Chức năng | Thao tác và kiểm soát |
|---|---|
| Định mức nguyên liệu | Kho chọn SKU thành phẩm, sản lượng và từng nguyên liệu. Mỗi lần lưu tạo một phiên bản riêng. Chọn công thức, số mẻ, vị trí, lô và giá vốn đầu vào khi sản xuất. Số xuất bằng định mức nhân số mẻ, cộng tỷ lệ hao hụt và làm tròn lên 0,001. Đơn vị đếm phải ra số nguyên. |
| Bán cân ký | Tạo SKU đơn vị KG, cho phép phần lẻ và nhập giá theo kg. Tại POS nhập SKU và khối lượng thực tính theo kg, tối đa ba chữ số thập phân. Ví dụ 0,125 kg × 35.000 ₫/kg = 4.375 ₫. Tính tiền theo dòng và làm tròn đến đồng. |
| Tách lốc | Kho chọn SKU lốc và SKU lẻ khác nhau, nhập số lốc, tỷ lệ, lô và giá vốn. Nhập sáu chai từ lốc giá vốn 42.000 ₫ tạo giá vốn mỗi chai 7.000 ₫. Sản xuất và tách lốc cùng ghi chứng từ xuất và nhập trong một giao dịch. Theo dõi số chứng từ, lượng và giá vốn ở nhật ký. |
| Điều chuyển nhiều chặng | Người có quyền tại cả hai kho tạo phiếu. Kho gửi lập các điểm trung chuyển khi còn nháp. Kho nhận được thêm làm điểm cuối. Xuất bằng luồng cũ rồi xác nhận từng chặng theo thứ tự, kèm chi phí và chứng từ. Kho nhận chỉ nhập sau chặng cuối. Nhận từng phần và chia thiếu vẫn dùng luồng cũ. |
| Giao đối tác | Quản lý chọn đơn giao đã đóng gói chưa có shipper, ghi tên đối tác, mã vận đơn và phí. Xác nhận bằng mã khách và đúng tiền COD, hoặc nhận hàng trả về kèm lý do. Đối soát viên ghi số thực nhận hoặc mở tranh chấp nếu thiếu. Quản lý tất toán khi nhận đủ. |
| Hóa đơn | Thu ngân phát hành cho đơn hoàn thành đã thanh toán đủ. Lưu ảnh chụp dòng hàng và tổng thu sau hoàn. Nhân viên hoàn tiền tạo điều chỉnh giảm khi có khoản hoàn mới thành công. Mỗi bản liên kết bản trước. Mở nhật ký để tải JSON mô phỏng. |
| POS ngoại tuyến | Thu ngân có ca mở lưu phiếu tiền mặt khi mất mạng. Xem hướng dẫn dưới đây. |

Giao đối tác và hóa đơn chỉ chạy trong local/testing. Mọi dữ liệu đối tác được ghi nhận tại chỗ. Chưa gửi vận đơn, nhận webhook, ký số hay phát hành hóa đơn điện tử thật. Không dùng hóa đơn SIM để kê khai. Cân sử dụng số đo nhập tại POS, chưa đọc trực tiếp từ thiết bị cân.

<a id="pos"></a>
## Khi quầy mất mạng

1. Mở ca khi có mạng và đợi **Tiền mặt ngoại tuyến** hiển thị số SKU. Chỉ dùng khi giỏ trực tuyến trống. Giữ nguyên cửa sổ và hồ sơ trình duyệt của quầy.
2. Quét SKU hàng đếm hoặc nhập mã. Cấu hình hiện tại cho phép tối đa 20 món và 500.000 ₫ mỗi phiếu, tối đa 20 phiếu chờ trên giao diện. Bảng giá có hiệu lực 60 phút. Không dùng thẻ, QR, cân, thành viên hoặc điểm khi bán ngoại tuyến.
3. Xác nhận số tiền đã thu. Phiếu tạm nằm trong localStorage theo ca. Chưa trừ tồn trung tâm và chưa phải biên nhận máy chủ. Không xóa dữ liệu trình duyệt. Không hỗ trợ khởi động quầy từ đầu khi mất mạng.
4. Khi có mạng, chọn **Đồng bộ phiếu đầu** lần lượt trước khi kết ca. Máy chủ kiểm tra lại ca, quyền, giá và tồn. Khi mất phản hồi, gửi lại cùng phiếu để nhận biên nhận cũ. Nếu có xung đột, kiểm tra biên nhận và đối chiếu. Chỉ chọn **Ghi nhận hủy sau đối chiếu** khi đã xử lý tiền khách và có lý do. Máy chủ ghi dấu vết 0 đồng, không tự chuyển tiền.

## Kiểm thử cục bộ

Ngày 25/12/2026, toàn bộ 123 bài Laravel đạt trên SQLite và MySQL riêng, mỗi bộ 3.837 xác nhận. Sau khi hoàn tiền tại FM01, FM02 và FM03, mỗi hóa đơn mô phỏng giảm đúng 7.000 ₫. Yêu cầu điều chỉnh lặp trả 409. Cơ sở dữ liệu ghi đúng một phiếu ngoại tuyến thử nghiệm ở mỗi chi nhánh. Lần sao lưu cuối mất 0,851 giây và nạp lại mất 4,055 giây.

- Kiểm thử tự động mới ở [ExtensionsTest.php](../api/tests/Feature/ExtensionsTest.php). Các ca kiểm tra nhập xuất nguyên tử, chống lặp, lô hết hạn, sai thứ tự chặng, OTP giao hàng, COD, điều chỉnh hóa đơn, độ chính xác khối lượng, thay đổi giá và thiếu hàng khi đồng bộ.
- Edge đã thử admin chuỗi, quản lý, xem, đơn hàng, kho, duyệt kho, thu ngân, hoàn tiền, đối soát, báo cáo, shipper, kiêm nhiệm, chuyển kho và khách. Có kiểm tra quyền ngoài phạm vi. Các thao tác ghi chạy với vai trò phù hợp từng chức năng.
- 1.412 kiểm tra ma trận mới trên 34 tài khoản. Hồi quy gồm 1.749 kiểm tra admin, 1.881 phân quyền, 749 quyền POS và 381 quyền đối tác. Bộ đăng nhập OTP tại lớp dịch vụ đạt 33 nhân viên và quản trị cùng 2 khách. Lượt đầu có thời gian chờ ở FM03 và báo cáo FM02, chạy lại đã đạt.
- Cả ba chi nhánh đều đã thử sản xuất, tách lốc, điều chuyển nhiều chặng, giao đối tác, trả về, xử lý COD, hóa đơn mô phỏng, cân và lưu phiếu ngoại tuyến. Edge đã thử ngắt mạng, kết nối lại, tải lại trang và đồng bộ. POS cũ qua 42 kiểm tra, 13 kiểm tra mất phản hồi và ngắt Redis. Luồng chia thiếu đạt 27 kiểm tra.
- Đã thử tranh SKU cuối, tranh mã ưu đãi, tranh nhận đơn, luân chuyển token, app khách và shipper qua Expo web, đối soát bốn kênh mô phỏng và hoàn tám khoản qua hai lượt xử lý. Tải đọc QA 195 lượt, p95 ở mức đồng thời 1/4/8 lần lượt 88/142/120 ms. Khôi phục khớp 113 bảng MySQL.
- Web đạt lint, typecheck, 6 bài và build. Shared 8 bài, app khách 6 bài, shipper 2 bài. Cả hai app đạt lint, typecheck và Expo export. POS Windows publish Release thành công. Kịch bản Edge và bản chạy MySQL điều chỉnh cấu hình DB nằm ngoài repo.
- Chưa nghiệm thu thiết bị vật lý, dịch vụ giao hàng, cổng thanh toán hoặc hóa đơn thật. Không triển khai lên production và không ghi dữ liệu vào store_data.
