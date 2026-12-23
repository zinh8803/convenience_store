# Nghiệm thu Phase 1 trên Edge và MySQL

Nhánh codex/full-feature-test. Thử các thao tác ghi trên schema MySQL riêng ở 127.0.0.1, dùng Laravel và Edge với cookie phiên và CSRF. Thu ngân và khách dùng hai phiên riêng. Không gửi SMS hoặc chuyển tiền. Theo P1-12 chưa có nhà cung cấp nên chỉ xác nhận giả lập nội bộ.

## Kết quả

| Nhóm | Phép thử và kết quả |
|---|---|
| Quyền | 32 tài khoản gồm 10 vai trò tại FM01, FM02, FM03 và hai tài khoản kiêm nhiệm, điều chuyển. 981 yêu cầu đăng nhập, tra quyền, đọc và chặn ghi, cộng 1.881 yêu cầu trong lượt kiểm tra mở rộng. Cả hai lượt không còn sai lệch. Số yêu cầu bao gồm kiểm tra danh tính, không phải số ca độc lập. |
| Thu hồi | Tạo vai trò, gán người dùng ở từng chi nhánh, mở danh sách đơn, tắt phân công và gọi lại ngay trong cùng phiên. Cả 3 lần API trả 403 và giao diện ngừng hiển thị đơn. |
| CMS và danh mục | Tạo, sửa, xóa thương hiệu, ngành hàng, đơn vị tính, hạng thành viên, chuyên mục và banner. Thử bài viết, duyệt, bình luận, báo cáo, ẩn, lưu trữ, trang tĩnh, sản phẩm, SKU, bật và tắt bán, giá chi nhánh. Kiểm tra banner chỉ xuất hiện ở đúng chi nhánh. |
| Mã và khuyến mãi | Tạo, sửa, ngừng và xóa dữ liệu chưa dùng ở đủ ba chi nhánh. Không xóa mã có lịch sử, chương trình có đơn hoặc mã, không xóa mã cuối khiến ưu đãi đang chạy tự áp dụng. Đã sửa lỗi 500 khi giảm hạn mức mỗi khách trên MySQL bật ONLY_FULL_GROUP_BY. |
| Cạnh tranh | MySQL REPEATABLE READ từng để cả hai đơn được ưu đãi khi FRESH10 chỉ còn một lượt. Sửa đếm lượt sử dụng bằng truy vấn khóa trong giao dịch. Chạy 6 vòng với hai phiên khách trên hai tiến trình Laravel, mỗi vòng một đơn thành công, một đơn bị từ chối, hủy trả lượt cho vòng sau. |
| Kho | Nhập thêm 2 đơn vị rồi tải lại trang thấy 12 → 14, 17 → 19 và 19 → 21. SKU quản lý lô trước đây cho bỏ trống rồi bị API từ chối. Đã bổ sung chọn lô và kiểm tra bắt buộc. Tạo và duyệt kiểm kê tại 3 chi nhánh. Thử nhận từng phần, chia thiếu, nhận tiếp, trả, ghi mất và lịch sử chỉ đọc. |
| Bán và giao | Thu ngân ghi giao dịch, xử lý đơn xác nhận, chuẩn bị, đóng gói và hoàn tất. Hoàn đơn hủy, shipper nhận và giao với bằng chứng, quản lý đối soát COD. Trên từng chi nhánh chạy OTP điểm local, kiểm tra sai tiền, sự kiện trùng, thanh toán giả lập 69.000 đồng, trả một phần 34.500 đồng và ngăn hoàn trùng. |
| Tác vụ nền | Dừng tiến trình sau khi ghi thông báo nhưng trước commit. Xác minh rollback và 47 sự kiện chờ. Khởi động lại tạo 47 thông báo, chạy tiếp vẫn 47. Bổ sung ca hồi quy gián đoạn và thử lại. |
| Tự động | Laravel 72 ca, 2.673 kiểm tra. Tập con PhaseOneWebTest trên MySQL riêng 8 ca, 101 kiểm tra. Web qua lint, typecheck, 4 test và build. Pint qua các tệp PHP thay đổi. |

## Mức bao phủ và vận hành

Các lượt Edge dùng thao tác trực tiếp trên giao diện và yêu cầu API trong phiên trình duyệt. Tập kiểm tra bổ sung bao gồm 20 danh sách Admin, CMS, tài khoản, CRM và catalog. Không coi mỗi yêu cầu API là một lượt bấm giao diện. Các luồng tài chính, đơn hàng và kho dùng hủy, hoàn, đảo trạng thái hoặc đối soát theo nghiệp vụ. Không bổ sung xóa cứng chứng từ. Chưa kiểm chứng mọi tổ hợp dữ liệu và thao tác trên mọi kích thước màn hình.

Đã dừng bốn tiến trình QA, xóa hai schema QA, ba ảnh bằng chứng và thông tin đăng nhập tạm. Web 5173 và Laravel 8000 dùng lại store_data với 3 chi nhánh, 15 sản phẩm, 15 đơn, 9 phiếu điều chuyển và 45 dòng số dư. Trang sản phẩm trên Edge hiển thị FreshMart Bến Nghé và Cơm gà Teriyaki. Dữ liệu mẫu có từ trước được giữ nguyên. Không có migration mới trong lượt này. Chưa nghiệm thu SMS, webhook ký bởi nhà cung cấp hay thanh toán và hoàn tiền ngoài hệ thống.
