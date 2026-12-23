# Rà soát Phase 1 trên hai giao diện web

Phạm vi đối chiếu theo [đặc tả Phase 1](../feature/NGHIEP_VU_VA_KE_HOACH_TRIEN_KHAI.md). Nhánh codex/full-feature-test. Đợt này bổ sung migration 000021. Chạy migration tiến trên cơ sở dữ liệu hiện hữu, giữ tài khoản và chứng từ. Không chạy migrate:fresh hoặc nạp lại StoreSampleSeeder vào store_data.

| Nhóm | Thay đổi và bằng chứng |
|---|---|
| P1-01 đến P1-05 | Kiểm tra khởi động, đăng nhập, quyền truy cập 20 mục, nhân sự theo chi nhánh, thời hạn và nhiều vai trò. Xem AdminWorkflowTest, BranchStaffTest, StoreAccessTest. |
| P1-06 và P1-07 | Gửi duyệt, trả nháp, duyệt đăng, hẹn giờ, lịch sử, sản phẩm gắn bài viết, banner liên kết SKU, dải ưu đãi, thay giá theo lịch và xem lịch sử. Kiểm tra công khai trước và sau khi duyệt, SKU sai, lưu trữ và trùng giá. |
| P1-08 đến P1-10 | Chạy lại kho, kiểm kê, điều chuyển một phần và phân bổ thiếu theo SKU, mã ưu đãi, điểm, giỏ, báo giá, sửa giỏ cùng phiên và SKU ngừng bán. Xem TransferReceiptTest, TransferSplitTest, PhaseOneTest và StoreAcceptanceTest. |
| P1-11 và P1-12 | Sau khi mất phản hồi đặt hàng, tra theo Idempotency-Key của khách hiện tại. Trình duyệt Edge trên dữ liệu riêng đã gửi một POST, máy chủ lưu thành công, thử bỏ phản hồi rồi web tra một lần và mở đúng đơn. Thử COD, chuyển khoản và cổng giả lập nội bộ. |
| P1-13 và P1-14 | Lọc đơn, ghi nhận đóng gói và trả lời hỗ trợ. Quản lý mẫu có quyền phân công và đối soát COD tại chi nhánh phụ trách. Shipper xem đơn được giao và ghi sự kiện. Thử chặn phân công khác chi nhánh, chặn đối soát COD sai chi nhánh và lặp ở cả FM01, FM02, FM03, chặn đóng gói và trả lời lặp. |
| P1-15 và P1-16 | Bằng chứng trả hàng lưu riêng, kiểm tra quyền đọc, trạng thái yêu cầu. Chạy lại trả một phần, đảo điểm, hoàn, báo cáo theo ngày đặt đơn, tiền thu, tiền hoàn, COD, mã và điểm đã dùng. Edge tải được CSV. |
| P1-17 | Sao lưu schema MySQL thử, phục hồi sang schema tách biệt và đối chiếu checksum 104 bảng. Đã dọn hai schema. Chưa mở Phase 2. |

## Phạm vi thực thi

- Laravel với SQLite cô lập đạt 70 ca, 2.632 kiểm tra. Sáu ca PhaseOneWebTest cũng chạy trên MySQL riêng với 66 kiểm tra. Kết quả MySQL này là tập con của bộ Laravel.
- Web đạt lint, typecheck, 4 kiểm thử và build. Edge thử trang theo vai trò với quản trị chuỗi, khách trên màn hình 390 px, quản lý, xem, đơn, kho, duyệt kiểm kê, thu ngân, hoàn tiền, đối soát, báo cáo, shipper, chuyển kho và tài khoản kiêm nhiệm. Thao tác ghi dùng môi trường riêng.
- Trên store_data, 32 tài khoản mẫu đăng nhập qua web API, kiểm tra /me, chi nhánh, một chức năng được phép, từ chối quản lý vai trò và thử lọc ngoài phạm vi với các tài khoản ngoài nhóm shipper. Kiểm tra riêng danh sách nhân viên giao cho quản lý. Web /api/v1/home trả 200. Giữ 9 phiếu và 45 dòng số dư. Không đưa mật khẩu vào báo cáo.
- Chạy lại từ api bằng php -d extension=pdo_sqlite vendor/bin/phpunit và từ web bằng pnpm lint, pnpm typecheck, pnpm test, pnpm build.

## Giới hạn ở lượt đầu

Xem [kết quả kiểm tra bổ sung trên Edge và MySQL](PHASE_ONE_MYSQL.md) để biết các mục đã được xác minh tiếp.

Chưa chạy mọi tổ hợp thao tác ghi × vai trò × chi nhánh trên trình duyệt với MySQL, chưa xác nhận tranh lượt mã cuối đồng thời trên MySQL hoặc khôi phục khi worker bị gián đoạn. Chưa xác minh dịch vụ SMS, webhook có chữ ký hoặc giao dịch ngân hàng bên ngoài. Vùng giao dùng địa chỉ và tọa độ có sẵn. Các kết quả local chưa đủ để duyệt phát hành production.
