# Nghiệm thu CMS và thương mại điện tử

Xem thêm [kết quả kiểm thử 20 mục Admin mới nhất](ADMIN_20_QA.md).

Nhánh `codex/full-feature-test` đã qua bộ kiểm thử local hiện có. Chưa đủ bằng chứng nghiệm thu toàn bộ [Phase 1](../feature/NGHIEP_VU_VA_KE_HOACH_TRIEN_KHAI.md#phase-1).

## Bốn lỗi hồi quy đã sửa

[StoreAcceptanceTest.php](../api/tests/Acceptance/StoreAcceptanceTest.php) đạt 4 ca với 31 assertions và đã nằm trong bộ mặc định.

| Lỗi trước đây | Kết quả sau sửa |
| --- | --- |
| Bán SKU đã tắt từ giỏ cũ | Kiểm tra lại trạng thái SKU, sản phẩm và chi nhánh tại bước báo giá và tạo đơn |
| Hoàn tất đơn chưa giao | Yêu cầu trạng thái đã giao và sự kiện có bằng chứng cho đơn giao tận nơi |
| Hai tab ghi đè giỏ | Cập nhật với phiên bản cũ bị từ chối. Web gửi version, client cũ bỏ qua trường này vẫn được hỗ trợ |
| Phản hồi còn xuất hiện khi ẩn bình luận cha | Danh sách và chi tiết cùng ẩn phản hồi |

## Bằng chứng kiểm thử

- Trong api chạy `php -d extension=pdo_sqlite vendor/bin/phpunit`. 41 test, 1.113 assertions, gồm [quyền truy cập và phiên](../api/tests/Feature/StoreAccessTest.php), [CMS và mua hàng](../api/tests/Feature/CmsCommerceTest.php) và [các luồng Phase 1](../api/tests/Feature/PhaseOneTest.php). Dùng SQLite trong bộ nhớ.
- Trong web chạy `pnpm lint && pnpm typecheck && pnpm test && pnpm build`. Đạt cả bốn bước, 4 test Node. Git diff --check sạch.
- Edge qua Web 5173 và API 8000 đọc 14 SKU, mở bài từ MySQL. Ghi trên Laravel 8001 với SQLite riêng. Đã đăng ký, thêm địa chỉ, bình luận, tìm Teriyaki, đặt đơn 35.000 − 3.500 + 5.000 = 36.500₫, hủy và kiểm tra chặn khách vào Admin. Admin mở 20 mục, tạo trang tĩnh và đọc qua Web khách. Mở mục chỉ xác nhận tải dữ liệu, chưa kiểm tra mọi nút.
- MySQL cô lập với hai tiến trình PHP cùng đặt đơn khi chỉ còn một sản phẩm. Một đơn được tạo, đơn kia bị từ chối, giữ đúng một đơn vị. Đã dọn schema tạm.

## Phạm vi và kết quả

| Phân hệ | Đã kiểm tra |
| --- | --- |
| CMS | Nháp, lịch phát hành, xuất bản, ẩn và lưu trữ, khôi phục bản sửa thành nháp, báo cáo bình luận và xử lý, banner theo chi nhánh, trang tĩnh |
| Cửa hàng và kho | Chặn ngoài vùng theo địa chỉ, ngày nghỉ ưu tiên lịch tuần, loại lô hết hạn, ưu tiên lô gần hết hạn, tồn an toàn, trả giữ lô sau hết hạn thanh toán, không gửi lại thông báo đã xử lý |
| Ưu đãi | Giới hạn SKU và thời gian, hoàn lượt mã khi hủy, đổi điểm vượt trần, tính lại lúc chốt. Đơn 12:59 có 100.000₫ hàng, giảm 28.000₫, đổi 16 điểm, giao 10.000₫. Tổng 74.000₫. Lúc 13:00 tổng đổi thành 92.000₫ và từ chối giá cũ |
| Giao nhận và sau bán | Phân công, giao thất bại rồi giao lại, bằng chứng, thu và đối soát COD, chặn đối soát trùng. Trả một phần cơm hoàn 24.000₫, trả 6 điểm đã dùng và đảo 1 điểm thưởng. Hàng trả mặc định cách ly |
| Thanh toán local | Kiểm tra lệch tiền, tham chiếu trùng, chưa trả tiền không xác nhận đơn, hết hạn nhả giữ, chuyển khoản muộn trước khi scheduler chạy chuyển sang chờ hoàn, chặn hoàn trùng |

## Chưa nghiệm thu

- OTP và gateway chỉ thử local. Chưa xác minh SMS, HTTPS, sandbox của nhà cung cấp, chữ ký webhook và chuyển tiền thực tế. Hoàn tiền trên hệ thống là ghi nhận nghiệp vụ.
- Vùng giao dựa vào tên khu vực khớp địa chỉ hoặc tọa độ nhập sẵn. Chưa tự chuyển địa chỉ chữ thành tọa độ. Cần kiểm tra biên bán kính, lịch qua đêm, nhiều phiên và giao diện di động.
- Chưa kiểm chứng đủ lịch sử giá đến muộn, tranh lượt mã cuối trên MySQL, mọi tổ hợp ưu đãi theo kênh và hạn mức, báo cáo theo quyền, xuất tệp và phục hồi khi dịch vụ nền gián đoạn. Cần kiểm thử thao tác ghi trên từng màn hình quản trị và E2E toàn bộ trên MySQL trước phát hành.
