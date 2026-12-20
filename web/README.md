# FreshMart 24/7 — Web Chuỗi Cửa Hàng Tiện Lợi & Cổng Quản Trị (`web/`)

Ứng dụng Web React 19 + TypeScript Strict + Vite 8 xây dựng theo đặc tả tại `feature/`, bao gồm đầy đủ hai phân hệ trong Phase 1:

1. **Web Mua Hàng Khách Hàng (`CUSTOMER_WEB` — `/`)**:
   - Trang chủ chiến dịch, ưu đãi Giờ vàng bữa trưa (-25%), nạp nhanh **Đơn mẫu 74.000đ** đúng trang 10 đặc tả.
   - Thực đơn & Hàng hóa (`/san-pham`): lọc ngành hàng 2 cấp, tìm kiếm mã SKU/barcode, hiển thị hạn lô FEFO, thời gian hâm nóng & cảnh báo chất gây dị ứng.
   - Đổi chi nhánh an toàn (`/cua-hang` & hộp chọn đầu trang): tính khoảng cách Haversine, đối chiếu vùng giao nhỏ nhất bao phủ và kiểm tra chênh lệch giá/tồn giỏ hàng trước khi chuyển chi nhánh (Kịch bản `T02`).
   - Bản tin CMS & Bình luận 1 cấp (`/tin-tuc`, `/tin-tuc/:slug`): bình luận mới ở trạng thái `pending` chỉ hiển thị với tác giả & kiểm duyệt viên (Kịch bản `T01`).
   - Giỏ hàng, Báo giá Server Quote & Thanh toán (`/gio-hang`, `/thanh-toan`): áp mã giảm giá (`BAC10`, `VANG15`, `DEMO10`, `WELCOME20`), đổi điểm thưởng 1 điểm = 500đ (trần 20%) kèm bước xác thực OTP điểm (`123456` → `points_proof`) và `Idempotency-Key` chống đặt đơn lặp (`A09`).
   - Theo dõi đơn & Đổi trả sau bán (`/don-hang`, `/don-hang/:id`): hủy đơn ở `PLACED`, mua lại đơn cũ, tạo phiếu trả hàng một phần/toàn bộ (`T08`).
   - Thành viên & Quản lý Phiên thiết bị (`/tai-khoan`): thẻ Đồng / Bạc / Vàng, sổ địa chỉ, thông báo và xác thực lại 5 phút (`POST /auth/reauth`) để thu hồi phiên điện thoại bị mất từ xa (`A05`).

2. **Cổng Quản Trị Chuỗi & Chi Nhánh (`ADMIN_WEB` — `/admin/*`)**:
   - Route Guard chặn truy cập `403 FORBIDDEN` khi phiên không thuộc `ADMIN_WEB` và chặn thao tác chéo chi nhánh (`T11`).
   - Điều phối đơn hàng (`PLACED` → `CONFIRMED` → `PREPARING` → `READY` → `OUT_FOR_DELIVERY` → `COMPLETED`), đối soát nộp quỹ COD, duyệt hoàn tiền phiếu trả.
   - Quản lý giá chi nhánh, nhập lô hàng FEFO mới, bật/tắt nhận đơn online từng cửa hàng, xuất bản/gỡ bài CMS tức thì, duyệt bình luận, phát hành coupon, chăm sóc điểm CRM, đối soát két ca POS và cấu hình `seting_system` + `audit_logs`.

## Chạy ở chế độ Fake Data (mặc định trên nhánh `feature/web`)

```bash
cd web
pnpm dev
```

## Kết hợp với Laravel API sau khi merge MR `feature/api` vào `dev`

Ứng dụng đã chuẩn bị sẵn `src/api/httpClient.ts` (Sanctum SPA CSRF `/sanctum/csrf-cookie`, `X-XSRF-TOKEN`, `Idempotency-Key`, xử lý `204 No Content` & `419`), proxy Vite (`/api` và `/sanctum` → `http://127.0.0.1:8000`) và hợp đồng TypeScript khớp các `JsonResource` của nhánh `feature/api`.

Sau khi merge hai nhánh vào `dev`, tạo `web/.env` từ `web/.env.example`:

```env
VITE_API_MODE=api
VITE_API_BASE_URL=
```
