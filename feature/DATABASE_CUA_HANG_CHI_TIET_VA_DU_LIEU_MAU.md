# THIẾT KẾ DATABASE CỬA HÀNG TIỆN LỢI

Bản review 1.0 | 20/12/2026 | 104 bảng | Dữ liệu giả lập

## Phạm vi và trạng thái

Bản review 1.0 - ngày 20/12/2026. Đây là thiết kế đề xuất được mở rộng từ trao đổi và tài liệu kiến trúc đã chốt; chưa tạo migration hoặc chạy ứng dụng.

Tài liệu gồm 104 bảng: 91 bảng nghiệp vụ/hạ tầng ứng dụng trung tâm (có bảng tùy chọn), 7 bảng kỹ thuật phụ thuộc driver và 6 bảng SQLite POS offline. Mỗi bảng có mục đích, phase, kiểu dữ liệu, NULL/default, khóa, quan hệ, quy tắc và dữ liệu mẫu.

Các ID, người dùng, email example.test, mã quét, địa chỉ, đường dẫn ảnh, hash và token trong tài liệu đều là giả lập. Các chuỗi DEMO_HASH/DEMO_PAYLOAD không phải credential, chữ ký hay dữ liệu serialize thực thi được. Không dùng trực tiếp làm seed production.

Dữ liệu mẫu là snapshot để review, không phải bộ SQL import đầy đủ: một số bảng lịch sử chỉ trích sự kiện cuối. FK mẫu được kiểm tra; lịch sử lifecycle, event đầy đủ và thư viện framework phải hoàn thiện khi viết seed/migration.

Markdown và PDF được sinh từ cùng một mô hình dữ liệu. Nội dung bảng/cột/mẫu tương đương; PDF hiển thị mẫu đầu trong cột Ví dụ, các dòng mẫu bổ sung trình bày dưới dạng khác biệt so với mẫu đầu để tránh bảng ngang quá rộng.

## Quy ước kiểu dữ liệu và khóa

MySQL trung tâm dùng BIGINT UNSIGNED cho ID/FK; số tiền VND chốt dùng BIGINT có kiểm tra dấu theo nghiệp vụ. Giá vốn có thể dùng DECIMAL(20,6), số lượng DECIMAL(18,3); SKU bán theo cái/chai vẫn kiểm tra số nguyên. Không dùng FLOAT cho tiền.

PK là khóa chính; UQ là unique; IX là index đề xuất. NULL=Có nghĩa là cột được bỏ trống. Bắt buộc truyền nghĩa là chưa đặt DEFAULT SQL. Thứ tự enum trong mô tả không phải giá trị mặc định.

Các mã trạng thái dùng VARCHAR(40) với validation và CHECK phù hợp phiên bản MySQL. Có thể chọn native ENUM sau review nhưng không tự thay đổi tên trạng thái giữa các module.

Mốc nghiệp vụ dùng DATETIME(6) UTC, ngày/giờ lịch cửa hàng theo timezone IANA. created_at/updated_at do ứng dụng ghi, không mặc định suy diễn là thời điểm nghiệp vụ.

SQLite không thực thi DECIMAL như MySQL: tiền dùng INTEGER, quantity dùng decimal text/scale integer với validation. Bật PRAGMA foreign_keys=ON cho quan hệ local. Các server_*_id là tham chiếu logic qua API, không có FK liên database.

Mặc định ON DELETE RESTRICT, ON UPDATE RESTRICT cho quan hệ nghiệp vụ đã phát sinh giao dịch. Chỉ chọn CASCADE cho bảng nối/dữ liệu tạm sau review. Không xóa cứng đơn, payment, movement hoặc chứng từ posted.

Các quan hệ mô tả N:1 là chiều từ bảng con đến bảng cha; cha có 0..N con. Nếu FK con có UQ riêng thì cha tối đa một con. Các cột nullable cho phép con chưa có cha. Bảng nối có khóa kép tạo N:N.

Unique có cột NULL không tự bảo đảm chỉ một ca mở, một địa chỉ mặc định hay một dòng không có lot. Các trường hợp đó dùng khóa chuẩn hóa/generated key phù hợp hoặc transaction khóa bản ghi cha; phải test đồng thời.

## Giả định nghiệp vụ phải duyệt

Một doanh nghiệp, nhiều chi nhánh; không có tenant_id. Một đơn thuộc một chi nhánh. Chưa hỗ trợ một đơn nhiều chi nhánh hoặc nhiều kiện; deliveries.order_id unique.

Một POS tương ứng một két tiền; chỉ một ca open/reconciling. Nhiều POS chung két cần bảng cash_drawers riêng.

Một SKU tương ứng một đơn vị cơ sở. Chưa có quy đổi thùng/lốc/hộp; nếu bán cùng nguồn tồn theo nhiều quy cách cần thêm bảng packaging/conversion trước migration.

Giá mẫu được mô hình hóa bằng subtotal - discount + tax bổ sung + shipping. Mẫu tax=0 chỉ để minh họa, không khẳng định miễn thuế. Nếu giá đã gồm thuế thì tax_total là phần bóc tách, không cộng hai lần.

Phí giao mẫu 5.000 VND là giả lập. Ngưỡng bạc/vàng và tỷ lệ điểm chỉ là ví dụ, không phải quy tắc đã được chủ dự án duyệt.

Giữ tồn chưa làm giảm on_hand. Xuất bán tiêu thụ giữ tồn, giảm on_hand và ghi movement trong transaction. Mẫu chọn xuất hàng khi bán tại quầy hoặc bàn giao shipper; phải chốt rõ trong implementation.

Trả hàng một phần không trả lượt coupon trong phương án mẫu. Thu hồi điểm và chi tiêu xét hạng theo giá trị hàng hóa hoàn lại, không gồm phí ship.

Chưa bao gồm kế toán tổng hợp, công nợ nhà cung cấp, tính lương, hóa đơn điện tử, mua X tặng Y tùy ý, loyalty hết hạn theo từng đợt hoặc danh mục đánh giá sản phẩm.

## Kịch bản dữ liệu mẫu để đối chiếu

Nhân sự: user 1 là nhân viên demo (được cấp thêm admin để duyệt mẫu); user 2 là khách với customers.id=1; user 3 là shipper với branch_users.id=2. Không áp dụng phân quyền mẫu này vào production.

Catalog: SKU DEMO-JUICE-250, giá 20.000 VND/chai, lô LOT-DEMO-202612. Nhập 100 chai, giá vốn 12.000 VND/chai qua PO và phiếu nhập số 1.

Đơn ORD-DEMO-001 tại POS: 2 chai x 20.000 = 40.000; coupon DEMO10 giảm 4.000; thu tiền mặt 36.000. Khách trả 1 chai còn nguyên; nhập lại kho 1, hoàn 18.000.

Đơn ORD-DEMO-002 qua web: 1 chai 20.000 + ship 5.000 = 25.000; shipper thu COD 25.000 và bàn giao đủ cho quỹ quản lý ngoài két POS ca 1.

Tồn cuối: 100 - 2 + 1 - 1 = 98. Phiếu chuyển 5 chai đang draft không làm đổi tồn. Phiếu kiểm kê đếm đủ 98.

Két POS: đầu ca 100.000 + thu 36.000 - hoàn 18.000 = 118.000. COD 25.000 không cộng vào két này vì mẫu bàn giao quỹ quản lý riêng.

Tổng tiền khách đã trả 61.000; hoàn 18.000; ròng 43.000 = hàng hóa 38.000 + phí ship 5.000. Không cộng cod_collections vào doanh thu lần nữa.

Loyalty tùy chọn: tích 36, thu hồi 18, tích thêm 20 = 38 điểm. Chi tiêu xét hạng mẫu 38.000 VND.

Bảng POS local minh họa một đơn offline khác chưa đồng bộ, chưa cộng vào tồn/tiền trung tâm. Webhook mẫu chưa khớp đơn nên không ghi payment.

## Phân phase và thứ tự migration

Phase 0: khóa phiên bản framework/driver; tạo nền tảng và bảng kỹ thuật đúng migration chính thức. Phase 1A: tài khoản, role, chi nhánh, catalog, nhập kho, auth. Phase 1B: giỏ, đơn, reservation, payment cơ bản, idempotency.

Phase 1C: khuyến mãi, CMS/CRM, thành viên, payment gateway, đổi trả. Phase 2: POS/ca/két. Phase 3A-3B: mobile, push, giao hàng/COD. Phase 4: offline, chuyển kho/kiểm kê nâng cao theo nhu cầu.

Đây là schema đích có tham chiếu chéo phase. Ở phase sớm, chưa thêm FK đến bảng chưa tồn tại (ví dụ orders.cashier_shift_id, auth_sessions.pos_terminal_id); thêm cột nullable/FK ở migration phase sau.

Có vòng phụ thuộc hợp lệ như returns -> orders và inventory_documents -> returns, stock_counts -> inventory_documents. Tạo bảng nền trước; thêm FK theo migration riêng sau khi cả hai đầu tồn tại. Không tắt FK rồi coi như đã kiểm tra.

Thứ tự nhóm tham khảo: users/roles/branches -> membership/catalog/locations -> suppliers -> orders/returns/POS -> inventory docs/balances/movements -> payments/refunds -> promotions/adjustments -> delivery/COD -> các bảng nối, audit và outbox còn lại.

Khi phát sinh quan hệ vòng, phải dùng thứ tự dựa trên dependency thực tế, không đơn thuần chạy theo số thứ tự chương. Seed dữ liệu cha trước con; các nullable back-reference được điền ở bước sau.

## Danh mục bảng

| STT | Nhóm | Bảng | Phase | Nơi lưu |
| --- | --- | --- | --- | --- |
| 1 | 01. Tài khoản và quyền | `users` | 1A | MySQL trung tâm |
| 2 | 01. Tài khoản và quyền | `customers` | 1A | MySQL trung tâm |
| 3 | 01. Tài khoản và quyền | `customer_addresses` | 1B | MySQL trung tâm |
| 4 | 01. Tài khoản và quyền | `roles` | 1A | MySQL trung tâm |
| 5 | 01. Tài khoản và quyền | `permissions` | 1A | MySQL trung tâm |
| 6 | 01. Tài khoản và quyền | `role_permissions` | 1A | MySQL trung tâm |
| 7 | 01. Tài khoản và quyền | `user_global_roles` | 1A | MySQL trung tâm |
| 8 | 01. Tài khoản và quyền | `branch_users` | 1A | MySQL trung tâm |
| 9 | 01. Tài khoản và quyền | `branch_user_roles` | 1A | MySQL trung tâm |
| 10 | 02. Phiên và thiết bị | `auth_sessions` | 1A | MySQL trung tâm |
| 11 | 02. Phiên và thiết bị | `refresh_tokens` | 1A | MySQL trung tâm |
| 12 | 02. Phiên và thiết bị | `account_challenges` | 1A | MySQL trung tâm |
| 13 | 02. Phiên và thiết bị | `push_devices` | 3A | MySQL trung tâm |
| 14 | 03. Chi nhánh | `branches` | 1A | MySQL trung tâm |
| 15 | 03. Chi nhánh | `branch_business_hours` | 1A | MySQL trung tâm |
| 16 | 03. Chi nhánh | `branch_date_overrides` | 1A | MySQL trung tâm |
| 17 | 03. Chi nhánh | `stock_locations` | 1A | MySQL trung tâm |
| 18 | 04. Catalog và giá | `brands` | 1A | MySQL trung tâm |
| 19 | 04. Catalog và giá | `categories` | 1A | MySQL trung tâm |
| 20 | 04. Catalog và giá | `products` | 1A | MySQL trung tâm |
| 21 | 04. Catalog và giá | `product_categories` | 1A | MySQL trung tâm |
| 22 | 04. Catalog và giá | `units` | 1A | MySQL trung tâm |
| 23 | 04. Catalog và giá | `product_variants` | 1A | MySQL trung tâm |
| 24 | 04. Catalog và giá | `product_barcodes` | 1A | MySQL trung tâm |
| 25 | 04. Catalog và giá | `product_images` | 1A | MySQL trung tâm |
| 26 | 04. Catalog và giá | `branch_products` | 1A | MySQL trung tâm |
| 27 | 04. Catalog và giá | `branch_prices` | 1A | MySQL trung tâm |
| 28 | 05. Mua hàng | `suppliers` | 1A | MySQL trung tâm |
| 29 | 05. Mua hàng | `supplier_products` | 1A | MySQL trung tâm |
| 30 | 05. Mua hàng | `purchase_orders` | 1A mở rộng | MySQL trung tâm |
| 31 | 05. Mua hàng | `purchase_order_items` | 1A mở rộng | MySQL trung tâm |
| 32 | 06. Kho và lô | `inventory_lots` | 1A | MySQL trung tâm |
| 33 | 06. Kho và lô | `inventory_balances` | 1A | MySQL trung tâm |
| 34 | 06. Kho và lô | `inventory_lot_balances` | 1A | MySQL trung tâm |
| 35 | 06. Kho và lô | `inventory_documents` | 1A | MySQL trung tâm |
| 36 | 06. Kho và lô | `inventory_document_items` | 1A | MySQL trung tâm |
| 37 | 06. Kho và lô | `inventory_movements` | 1A | MySQL trung tâm |
| 38 | 06. Kho và lô | `stock_reservations` | 1B | MySQL trung tâm |
| 39 | 06. Kho và lô | `stock_transfers` | 4 hoặc sớm hơn | MySQL trung tâm |
| 40 | 06. Kho và lô | `stock_transfer_items` | 4 hoặc sớm hơn | MySQL trung tâm |
| 41 | 06. Kho và lô | `stock_counts` | 1A mở rộng | MySQL trung tâm |
| 42 | 06. Kho và lô | `stock_count_items` | 1A mở rộng | MySQL trung tâm |
| 43 | 07. Giỏ và đơn | `carts` | 1B | MySQL trung tâm |
| 44 | 07. Giỏ và đơn | `cart_items` | 1B | MySQL trung tâm |
| 45 | 07. Giỏ và đơn | `orders` | 1B | MySQL trung tâm |
| 46 | 07. Giỏ và đơn | `order_items` | 1B | MySQL trung tâm |
| 47 | 07. Giỏ và đơn | `order_addresses` | 1B | MySQL trung tâm |
| 48 | 07. Giỏ và đơn | `order_status_history` | 1B | MySQL trung tâm |
| 49 | 07. Giỏ và đơn | `order_adjustments` | 1C | MySQL trung tâm |
| 50 | 08. Thanh toán | `payments` | 1B-1C | MySQL trung tâm |
| 51 | 08. Thanh toán | `payment_events` | 1C | MySQL trung tâm |
| 52 | 08. Thanh toán | `refunds` | 1C | MySQL trung tâm |
| 53 | 08. Thanh toán | `idempotency_records` | 1B | MySQL trung tâm |
| 54 | 09. Đổi trả | `returns` | 1C hoặc 2 | MySQL trung tâm |
| 55 | 09. Đổi trả | `return_items` | 1C hoặc 2 | MySQL trung tâm |
| 56 | 10. Ưu đãi | `promotions` | 1C | MySQL trung tâm |
| 57 | 10. Ưu đãi | `promotion_time_windows` | 1C | MySQL trung tâm |
| 58 | 10. Ưu đãi | `promotion_branches` | 1C | MySQL trung tâm |
| 59 | 10. Ưu đãi | `promotion_variants` | 1C | MySQL trung tâm |
| 60 | 10. Ưu đãi | `promotion_categories` | 1C | MySQL trung tâm |
| 61 | 10. Ưu đãi | `promotion_membership_tiers` | 1C | MySQL trung tâm |
| 62 | 10. Ưu đãi | `coupons` | 1C | MySQL trung tâm |
| 63 | 10. Ưu đãi | `coupon_redemptions` | 1C | MySQL trung tâm |
| 64 | 11. Thành viên và CRM | `membership_tiers` | 1C | MySQL trung tâm |
| 65 | 11. Thành viên và CRM | `customer_memberships` | 1C | MySQL trung tâm |
| 66 | 11. Thành viên và CRM | `membership_history` | 1C | MySQL trung tâm |
| 67 | 11. Thành viên và CRM | `customer_notes` | 1C | MySQL trung tâm |
| 68 | 11. Thành viên và CRM | `customer_tags` | 1C | MySQL trung tâm |
| 69 | 11. Thành viên và CRM | `customer_tag_assignments` | 1C | MySQL trung tâm |
| 70 | 11. Thành viên và CRM | `loyalty_accounts` | Tùy chọn | MySQL trung tâm |
| 71 | 11. Thành viên và CRM | `loyalty_entries` | Tùy chọn | MySQL trung tâm |
| 72 | 12. Nội dung | `post_categories` | 1C | MySQL trung tâm |
| 73 | 12. Nội dung | `posts` | 1C | MySQL trung tâm |
| 74 | 12. Nội dung | `comments` | 1C | MySQL trung tâm |
| 75 | 12. Nội dung | `banners` | 1C | MySQL trung tâm |
| 76 | 12. Nội dung | `content_pages` | 1C | MySQL trung tâm |
| 77 | 13. Giao hàng và COD | `deliveries` | 3B | MySQL trung tâm |
| 78 | 13. Giao hàng và COD | `delivery_assignments` | 3B | MySQL trung tâm |
| 79 | 13. Giao hàng và COD | `delivery_events` | 3B | MySQL trung tâm |
| 80 | 13. Giao hàng và COD | `cod_collections` | 3B | MySQL trung tâm |
| 81 | 13. Giao hàng và COD | `cod_settlements` | 3B | MySQL trung tâm |
| 82 | 13. Giao hàng và COD | `cod_settlement_items` | 3B | MySQL trung tâm |
| 83 | 14. POS và tiền mặt | `pos_terminals` | 2 | MySQL trung tâm |
| 84 | 14. POS và tiền mặt | `cashier_shifts` | 2 | MySQL trung tâm |
| 85 | 14. POS và tiền mặt | `cash_movements` | 2 | MySQL trung tâm |
| 86 | 14. POS và tiền mặt | `receipt_print_logs` | 2 | MySQL trung tâm |
| 87 | 15. Hạ tầng ứng dụng | `audit_logs` | 1A | MySQL trung tâm |
| 88 | 15. Hạ tầng ứng dụng | `app_settings` | 1A | MySQL trung tâm |
| 89 | 15. Hạ tầng ứng dụng | `branch_settings` | 1A | MySQL trung tâm |
| 90 | 15. Hạ tầng ứng dụng | `outbox_events` | 1B mở rộng | MySQL trung tâm |
| 91 | 15. Hạ tầng ứng dụng | `notifications` | 3A hoặc 1C | MySQL trung tâm |
| 92 | 16. Bảng kỹ thuật có điều kiện | `migrations` | 0 | MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt |
| 93 | 16. Bảng kỹ thuật có điều kiện | `jobs` | Theo driver | MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt |
| 94 | 16. Bảng kỹ thuật có điều kiện | `failed_jobs` | Theo driver | MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt |
| 95 | 16. Bảng kỹ thuật có điều kiện | `job_batches` | Theo nhu cầu | MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt |
| 96 | 16. Bảng kỹ thuật có điều kiện | `cache` | Theo driver | MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt |
| 97 | 16. Bảng kỹ thuật có điều kiện | `cache_locks` | Theo driver | MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt |
| 98 | 16. Bảng kỹ thuật có điều kiện | `sessions` | Theo driver | MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt |
| 99 | 17. POS local offline | `cached_variants` | 4 | SQLite cục bộ POS - không phải MySQL trung tâm |
| 100 | 17. POS local offline | `cached_prices` | 4 | SQLite cục bộ POS - không phải MySQL trung tâm |
| 101 | 17. POS local offline | `local_orders` | 4 | SQLite cục bộ POS - không phải MySQL trung tâm |
| 102 | 17. POS local offline | `local_order_items` | 4 | SQLite cục bộ POS - không phải MySQL trung tâm |
| 103 | 17. POS local offline | `sync_outbox` | 4 | SQLite cục bộ POS - không phải MySQL trung tâm |
| 104 | 17. POS local offline | `sync_checkpoints` | 4 | SQLite cục bộ POS - không phải MySQL trung tâm |

## 001. users

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Tài khoản đăng nhập cho nhân viên và khách hàng.

**Khóa và index:** PK(id); UQ(email); UQ(phone)

**Quy tắc:** Không xóa tài khoản đã gắn chứng từ. Khách hàng và nhân viên có thể cùng một user. Hash mẫu không dùng đăng nhập.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| name | VARCHAR(120) | Không | Bắt buộc truyền | Tên hiển thị. | Thu ngân Demo |
| email | VARCHAR(190) | Có | NULL | Email đăng nhập đã chuẩn hóa. | cashier@example.test |
| phone | VARCHAR(32) | Có | NULL | Điện thoại đăng nhập chuẩn hóa. | NULL |
| password_hash | VARCHAR(255) | Có | NULL | Hash mật khẩu do thư viện xác thực tạo; không lưu mật khẩu gốc. | DEMO_HASH_NOT_A_REAL_CREDENTIAL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái tài khoản. Giá trị: active,locked,disabled. | active |
| email_verified_at | DATETIME(6) | Có | NULL | Thời điểm xác minh email. | NULL |
| phone_verified_at | DATETIME(6) | Có | NULL | Thời điểm xác minh điện thoại. | NULL |
| last_login_at | DATETIME(6) | Có | NULL | Đăng nhập gần nhất. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "name": "Thu ngân Demo",
    "email": "cashier@example.test",
    "phone": null,
    "password_hash": "DEMO_HASH_NOT_A_REAL_CREDENTIAL",
    "status": "active",
    "email_verified_at": null,
    "phone_verified_at": null,
    "last_login_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "name": "Khách hàng Demo",
    "email": "customer@example.test",
    "phone": null,
    "password_hash": "DEMO_HASH_NOT_A_REAL_CREDENTIAL",
    "status": "active",
    "email_verified_at": null,
    "phone_verified_at": null,
    "last_login_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 3,
    "name": "Shipper Demo",
    "email": "shipper@example.test",
    "phone": null,
    "password_hash": "DEMO_HASH_NOT_A_REAL_CREDENTIAL",
    "status": "active",
    "email_verified_at": null,
    "phone_verified_at": null,
    "last_login_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 002. customers

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Hồ sơ khách mua hàng, có thể không có tài khoản.

**Khóa và index:** PK(id); UQ(user_id); UQ(customer_code); IX(phone)

**Quy tắc:** Customer có thể tồn tại độc lập users. Không tạo hồ sơ giả cho từng đơn POS khách lẻ.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| user_id | BIGINT UNSIGNED | Có | NULL | Tài khoản liên kết; mỗi user tối đa một hồ sơ khách. FK: users.id. | 2 |
| customer_code | VARCHAR(40) | Không | Bắt buộc truyền | Mã khách hàng. | KH-DEMO-001 |
| full_name | VARCHAR(120) | Không | Bắt buộc truyền | Tên khách. | Khách hàng Demo |
| phone | VARCHAR(32) | Có | NULL | Số liên hệ, chưa mặc định unique. | NULL |
| email | VARCHAR(190) | Có | NULL | Email liên hệ. | NULL |
| birthday | DATE | Có | NULL | Ngày sinh tự nguyện. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái hồ sơ. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** user_id -> users.id; 0..1:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "user_id": 2,
    "customer_code": "KH-DEMO-001",
    "full_name": "Khách hàng Demo",
    "phone": null,
    "email": null,
    "birthday": null,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 003. customer_addresses

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Sổ địa chỉ khách hàng; đơn hàng lưu bản sao riêng.

**Khóa và index:** PK(id); IX(customer_id,is_default)

**Quy tắc:** Tối đa một địa chỉ mặc định mỗi khách; khóa bản ghi customer khi đổi mặc định. Số điện thoại mẫu không dùng gửi SMS.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| customer_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chủ sở hữu địa chỉ. FK: customers.id. | 1 |
| recipient_name | VARCHAR(120) | Không | Bắt buộc truyền | Tên người nhận. | Khách hàng Demo |
| phone | VARCHAR(32) | Không | Bắt buộc truyền | Điện thoại nhận hàng, dữ liệu mẫu không phải số thật. | DEMO-PHONE-001 |
| address_line | VARCHAR(255) | Không | Bắt buộc truyền | Số nhà, đường, địa chỉ chi tiết. | 01 Đường Mẫu |
| administrative_area | VARCHAR(255) | Không | Bắt buộc truyền | Đơn vị hành chính hiển thị; không cố định ba cấp. | Khu vực Demo, TP.HCM |
| latitude | DECIMAL(10,7) | Có | NULL | Vĩ độ; triển khai dùng DECIMAL(10,7). | NULL |
| longitude | DECIMAL(10,7) | Có | NULL | Kinh độ; triển khai dùng DECIMAL(10,7). | NULL |
| is_default | BOOLEAN | Không | Bắt buộc truyền | Địa chỉ mặc định. | true |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** customer_id -> customers.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "customer_id": 1,
    "recipient_name": "Khách hàng Demo",
    "phone": "DEMO-PHONE-001",
    "address_line": "01 Đường Mẫu",
    "administrative_area": "Khu vực Demo, TP.HCM",
    "latitude": null,
    "longitude": null,
    "is_default": true,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 004. roles

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Vai trò toàn chuỗi hoặc riêng chi nhánh.

**Khóa và index:** PK(id); UQ(code)

**Quy tắc:** Không gán role branch vào user_global_roles hoặc ngược lại.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(60) | Không | Bắt buộc truyền | Mã vai trò. | cashier |
| name | VARCHAR(120) | Không | Bắt buộc truyền | Tên vai trò. | Thu ngân |
| scope_type | VARCHAR(40) | Không | Bắt buộc truyền | Phạm vi gán quyền. Giá trị: branch,global. | branch |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "cashier",
    "name": "Thu ngân",
    "scope_type": "branch",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "code": "shipper",
    "name": "Giao hàng",
    "scope_type": "branch",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 3,
    "code": "chain_admin",
    "name": "Quản trị chuỗi",
    "scope_type": "global",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 005. permissions

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Danh sách quyền thao tác nhỏ.

**Khóa và index:** PK(id); UQ(code)

**Quy tắc:** Kiểm tra permission kèm chi nhánh và quyền trên tài nguyên.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(100) | Không | Bắt buộc truyền | Mã permission dùng trong backend. | orders.create |
| name | VARCHAR(150) | Không | Bắt buộc truyền | Mô tả quyền. | Tạo đơn bán hàng |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "orders.create",
    "name": "Tạo đơn bán hàng",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "code": "deliveries.update",
    "name": "Cập nhật giao hàng",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 006. role_permissions

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Nối vai trò với các quyền.

**Khóa và index:** PK(role_id,permission_id)

**Quy tắc:** Một cặp role/permission chỉ xuất hiện một lần.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| role_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vai trò nhận quyền. FK: roles.id. | 1 |
| permission_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Quyền được cấp. FK: permissions.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** role_id -> roles.id; N:1; permission_id -> permissions.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "role_id": 1,
    "permission_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "role_id": 2,
    "permission_id": 2,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "role_id": 3,
    "permission_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 007. user_global_roles

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Gán quyền toàn chuỗi cho tài khoản.

**Khóa và index:** PK(user_id,role_id)

**Quy tắc:** Dòng mẫu cấp quyền admin cho user demo để duyệt chứng từ; không dùng phân quyền mẫu này cho production.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Tài khoản được cấp quyền. FK: users.id. | 1 |
| role_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vai trò có scope global. FK: roles.id. | 3 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** user_id -> users.id; N:1; role_id -> roles.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "user_id": 1,
    "role_id": 3,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 008. branch_users

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Nhân sự thuộc từng chi nhánh.

**Khóa và index:** PK(id); UQ(branch_id,user_id)

**Quy tắc:** Vô hiệu phân công mới khi inactive; vẫn giữ lịch sử ca và giao hàng.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh làm việc. FK: branches.id. | 1 |
| user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Tài khoản nhân viên. FK: users.id. | 1 |
| employee_code | VARCHAR(40) | Có | NULL | Mã nhân viên nội bộ. | NV-DEMO-01 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái làm việc tại chi nhánh. Giá trị: active,inactive. | active |
| joined_at | DATETIME(6) | Không | Bắt buộc truyền | Bắt đầu làm việc. | 2026-12-19 03:00:00 |
| left_at | DATETIME(6) | Có | NULL | Ngừng làm việc. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; user_id -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "user_id": 1,
    "employee_code": "NV-DEMO-01",
    "status": "active",
    "joined_at": "2026-12-19 03:00:00",
    "left_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "branch_id": 1,
    "user_id": 3,
    "employee_code": "NV-DEMO-02",
    "status": "active",
    "joined_at": "2026-12-19 03:00:00",
    "left_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 009. branch_user_roles

**Nhóm:** 01. Tài khoản và quyền | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Vai trò của nhân viên trong một chi nhánh.

**Khóa và index:** PK(branch_user_id,role_id)

**Quy tắc:** Kiểm tra roles.scope_type=branch khi thêm hoặc sửa.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| branch_user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Liên kết nhân viên/chi nhánh. FK: branch_users.id. | 1 |
| role_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vai trò phạm vi branch. FK: roles.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_user_id -> branch_users.id; N:1; role_id -> roles.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "branch_user_id": 1,
    "role_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "branch_user_id": 2,
    "role_id": 2,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 010. auth_sessions

**Nhóm:** 02. Phiên và thiết bị | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Một phiên đăng nhập theo client/thiết bị.

**Khóa và index:** PK(id); UQ(public_id); IX(user_id,revoked_at,expires_at)

**Quy tắc:** Nếu cần thu hồi access token ngay, API phải kiểm tra trạng thái session. FK POS thêm khi module POS xuất hiện.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| public_id | CHAR(36) | Không | Bắt buộc truyền | Mã phiên công khai gắn vào token. | 00000000-0000-4000-8000-000000000001 |
| user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chủ phiên. FK: users.id. | 1 |
| client_type | VARCHAR(40) | Không | Bắt buộc truyền | Loại ứng dụng. Giá trị: pos,web,customer_app,shipper_app. | pos |
| device_name | VARCHAR(150) | Có | NULL | Nhãn hiển thị, không phải bằng chứng tin cậy. | POS Demo 01 |
| device_identifier | VARCHAR(190) | Có | NULL | Mã thiết bị do client khai báo. | NULL |
| pos_terminal_id | BIGINT UNSIGNED | Có | NULL | POS đã đăng ký nếu là phiên POS. FK: pos_terminals.id. | 1 |
| ip_address | VARCHAR(45) | Có | NULL | IP truy cập; áp dụng thời hạn lưu. | NULL |
| user_agent | TEXT | Có | NULL | Thông tin client. | NULL |
| last_seen_at | DATETIME(6) | Không | Bắt buộc truyền | Lần hoạt động gần nhất. | 2026-12-19 03:00:00 |
| expires_at | DATETIME(6) | Không | Bắt buộc truyền | Giới hạn sống của phiên. | 2027-01-19 03:00:00 |
| revoked_at | DATETIME(6) | Có | NULL | Thời điểm thu hồi. | NULL |
| revoked_reason | VARCHAR(190) | Có | NULL | Lý do thu hồi. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** user_id -> users.id; N:1; pos_terminal_id -> pos_terminals.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "public_id": "00000000-0000-4000-8000-000000000001",
    "user_id": 1,
    "client_type": "pos",
    "device_name": "POS Demo 01",
    "device_identifier": null,
    "pos_terminal_id": 1,
    "ip_address": null,
    "user_agent": null,
    "last_seen_at": "2026-12-19 03:00:00",
    "expires_at": "2027-01-19 03:00:00",
    "revoked_at": null,
    "revoked_reason": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "public_id": "00000000-0000-4000-8000-000000000002",
    "user_id": 2,
    "client_type": "customer_app",
    "device_name": "Android Demo",
    "device_identifier": null,
    "pos_terminal_id": null,
    "ip_address": null,
    "user_agent": null,
    "last_seen_at": "2026-12-19 03:00:00",
    "expires_at": "2027-01-19 03:00:00",
    "revoked_at": null,
    "revoked_reason": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 011. refresh_tokens

**Nhóm:** 02. Phiên và thiết bị | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Lịch sử rotation để phát hiện refresh token đã dùng lại.

**Khóa và index:** PK(id); UQ(token_hash); UQ(parent_token_id); IX(auth_session_id)

**Quy tắc:** Đổi token và đánh dấu used trong transaction; một parent chỉ sinh tối đa một token con. Giữ lịch sử theo thời hạn reuse detection.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| auth_session_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Phiên sở hữu token. FK: auth_sessions.id. | 1 |
| token_hash | VARCHAR(255) | Không | Bắt buộc truyền | Hash token ngẫu nhiên, không lưu nguyên token. | DEMO_REFRESH_HASH_01 |
| parent_token_id | BIGINT UNSIGNED | Có | NULL | Token trước đó trong chuỗi rotation. FK: refresh_tokens.id. | NULL |
| expires_at | DATETIME(6) | Không | Bắt buộc truyền | Hạn sử dụng token. | 2027-01-19 03:00:00 |
| used_at | DATETIME(6) | Có | NULL | Đã đổi token tại thời điểm này. | 2026-12-19 04:00:00 |
| revoked_at | DATETIME(6) | Có | NULL | Thu hồi token. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** auth_session_id -> auth_sessions.id; N:1; parent_token_id -> refresh_tokens.id; 0..1:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "auth_session_id": 1,
    "token_hash": "DEMO_REFRESH_HASH_01",
    "parent_token_id": null,
    "expires_at": "2027-01-19 03:00:00",
    "used_at": "2026-12-19 04:00:00",
    "revoked_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "auth_session_id": 1,
    "token_hash": "DEMO_REFRESH_HASH_02",
    "parent_token_id": 1,
    "expires_at": "2027-01-19 03:00:00",
    "used_at": null,
    "revoked_at": null,
    "created_at": "2026-12-19 04:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 012. account_challenges

**Nhóm:** 02. Phiên và thiết bị | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Yêu cầu xác minh hoặc khôi phục tài khoản.

**Khóa và index:** PK(id); IX(destination,purpose,expires_at)

**Quy tắc:** Giới hạn thử theo challenge và rate limit theo tài khoản/IP. Nếu dùng bảng framework thì không duy trì cơ chế trùng lặp.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| user_id | BIGINT UNSIGNED | Có | NULL | Tài khoản liên quan nếu đã tồn tại. FK: users.id. | 2 |
| purpose | VARCHAR(40) | Không | Bắt buộc truyền | Mục đích sử dụng một lần. Giá trị: verify_email,verify_phone,password_reset. | verify_email |
| destination | VARCHAR(190) | Không | Bắt buộc truyền | Địa chỉ email/điện thoại đã chuẩn hóa. | customer@example.test |
| secret_hash | VARCHAR(255) | Không | Bắt buộc truyền | Hash mã xác minh; không lưu mã rõ. | DEMO_HASH_NOT_A_REAL_CREDENTIAL |
| expires_at | DATETIME(6) | Không | Bắt buộc truyền | Hạn xác minh. | 2026-12-19 03:10:00 |
| consumed_at | DATETIME(6) | Có | NULL | Đã dùng thành công. | NULL |
| attempt_count | INT | Không | Bắt buộc truyền | Số lần thử. | 0 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** user_id -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "user_id": 2,
    "purpose": "verify_email",
    "destination": "customer@example.test",
    "secret_hash": "DEMO_HASH_NOT_A_REAL_CREDENTIAL",
    "expires_at": "2026-12-19 03:10:00",
    "consumed_at": null,
    "attempt_count": 0,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 013. push_devices

**Nhóm:** 02. Phiên và thiết bị | **Phase:** 3A | **Nơi lưu:** MySQL trung tâm

Đăng ký nhận push của ứng dụng.

**Khóa và index:** PK(id); UQ(provider,push_token)

**Quy tắc:** Đăng xuất hoặc token lỗi vĩnh viễn thì vô hiệu đăng ký; không gửi push thật từ dữ liệu mẫu.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| auth_session_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Phiên liên kết thiết bị. FK: auth_sessions.id. | 2 |
| platform | VARCHAR(40) | Không | Bắt buộc truyền | Nền tảng thiết bị. Giá trị: android,ios. | android |
| provider | VARCHAR(40) | Không | Bắt buộc truyền | Nhà cung cấp push. | demo-push |
| push_token | VARCHAR(512) | Không | Bắt buộc truyền | Token push, không phải access token. | DEMO_PUSH_TOKEN_NOT_DELIVERABLE |
| last_seen_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm xác nhận token còn dùng. | 2026-12-19 03:00:00 |
| disabled_at | DATETIME(6) | Có | NULL | Ngừng gửi push. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** auth_session_id -> auth_sessions.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "auth_session_id": 2,
    "platform": "android",
    "provider": "demo-push",
    "push_token": "DEMO_PUSH_TOKEN_NOT_DELIVERABLE",
    "last_seen_at": "2026-12-19 03:00:00",
    "disabled_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 014. branches

**Nhóm:** 03. Chi nhánh | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Cửa hàng thuộc một chuỗi.

**Khóa và index:** PK(id); UQ(code)

**Quy tắc:** Không xóa chi nhánh có chứng từ. Bản này chưa có tenant_id cho SaaS nhiều doanh nghiệp.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(40) | Không | Bắt buộc truyền | Mã chi nhánh. | CN-DEMO-01 |
| name | VARCHAR(150) | Không | Bắt buộc truyền | Tên chi nhánh. | Cửa hàng Demo 01 |
| phone | VARCHAR(32) | Có | NULL | Điện thoại liên hệ. | NULL |
| address | VARCHAR(255) | Không | Bắt buộc truyền | Địa chỉ chi nhánh. | 01 Đường Cửa Hàng Mẫu |
| latitude | DECIMAL(10,7) | Có | NULL | Vĩ độ; triển khai dùng DECIMAL(10,7). | NULL |
| longitude | DECIMAL(10,7) | Có | NULL | Kinh độ; triển khai dùng DECIMAL(10,7). | NULL |
| timezone | VARCHAR(64) | Không | Bắt buộc truyền | Múi giờ IANA. | Asia/Ho_Chi_Minh |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái vận hành. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "CN-DEMO-01",
    "name": "Cửa hàng Demo 01",
    "phone": null,
    "address": "01 Đường Cửa Hàng Mẫu",
    "latitude": null,
    "longitude": null,
    "timezone": "Asia/Ho_Chi_Minh",
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "code": "CN-DEMO-02",
    "name": "Cửa hàng Demo 02",
    "phone": null,
    "address": "02 Đường Cửa Hàng Mẫu",
    "latitude": null,
    "longitude": null,
    "timezone": "Asia/Ho_Chi_Minh",
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 015. branch_business_hours

**Nhóm:** 03. Chi nhánh | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Khung giờ mở cửa lặp hàng tuần.

**Khóa và index:** PK(id); UQ(branch_id,weekday,opens_at)

**Quy tắc:** weekday trong 1..7; không có khung chồng nhau. Mở 24 giờ biểu diễn giờ đầu/cuối bằng nhau và closes_next_day=true.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh áp dụng. FK: branches.id. | 1 |
| weekday | INT | Không | Bắt buộc truyền | Ngày ISO: 1=thứ Hai, 7=Chủ nhật. | 6 |
| opens_at | TIME | Không | Bắt buộc truyền | Giờ mở tại timezone chi nhánh. | 06:00:00 |
| closes_at | TIME | Không | Bắt buộc truyền | Giờ đóng. | 23:00:00 |
| closes_next_day | BOOLEAN | Không | Bắt buộc truyền | Giờ đóng thuộc ngày tiếp theo. | false |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "weekday": 6,
    "opens_at": "06:00:00",
    "closes_at": "23:00:00",
    "closes_next_day": false,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 016. branch_date_overrides

**Nhóm:** 03. Chi nhánh | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Giờ mở ngoại lệ cho ngày cụ thể.

**Khóa và index:** PK(id); UQ(branch_id,date)

**Quy tắc:** Override thay toàn bộ lịch tuần trong ngày đó; validate schema JSON.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh áp dụng. FK: branches.id. | 1 |
| date | DATE | Không | Bắt buộc truyền | Ngày địa phương. | 2027-01-01 |
| is_closed | BOOLEAN | Không | Bắt buộc truyền | Đóng cả ngày. | true |
| opening_windows_json | JSON | Có | NULL | Danh sách khung giờ thay thế trong ngày. | NULL |
| note | VARCHAR(255) | Có | NULL | Lý do thay đổi. | Ngày nghỉ demo |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "date": "2027-01-01",
    "is_closed": true,
    "opening_windows_json": null,
    "note": "Ngày nghỉ demo",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 017. stock_locations

**Nhóm:** 03. Chi nhánh | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Vị trí chứa hàng, có thể bán hoặc không.

**Khóa và index:** PK(id); UQ(branch_id,code)

**Quy tắc:** Hàng kho hỏng/chờ kiểm tra không cộng vào tồn có thể bán.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh sở hữu. FK: branches.id. | 1 |
| code | VARCHAR(40) | Không | Bắt buộc truyền | Mã vị trí trong chi nhánh. | SELL |
| name | VARCHAR(150) | Không | Bắt buộc truyền | Tên kho/vị trí. | Kho bán hàng |
| type | VARCHAR(40) | Không | Bắt buộc truyền | Phân loại vị trí. Giá trị: sales,damaged,quarantine. | sales |
| is_sellable | BOOLEAN | Không | Bắt buộc truyền | Có được dùng khi tính tồn khả dụng. | true |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái hoạt động. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "code": "SELL",
    "name": "Kho bán hàng",
    "type": "sales",
    "is_sellable": true,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "branch_id": 2,
    "code": "SELL",
    "name": "Kho bán hàng Demo 02",
    "type": "sales",
    "is_sellable": true,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 018. brands

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Thương hiệu sản phẩm.

**Khóa và index:** PK(id); UQ(slug)

**Quy tắc:** Cho phép product không có thương hiệu.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| name | VARCHAR(150) | Không | Bắt buộc truyền | Tên thương hiệu. | Nhãn hàng Demo |
| slug | VARCHAR(190) | Không | Bắt buộc truyền | Định danh URL. | nhan-hang-demo |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái hiển thị. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "name": "Nhãn hàng Demo",
    "slug": "nhan-hang-demo",
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 019. categories

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Cây danh mục sản phẩm.

**Khóa và index:** PK(id); UQ(slug); IX(parent_id,sort_order)

**Quy tắc:** Không cho parent trỏ chính mình hoặc tạo vòng lặp.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| parent_id | BIGINT UNSIGNED | Có | NULL | Danh mục cha. FK: categories.id. | NULL |
| name | VARCHAR(150) | Không | Bắt buộc truyền | Tên danh mục. | Đồ uống |
| slug | VARCHAR(190) | Không | Bắt buộc truyền | Định danh URL. | do-uong |
| sort_order | INT | Không | Bắt buộc truyền | Thứ tự hiển thị. | 0 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái danh mục. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** parent_id -> categories.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "parent_id": null,
    "name": "Đồ uống",
    "slug": "do-uong",
    "sort_order": 0,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 020. products

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Sản phẩm marketing; tồn kho nằm ở SKU.

**Khóa và index:** PK(id); UQ(slug)

**Quy tắc:** Không lưu quantity trên product; SKU mới là đơn vị bán và tồn.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| brand_id | BIGINT UNSIGNED | Có | NULL | Thương hiệu. FK: brands.id. | 1 |
| name | VARCHAR(180) | Không | Bắt buộc truyền | Tên sản phẩm. | Nước trái cây Demo |
| slug | VARCHAR(190) | Không | Bắt buộc truyền | URL sản phẩm. | nuoc-trai-cay-demo |
| description | TEXT | Có | NULL | Mô tả có xử lý HTML an toàn. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái xuất bản. Giá trị: active,draft,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** brand_id -> brands.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "brand_id": 1,
    "name": "Nước trái cây Demo",
    "slug": "nuoc-trai-cay-demo",
    "description": null,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 021. product_categories

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Một sản phẩm có thể thuộc nhiều danh mục.

**Khóa và index:** PK(product_id,category_id)

**Quy tắc:** Không nhân đôi sản phẩm để hiển thị nhiều danh mục.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| product_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Sản phẩm. FK: products.id. | 1 |
| category_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Danh mục. FK: categories.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** product_id -> products.id; N:1; category_id -> categories.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "product_id": 1,
    "category_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 022. units

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Đơn vị cơ sở của SKU.

**Khóa và index:** PK(id); UQ(code)

**Quy tắc:** SKU bán theo chai/cái kiểm tra số lượng nguyên dù dùng DECIMAL trong DB.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(30) | Không | Bắt buộc truyền | Mã đơn vị. | bottle |
| name | VARCHAR(80) | Không | Bắt buộc truyền | Tên đơn vị. | Chai |
| allows_fraction | BOOLEAN | Không | Bắt buộc truyền | Có cho phép số lượng thập phân không. | false |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "bottle",
    "name": "Chai",
    "allows_fraction": false,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 023. product_variants

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

SKU cụ thể được bán và theo dõi tồn.

**Khóa và index:** PK(id); UQ(sku); IX(product_id)

**Quy tắc:** Giá không âm. track_expiry=true yêu cầu lot có expiry. Chưa có quy đổi lốc/thùng tự động.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| product_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Sản phẩm cha. FK: products.id. | 1 |
| sku | VARCHAR(80) | Không | Bắt buộc truyền | Mã SKU toàn chuỗi. | DEMO-JUICE-250 |
| name | VARCHAR(180) | Không | Bắt buộc truyền | Tên phiên bản. | Nước trái cây Demo 250 ml |
| unit_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn vị cơ sở. FK: units.id. | 1 |
| default_price | BIGINT | Không | Bắt buộc truyền | Giá niêm yết VND khi không có giá chi nhánh. | 20000 |
| track_lot | BOOLEAN | Không | Bắt buộc truyền | Theo dõi theo lô. | true |
| track_expiry | BOOLEAN | Không | Bắt buộc truyền | Theo dõi hạn dùng; yêu cầu track_lot. | true |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Có được bán không. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** product_id -> products.id; N:1; unit_id -> units.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "product_id": 1,
    "sku": "DEMO-JUICE-250",
    "name": "Nước trái cây Demo 250 ml",
    "unit_id": 1,
    "default_price": 20000,
    "track_lot": true,
    "track_expiry": true,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 024. product_barcodes

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Các mã quét cùng nhận diện một SKU.

**Khóa và index:** PK(id); UQ(barcode); IX(variant_id)

**Quy tắc:** Tối đa một mã chính/SKU. Mẫu là chuỗi demo, không khẳng định mã GS1 hợp lệ.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU được nhận diện. FK: product_variants.id. | 1 |
| barcode | VARCHAR(100) | Không | Bắt buộc truyền | Chuỗi mã quét, giữ số 0 đầu. | DEMO-BARCODE-001 |
| is_primary | BOOLEAN | Không | Bắt buộc truyền | Mã chính để in/hiển thị. | true |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "variant_id": 1,
    "barcode": "DEMO-BARCODE-001",
    "is_primary": true,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 025. product_images

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Đường dẫn ảnh sản phẩm/SKU.

**Khóa và index:** PK(id); IX(product_id,sort_order)

**Quy tắc:** Nếu variant_id có giá trị thì SKU phải thuộc product_id. File ảnh mẫu không đi kèm tài liệu.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| product_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Sản phẩm sở hữu ảnh. FK: products.id. | 1 |
| variant_id | BIGINT UNSIGNED | Có | NULL | SKU cụ thể nếu có. FK: product_variants.id. | 1 |
| file_path | VARCHAR(512) | Không | Bắt buộc truyền | Đường dẫn object/file, không lưu binary ảnh trong bảng. | demo/products/juice-250.jpg |
| alt_text | VARCHAR(255) | Có | NULL | Văn bản thay thế. | Ảnh mẫu nước trái cây |
| sort_order | INT | Không | Bắt buộc truyền | Thứ tự ảnh. | 0 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** product_id -> products.id; N:1; variant_id -> product_variants.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "product_id": 1,
    "variant_id": 1,
    "file_path": "demo/products/juice-250.jpg",
    "alt_text": "Ảnh mẫu nước trái cây",
    "sort_order": 0,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 026. branch_products

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

SKU được kinh doanh tại chi nhánh.

**Khóa và index:** PK(id); UQ(branch_id,variant_id)

**Quy tắc:** Bật SKU không có nghĩa có tồn; kiểm tra tồn riêng.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh. FK: branches.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU. FK: product_variants.id. | 1 |
| is_active | BOOLEAN | Không | Bắt buộc truyền | Cho phép bán tại chi nhánh. | true |
| reorder_point | DECIMAL(18,3) | Có | NULL | Ngưỡng cảnh báo nhập hàng. | 10.000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "variant_id": 1,
    "is_active": true,
    "reorder_point": "10.000",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "branch_id": 2,
    "variant_id": 1,
    "is_active": true,
    "reorder_point": "10.000",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 027. branch_prices

**Nhóm:** 04. Catalog và giá | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Giá ghi nhận theo khoảng thời gian tại chi nhánh.

**Khóa và index:** PK(id); UQ(branch_id,variant_id,starts_at); IX(branch_id,variant_id,ends_at)

**Quy tắc:** Khoảng [starts_at,ends_at) không chồng nhau cho cùng chi nhánh/SKU; khóa khi tạo lịch giá.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh áp dụng. FK: branches.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU áp dụng. FK: product_variants.id. | 1 |
| price | BIGINT | Không | Bắt buộc truyền | Giá trước khuyến mãi, VND. | 20000 |
| starts_at | DATETIME(6) | Không | Bắt buộc truyền | Bắt đầu hiệu lực, bao gồm mốc này. | 2026-12-01 00:00:00 |
| ends_at | DATETIME(6) | Có | NULL | Kết thúc hiệu lực, không bao gồm mốc này. | NULL |
| created_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người lập giá. FK: users.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; variant_id -> product_variants.id; N:1; created_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "variant_id": 1,
    "price": 20000,
    "starts_at": "2026-12-01 00:00:00",
    "ends_at": null,
    "created_by": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 028. suppliers

**Nhóm:** 05. Mua hàng | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Đối tác cung cấp hàng hóa.

**Khóa và index:** PK(id); UQ(code)

**Quy tắc:** Không xóa nhà cung cấp đã có chứng từ. Chưa quản lý công nợ trong bản này.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(40) | Không | Bắt buộc truyền | Mã nhà cung cấp. | SUP-DEMO |
| name | VARCHAR(180) | Không | Bắt buộc truyền | Tên nhà cung cấp. | Nhà cung cấp Demo |
| tax_code | VARCHAR(40) | Có | NULL | Mã số thuế nếu có. | NULL |
| phone | VARCHAR(32) | Có | NULL | Điện thoại liên hệ. | NULL |
| email | VARCHAR(190) | Có | NULL | Email liên hệ. | supplier@example.test |
| address | VARCHAR(255) | Có | NULL | Địa chỉ. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái hợp tác. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "SUP-DEMO",
    "name": "Nhà cung cấp Demo",
    "tax_code": null,
    "phone": null,
    "email": "supplier@example.test",
    "address": null,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 029. supplier_products

**Nhóm:** 05. Mua hàng | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

SKU do nhà cung cấp cung ứng.

**Khóa và index:** PK(id); UQ(supplier_id,variant_id)

**Quy tắc:** Giá tham khảo không thay thế snapshot giá trên phiếu mua/nhập.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| supplier_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Nhà cung cấp. FK: suppliers.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU nội bộ. FK: product_variants.id. | 1 |
| supplier_sku | VARCHAR(80) | Có | NULL | Mã của nhà cung cấp. | SUP-J250 |
| last_purchase_cost | DECIMAL(20,6) | Có | NULL | Giá mua gần nhất để tham khảo. | 12000.000000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** supplier_id -> suppliers.id; N:1; variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "supplier_id": 1,
    "variant_id": 1,
    "supplier_sku": "SUP-J250",
    "last_purchase_cost": "12000.000000",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 030. purchase_orders

**Nhóm:** 05. Mua hàng | **Phase:** 1A mở rộng | **Nơi lưu:** MySQL trung tâm

Đơn đặt mua; chưa trực tiếp làm tăng tồn.

**Khóa và index:** PK(id); UQ(code); IX(branch_id,status)

**Quy tắc:** Một đơn mua nhận nhiều lần bằng phiếu nhập. Trạng thái received chỉ khi nhận đủ theo chính sách.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(40) | Không | Bắt buộc truyền | Mã đơn mua. | PO-DEMO-001 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh đặt mua. FK: branches.id. | 1 |
| supplier_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Nhà cung cấp. FK: suppliers.id. | 1 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái đơn mua. Giá trị: received,draft,approved,partially_received,cancelled. | received |
| ordered_at | DATETIME(6) | Không | Bắt buộc truyền | Ngày đặt mua. | 2026-12-18 03:00:00 |
| expected_at | DATETIME(6) | Có | NULL | Ngày dự kiến nhận. | NULL |
| created_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người tạo. FK: users.id. | 1 |
| approved_by | BIGINT UNSIGNED | Có | NULL | Người duyệt. FK: users.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; supplier_id -> suppliers.id; N:1; created_by -> users.id; N:1; approved_by -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "PO-DEMO-001",
    "branch_id": 1,
    "supplier_id": 1,
    "status": "received",
    "ordered_at": "2026-12-18 03:00:00",
    "expected_at": null,
    "created_by": 1,
    "approved_by": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 031. purchase_order_items

**Nhóm:** 05. Mua hàng | **Phase:** 1A mở rộng | **Nơi lưu:** MySQL trung tâm

Dòng SKU được đặt mua.

**Khóa và index:** PK(id); IX(purchase_order_id)

**Quy tắc:** Ví dụ: 100 x 12.000 = 1.200.000. Chốt quy tắc thuế và làm tròn trước triển khai.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| purchase_order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn mua cha. FK: purchase_orders.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU đặt mua. FK: product_variants.id. | 1 |
| quantity | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng đặt theo đơn vị cơ sở. | 100.000 |
| unit_cost | DECIMAL(20,6) | Không | Bắt buộc truyền | Đơn giá trước giảm giá/thuế. | 12000.000000 |
| discount_amount | BIGINT | Không | Bắt buộc truyền | Giảm giá của dòng, VND. | 0 |
| tax_amount | BIGINT | Không | Bắt buộc truyền | Thuế bổ sung trong ví dụ giá chưa thuế. | 0 |
| line_total | BIGINT | Không | Bắt buộc truyền | Tổng dòng sau làm tròn VND. | 1200000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** purchase_order_id -> purchase_orders.id; N:1; variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "purchase_order_id": 1,
    "variant_id": 1,
    "quantity": "100.000",
    "unit_cost": "12000.000000",
    "discount_amount": 0,
    "tax_amount": 0,
    "line_total": 1200000,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 032. inventory_lots

**Nhóm:** 06. Kho và lô | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Lô SKU dùng cho truy xuất và hạn sử dụng.

**Khóa và index:** PK(id); UQ(variant_id,lot_code); IX(expires_at,status)

**Quy tắc:** Ngày hết hạn phải sau ngày sản xuất nếu có. Blocked/expired không được bán. Lô không đại diện vị trí kho.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU của lô. FK: product_variants.id. | 1 |
| lot_code | VARCHAR(80) | Không | Bắt buộc truyền | Mã lô nội bộ duy nhất theo SKU. | LOT-DEMO-202612 |
| manufactured_at | DATE | Có | NULL | Ngày sản xuất. | 2026-12-01 |
| expires_at | DATE | Có | NULL | Ngày hết hạn. | 2027-06-01 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái cho phép xuất hàng. Giá trị: active,blocked,expired. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "variant_id": 1,
    "lot_code": "LOT-DEMO-202612",
    "manufactured_at": "2026-12-01",
    "expires_at": "2027-06-01",
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 033. inventory_balances

**Nhóm:** 06. Kho và lô | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Số dư SKU hiện tại ở từng vị trí kho.

**Khóa và index:** PK(id); UQ(stock_location_id,variant_id)

**Quy tắc:** Available=on_hand-reserved; không lưu available riêng. Cập nhật balance và movement cùng transaction. Với bán online không cho reserved vượt on_hand.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| stock_location_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vị trí giữ hàng. FK: stock_locations.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU. FK: product_variants.id. | 1 |
| on_hand_qty | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng vật lý đang ghi nhận. | 98.000 |
| reserved_qty | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng đang giữ cho đơn chưa xuất. | 0.000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** stock_location_id -> stock_locations.id; N:1; variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "stock_location_id": 1,
    "variant_id": 1,
    "on_hand_qty": "98.000",
    "reserved_qty": "0.000",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 034. inventory_lot_balances

**Nhóm:** 06. Kho và lô | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Chi tiết số dư theo lô của một SKU/vị trí.

**Khóa và index:** PK(id); UQ(inventory_balance_id,lot_id)

**Quy tắc:** Lot phải cùng SKU với balance. Tổng các lô bằng balance cho SKU track_lot=true.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| inventory_balance_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Balance cha. FK: inventory_balances.id. | 1 |
| lot_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Lô hàng. FK: inventory_lots.id. | 1 |
| on_hand_qty | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng vật lý của lô. | 98.000 |
| reserved_qty | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng đã giữ từ lô. | 0.000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** inventory_balance_id -> inventory_balances.id; N:1; lot_id -> inventory_lots.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "inventory_balance_id": 1,
    "lot_id": 1,
    "on_hand_qty": "98.000",
    "reserved_qty": "0.000",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 035. inventory_documents

**Nhóm:** 06. Kho và lô | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Chứng từ nhập, xuất và điều chỉnh đã/đang chuẩn bị ghi sổ.

**Khóa và index:** PK(id); UQ(code); IX(branch_id,type,status)

**Quy tắc:** Phiếu draft không đổi tồn. Phiếu posted không sửa trực tiếp; lập phiếu đảo/điều chỉnh có audit. FK return/transfer thêm ở phase tương ứng.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(50) | Không | Bắt buộc truyền | Mã phiếu kho. | GR-DEMO-001 |
| type | VARCHAR(40) | Không | Bắt buộc truyền | Loại phiếu quyết định chiều tăng/giảm. Giá trị: receipt,return_receipt,adjustment_in,adjustment_out,transfer_out,transfer_in. | receipt |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh ghi nhận. FK: branches.id. | 1 |
| supplier_id | BIGINT UNSIGNED | Có | NULL | Nhà cung cấp với nhập mua. FK: suppliers.id. | 1 |
| purchase_order_id | BIGINT UNSIGNED | Có | NULL | Đơn mua liên quan. FK: purchase_orders.id. | 1 |
| stock_transfer_id | BIGINT UNSIGNED | Có | NULL | Phiếu chuyển hàng liên quan. FK: stock_transfers.id. | NULL |
| return_id | BIGINT UNSIGNED | Có | NULL | Phiếu trả hàng liên quan. FK: returns.id. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái phiếu. Giá trị: posted,draft,approved,cancelled. | posted |
| reason | VARCHAR(255) | Có | NULL | Lý do nghiệp vụ. | NULL |
| created_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người tạo phiếu. FK: users.id. | 1 |
| approved_by | BIGINT UNSIGNED | Có | NULL | Người duyệt. FK: users.id. | 1 |
| posted_at | DATETIME(6) | Có | NULL | Thời điểm tác động tồn. | 2026-12-19 03:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; supplier_id -> suppliers.id; N:1; có thể NULL; purchase_order_id -> purchase_orders.id; N:1; có thể NULL; stock_transfer_id -> stock_transfers.id; N:1; có thể NULL; return_id -> returns.id; N:1; có thể NULL; created_by -> users.id; N:1; approved_by -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "GR-DEMO-001",
    "type": "receipt",
    "branch_id": 1,
    "supplier_id": 1,
    "purchase_order_id": 1,
    "stock_transfer_id": null,
    "return_id": null,
    "status": "posted",
    "reason": null,
    "created_by": 1,
    "approved_by": 1,
    "posted_at": "2026-12-19 03:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "code": "RT-IN-DEMO-001",
    "type": "return_receipt",
    "branch_id": 1,
    "supplier_id": null,
    "purchase_order_id": null,
    "stock_transfer_id": null,
    "return_id": 1,
    "status": "posted",
    "reason": "Nhận lại một chai còn nguyên",
    "created_by": 1,
    "approved_by": 1,
    "posted_at": "2026-12-19 05:00:00",
    "created_at": "2026-12-19 05:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 036. inventory_document_items

**Nhóm:** 06. Kho và lô | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Các dòng nhập/xuất trên chứng từ kho.

**Khóa và index:** PK(id); IX(inventory_document_id)

**Quy tắc:** Các tham chiếu phải khớp phiếu cha và SKU. Số lượng nhập trả phải không vượt số đã nhận trả.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| inventory_document_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Phiếu cha. FK: inventory_documents.id. | 1 |
| stock_location_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vị trí tác động tồn. FK: stock_locations.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU. FK: product_variants.id. | 1 |
| lot_id | BIGINT UNSIGNED | Có | NULL | Lô, bắt buộc nếu SKU theo dõi lô. FK: inventory_lots.id. | 1 |
| quantity | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng dương; chiều do loại phiếu quyết định. | 100.000 |
| unit_cost | DECIMAL(20,6) | Có | NULL | Giá vốn tại thời điểm nhập/xuất nếu áp dụng. | 12000.000000 |
| purchase_order_item_id | BIGINT UNSIGNED | Có | NULL | Dòng đơn mua nhận hàng. FK: purchase_order_items.id. | 1 |
| stock_transfer_item_id | BIGINT UNSIGNED | Có | NULL | Dòng chuyển kho. FK: stock_transfer_items.id. | NULL |
| return_item_id | BIGINT UNSIGNED | Có | NULL | Dòng hàng trả được nhận. FK: return_items.id. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** inventory_document_id -> inventory_documents.id; N:1; stock_location_id -> stock_locations.id; N:1; variant_id -> product_variants.id; N:1; lot_id -> inventory_lots.id; N:1; có thể NULL; purchase_order_item_id -> purchase_order_items.id; N:1; có thể NULL; stock_transfer_item_id -> stock_transfer_items.id; N:1; có thể NULL; return_item_id -> return_items.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "inventory_document_id": 1,
    "stock_location_id": 1,
    "variant_id": 1,
    "lot_id": 1,
    "quantity": "100.000",
    "unit_cost": "12000.000000",
    "purchase_order_item_id": 1,
    "stock_transfer_item_id": null,
    "return_item_id": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "inventory_document_id": 2,
    "stock_location_id": 1,
    "variant_id": 1,
    "lot_id": 1,
    "quantity": "1.000",
    "unit_cost": "12000.000000",
    "purchase_order_item_id": null,
    "stock_transfer_item_id": null,
    "return_item_id": 1,
    "created_at": "2026-12-19 05:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 037. inventory_movements

**Nhóm:** 06. Kho và lô | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Sổ biến động tồn bất biến, một dòng mỗi tác động tồn.

**Khóa và index:** PK(id); UQ(operation_key); IX(inventory_balance_id,occurred_at,id)

**Quy tắc:** Đúng một nguồn document_item_id hoặc order_item_id. Không xóa/sửa movement đã ghi sổ. Tổng delta trong ví dụ là 98.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| inventory_balance_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Balance chịu tác động. FK: inventory_balances.id. | 1 |
| lot_id | BIGINT UNSIGNED | Có | NULL | Lô chịu tác động. FK: inventory_lots.id. | 1 |
| document_item_id | BIGINT UNSIGNED | Có | NULL | Nguồn là phiếu kho. FK: inventory_document_items.id. | 1 |
| order_item_id | BIGINT UNSIGNED | Có | NULL | Nguồn là xuất bán trực tiếp. FK: order_items.id. | NULL |
| quantity_delta | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng có dấu: tăng dương, giảm âm. | 100.000 |
| movement_type | VARCHAR(40) | Không | Bắt buộc truyền | Loại biến động. Giá trị: receipt,sale,return_receipt,adjustment,transfer. | receipt |
| operation_key | VARCHAR(190) | Không | Bắt buộc truyền | Mã thao tác duy nhất chống ghi sổ lặp. | receipt:1:lot:1 |
| occurred_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm nghiệp vụ. | 2026-12-19 03:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 03:00:00 |

**Quan hệ:** inventory_balance_id -> inventory_balances.id; N:1; lot_id -> inventory_lots.id; N:1; có thể NULL; document_item_id -> inventory_document_items.id; N:1; có thể NULL; order_item_id -> order_items.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "inventory_balance_id": 1,
    "lot_id": 1,
    "document_item_id": 1,
    "order_item_id": null,
    "quantity_delta": "100.000",
    "movement_type": "receipt",
    "operation_key": "receipt:1:lot:1",
    "occurred_at": "2026-12-19 03:00:00",
    "created_at": "2026-12-19 03:00:00"
  },
  {
    "id": 2,
    "inventory_balance_id": 1,
    "lot_id": 1,
    "document_item_id": null,
    "order_item_id": 1,
    "quantity_delta": "-2.000",
    "movement_type": "sale",
    "operation_key": "sale:1:lot:1",
    "occurred_at": "2026-12-19 04:00:00",
    "created_at": "2026-12-19 04:00:00"
  },
  {
    "id": 3,
    "inventory_balance_id": 1,
    "lot_id": 1,
    "document_item_id": 2,
    "order_item_id": null,
    "quantity_delta": "1.000",
    "movement_type": "return_receipt",
    "operation_key": "return:1:lot:1",
    "occurred_at": "2026-12-19 05:00:00",
    "created_at": "2026-12-19 05:00:00"
  },
  {
    "id": 4,
    "inventory_balance_id": 1,
    "lot_id": 1,
    "document_item_id": null,
    "order_item_id": 2,
    "quantity_delta": "-1.000",
    "movement_type": "sale",
    "operation_key": "sale:2:lot:1",
    "occurred_at": "2026-12-19 06:00:00",
    "created_at": "2026-12-19 06:00:00"
  }
]
```

## 038. stock_reservations

**Nhóm:** 06. Kho và lô | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Giữ tồn cho một dòng đơn, có hạn.

**Khóa và index:** PK(id); IX(status,expires_at); IX(order_item_id)

**Quy tắc:** Chuyển active sang consumed/released/expired chỉ một lần trong transaction. Không cộng reservation consumed vào reserved_qty hiện tại.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_item_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Dòng đơn cần giữ hàng. FK: order_items.id. | 1 |
| inventory_balance_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Nguồn tồn. FK: inventory_balances.id. | 1 |
| lot_id | BIGINT UNSIGNED | Có | NULL | Lô đã phân bổ nếu có. FK: inventory_lots.id. | 1 |
| quantity | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng giữ. | 2.000 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái giữ tồn. Giá trị: consumed,active,released,expired. | consumed |
| expires_at | DATETIME(6) | Không | Bắt buộc truyền | Hạn giữ hàng. | 2026-12-19 04:15:00 |
| consumed_at | DATETIME(6) | Có | NULL | Đã dùng để xuất bán. | 2026-12-19 04:00:00 |
| released_at | DATETIME(6) | Có | NULL | Đã trả lại số lượng giữ. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** order_item_id -> order_items.id; N:1; inventory_balance_id -> inventory_balances.id; N:1; lot_id -> inventory_lots.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_item_id": 1,
    "inventory_balance_id": 1,
    "lot_id": 1,
    "quantity": "2.000",
    "status": "consumed",
    "expires_at": "2026-12-19 04:15:00",
    "consumed_at": "2026-12-19 04:00:00",
    "released_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "order_item_id": 2,
    "inventory_balance_id": 1,
    "lot_id": 1,
    "quantity": "1.000",
    "status": "consumed",
    "expires_at": "2026-12-19 06:15:00",
    "consumed_at": "2026-12-19 06:00:00",
    "released_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 039. stock_transfers

**Nhóm:** 06. Kho và lô | **Phase:** 4 hoặc sớm hơn | **Nơi lưu:** MySQL trung tâm

Chứng từ vận chuyển hàng giữa hai vị trí.

**Khóa và index:** PK(id); UQ(code); IX(status)

**Quy tắc:** From khác to. Mẫu còn draft nên không ảnh hưởng balance. Xuất và nhận tạo chứng từ/movement riêng; hàng đang đi chưa bán ở nơi nhận.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(50) | Không | Bắt buộc truyền | Mã chuyển kho. | TR-DEMO-001 |
| from_location_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vị trí gửi. FK: stock_locations.id. | 1 |
| to_location_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vị trí nhận. FK: stock_locations.id. | 2 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái vận chuyển. Giá trị: draft,approved,in_transit,partially_received,received,cancelled. | draft |
| created_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người lập. FK: users.id. | 1 |
| dispatched_at | DATETIME(6) | Có | NULL | Bắt đầu xuất gửi. | NULL |
| received_at | DATETIME(6) | Có | NULL | Nhận đủ. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** from_location_id -> stock_locations.id; N:1; to_location_id -> stock_locations.id; N:1; created_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "TR-DEMO-001",
    "from_location_id": 1,
    "to_location_id": 2,
    "status": "draft",
    "created_by": 1,
    "dispatched_at": null,
    "received_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 040. stock_transfer_items

**Nhóm:** 06. Kho và lô | **Phase:** 4 hoặc sớm hơn | **Nơi lưu:** MySQL trung tâm

Số lượng đề nghị, thực gửi, thực nhận.

**Khóa và index:** PK(id); IX(stock_transfer_id)

**Quy tắc:** Mặc định 0 <= received <= dispatched <= requested; sai lệch nhận phải có quy trình riêng, không âm thầm ghi bằng số yêu cầu.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| stock_transfer_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Phiếu chuyển cha. FK: stock_transfers.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU. FK: product_variants.id. | 1 |
| lot_id | BIGINT UNSIGNED | Có | NULL | Lô nếu theo dõi. FK: inventory_lots.id. | 1 |
| requested_qty | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng yêu cầu. | 5.000 |
| dispatched_qty | DECIMAL(18,3) | Không | Bắt buộc truyền | Số đã xuất gửi, projection từ phiếu kho. | 0.000 |
| received_qty | DECIMAL(18,3) | Không | Bắt buộc truyền | Số đã nhận, projection từ phiếu kho. | 0.000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** stock_transfer_id -> stock_transfers.id; N:1; variant_id -> product_variants.id; N:1; lot_id -> inventory_lots.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "stock_transfer_id": 1,
    "variant_id": 1,
    "lot_id": 1,
    "requested_qty": "5.000",
    "dispatched_qty": "0.000",
    "received_qty": "0.000",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 041. stock_counts

**Nhóm:** 06. Kho và lô | **Phase:** 1A mở rộng | **Nơi lưu:** MySQL trung tâm

Đợt kiểm kê một vị trí kho.

**Khóa và index:** PK(id); IX(stock_location_id,status)

**Quy tắc:** Khóa giao dịch trong phạm vi đếm hoặc bù biến động kể từ snapshot. Mẫu không lệch nên không có adjustment document.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| stock_location_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Vị trí kiểm kê. FK: stock_locations.id. | 1 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái kiểm kê. Giá trị: completed,draft,counting,approved. | completed |
| started_at | DATETIME(6) | Không | Bắt buộc truyền | Bắt đầu kiểm kê. | 2026-12-19 08:00:00 |
| completed_at | DATETIME(6) | Có | NULL | Hoàn tất kiểm kê. | 2026-12-19 08:15:00 |
| created_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người lập. FK: users.id. | 1 |
| adjustment_document_id | BIGINT UNSIGNED | Có | NULL | Phiếu điều chỉnh nếu có chênh lệch. FK: inventory_documents.id. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** stock_location_id -> stock_locations.id; N:1; created_by -> users.id; N:1; adjustment_document_id -> inventory_documents.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "stock_location_id": 1,
    "status": "completed",
    "started_at": "2026-12-19 08:00:00",
    "completed_at": "2026-12-19 08:15:00",
    "created_by": 1,
    "adjustment_document_id": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 042. stock_count_items

**Nhóm:** 06. Kho và lô | **Phase:** 1A mở rộng | **Nơi lưu:** MySQL trung tâm

Kết quả đếm SKU/lô.

**Khóa và index:** PK(id); IX(stock_count_id,variant_id,lot_id)

**Quy tắc:** Chống trùng SKU/lô trong cùng phiếu, kể cả lot NULL: dùng khóa chuẩn hóa hoặc khóa giao dịch cha.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| stock_count_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Phiếu kiểm kê. FK: stock_counts.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU kiểm kê. FK: product_variants.id. | 1 |
| lot_id | BIGINT UNSIGNED | Có | NULL | Lô nếu có. FK: inventory_lots.id. | 1 |
| system_qty_snapshot | DECIMAL(18,3) | Không | Bắt buộc truyền | Tồn hệ thống ở mốc kiểm kê. | 98.000 |
| counted_qty | DECIMAL(18,3) | Có | NULL | Số đếm thực tế; NULL nếu chưa đếm. | 98.000 |
| counted_at | DATETIME(6) | Có | NULL | Thời điểm đếm. | 2026-12-19 08:10:00 |
| note | VARCHAR(255) | Có | NULL | Ghi chú sai lệch. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** stock_count_id -> stock_counts.id; N:1; variant_id -> product_variants.id; N:1; lot_id -> inventory_lots.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "stock_count_id": 1,
    "variant_id": 1,
    "lot_id": 1,
    "system_qty_snapshot": "98.000",
    "counted_qty": "98.000",
    "counted_at": "2026-12-19 08:10:00",
    "note": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 043. carts

**Nhóm:** 07. Giỏ và đơn | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Giỏ hàng của khách có tài khoản hoặc vãng lai.

**Khóa và index:** PK(id); UQ(guest_token_hash); IX(customer_id,status)

**Quy tắc:** Có đúng một chủ: customer hoặc guest token. Giỏ không giữ giá/tồn chính thức; checkout phải tính lại.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| customer_id | BIGINT UNSIGNED | Có | NULL | Khách sở hữu giỏ. FK: customers.id. | 1 |
| guest_token_hash | VARCHAR(255) | Có | NULL | Hash mã truy cập giỏ vãng lai. | NULL |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh dùng để định giá và kiểm tồn. FK: branches.id. | 1 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái giỏ. Giá trị: active,converted,abandoned. | active |
| expires_at | DATETIME(6) | Có | NULL | Hạn giữ giỏ. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** customer_id -> customers.id; N:1; có thể NULL; branch_id -> branches.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "customer_id": 1,
    "guest_token_hash": null,
    "branch_id": 1,
    "status": "active",
    "expires_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 044. cart_items

**Nhóm:** 07. Giỏ và đơn | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Các SKU trong giỏ.

**Khóa và index:** PK(id); UQ(cart_id,variant_id)

**Quy tắc:** Quantity dương; kiểm tra unit cho số lẻ. Không tin giá gửi từ client.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| cart_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Giỏ cha. FK: carts.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU chọn mua. FK: product_variants.id. | 1 |
| quantity | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng mong muốn. | 1.000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** cart_id -> carts.id; N:1; variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "cart_id": 1,
    "variant_id": 1,
    "quantity": "1.000",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 045. orders

**Nhóm:** 07. Giỏ và đơn | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Đơn bán hàng của một chi nhánh, một luồng giao nhận.

**Khóa và index:** PK(id); UQ(order_number); UQ(pos_terminal_id,client_order_id); IX(branch_id,status,placed_at); IX(customer_id,placed_at)

**Quy tắc:** Order 1 bán 2 chai, giảm 4.000, thu 36.000; sau hoàn 18.000 vẫn giữ grand_total gốc 36.000. Trạng thái payment/return tính từ bảng con, không ghi đè lịch sử.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_number | VARCHAR(50) | Không | Bắt buộc truyền | Mã đơn hiển thị duy nhất. | ORD-DEMO-001 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh xử lý đơn. FK: branches.id. | 1 |
| customer_id | BIGINT UNSIGNED | Có | NULL | Khách mua, NULL cho khách lẻ POS. FK: customers.id. | 1 |
| created_by | BIGINT UNSIGNED | Có | NULL | Người tạo đơn nếu có tài khoản. FK: users.id. | 1 |
| channel | VARCHAR(40) | Không | Bắt buộc truyền | Kênh tạo đơn. Giá trị: pos,web,customer_app. | pos |
| fulfillment_type | VARCHAR(40) | Không | Bắt buộc truyền | Cách nhận hàng. Giá trị: counter,delivery,pickup. | counter |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái nghiệp vụ đơn. Giá trị: completed,pending,confirmed,preparing,cancelled. | completed |
| currency | VARCHAR(3) | Không | Bắt buộc truyền | Mã tiền tệ; bản đầu chỉ VND. | VND |
| subtotal | BIGINT | Không | Bắt buộc truyền | Tổng quantity x unit_price trước ưu đãi. | 40000 |
| discount_total | BIGINT | Không | Bắt buộc truyền | Tổng ưu đãi đã phân bổ. | 4000 |
| tax_total | BIGINT | Không | Bắt buộc truyền | Thuế bổ sung trong chính sách mẫu. | 0 |
| shipping_fee | BIGINT | Không | Bắt buộc truyền | Phí giao hàng sau giảm phí. | 0 |
| grand_total | BIGINT | Không | Bắt buộc truyền | Số tiền phải trả tại thời điểm chốt. | 36000 |
| placed_at | DATETIME(6) | Không | Bắt buộc truyền | Đặt hàng. | 2026-12-19 04:00:00 |
| cancelled_at | DATETIME(6) | Có | NULL | Hủy đơn. | NULL |
| cancel_reason | VARCHAR(255) | Có | NULL | Lý do hủy. | NULL |
| pos_terminal_id | BIGINT UNSIGNED | Có | NULL | POS tạo đơn, nếu có. FK: pos_terminals.id. | 1 |
| cashier_shift_id | BIGINT UNSIGNED | Có | NULL | Ca bán hàng POS. FK: cashier_shifts.id. | 1 |
| client_order_id | CHAR(36) | Có | NULL | Mã client cố định khi retry/offline. | 10000000-0000-4000-8000-000000000001 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; customer_id -> customers.id; N:1; có thể NULL; created_by -> users.id; N:1; có thể NULL; pos_terminal_id -> pos_terminals.id; N:1; có thể NULL; cashier_shift_id -> cashier_shifts.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_number": "ORD-DEMO-001",
    "branch_id": 1,
    "customer_id": 1,
    "created_by": 1,
    "channel": "pos",
    "fulfillment_type": "counter",
    "status": "completed",
    "currency": "VND",
    "subtotal": 40000,
    "discount_total": 4000,
    "tax_total": 0,
    "shipping_fee": 0,
    "grand_total": 36000,
    "placed_at": "2026-12-19 04:00:00",
    "cancelled_at": null,
    "cancel_reason": null,
    "pos_terminal_id": 1,
    "cashier_shift_id": 1,
    "client_order_id": "10000000-0000-4000-8000-000000000001",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "order_number": "ORD-DEMO-002",
    "branch_id": 1,
    "customer_id": 1,
    "created_by": 2,
    "channel": "web",
    "fulfillment_type": "delivery",
    "status": "completed",
    "currency": "VND",
    "subtotal": 20000,
    "discount_total": 0,
    "tax_total": 0,
    "shipping_fee": 5000,
    "grand_total": 25000,
    "placed_at": "2026-12-19 05:30:00",
    "cancelled_at": null,
    "cancel_reason": null,
    "pos_terminal_id": null,
    "cashier_shift_id": null,
    "client_order_id": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 046. order_items

**Nhóm:** 07. Giỏ và đơn | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Snapshot SKU, đơn vị và tiền tại thời điểm bán.

**Khóa và index:** PK(id); IX(order_id); IX(variant_id)

**Quy tắc:** Bản mẫu: line_total=quantity*unit_price-discount+tax. Giá đã gồm thuế thì phải đổi quy tắc, không cộng thuế hai lần.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn cha. FK: orders.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU gốc, giữ FK lịch sử. FK: product_variants.id. | 1 |
| sku_snapshot | VARCHAR(80) | Không | Bắt buộc truyền | Mã SKU lúc mua. | DEMO-JUICE-250 |
| name_snapshot | VARCHAR(180) | Không | Bắt buộc truyền | Tên lúc mua. | Nước trái cây Demo 250 ml |
| unit_snapshot | VARCHAR(80) | Không | Bắt buộc truyền | Tên đơn vị lúc mua. | Chai |
| quantity | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng đã bán. | 2.000 |
| unit_price | BIGINT | Không | Bắt buộc truyền | Đơn giá trước ưu đãi. | 20000 |
| discount_amount | BIGINT | Không | Bắt buộc truyền | Giảm giá được phân bổ cho dòng. | 4000 |
| tax_amount | BIGINT | Không | Bắt buộc truyền | Thuế bổ sung ở chính sách mẫu. | 0 |
| line_total | BIGINT | Không | Bắt buộc truyền | Tiền dòng sau giảm/thuế theo chính sách. | 36000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** order_id -> orders.id; N:1; variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_id": 1,
    "variant_id": 1,
    "sku_snapshot": "DEMO-JUICE-250",
    "name_snapshot": "Nước trái cây Demo 250 ml",
    "unit_snapshot": "Chai",
    "quantity": "2.000",
    "unit_price": 20000,
    "discount_amount": 4000,
    "tax_amount": 0,
    "line_total": 36000,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "order_id": 2,
    "variant_id": 1,
    "sku_snapshot": "DEMO-JUICE-250",
    "name_snapshot": "Nước trái cây Demo 250 ml",
    "unit_snapshot": "Chai",
    "quantity": "1.000",
    "unit_price": 20000,
    "discount_amount": 0,
    "tax_amount": 0,
    "line_total": 20000,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 047. order_addresses

**Nhóm:** 07. Giỏ và đơn | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Snapshot người nhận và địa chỉ, độc lập sổ địa chỉ hiện tại.

**Khóa và index:** PK(id); UQ(order_id,type)

**Quy tắc:** Khách sửa sổ địa chỉ không làm thay đổi đơn cũ. Đơn counter có thể không có dòng địa chỉ.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn liên quan. FK: orders.id. | 2 |
| type | VARCHAR(40) | Không | Bắt buộc truyền | Loại địa chỉ. Giá trị: shipping,billing. | shipping |
| recipient_name | VARCHAR(120) | Không | Bắt buộc truyền | Tên người nhận khi chốt đơn. | Khách hàng Demo |
| phone | VARCHAR(32) | Không | Bắt buộc truyền | Điện thoại khi chốt đơn. | DEMO-PHONE-001 |
| address_snapshot | JSON | Không | Bắt buộc truyền | Snapshot địa chỉ có cấu trúc. | {"line":"01 Đường Mẫu","area":"Khu vực Demo, TP.HCM"} |
| latitude | DECIMAL(10,7) | Có | NULL | Vĩ độ điểm giao; DECIMAL(10,7). | NULL |
| longitude | DECIMAL(10,7) | Có | NULL | Kinh độ điểm giao; DECIMAL(10,7). | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** order_id -> orders.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_id": 2,
    "type": "shipping",
    "recipient_name": "Khách hàng Demo",
    "phone": "DEMO-PHONE-001",
    "address_snapshot": {
      "line": "01 Đường Mẫu",
      "area": "Khu vực Demo, TP.HCM"
    },
    "latitude": null,
    "longitude": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 048. order_status_history

**Nhóm:** 07. Giỏ và đơn | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Nhật ký chuyển trạng thái đơn.

**Khóa và index:** PK(id); IX(order_id,occurred_at,id)

**Quy tắc:** Dữ liệu mẫu chỉ trích sự kiện cuối; bộ seed thực tế phải có đủ chuỗi chuyển trạng thái. Không cho client tùy ý đặt status.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn liên quan. FK: orders.id. | 1 |
| from_status | VARCHAR(40) | Có | NULL | Trạng thái trước; NULL ở sự kiện đầu. | confirmed |
| to_status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái sau. | completed |
| changed_by | BIGINT UNSIGNED | Có | NULL | Người thực hiện, NULL cho hệ thống. FK: users.id. | 1 |
| reason | VARCHAR(255) | Có | NULL | Lý do/chú thích. | Bán tại quầy hoàn tất |
| occurred_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm chuyển. | 2026-12-19 04:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 04:00:00 |

**Quan hệ:** order_id -> orders.id; N:1; changed_by -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_id": 1,
    "from_status": "confirmed",
    "to_status": "completed",
    "changed_by": 1,
    "reason": "Bán tại quầy hoàn tất",
    "occurred_at": "2026-12-19 04:00:00",
    "created_at": "2026-12-19 04:00:00"
  },
  {
    "id": 2,
    "order_id": 2,
    "from_status": "preparing",
    "to_status": "completed",
    "changed_by": 3,
    "reason": "Giao hàng thành công",
    "occurred_at": "2026-12-19 07:00:00",
    "created_at": "2026-12-19 07:00:00"
  }
]
```

## 049. order_adjustments

**Nhóm:** 07. Giỏ và đơn | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Giải thích ưu đãi hoặc điều chỉnh đã nằm trong tổng tiền.

**Khóa và index:** PK(id); IX(order_id)

**Quy tắc:** Adjustment giải thích các cột tiền trên order/item; không cộng/trừ lại lần thứ hai. Item phải thuộc đúng order.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn áp dụng. FK: orders.id. | 1 |
| order_item_id | BIGINT UNSIGNED | Có | NULL | Dòng hàng nếu phân bổ theo dòng. FK: order_items.id. | 1 |
| type | VARCHAR(40) | Không | Bắt buộc truyền | Loại điều chỉnh. Giá trị: discount,surcharge,shipping_discount. | discount |
| promotion_id | BIGINT UNSIGNED | Có | NULL | Chương trình nguồn. FK: promotions.id. | 1 |
| coupon_id | BIGINT UNSIGNED | Có | NULL | Mã ưu đãi nếu dùng. FK: coupons.id. | 1 |
| label_snapshot | VARCHAR(190) | Không | Bắt buộc truyền | Nhãn ưu đãi tại thời điểm bán. | Giảm 10% Demo |
| amount | BIGINT | Không | Bắt buộc truyền | Giá trị dương; chiều giảm/tăng theo type. | 4000 |
| calculation_snapshot | JSON | Có | NULL | Tham số và kết quả phép tính khi áp dụng. | {"rate":10,"eligible_subtotal":40000} |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** order_id -> orders.id; N:1; order_item_id -> order_items.id; N:1; có thể NULL; promotion_id -> promotions.id; N:1; có thể NULL; coupon_id -> coupons.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_id": 1,
    "order_item_id": 1,
    "type": "discount",
    "promotion_id": 1,
    "coupon_id": 1,
    "label_snapshot": "Giảm 10% Demo",
    "amount": 4000,
    "calculation_snapshot": {
      "rate": 10,
      "eligible_subtotal": 40000
    },
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 050. payments

**Nhóm:** 08. Thanh toán | **Phase:** 1B-1C | **Nơi lưu:** MySQL trung tâm

Các lần thu tiền của đơn; hỗ trợ nhiều phương thức.

**Khóa và index:** PK(id); UQ(provider,merchant_account_ref,provider_transaction_id); IX(order_id,status)

**Quy tắc:** Tổng payment succeeded trước refunds=61.000 trong mẫu. Payment thất bại không tính thu. Không lưu dữ liệu thẻ nhạy cảm.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn được thanh toán. FK: orders.id. | 1 |
| method | VARCHAR(40) | Không | Bắt buộc truyền | Phương thức thu. Giá trị: cash,cod,bank_transfer,gateway. | cash |
| provider | VARCHAR(60) | Có | NULL | Tên cổng thanh toán nếu dùng. | NULL |
| merchant_account_ref | VARCHAR(100) | Có | NULL | Mã tài khoản nhận tiền không phải secret. | NULL |
| provider_transaction_id | VARCHAR(190) | Có | NULL | Mã giao dịch của provider. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái lần thanh toán. Giá trị: succeeded,pending,failed,cancelled. | succeeded |
| amount | BIGINT | Không | Bắt buộc truyền | Tiền đã yêu cầu/thu cho lần này. | 36000 |
| currency | VARCHAR(3) | Không | Bắt buộc truyền | Mã tiền tệ. | VND |
| received_by | BIGINT UNSIGNED | Có | NULL | Người nhận tiền trực tiếp. FK: users.id. | 1 |
| cashier_shift_id | BIGINT UNSIGNED | Có | NULL | Ca nhận tiền tại két nếu có. FK: cashier_shifts.id. | 1 |
| paid_at | DATETIME(6) | Có | NULL | Thời điểm thu thành công. | 2026-12-19 04:00:00 |
| failure_code | VARCHAR(80) | Có | NULL | Mã lỗi nếu thất bại. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** order_id -> orders.id; N:1; received_by -> users.id; N:1; có thể NULL; cashier_shift_id -> cashier_shifts.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_id": 1,
    "method": "cash",
    "provider": null,
    "merchant_account_ref": null,
    "provider_transaction_id": null,
    "status": "succeeded",
    "amount": 36000,
    "currency": "VND",
    "received_by": 1,
    "cashier_shift_id": 1,
    "paid_at": "2026-12-19 04:00:00",
    "failure_code": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "order_id": 2,
    "method": "cod",
    "provider": null,
    "merchant_account_ref": null,
    "provider_transaction_id": null,
    "status": "succeeded",
    "amount": 25000,
    "currency": "VND",
    "received_by": 3,
    "cashier_shift_id": null,
    "paid_at": "2026-12-19 07:00:00",
    "failure_code": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 051. payment_events

**Nhóm:** 08. Thanh toán | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Webhook đã nhận và kết quả đối chiếu/xử lý.

**Khóa và index:** PK(id); UQ(provider,merchant_account_ref,provider_event_id); IX(processing_status,received_at)

**Quy tắc:** Mẫu là webhook chưa khớp nên không làm tăng payments. Chữ ký và số tiền phải được kiểm tra trước ghi nhận.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| payment_id | BIGINT UNSIGNED | Có | NULL | Payment khớp được; NULL khi chưa tìm thấy. FK: payments.id. | NULL |
| provider | VARCHAR(60) | Không | Bắt buộc truyền | Tên provider gửi sự kiện. | sandbox-demo |
| merchant_account_ref | VARCHAR(100) | Không | Bắt buộc truyền | Tài khoản nhận sự kiện. | DEMO-MERCHANT |
| provider_event_id | VARCHAR(190) | Không | Bắt buộc truyền | ID event chống lặp. | EVT-DEMO-001 |
| event_type | VARCHAR(80) | Không | Bắt buộc truyền | Loại sự kiện provider. | payment.succeeded |
| verification_status | VARCHAR(40) | Không | Bắt buộc truyền | Kết quả xác minh tính hợp lệ. Giá trị: valid,invalid,unverified. | valid |
| processing_status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái xử lý nội bộ. Giá trị: unmatched,processed,failed,pending. | unmatched |
| payload_redacted | JSON | Không | Bắt buộc truyền | Payload đã loại bỏ bí mật/dữ liệu nhạy cảm. | {"merchant_order":"UNKNOWN-DEMO","amount":10000} |
| received_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm nhận. | 2026-12-19 03:00:00 |
| processed_at | DATETIME(6) | Có | NULL | Thời điểm xử lý xong. | NULL |
| error_message | VARCHAR(255) | Có | NULL | Lý do chưa xử lý được. | Không tìm thấy đơn demo; không ghi nhận tiền |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** payment_id -> payments.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "payment_id": null,
    "provider": "sandbox-demo",
    "merchant_account_ref": "DEMO-MERCHANT",
    "provider_event_id": "EVT-DEMO-001",
    "event_type": "payment.succeeded",
    "verification_status": "valid",
    "processing_status": "unmatched",
    "payload_redacted": {
      "merchant_order": "UNKNOWN-DEMO",
      "amount": 10000
    },
    "received_at": "2026-12-19 03:00:00",
    "processed_at": null,
    "error_message": "Không tìm thấy đơn demo; không ghi nhận tiền",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 052. refunds

**Nhóm:** 08. Thanh toán | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Các lần hoàn tiền, có thể gắn phiếu trả hàng.

**Khóa và index:** PK(id); IX(payment_id,status); UQ(payment_id,provider_refund_id)

**Quy tắc:** Không hoàn quá số còn được hoàn trên payment; khóa khi tính đồng thời. Hoàn tiền không tự tăng tồn.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| payment_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Payment gốc bị hoàn. FK: payments.id. | 1 |
| return_id | BIGINT UNSIGNED | Có | NULL | Phiếu trả liên quan, có thể hoàn không trả hàng. FK: returns.id. | 1 |
| amount | BIGINT | Không | Bắt buộc truyền | Số tiền hoàn. | 18000 |
| currency | VARCHAR(3) | Không | Bắt buộc truyền | Tiền tệ. | VND |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Kết quả hoàn. Giá trị: succeeded,pending,failed,cancelled. | succeeded |
| reason | VARCHAR(255) | Không | Bắt buộc truyền | Lý do hoàn. | Trả một trong hai chai đã giảm 10% |
| provider_refund_id | VARCHAR(190) | Có | NULL | Mã hoàn từ provider. | NULL |
| requested_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người yêu cầu. FK: users.id. | 1 |
| approved_by | BIGINT UNSIGNED | Có | NULL | Người duyệt. FK: users.id. | 1 |
| completed_at | DATETIME(6) | Có | NULL | Hoàn tất hoàn tiền. | 2026-12-19 05:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** payment_id -> payments.id; N:1; return_id -> returns.id; N:1; có thể NULL; requested_by -> users.id; N:1; approved_by -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "payment_id": 1,
    "return_id": 1,
    "amount": 18000,
    "currency": "VND",
    "status": "succeeded",
    "reason": "Trả một trong hai chai đã giảm 10%",
    "provider_refund_id": null,
    "requested_by": 1,
    "approved_by": 1,
    "completed_at": "2026-12-19 05:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 053. idempotency_records

**Nhóm:** 08. Thanh toán | **Phase:** 1B | **Nơi lưu:** MySQL trung tâm

Ghi nhận kết quả thao tác khi client gửi lại.

**Khóa và index:** PK(id); UQ(scope_key,operation,idempotency_key); IX(expires_at)

**Quy tắc:** Cùng key khác payload trả conflict. Scope lấy từ ngữ cảnh xác thực. Order client ID vẫn bảo vệ retry offline dài hạn sau khi record hết hạn.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| scope_key | VARCHAR(120) | Không | Bắt buộc truyền | Phạm vi user/session/device đã xác thực. | pos:1 |
| operation | VARCHAR(80) | Không | Bắt buộc truyền | Tên thao tác. | orders.create |
| idempotency_key | VARCHAR(120) | Không | Bắt buộc truyền | Key client giữ nguyên khi retry. | DEMO-IDEMP-001 |
| request_hash | VARCHAR(255) | Không | Bắt buộc truyền | Digest canonical payload để so sánh tính đồng nhất. | DEMO_REQUEST_DIGEST |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái xử lý. Giá trị: completed,processing,failed. | completed |
| response_status | INT | Có | NULL | HTTP status đã trả. | 201 |
| response_body | JSON | Có | NULL | Kết quả an toàn được lưu để trả lại. | {"order_id":1,"order_number":"ORD-DEMO-001"} |
| resource_id | BIGINT | Có | NULL | ID kết quả; không phải FK vì nhiều loại tài nguyên. | 1 |
| expires_at | DATETIME(6) | Không | Bắt buộc truyền | Hạn lưu bản ghi. | 2027-01-19 03:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "scope_key": "pos:1",
    "operation": "orders.create",
    "idempotency_key": "DEMO-IDEMP-001",
    "request_hash": "DEMO_REQUEST_DIGEST",
    "status": "completed",
    "response_status": 201,
    "response_body": {
      "order_id": 1,
      "order_number": "ORD-DEMO-001"
    },
    "resource_id": 1,
    "expires_at": "2027-01-19 03:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 054. returns

**Nhóm:** 09. Đổi trả | **Phase:** 1C hoặc 2 | **Nơi lưu:** MySQL trung tâm

Phiếu yêu cầu và tiếp nhận trả hàng.

**Khóa và index:** PK(id); UQ(return_number); IX(order_id,status)

**Quy tắc:** Đổi hàng tạo đơn mới, không sửa order gốc. Mẫu mặc định trả tại chi nhánh bán; trả khác chi nhánh cần thêm chính sách phê duyệt.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| return_number | VARCHAR(50) | Không | Bắt buộc truyền | Mã phiếu trả. | RET-DEMO-001 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn gốc. FK: orders.id. | 1 |
| receiving_branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh nhận hàng trả. FK: branches.id. | 1 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái trả hàng. Giá trị: completed,requested,approved,rejected,received. | completed |
| reason | VARCHAR(255) | Không | Bắt buộc truyền | Lý do trả. | Khách trả một chai chưa mở |
| requested_by | BIGINT UNSIGNED | Có | NULL | Người yêu cầu. FK: users.id. | 2 |
| approved_by | BIGINT UNSIGNED | Có | NULL | Người duyệt. FK: users.id. | 1 |
| received_at | DATETIME(6) | Có | NULL | Thời điểm nhận hàng. | 2026-12-19 05:00:00 |
| replacement_order_id | BIGINT UNSIGNED | Có | NULL | Đơn mới nếu đổi sang hàng khác. FK: orders.id. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** order_id -> orders.id; N:1; receiving_branch_id -> branches.id; N:1; requested_by -> users.id; N:1; có thể NULL; approved_by -> users.id; N:1; có thể NULL; replacement_order_id -> orders.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "return_number": "RET-DEMO-001",
    "order_id": 1,
    "receiving_branch_id": 1,
    "status": "completed",
    "reason": "Khách trả một chai chưa mở",
    "requested_by": 2,
    "approved_by": 1,
    "received_at": "2026-12-19 05:00:00",
    "replacement_order_id": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 055. return_items

**Nhóm:** 09. Đổi trả | **Phase:** 1C hoặc 2 | **Nơi lưu:** MySQL trung tâm

SKU, số lượng và cách xử lý hàng trả.

**Khóa và index:** PK(id); UQ(return_id,order_item_id)

**Quy tắc:** Order item phải thuộc order của return. Tổng trả đã nhận không vượt số bán. Chỉ disposition restock mới nhập lại kho bán sau kiểm tra.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| return_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Phiếu cha. FK: returns.id. | 1 |
| order_item_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Dòng bán gốc. FK: order_items.id. | 1 |
| quantity | DECIMAL(18,3) | Không | Bắt buộc truyền | Số lượng nhận trả. | 1.000 |
| condition | VARCHAR(40) | Không | Bắt buộc truyền | Tình trạng hàng. Giá trị: unopened,opened,damaged. | unopened |
| disposition | VARCHAR(40) | Không | Bắt buộc truyền | Hướng xử lý tồn. Giá trị: restock,quarantine,damaged,discard. | restock |
| approved_refund_amount | BIGINT | Không | Bắt buộc truyền | Tiền được duyệt hoàn cho dòng. | 18000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** return_id -> returns.id; N:1; order_item_id -> order_items.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "return_id": 1,
    "order_item_id": 1,
    "quantity": "1.000",
    "condition": "unopened",
    "disposition": "restock",
    "approved_refund_amount": 18000,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 056. promotions

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Chương trình giảm giá cơ bản theo thời gian và đối tượng.

**Khóa và index:** PK(id); IX(status,starts_at,ends_at)

**Quy tắc:** Tỷ lệ trong 0..100, tiền giảm không vượt phần đủ điều kiện. Chưa hỗ trợ engine mua X tặng Y tùy ý. Mẫu order 1 đủ 40.000; order 2 không đủ 30.000.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| name | VARCHAR(180) | Không | Bắt buộc truyền | Tên chương trình. | Giảm 10% Demo |
| type | VARCHAR(40) | Không | Bắt buộc truyền | Phạm vi giá trị giảm. Giá trị: order_discount,item_discount,shipping_discount. | order_discount |
| discount_type | VARCHAR(40) | Không | Bắt buộc truyền | Giảm tỷ lệ hoặc số tiền cố định. Giá trị: percent,fixed. | percent |
| discount_value | DECIMAL(20,6) | Không | Bắt buộc truyền | Phần trăm hoặc VND theo discount_type. | 10.000000 |
| max_discount | BIGINT | Có | NULL | Trần giảm theo lần áp dụng. | 10000 |
| min_order_amount | BIGINT | Có | NULL | Ngưỡng giá trị đủ điều kiện trước giảm. | 30000 |
| starts_at | DATETIME(6) | Không | Bắt buộc truyền | Bắt đầu hiệu lực. | 2026-12-01 00:00:00 |
| ends_at | DATETIME(6) | Không | Bắt buộc truyền | Kết thúc không bao gồm mốc này. | 2027-01-01 00:00:00 |
| timezone | VARCHAR(64) | Không | Bắt buộc truyền | Timezone khung giờ lặp. | Asia/Ho_Chi_Minh |
| priority | INT | Không | Bắt buộc truyền | Thứ tự ưu tiên xử lý; quy ước số nhỏ trước. | 10 |
| stacking_group | VARCHAR(60) | Có | NULL | Nhóm loại trừ hoặc cộng dồn. | order_discount |
| is_stackable | BOOLEAN | Không | Bắt buộc truyền | Có thể cộng với chương trình khác theo quy tắc. | false |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái chương trình. Giá trị: active,draft,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "name": "Giảm 10% Demo",
    "type": "order_discount",
    "discount_type": "percent",
    "discount_value": "10.000000",
    "max_discount": 10000,
    "min_order_amount": 30000,
    "starts_at": "2026-12-01 00:00:00",
    "ends_at": "2027-01-01 00:00:00",
    "timezone": "Asia/Ho_Chi_Minh",
    "priority": 10,
    "stacking_group": "order_discount",
    "is_stackable": false,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 057. promotion_time_windows

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Khung giờ khuyến mãi lặp theo tuần.

**Khóa và index:** PK(id); UQ(promotion_id,weekday,starts_at_local)

**Quy tắc:** Áp dụng giao của lịch tuần và khoảng starts_at/ends_at trên promotion. Mẫu bán thứ Bảy lúc 11 giờ Việt Nam.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| promotion_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chương trình. FK: promotions.id. | 1 |
| weekday | INT | Không | Bắt buộc truyền | Ngày ISO 1..7. | 6 |
| starts_at_local | TIME | Không | Bắt buộc truyền | Giờ bắt đầu theo timezone promotion. | 09:00:00 |
| ends_at_local | TIME | Không | Bắt buộc truyền | Giờ kết thúc. | 18:00:00 |
| ends_next_day | BOOLEAN | Không | Bắt buộc truyền | Kết thúc ngày hôm sau. | false |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** promotion_id -> promotions.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "promotion_id": 1,
    "weekday": 6,
    "starts_at_local": "09:00:00",
    "ends_at_local": "18:00:00",
    "ends_next_day": false,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 058. promotion_branches

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Phạm vi chi nhánh của ưu đãi.

**Khóa và index:** PK(promotion_id,branch_id)

**Quy tắc:** Không có dòng nào nghĩa là toàn chuỗi; semantics phải thống nhất API/admin.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| promotion_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chương trình. FK: promotions.id. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh áp dụng. FK: branches.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** promotion_id -> promotions.id; N:1; branch_id -> branches.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "promotion_id": 1,
    "branch_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 059. promotion_variants

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Phạm vi SKU được ưu đãi.

**Khóa và index:** PK(promotion_id,variant_id)

**Quy tắc:** Tập SKU hợp với tập SKU thuộc category được chọn; không giảm trùng vì khớp cả hai.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| promotion_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chương trình. FK: promotions.id. | 1 |
| variant_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | SKU đủ điều kiện. FK: product_variants.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** promotion_id -> promotions.id; N:1; variant_id -> product_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "promotion_id": 1,
    "variant_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 060. promotion_categories

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Phạm vi danh mục được ưu đãi.

**Khóa và index:** PK(promotion_id,category_id)

**Quy tắc:** Bản đầu chỉ danh mục được chọn, không tự bao gồm con trừ khi backend triển khai và ghi rõ quy tắc.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| promotion_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chương trình. FK: promotions.id. | 1 |
| category_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Danh mục đủ điều kiện. FK: categories.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** promotion_id -> promotions.id; N:1; category_id -> categories.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "promotion_id": 1,
    "category_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 061. promotion_membership_tiers

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Hạng thành viên đủ điều kiện.

**Khóa và index:** PK(promotion_id,membership_tier_id)

**Quy tắc:** Không có dòng nghĩa là không hạn chế hạng. Snapshot ưu đãi trên đơn không đổi khi hạng khách thay đổi.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| promotion_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chương trình. FK: promotions.id. | 1 |
| membership_tier_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Hạng được hưởng. FK: membership_tiers.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** promotion_id -> promotions.id; N:1; membership_tier_id -> membership_tiers.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "promotion_id": 1,
    "membership_tier_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 062. coupons

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Mã để kích hoạt chương trình ưu đãi.

**Khóa và index:** PK(id); UQ(code)

**Quy tắc:** Hiệu lực mã là giao với hiệu lực promotion. Khóa quota khi reserve/redeem đồng thời. Không có customer thì không dùng coupon giới hạn theo khách.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| promotion_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chương trình được kích hoạt. FK: promotions.id. | 1 |
| code | VARCHAR(60) | Không | Bắt buộc truyền | Mã đã chuẩn hóa, ví dụ uppercase. | DEMO10 |
| usage_limit | INT | Có | NULL | Tổng lượt tối đa, NULL không giới hạn. | 100 |
| usage_limit_per_customer | INT | Có | NULL | Số lượt cho mỗi khách được nhận diện. | 1 |
| starts_at | DATETIME(6) | Có | NULL | Hạn bắt đầu bổ sung của mã. | NULL |
| ends_at | DATETIME(6) | Có | NULL | Hạn kết thúc bổ sung của mã. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Có được sử dụng. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** promotion_id -> promotions.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "promotion_id": 1,
    "code": "DEMO10",
    "usage_limit": 100,
    "usage_limit_per_customer": 1,
    "starts_at": null,
    "ends_at": null,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 063. coupon_redemptions

**Nhóm:** 10. Ưu đãi | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Lượt giữ/dùng/giải phóng mã cho đơn.

**Khóa và index:** PK(id); UQ(coupon_id,order_id); IX(coupon_id,customer_id,status)

**Quy tắc:** Mặc định trả hàng một phần không trả lại lượt coupon. Nếu muốn khác phải chốt decision.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| coupon_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Mã sử dụng. FK: coupons.id. | 1 |
| customer_id | BIGINT UNSIGNED | Có | NULL | Khách đã nhận diện. FK: customers.id. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn sử dụng mã. FK: orders.id. | 1 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái quota. Giá trị: redeemed,reserved,released. | redeemed |
| discount_amount | BIGINT | Không | Bắt buộc truyền | Tiền giảm thực tế. | 4000 |
| reserved_until | DATETIME(6) | Có | NULL | Hạn giữ lượt dùng. | NULL |
| redeemed_at | DATETIME(6) | Có | NULL | Đã sử dụng. | 2026-12-19 04:00:00 |
| released_at | DATETIME(6) | Có | NULL | Giải phóng lượt. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** coupon_id -> coupons.id; N:1; customer_id -> customers.id; N:1; có thể NULL; order_id -> orders.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "coupon_id": 1,
    "customer_id": 1,
    "order_id": 1,
    "status": "redeemed",
    "discount_amount": 4000,
    "reserved_until": null,
    "redeemed_at": "2026-12-19 04:00:00",
    "released_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 064. membership_tiers

**Nhóm:** 11. Thành viên và CRM | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Các hạng thành viên đồng/bạc/vàng.

**Khóa và index:** PK(id); UQ(code); UQ(rank)

**Quy tắc:** Ngưỡng mẫu chỉ để minh họa. Chốt kỳ xét hạng, khoản chi được tính, nâng/hạ hạng trước triển khai.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| code | VARCHAR(40) | Không | Bắt buộc truyền | Mã hạng. | bronze |
| name | VARCHAR(80) | Không | Bắt buộc truyền | Tên hạng. | Đồng |
| rank | INT | Không | Bắt buộc truyền | Thứ tự hạng. | 1 |
| minimum_qualified_spend | BIGINT | Không | Bắt buộc truyền | Ngưỡng chi tiêu đủ điều kiện trong kỳ. | 0 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái hạng. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "code": "bronze",
    "name": "Đồng",
    "rank": 1,
    "minimum_qualified_spend": 0,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 2,
    "code": "silver",
    "name": "Bạc",
    "rank": 2,
    "minimum_qualified_spend": 2000000,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  },
  {
    "id": 3,
    "code": "gold",
    "name": "Vàng",
    "rank": 3,
    "minimum_qualified_spend": 5000000,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 065. customer_memberships

**Nhóm:** 11. Thành viên và CRM | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Trạng thái hạng hiện tại của khách.

**Khóa và index:** PK(id); UQ(customer_id)

**Quy tắc:** Mẫu: đơn 1 còn 18.000 sau hoàn + đơn 2 hàng hóa 20.000 = 38.000. Đây là projection phải đối soát với giao dịch.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| customer_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Khách thành viên. FK: customers.id. | 1 |
| membership_tier_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Hạng hiện tại. FK: membership_tiers.id. | 1 |
| qualified_spend | BIGINT | Không | Bắt buộc truyền | Chi tiêu hàng hóa đủ điều kiện sau hoàn, không gồm ship trong mẫu. | 38000 |
| period_start | DATE | Không | Bắt buộc truyền | Bắt đầu kỳ xét. | 2026-01-01 |
| period_end | DATE | Có | NULL | Kết thúc kỳ xét. | 2026-12-31 |
| tier_expires_at | DATETIME(6) | Có | NULL | Thời điểm cần xét lại hạng. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** customer_id -> customers.id; 0..1:1; membership_tier_id -> membership_tiers.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "customer_id": 1,
    "membership_tier_id": 1,
    "qualified_spend": 38000,
    "period_start": "2026-01-01",
    "period_end": "2026-12-31",
    "tier_expires_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 066. membership_history

**Nhóm:** 11. Thành viên và CRM | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Lịch sử thay đổi hạng.

**Khóa và index:** PK(id); IX(customer_id,effective_at)

**Quy tắc:** Append-only; không sửa lịch sử hạng để làm thay đổi ưu đãi đơn cũ.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| customer_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Khách thành viên. FK: customers.id. | 1 |
| from_tier_id | BIGINT UNSIGNED | Có | NULL | Hạng cũ; NULL khi lần đầu. FK: membership_tiers.id. | NULL |
| to_tier_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Hạng mới. FK: membership_tiers.id. | 1 |
| reason | VARCHAR(255) | Không | Bắt buộc truyền | Lý do thay đổi. | Đăng ký thành viên hạng Đồng |
| effective_at | DATETIME(6) | Không | Bắt buộc truyền | Hiệu lực từ thời điểm này. | 2026-12-19 03:00:00 |
| expires_at | DATETIME(6) | Có | NULL | Hạn hạng được cấp nếu có. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 03:00:00 |

**Quan hệ:** customer_id -> customers.id; N:1; from_tier_id -> membership_tiers.id; N:1; có thể NULL; to_tier_id -> membership_tiers.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "customer_id": 1,
    "from_tier_id": null,
    "to_tier_id": 1,
    "reason": "Đăng ký thành viên hạng Đồng",
    "effective_at": "2026-12-19 03:00:00",
    "expires_at": null,
    "created_at": "2026-12-19 03:00:00"
  }
]
```

## 067. customer_notes

**Nhóm:** 11. Thành viên và CRM | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Ghi chú chăm sóc khách có phân quyền.

**Khóa và index:** PK(id); IX(customer_id,created_at)

**Quy tắc:** Không chứa dữ liệu nhạy cảm không cần thiết. visibility=branch yêu cầu branch_id.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| customer_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Khách được ghi chú. FK: customers.id. | 1 |
| branch_id | BIGINT UNSIGNED | Có | NULL | Phạm vi chi nhánh; NULL nếu toàn chuỗi. FK: branches.id. | 1 |
| author_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người viết. FK: users.id. | 1 |
| content | TEXT | Không | Bắt buộc truyền | Nội dung ghi chú cần thiết cho nghiệp vụ. | Khách demo ưu tiên nhận hàng buổi chiều. |
| visibility | VARCHAR(40) | Không | Bắt buộc truyền | Phạm vi xem. Giá trị: branch,global. | branch |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** customer_id -> customers.id; N:1; branch_id -> branches.id; N:1; có thể NULL; author_id -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "customer_id": 1,
    "branch_id": 1,
    "author_id": 1,
    "content": "Khách demo ưu tiên nhận hàng buổi chiều.",
    "visibility": "branch",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 068. customer_tags

**Nhóm:** 11. Thành viên và CRM | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Danh mục nhãn CRM.

**Khóa và index:** PK(id); UQ(name)

**Quy tắc:** Chuẩn hóa tên khi kiểm tra trùng.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| name | VARCHAR(80) | Không | Bắt buộc truyền | Tên nhãn. | Khách thân thiết |
| color | VARCHAR(7) | Có | NULL | Màu HEX cho giao diện. | #2563EB |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "name": "Khách thân thiết",
    "color": "#2563EB",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 069. customer_tag_assignments

**Nhóm:** 11. Thành viên và CRM | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Gắn nhãn cho khách hàng.

**Khóa và index:** PK(customer_id,customer_tag_id)

**Quy tắc:** Một khách có nhiều nhãn, một nhãn có nhiều khách.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| customer_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Khách. FK: customers.id. | 1 |
| customer_tag_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Nhãn. FK: customer_tags.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** customer_id -> customers.id; N:1; customer_tag_id -> customer_tags.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "customer_id": 1,
    "customer_tag_id": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 070. loyalty_accounts

**Nhóm:** 11. Thành viên và CRM | **Phase:** Tùy chọn | **Nơi lưu:** MySQL trung tâm

Số dư điểm thưởng nếu bật tích điểm.

**Khóa và index:** PK(id); UQ(customer_id)

**Quy tắc:** Mẫu tùy chọn: 1 điểm/1.000 VND hàng hóa sau hoàn, không hết hạn từng đợt. Số dư phải bằng ledger.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| customer_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Khách sở hữu điểm. FK: customers.id. | 1 |
| points_balance | BIGINT | Không | Bắt buộc truyền | Điểm hiện có. | 38 |
| reserved_points | BIGINT | Không | Bắt buộc truyền | Điểm đang giữ cho đơn chưa hoàn tất. | 0 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** customer_id -> customers.id; 0..1:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "customer_id": 1,
    "points_balance": 38,
    "reserved_points": 0,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 071. loyalty_entries

**Nhóm:** 11. Thành viên và CRM | **Phase:** Tùy chọn | **Nơi lưu:** MySQL trung tâm

Sổ tăng/giảm điểm bất biến.

**Khóa và index:** PK(id); UQ(operation_key); IX(loyalty_account_id,occurred_at)

**Quy tắc:** Mẫu 36 - 18 + 20 = 38 điểm. Hết hạn theo đợt hoặc chi tiêu điểm cần thiết kế phân bổ/giữ điểm trước khi bật.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| loyalty_account_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Tài khoản điểm. FK: loyalty_accounts.id. | 1 |
| order_id | BIGINT UNSIGNED | Có | NULL | Đơn phát sinh điểm. FK: orders.id. | 1 |
| refund_id | BIGINT UNSIGNED | Có | NULL | Khoản hoàn làm thu hồi điểm. FK: refunds.id. | NULL |
| type | VARCHAR(40) | Không | Bắt buộc truyền | Loại biến động. Giá trị: earn,reverse,redeem,adjust. | earn |
| points_delta | BIGINT | Không | Bắt buộc truyền | Điểm có dấu. | 36 |
| operation_key | VARCHAR(190) | Không | Bắt buộc truyền | Mã duy nhất chống ghi lặp. | points:order:1 |
| occurred_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm phát sinh. | 2026-12-19 04:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 04:00:00 |

**Quan hệ:** loyalty_account_id -> loyalty_accounts.id; N:1; order_id -> orders.id; N:1; có thể NULL; refund_id -> refunds.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "loyalty_account_id": 1,
    "order_id": 1,
    "refund_id": null,
    "type": "earn",
    "points_delta": 36,
    "operation_key": "points:order:1",
    "occurred_at": "2026-12-19 04:00:00",
    "created_at": "2026-12-19 04:00:00"
  },
  {
    "id": 2,
    "loyalty_account_id": 1,
    "order_id": 1,
    "refund_id": 1,
    "type": "reverse",
    "points_delta": -18,
    "operation_key": "points:refund:1",
    "occurred_at": "2026-12-19 05:00:00",
    "created_at": "2026-12-19 05:00:00"
  },
  {
    "id": 3,
    "loyalty_account_id": 1,
    "order_id": 2,
    "refund_id": null,
    "type": "earn",
    "points_delta": 20,
    "operation_key": "points:order:2",
    "occurred_at": "2026-12-19 07:00:00",
    "created_at": "2026-12-19 07:00:00"
  }
]
```

## 072. post_categories

**Nhóm:** 12. Nội dung | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Danh mục tin tức.

**Khóa và index:** PK(id); UQ(slug)

**Quy tắc:** Không tạo chu trình trong cây danh mục.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| parent_id | BIGINT UNSIGNED | Có | NULL | Danh mục cha. FK: post_categories.id. | NULL |
| name | VARCHAR(150) | Không | Bắt buộc truyền | Tên danh mục. | Tin cửa hàng |
| slug | VARCHAR(190) | Không | Bắt buộc truyền | URL slug. | tin-cua-hang |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** parent_id -> post_categories.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "parent_id": null,
    "name": "Tin cửa hàng",
    "slug": "tin-cua-hang",
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 073. posts

**Nhóm:** 12. Nội dung | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Bài viết tin tức/CMS.

**Khóa và index:** PK(id); UQ(slug); IX(status,published_at)

**Quy tắc:** Bản này một danh mục chính/bài. Nếu cần nhiều danh mục thì bổ sung bảng nối, không lưu chuỗi ID.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| post_category_id | BIGINT UNSIGNED | Có | NULL | Danh mục chính của bài. FK: post_categories.id. | 1 |
| author_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Tác giả. FK: users.id. | 1 |
| title | VARCHAR(255) | Không | Bắt buộc truyền | Tiêu đề. | Chào mừng đến cửa hàng Demo |
| slug | VARCHAR(190) | Không | Bắt buộc truyền | URL slug. | chao-mung-demo |
| excerpt | TEXT | Có | NULL | Mô tả ngắn. | NULL |
| content | TEXT | Không | Bắt buộc truyền | Nội dung; HTML phải được làm sạch. | Bài viết mẫu dùng kiểm tra CMS. |
| cover_path | VARCHAR(512) | Có | NULL | Ảnh bìa. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái xuất bản. Giá trị: published,draft,archived. | published |
| published_at | DATETIME(6) | Có | NULL | Thời điểm công khai. | 2026-12-19 03:00:00 |
| seo_title | VARCHAR(255) | Có | NULL | Tiêu đề SEO. | NULL |
| seo_description | VARCHAR(320) | Có | NULL | Mô tả SEO. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** post_category_id -> post_categories.id; N:1; có thể NULL; author_id -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "post_category_id": 1,
    "author_id": 1,
    "title": "Chào mừng đến cửa hàng Demo",
    "slug": "chao-mung-demo",
    "excerpt": null,
    "content": "Bài viết mẫu dùng kiểm tra CMS.",
    "cover_path": null,
    "status": "published",
    "published_at": "2026-12-19 03:00:00",
    "seo_title": null,
    "seo_description": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 074. comments

**Nhóm:** 12. Nội dung | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Bình luận bài viết của tài khoản đăng nhập.

**Khóa và index:** PK(id); IX(post_id,status,created_at)

**Quy tắc:** Parent phải thuộc cùng post; giới hạn độ sâu reply. Không dùng bảng này cho product reviews.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| post_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Bài viết. FK: posts.id. | 1 |
| user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người bình luận. FK: users.id. | 2 |
| parent_id | BIGINT UNSIGNED | Có | NULL | Bình luận được trả lời. FK: comments.id. | NULL |
| content | TEXT | Không | Bắt buộc truyền | Nội dung plain text hoặc định dạng hạn chế. | Đây là bình luận mẫu. |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái kiểm duyệt. Giá trị: approved,pending,rejected,hidden. | approved |
| moderated_by | BIGINT UNSIGNED | Có | NULL | Người duyệt. FK: users.id. | 1 |
| moderated_at | DATETIME(6) | Có | NULL | Thời điểm duyệt. | 2026-12-19 03:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** post_id -> posts.id; N:1; user_id -> users.id; N:1; parent_id -> comments.id; N:1; có thể NULL; moderated_by -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "post_id": 1,
    "user_id": 2,
    "parent_id": null,
    "content": "Đây là bình luận mẫu.",
    "status": "approved",
    "moderated_by": 1,
    "moderated_at": "2026-12-19 03:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 075. banners

**Nhóm:** 12. Nội dung | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Banner theo vị trí và thời gian.

**Khóa và index:** PK(id); IX(placement,status,sort_order)

**Quy tắc:** Validate scheme/đích URL; file mẫu chỉ là đường dẫn minh họa.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| title | VARCHAR(180) | Không | Bắt buộc truyền | Tên banner quản trị. | Ưu đãi Demo |
| image_path | VARCHAR(512) | Không | Bắt buộc truyền | Đường dẫn ảnh. | demo/banners/home.jpg |
| target_url | VARCHAR(512) | Có | NULL | Đích điều hướng được kiểm tra. | /products |
| placement | VARCHAR(60) | Không | Bắt buộc truyền | Vị trí trên giao diện. | home_hero |
| sort_order | INT | Không | Bắt buộc truyền | Thứ tự hiển thị. | 0 |
| starts_at | DATETIME(6) | Có | NULL | Bắt đầu hiển thị. | NULL |
| ends_at | DATETIME(6) | Có | NULL | Ngừng hiển thị. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái. Giá trị: active,inactive. | active |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "title": "Ưu đãi Demo",
    "image_path": "demo/banners/home.jpg",
    "target_url": "/products",
    "placement": "home_hero",
    "sort_order": 0,
    "starts_at": null,
    "ends_at": null,
    "status": "active",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 076. content_pages

**Nhóm:** 12. Nội dung | **Phase:** 1C | **Nơi lưu:** MySQL trung tâm

Trang giới thiệu và chính sách.

**Khóa và index:** PK(id); UQ(slug)

**Quy tắc:** Nội dung chính sách thật phải được chủ dự án duyệt; dữ liệu mẫu không phải chính sách vận hành.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| slug | VARCHAR(190) | Không | Bắt buộc truyền | Đường dẫn trang. | gioi-thieu |
| title | VARCHAR(255) | Không | Bắt buộc truyền | Tiêu đề. | Giới thiệu cửa hàng Demo |
| content | TEXT | Không | Bắt buộc truyền | Nội dung CMS. | Nội dung giới thiệu mẫu. |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái xuất bản. Giá trị: published,draft,archived. | published |
| published_at | DATETIME(6) | Có | NULL | Thời điểm công khai. | 2026-12-19 03:00:00 |
| updated_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người sửa gần nhất. FK: users.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** updated_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "slug": "gioi-thieu",
    "title": "Giới thiệu cửa hàng Demo",
    "content": "Nội dung giới thiệu mẫu.",
    "status": "published",
    "published_at": "2026-12-19 03:00:00",
    "updated_by": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 077. deliveries

**Nhóm:** 13. Giao hàng và COD | **Phase:** 3B | **Nơi lưu:** MySQL trung tâm

Một lượt giao của đơn chưa tách kiện.

**Khóa và index:** PK(id); UQ(order_id); IX(status,scheduled_at)

**Quy tắc:** UQ(order_id) giới hạn một delivery/đơn. Có tách kiện phải bỏ giả định này và thêm delivery_items. COD kỳ vọng không tự sửa sau khi shipper đã thu.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn giao hàng. FK: orders.id. | 2 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái giao. Giá trị: delivered,pending,assigned,picked_up,delivering,failed,cancelled. | delivered |
| scheduled_at | DATETIME(6) | Có | NULL | Hẹn giao. | NULL |
| picked_up_at | DATETIME(6) | Có | NULL | Nhận hàng tại cửa hàng. | 2026-12-19 06:00:00 |
| delivered_at | DATETIME(6) | Có | NULL | Giao thành công. | 2026-12-19 07:00:00 |
| failed_at | DATETIME(6) | Có | NULL | Lần thất bại kết thúc nếu có. | NULL |
| failure_reason | VARCHAR(255) | Có | NULL | Lý do thất bại. | NULL |
| cod_expected_amount | BIGINT | Không | Bắt buộc truyền | Tiền còn cần thu tại lúc giao. | 25000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** order_id -> orders.id; 0..1:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_id": 2,
    "status": "delivered",
    "scheduled_at": null,
    "picked_up_at": "2026-12-19 06:00:00",
    "delivered_at": "2026-12-19 07:00:00",
    "failed_at": null,
    "failure_reason": null,
    "cod_expected_amount": 25000,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 078. delivery_assignments

**Nhóm:** 13. Giao hàng và COD | **Phase:** 3B | **Nơi lưu:** MySQL trung tâm

Lịch sử phân công shipper.

**Khóa và index:** PK(id); IX(delivery_id,ended_at); IX(branch_user_id,ended_at)

**Quy tắc:** Chỉ một assignment active/delivery; khóa delivery khi phân công. Nhân viên phải có quyền shipper đúng chi nhánh.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| delivery_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chuyến giao. FK: deliveries.id. | 1 |
| branch_user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Nhân viên giao thuộc chi nhánh. FK: branch_users.id. | 2 |
| assigned_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người điều phối. FK: users.id. | 1 |
| assigned_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm phân công. | 2026-12-19 05:40:00 |
| accepted_at | DATETIME(6) | Có | NULL | Shipper nhận việc. | 2026-12-19 05:45:00 |
| ended_at | DATETIME(6) | Có | NULL | Kết thúc phân công. | 2026-12-19 07:00:00 |
| end_reason | VARCHAR(190) | Có | NULL | Lý do kết thúc. | Giao xong |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** delivery_id -> deliveries.id; N:1; branch_user_id -> branch_users.id; N:1; assigned_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "delivery_id": 1,
    "branch_user_id": 2,
    "assigned_by": 1,
    "assigned_at": "2026-12-19 05:40:00",
    "accepted_at": "2026-12-19 05:45:00",
    "ended_at": "2026-12-19 07:00:00",
    "end_reason": "Giao xong",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 079. delivery_events

**Nhóm:** 13. Giao hàng và COD | **Phase:** 3B | **Nơi lưu:** MySQL trung tâm

Timeline trạng thái giao và bằng chứng theo chính sách.

**Khóa và index:** PK(id); UQ(operation_key); IX(delivery_id,occurred_at)

**Quy tắc:** Assignment phải thuộc delivery. Chỉ lưu bằng chứng/vị trí cần thiết; không theo dõi liên tục mặc định.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| delivery_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chuyến giao. FK: deliveries.id. | 1 |
| assignment_id | BIGINT UNSIGNED | Có | NULL | Phân công thực hiện. FK: delivery_assignments.id. | 1 |
| event_type | VARCHAR(60) | Không | Bắt buộc truyền | Loại sự kiện. | delivered |
| actor_id | BIGINT UNSIGNED | Có | NULL | Người thao tác. FK: users.id. | 3 |
| occurred_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm sự kiện. | 2026-12-19 07:00:00 |
| note | VARCHAR(255) | Có | NULL | Ghi chú. | Đã giao đơn demo |
| proof_path | VARCHAR(512) | Có | NULL | Ảnh/chứng cứ nếu có và được phép lưu. | NULL |
| operation_key | VARCHAR(190) | Không | Bắt buộc truyền | Mã thao tác để chống cập nhật trùng. | delivery:1:delivered |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 07:00:00 |

**Quan hệ:** delivery_id -> deliveries.id; N:1; assignment_id -> delivery_assignments.id; N:1; có thể NULL; actor_id -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "delivery_id": 1,
    "assignment_id": 1,
    "event_type": "delivered",
    "actor_id": 3,
    "occurred_at": "2026-12-19 07:00:00",
    "note": "Đã giao đơn demo",
    "proof_path": null,
    "operation_key": "delivery:1:delivered",
    "created_at": "2026-12-19 07:00:00"
  }
]
```

## 080. cod_collections

**Nhóm:** 13. Giao hàng và COD | **Phase:** 3B | **Nơi lưu:** MySQL trung tâm

Khoản tiền shipper đã thu từ khách.

**Khóa và index:** PK(id); UQ(payment_id); IX(collector_branch_user_id,collected_at)

**Quy tắc:** Amount phải khớp payment COD thành công và đơn của delivery. Không cộng collection lần nữa vào doanh thu.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| delivery_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chuyến giao đã thu tiền. FK: deliveries.id. | 1 |
| payment_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Khoản thanh toán COD tương ứng. FK: payments.id. | 2 |
| collector_branch_user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Nhân viên đã thu. FK: branch_users.id. | 2 |
| amount | BIGINT | Không | Bắt buộc truyền | Số tiền thực thu. | 25000 |
| collected_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm thu. | 2026-12-19 07:00:00 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái khoản thu. Giá trị: collected,voided. | collected |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** delivery_id -> deliveries.id; N:1; payment_id -> payments.id; 0..1:1; collector_branch_user_id -> branch_users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "delivery_id": 1,
    "payment_id": 2,
    "collector_branch_user_id": 2,
    "amount": 25000,
    "collected_at": "2026-12-19 07:00:00",
    "status": "collected",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 081. cod_settlements

**Nhóm:** 13. Giao hàng và COD | **Phase:** 3B | **Nơi lưu:** MySQL trung tâm

Phiếu shipper bàn giao tiền cho cửa hàng.

**Khóa và index:** PK(id); IX(branch_id,status,settled_at)

**Quy tắc:** Bản mẫu nhận vào quỹ quản lý ngoài két POS nên không có cash_movement cho khoản này. Phải xác định nơi giữ tiền trong vận hành.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh nhận tiền. FK: branches.id. | 1 |
| shipper_branch_user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Nhân viên bàn giao. FK: branch_users.id. | 2 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái đối soát. Giá trị: settled,draft,disputed. | settled |
| expected_amount | BIGINT | Không | Bắt buộc truyền | Tổng khoản COD phải bàn giao. | 25000 |
| received_amount | BIGINT | Không | Bắt buộc truyền | Thực nhận. | 25000 |
| difference_amount | BIGINT | Không | Bắt buộc truyền | Thực nhận trừ kỳ vọng, có thể âm. | 0 |
| received_by | BIGINT UNSIGNED | Có | NULL | Người nhận tiền. FK: users.id. | 1 |
| settled_at | DATETIME(6) | Có | NULL | Thời điểm chốt. | 2026-12-19 08:00:00 |
| note | VARCHAR(255) | Có | NULL | Giải trình chênh lệch. | Bàn giao quỹ quản lý, không đưa vào két POS ca 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; shipper_branch_user_id -> branch_users.id; N:1; received_by -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "shipper_branch_user_id": 2,
    "status": "settled",
    "expected_amount": 25000,
    "received_amount": 25000,
    "difference_amount": 0,
    "received_by": 1,
    "settled_at": "2026-12-19 08:00:00",
    "note": "Bàn giao quỹ quản lý, không đưa vào két POS ca 1",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 082. cod_settlement_items

**Nhóm:** 13. Giao hàng và COD | **Phase:** 3B | **Nơi lưu:** MySQL trung tâm

Phân bổ khoản thu COD vào một phiếu bàn giao.

**Khóa và index:** PK(id); UQ(cod_collection_id); IX(cod_settlement_id)

**Quy tắc:** Mặc định một khoản thu chỉ thuộc một phiếu bàn giao. Muốn nộp nhiều đợt phải bỏ unique và kiểm soát tổng phân bổ.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| cod_settlement_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Phiếu bàn giao. FK: cod_settlements.id. | 1 |
| cod_collection_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Khoản thu từ khách. FK: cod_collections.id. | 1 |
| expected_amount | BIGINT | Không | Bắt buộc truyền | Tiền phải nộp của khoản thu. | 25000 |
| allocated_received_amount | BIGINT | Không | Bắt buộc truyền | Thực nhận phân bổ cho khoản thu. | 25000 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** cod_settlement_id -> cod_settlements.id; N:1; cod_collection_id -> cod_collections.id; 0..1:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "cod_settlement_id": 1,
    "cod_collection_id": 1,
    "expected_amount": 25000,
    "allocated_received_amount": 25000,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 083. pos_terminals

**Nhóm:** 14. POS và tiền mặt | **Phase:** 2 | **Nơi lưu:** MySQL trung tâm

Máy POS đã đăng ký thuộc chi nhánh.

**Khóa và index:** PK(id); UQ(branch_id,code)

**Quy tắc:** Một POS/một két theo giả định hiện tại. Xác thực thiết bị không chỉ dựa trên tên hay ID gửi từ client.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh sử dụng. FK: branches.id. | 1 |
| code | VARCHAR(40) | Không | Bắt buộc truyền | Mã máy trong chi nhánh. | POS-01 |
| name | VARCHAR(120) | Không | Bắt buộc truyền | Tên hiển thị. | POS Demo 01 |
| device_identifier | VARCHAR(190) | Có | NULL | Mã thiết bị tham khảo, không tự cấp quyền. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái cho phép dùng. Giá trị: active,disabled. | active |
| registered_at | DATETIME(6) | Không | Bắt buộc truyền | Ngày đăng ký. | 2026-12-19 03:00:00 |
| last_seen_at | DATETIME(6) | Có | NULL | Hoạt động gần nhất. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "code": "POS-01",
    "name": "POS Demo 01",
    "device_identifier": null,
    "status": "active",
    "registered_at": "2026-12-19 03:00:00",
    "last_seen_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 084. cashier_shifts

**Nhóm:** 14. POS và tiền mặt | **Phase:** 2 | **Nơi lưu:** MySQL trung tâm

Ca làm việc của thu ngân trên một POS/két.

**Khóa và index:** PK(id); IX(pos_terminal_id,status); IX(cashier_branch_user_id,opened_at)

**Quy tắc:** Mẫu 100.000 + 36.000 - 18.000 = 118.000. Một terminal chỉ một ca open/reconciling, khóa terminal khi mở ca.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| pos_terminal_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Máy/két mở ca. FK: pos_terminals.id. | 1 |
| cashier_branch_user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Thu ngân của chi nhánh. FK: branch_users.id. | 1 |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái ca. Giá trị: closed,open,reconciling. | closed |
| opening_cash | BIGINT | Không | Bắt buộc truyền | Tiền kiểm đếm đầu ca. | 100000 |
| expected_closing_cash | BIGINT | Có | NULL | Tiền dự kiến cuối ca. | 118000 |
| actual_closing_cash | BIGINT | Có | NULL | Tiền thực đếm cuối ca. | 118000 |
| difference_amount | BIGINT | Có | NULL | Thực đếm trừ dự kiến. | 0 |
| opened_at | DATETIME(6) | Không | Bắt buộc truyền | Giờ mở ca. | 2026-12-19 03:00:00 |
| closed_at | DATETIME(6) | Có | NULL | Giờ đóng ca. | 2026-12-19 06:00:00 |
| closed_by | BIGINT UNSIGNED | Có | NULL | Người đóng/duyệt ca. FK: users.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** pos_terminal_id -> pos_terminals.id; N:1; cashier_branch_user_id -> branch_users.id; N:1; closed_by -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "pos_terminal_id": 1,
    "cashier_branch_user_id": 1,
    "status": "closed",
    "opening_cash": 100000,
    "expected_closing_cash": 118000,
    "actual_closing_cash": 118000,
    "difference_amount": 0,
    "opened_at": "2026-12-19 03:00:00",
    "closed_at": "2026-12-19 06:00:00",
    "closed_by": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 085. cash_movements

**Nhóm:** 14. POS và tiền mặt | **Phase:** 2 | **Nơi lưu:** MySQL trung tâm

Sổ thu/chi tiền mặt tại két của ca.

**Khóa và index:** PK(id); UQ(operation_key); IX(cashier_shift_id,occurred_at)

**Quy tắc:** Theo type chỉ chấp nhận nguồn tương ứng; thu/chi thủ công cần reason. Không cộng tổng payments lần nữa khi tính tiền cuối ca.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| cashier_shift_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Ca chịu biến động. FK: cashier_shifts.id. | 1 |
| type | VARCHAR(40) | Không | Bắt buộc truyền | Loại thu/chi. Giá trị: sale,refund,cash_in,cash_out,cod_receipt. | sale |
| amount_signed | BIGINT | Không | Bắt buộc truyền | Tiền có dấu: thu dương, chi âm. | 36000 |
| payment_id | BIGINT UNSIGNED | Có | NULL | Nguồn thu tiền bán. FK: payments.id. | 1 |
| refund_id | BIGINT UNSIGNED | Có | NULL | Nguồn chi hoàn tiền. FK: refunds.id. | NULL |
| cod_settlement_id | BIGINT UNSIGNED | Có | NULL | Bàn giao COD vào két nếu có. FK: cod_settlements.id. | NULL |
| reason | VARCHAR(255) | Có | NULL | Lý do thu chi khác. | NULL |
| created_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người ghi nhận. FK: users.id. | 1 |
| operation_key | VARCHAR(190) | Không | Bắt buộc truyền | Mã chống ghi lặp. | cash:payment:1 |
| occurred_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm tác động tiền. | 2026-12-19 04:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 04:00:00 |

**Quan hệ:** cashier_shift_id -> cashier_shifts.id; N:1; payment_id -> payments.id; N:1; có thể NULL; refund_id -> refunds.id; N:1; có thể NULL; cod_settlement_id -> cod_settlements.id; N:1; có thể NULL; created_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "cashier_shift_id": 1,
    "type": "sale",
    "amount_signed": 36000,
    "payment_id": 1,
    "refund_id": null,
    "cod_settlement_id": null,
    "reason": null,
    "created_by": 1,
    "operation_key": "cash:payment:1",
    "occurred_at": "2026-12-19 04:00:00",
    "created_at": "2026-12-19 04:00:00"
  },
  {
    "id": 2,
    "cashier_shift_id": 1,
    "type": "refund",
    "amount_signed": -18000,
    "payment_id": null,
    "refund_id": 1,
    "cod_settlement_id": null,
    "reason": null,
    "created_by": 1,
    "operation_key": "cash:refund:1",
    "occurred_at": "2026-12-19 05:00:00",
    "created_at": "2026-12-19 05:00:00"
  }
]
```

## 086. receipt_print_logs

**Nhóm:** 14. POS và tiền mặt | **Phase:** 2 | **Nơi lưu:** MySQL trung tâm

Lịch sử thử in phiếu bán hàng.

**Khóa và index:** PK(id); IX(order_id,attempted_at)

**Quy tắc:** Máy in lỗi không tạo lại đơn/payment. succeeded có nghĩa theo adapter; không luôn bảo đảm giấy đã ra nếu thiết bị không phản hồi.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| order_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Đơn cần in. FK: orders.id. | 1 |
| pos_terminal_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Máy thực hiện in. FK: pos_terminals.id. | 1 |
| printed_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người yêu cầu. FK: users.id. | 1 |
| print_type | VARCHAR(40) | Không | Bắt buộc truyền | Lần đầu hoặc in lại. Giá trị: original,reprint. | original |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Kết quả lệnh in. Giá trị: succeeded,failed,pending. | succeeded |
| attempted_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm gửi lệnh. | 2026-12-19 04:01:00 |
| error_message | VARCHAR(255) | Có | NULL | Thông báo lỗi máy in. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 03:00:00 |

**Quan hệ:** order_id -> orders.id; N:1; pos_terminal_id -> pos_terminals.id; N:1; printed_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "order_id": 1,
    "pos_terminal_id": 1,
    "printed_by": 1,
    "print_type": "original",
    "status": "succeeded",
    "attempted_at": "2026-12-19 04:01:00",
    "error_message": null,
    "created_at": "2026-12-19 03:00:00"
  }
]
```

## 087. audit_logs

**Nhóm:** 15. Hạ tầng ứng dụng | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Dấu vết thao tác quản trị quan trọng.

**Khóa và index:** PK(id); IX(entity_type,entity_id,occurred_at); IX(actor_id,occurred_at)

**Quy tắc:** Không log token/password hoặc payload thanh toán nhạy cảm. entity_type/entity_id là liên kết logic không được kiểm tra bằng FK SQL.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| actor_id | BIGINT UNSIGNED | Có | NULL | Người thực hiện hoặc NULL hệ thống. FK: users.id. | 1 |
| branch_id | BIGINT UNSIGNED | Có | NULL | Phạm vi chi nhánh nếu có. FK: branches.id. | 1 |
| action | VARCHAR(100) | Không | Bắt buộc truyền | Mã thao tác. | refund.approved |
| entity_type | VARCHAR(80) | Không | Bắt buộc truyền | Loại tài nguyên, tham chiếu logic không phải FK đa hình thật. | refund |
| entity_id | VARCHAR(80) | Không | Bắt buộc truyền | Định danh tài nguyên. | 1 |
| before_json | JSON | Có | NULL | Snapshot trước đã lọc dữ liệu nhạy cảm. | NULL |
| after_json | JSON | Có | NULL | Snapshot sau đã lọc dữ liệu nhạy cảm. | {"amount":18000,"status":"succeeded"} |
| request_id | VARCHAR(100) | Có | NULL | Mã đối chiếu request/log. | REQ-DEMO-001 |
| ip_address | VARCHAR(45) | Có | NULL | IP nếu chính sách cho phép lưu. | NULL |
| occurred_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm thao tác. | 2026-12-19 05:00:00 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm ghi bản ghi, UTC. | 2026-12-19 05:00:00 |

**Quan hệ:** actor_id -> users.id; N:1; có thể NULL; branch_id -> branches.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "actor_id": 1,
    "branch_id": 1,
    "action": "refund.approved",
    "entity_type": "refund",
    "entity_id": "1",
    "before_json": null,
    "after_json": {
      "amount": 18000,
      "status": "succeeded"
    },
    "request_id": "REQ-DEMO-001",
    "ip_address": null,
    "occurred_at": "2026-12-19 05:00:00",
    "created_at": "2026-12-19 05:00:00"
  }
]
```

## 088. app_settings

**Nhóm:** 15. Hạ tầng ứng dụng | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Cấu hình nghiệp vụ toàn chuỗi.

**Khóa và index:** PK(id); UQ(key)

**Quy tắc:** Không chứa secret. Backend validate schema/range theo key, ghi audit khi đổi.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| key | VARCHAR(120) | Không | Bắt buộc truyền | Tên cấu hình. | checkout.reservation_minutes |
| value_json | JSON | Không | Bắt buộc truyền | Giá trị có schema theo key. | 15 |
| updated_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người thay đổi gần nhất. FK: users.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** updated_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "key": "checkout.reservation_minutes",
    "value_json": 15,
    "updated_by": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 089. branch_settings

**Nhóm:** 15. Hạ tầng ứng dụng | **Phase:** 1A | **Nơi lưu:** MySQL trung tâm

Giá trị ghi đè cho chi nhánh.

**Khóa và index:** PK(id); UQ(branch_id,key)

**Quy tắc:** Thứ tự đọc: branch override -> app setting -> default đã định nghĩa; không cho client cập nhật tùy key.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| branch_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Chi nhánh áp dụng. FK: branches.id. | 1 |
| key | VARCHAR(120) | Không | Bắt buộc truyền | Tên cấu hình. | delivery.flat_fee_vnd |
| value_json | JSON | Không | Bắt buộc truyền | Giá trị ghi đè. | 5000 |
| updated_by | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người cập nhật. FK: users.id. | 1 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** branch_id -> branches.id; N:1; updated_by -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "branch_id": 1,
    "key": "delivery.flat_fee_vnd",
    "value_json": 5000,
    "updated_by": 1,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 090. outbox_events

**Nhóm:** 15. Hạ tầng ứng dụng | **Phase:** 1B mở rộng | **Nơi lưu:** MySQL trung tâm

Sự kiện chờ xử lý được ghi cùng transaction nghiệp vụ.

**Khóa và index:** PK(id); IX(status,available_at)

**Quy tắc:** Ghi event cùng commit với đơn; consumer phải idempotent. Mẫu outbox không chứa credential.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| event_type | VARCHAR(100) | Không | Bắt buộc truyền | Tên sự kiện. | order.completed |
| aggregate_type | VARCHAR(80) | Không | Bắt buộc truyền | Loại tài nguyên nguồn, liên kết logic. | order |
| aggregate_id | VARCHAR(80) | Không | Bắt buộc truyền | ID tài nguyên nguồn. | 1 |
| payload_json | JSON | Không | Bắt buộc truyền | Dữ liệu tối thiểu cho consumer. | {"order_id":1} |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái phát/xử lý. Giá trị: processed,pending,failed. | processed |
| attempts | INT | Không | Bắt buộc truyền | Số lần thử. | 1 |
| available_at | DATETIME(6) | Không | Bắt buộc truyền | Lúc được phép thử tiếp. | 2026-12-19 04:00:00 |
| processed_at | DATETIME(6) | Có | NULL | Lúc hoàn tất. | 2026-12-19 04:00:05 |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "event_type": "order.completed",
    "aggregate_type": "order",
    "aggregate_id": "1",
    "payload_json": {
      "order_id": 1
    },
    "status": "processed",
    "attempts": 1,
    "available_at": "2026-12-19 04:00:00",
    "processed_at": "2026-12-19 04:00:05",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 091. notifications

**Nhóm:** 15. Hạ tầng ứng dụng | **Phase:** 3A hoặc 1C | **Nơi lưu:** MySQL trung tâm

Thông báo trong ứng dụng; schema ứng dụng riêng, không khẳng định trùng Laravel mặc định.

**Khóa và index:** PK(id); IX(user_id,read_at,created_at)

**Quy tắc:** Nếu dùng Laravel database notifications mặc định, thay bằng schema migration framework gồm UUID và notifiable_type/id; không giữ hai bảng cùng tên khác cấu trúc.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| user_id | BIGINT UNSIGNED | Không | Bắt buộc truyền | Người nhận. FK: users.id. | 2 |
| type | VARCHAR(100) | Không | Bắt buộc truyền | Loại thông báo. | order.delivered |
| title | VARCHAR(190) | Không | Bắt buộc truyền | Tiêu đề. | Đơn đã giao |
| data | JSON | Không | Bắt buộc truyền | Nội dung/ID tài nguyên cần hiển thị. | {"order_id":2} |
| read_at | DATETIME(6) | Có | NULL | Thời điểm đọc. | NULL |
| created_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | DATETIME(6) | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-19 09:00:00 |

**Quan hệ:** user_id -> users.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "user_id": 2,
    "type": "order.delivered",
    "title": "Đơn đã giao",
    "data": {
      "order_id": 2
    },
    "read_at": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-19 09:00:00"
  }
]
```

## 092. migrations

**Nhóm:** 16. Bảng kỹ thuật có điều kiện | **Phase:** 0 | **Nơi lưu:** MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt

Lịch sử migration do framework quản lý.

**Khóa và index:** PK(id)

**Quy tắc:** Schema minh họa; dùng migration repository do phiên bản Laravel thực tế tạo. Không sửa lịch sử để giả vờ migration đã chạy.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| migration | VARCHAR(255) | Không | Bắt buộc truyền | Tên migration đã chạy. | 2026_12_20_000001_create_branches_table |
| batch | INT | Không | Bắt buộc truyền | Đợt thực thi. | 1 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "migration": "2026_12_20_000001_create_branches_table",
    "batch": 1
  }
]
```

## 093. jobs

**Nhóm:** 16. Bảng kỹ thuật có điều kiện | **Phase:** Theo driver | **Nơi lưu:** MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt

Hàng đợi database nếu chọn database queue.

**Khóa và index:** PK(id); IX(queue)

**Quy tắc:** Payload mẫu không chạy được. Nếu dùng Redis queue thì không cần bảng jobs; lấy migration đúng phiên bản Laravel.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| queue | VARCHAR(255) | Không | Bắt buộc truyền | Tên hàng đợi. | default |
| payload | TEXT | Không | Bắt buộc truyền | Payload serialize của framework. | DEMO_JOB_PAYLOAD_NOT_EXECUTABLE |
| attempts | INT | Không | Bắt buộc truyền | Số lần thử. | 0 |
| reserved_at | INT | Có | NULL | Unix epoch lúc worker nhận. | NULL |
| available_at | INT | Không | Bắt buộc truyền | Unix epoch lúc sẵn sàng. | 1797649200 |
| created_at | INT | Không | Bắt buộc truyền | Unix epoch lúc enqueue. | 1797649200 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "queue": "default",
    "payload": "DEMO_JOB_PAYLOAD_NOT_EXECUTABLE",
    "attempts": 0,
    "reserved_at": null,
    "available_at": 1797649200,
    "created_at": 1797649200
  }
]
```

## 094. failed_jobs

**Nhóm:** 16. Bảng kỹ thuật có điều kiện | **Phase:** Theo driver | **Nơi lưu:** MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt

Các job thất bại phục vụ chẩn đoán/retry.

**Khóa và index:** PK(id); UQ(uuid)

**Quy tắc:** Schema tham khảo; retention và quyền đọc lỗi phải hạn chế.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | BIGINT UNSIGNED | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| uuid | CHAR(36) | Không | Bắt buộc truyền | Mã job duy nhất. | 00000000-0000-4000-8000-000000000001 |
| connection | TEXT | Không | Bắt buộc truyền | Tên kết nối queue. | database |
| queue | TEXT | Không | Bắt buộc truyền | Tên hàng đợi. | default |
| payload | TEXT | Không | Bắt buộc truyền | Payload framework đã lọc khi xuất tài liệu. | DEMO_JOB_PAYLOAD_NOT_EXECUTABLE |
| exception | TEXT | Không | Bắt buộc truyền | Thông tin lỗi, không chứa bí mật. | Demo: không gửi email vì chưa cấu hình dịch vụ |
| failed_at | DATETIME(6) | Không | Bắt buộc truyền | Thời điểm lỗi. | 2026-12-19 03:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "uuid": "00000000-0000-4000-8000-000000000001",
    "connection": "database",
    "queue": "default",
    "payload": "DEMO_JOB_PAYLOAD_NOT_EXECUTABLE",
    "exception": "Demo: không gửi email vì chưa cấu hình dịch vụ",
    "failed_at": "2026-12-19 03:00:00"
  }
]
```

## 095. job_batches

**Nhóm:** 16. Bảng kỹ thuật có điều kiện | **Phase:** Theo nhu cầu | **Nơi lưu:** MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt

Theo dõi batch jobs nếu ứng dụng dùng batching.

**Khóa và index:** PK(id)

**Quy tắc:** Không tạo nếu không dùng batching. Các mốc epoch trong bảng kỹ thuật không phải DATETIME nghiệp vụ.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | VARCHAR(255) | Không | Bắt buộc truyền | ID batch do framework sinh. | BATCH-DEMO-01 |
| name | VARCHAR(255) | Không | Bắt buộc truyền | Tên batch. | Demo batch |
| total_jobs | INT | Không | Bắt buộc truyền | Tổng job. | 1 |
| pending_jobs | INT | Không | Bắt buộc truyền | Số chưa xong. | 0 |
| failed_jobs | INT | Không | Bắt buộc truyền | Số thất bại. | 0 |
| failed_job_ids | TEXT | Không | Bắt buộc truyền | Danh sách ID lỗi serialize. | [] |
| options | TEXT | Có | NULL | Tùy chọn framework serialize. | NULL |
| cancelled_at | INT | Có | NULL | Unix epoch lúc hủy. | NULL |
| created_at | INT | Không | Bắt buộc truyền | Unix epoch lúc tạo. | 1797649200 |
| finished_at | INT | Có | NULL | Unix epoch lúc kết thúc. | 1797649201 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": "BATCH-DEMO-01",
    "name": "Demo batch",
    "total_jobs": 1,
    "pending_jobs": 0,
    "failed_jobs": 0,
    "failed_job_ids": "[]",
    "options": null,
    "cancelled_at": null,
    "created_at": 1797649200,
    "finished_at": 1797649201
  }
]
```

## 096. cache

**Nhóm:** 16. Bảng kỹ thuật có điều kiện | **Phase:** Theo driver | **Nơi lưu:** MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt

Cache database nếu không dùng Redis cho cache.

**Khóa và index:** PK(key)

**Quy tắc:** Dữ liệu cache có thể xóa/tái tạo; không là nguồn sự thật giá/tồn/tiền.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| key | VARCHAR(255) | Không | Bắt buộc truyền | Cache key. | demo:catalog:version |
| value | TEXT | Không | Bắt buộc truyền | Giá trị serialize. | i:1; |
| expiration | INT | Không | Bắt buộc truyền | Unix epoch hết hạn. | 1797652800 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "key": "demo:catalog:version",
    "value": "i:1;",
    "expiration": 1797652800
  }
]
```

## 097. cache_locks

**Nhóm:** 16. Bảng kỹ thuật có điều kiện | **Phase:** Theo driver | **Nơi lưu:** MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt

Khóa nguyên tử của database cache driver.

**Khóa và index:** PK(key)

**Quy tắc:** Cơ chế driver framework; không coi cache lock là thay thế mọi transaction và constraint SQL.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| key | VARCHAR(255) | Không | Bắt buộc truyền | Tên khóa. | demo:lock:catalog |
| owner | VARCHAR(255) | Không | Bắt buộc truyền | Mã chủ sở hữu khóa. | DEMO-LOCK-OWNER |
| expiration | INT | Không | Bắt buộc truyền | Unix epoch hết hạn khóa. | 1797649260 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "key": "demo:lock:catalog",
    "owner": "DEMO-LOCK-OWNER",
    "expiration": 1797649260
  }
]
```

## 098. sessions

**Nhóm:** 16. Bảng kỹ thuật có điều kiện | **Phase:** Theo driver | **Nơi lưu:** MySQL kỹ thuật - chỉ tạo theo driver/framework đã chốt

Session web của framework nếu dùng database session driver.

**Khóa và index:** PK(id); IX(user_id); IX(last_activity)

**Quy tắc:** sessions kỹ thuật khác auth_sessions quản lý token. Nếu dùng thiết kế JWT thuần không cần bảng này cho auth.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | VARCHAR(255) | Không | Bắt buộc truyền | ID session framework. | DEMO-FRAMEWORK-SESSION |
| user_id | BIGINT UNSIGNED | Có | NULL | Người dùng đăng nhập nếu có. FK: users.id. | 2 |
| ip_address | VARCHAR(45) | Có | NULL | IP truy cập. | NULL |
| user_agent | TEXT | Có | NULL | Thông tin trình duyệt. | NULL |
| payload | TEXT | Không | Bắt buộc truyền | Dữ liệu session serialize/base64 theo framework. | DEMO_SESSION_PAYLOAD_NOT_EXECUTABLE |
| last_activity | INT | Không | Bắt buộc truyền | Unix epoch truy cập cuối. | 1797649200 |

**Quan hệ:** user_id -> users.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": "DEMO-FRAMEWORK-SESSION",
    "user_id": 2,
    "ip_address": null,
    "user_agent": null,
    "payload": "DEMO_SESSION_PAYLOAD_NOT_EXECUTABLE",
    "last_activity": 1797649200
  }
]
```

## 099. cached_variants

**Nhóm:** 17. POS local offline | **Phase:** 4 | **Nơi lưu:** SQLite cục bộ POS - không phải MySQL trung tâm

Bản sao catalog đã tải; dữ liệu tham khảo khi offline.

**Khóa và index:** PK(id); UQ(server_variant_id); UQ(sku)

**Quy tắc:** Không FK vật lý từ SQLite sang MySQL. JSON lưu TEXT có validation; id nội bộ dùng INTEGER PRIMARY KEY.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | INTEGER | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| server_variant_id | INTEGER | Không | Bắt buộc truyền | ID SKU từ server, liên kết logic qua mạng. | 1 |
| sku | VARCHAR(80) | Không | Bắt buộc truyền | Mã SKU. | DEMO-JUICE-250 |
| name | VARCHAR(180) | Không | Bắt buộc truyền | Tên hiển thị. | Nước trái cây Demo 250 ml |
| unit_code | VARCHAR(30) | Không | Bắt buộc truyền | Đơn vị cơ sở. | bottle |
| allows_fraction | BOOLEAN | Không | Bắt buộc truyền | Có cho nhập số lượng lẻ. | false |
| barcodes_json | TEXT (JSON) | Không | Bắt buộc truyền | Danh sách barcode đã tải. | ["DEMO-BARCODE-001"] |
| server_version | VARCHAR(80) | Không | Bắt buộc truyền | Phiên bản/ETag từ server. | catalog-demo-v1 |
| fetched_at | TEXT ISO-8601 UTC | Không | Bắt buộc truyền | Lần tải thành công. | 2026-12-19 03:00:00 |
| created_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-20 03:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "server_variant_id": 1,
    "sku": "DEMO-JUICE-250",
    "name": "Nước trái cây Demo 250 ml",
    "unit_code": "bottle",
    "allows_fraction": false,
    "barcodes_json": [
      "DEMO-BARCODE-001"
    ],
    "server_version": "catalog-demo-v1",
    "fetched_at": "2026-12-19 03:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-20 03:00:00"
  }
]
```

## 100. cached_prices

**Nhóm:** 17. POS local offline | **Phase:** 4 | **Nơi lưu:** SQLite cục bộ POS - không phải MySQL trung tâm

Giá đã tải theo chi nhánh và SKU.

**Khóa và index:** PK(id); UQ(server_branch_id,cached_variant_id)

**Quy tắc:** Cache giá không bảo đảm tồn hoặc quyền bán offline. Hết hạn thì chặn hoặc xin quyền theo decision.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | INTEGER | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| server_branch_id | INTEGER | Không | Bắt buộc truyền | ID chi nhánh server. | 1 |
| cached_variant_id | INTEGER | Không | Bắt buộc truyền | SKU local. FK: cached_variants.id. | 1 |
| price | INTEGER | Không | Bắt buộc truyền | Giá cache VND. | 20000 |
| valid_until | TEXT ISO-8601 UTC | Có | NULL | Hạn chính sách cho phép sử dụng offline. | 2026-12-20 03:00:00 |
| server_version | VARCHAR(80) | Không | Bắt buộc truyền | Phiên bản giá. | price-demo-v1 |
| fetched_at | TEXT ISO-8601 UTC | Không | Bắt buộc truyền | Lần tải. | 2026-12-19 03:00:00 |
| created_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-20 03:00:00 |

**Quan hệ:** cached_variant_id -> cached_variants.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "server_branch_id": 1,
    "cached_variant_id": 1,
    "price": 20000,
    "valid_until": "2026-12-20 03:00:00",
    "server_version": "price-demo-v1",
    "fetched_at": "2026-12-19 03:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-20 03:00:00"
  }
]
```

## 101. local_orders

**Nhóm:** 17. POS local offline | **Phase:** 4 | **Nơi lưu:** SQLite cục bộ POS - không phải MySQL trung tâm

Đơn bán cục bộ chưa chắc đã được server nhận.

**Khóa và index:** PK(id); UQ(client_order_id); UQ(server_order_id)

**Quy tắc:** Kịch bản local độc lập, chưa nhập vào số dư mẫu trung tâm. Tiền đã thu không tự đổi khi server báo giá khác; đưa conflict để đối soát.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | INTEGER | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| client_order_id | CHAR(36) | Không | Bắt buộc truyền | UUID ổn định từ lúc tạo, giữ nguyên mọi lần retry. | 20000000-0000-4000-8000-000000000001 |
| server_order_id | INTEGER | Có | NULL | ID server trả sau đồng bộ. | NULL |
| server_branch_id | INTEGER | Không | Bắt buộc truyền | Chi nhánh server. | 1 |
| server_terminal_id | INTEGER | Không | Bắt buộc truyền | POS server. | 1 |
| server_shift_id | INTEGER | Có | NULL | Ca server đã mở nếu chính sách yêu cầu. | NULL |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái đồng bộ. Giá trị: pending_sync,synced,conflict,failed. | pending_sync |
| subtotal | INTEGER | Không | Bắt buộc truyền | Tiền hàng snapshot. | 20000 |
| discount_total | INTEGER | Không | Bắt buộc truyền | Giảm giá offline được phép. | 0 |
| grand_total | INTEGER | Không | Bắt buộc truyền | Tiền đã chốt local. | 20000 |
| payment_method | VARCHAR(40) | Không | Bắt buộc truyền | Phương thức được phép offline trong bản đầu. | cash |
| collected_amount | INTEGER | Không | Bắt buộc truyền | Tiền đã thu tại máy. | 20000 |
| sold_at | TEXT ISO-8601 UTC | Không | Bắt buộc truyền | Lúc bán local, server sẽ đánh giá độ tin cậy. | 2026-12-20 03:00:00 |
| created_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-20 03:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "client_order_id": "20000000-0000-4000-8000-000000000001",
    "server_order_id": null,
    "server_branch_id": 1,
    "server_terminal_id": 1,
    "server_shift_id": null,
    "status": "pending_sync",
    "subtotal": 20000,
    "discount_total": 0,
    "grand_total": 20000,
    "payment_method": "cash",
    "collected_amount": 20000,
    "sold_at": "2026-12-20 03:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-20 03:00:00"
  }
]
```

## 102. local_order_items

**Nhóm:** 17. POS local offline | **Phase:** 4 | **Nơi lưu:** SQLite cục bộ POS - không phải MySQL trung tâm

Snapshot các SKU đã bán trong đơn local.

**Khóa và index:** PK(id); IX(local_order_id)

**Quy tắc:** Với SQLite quantity nên lưu số nguyên theo scale hoặc decimal text và thư viện decimal; tránh REAL cho tiền/số lượng cần chính xác.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | INTEGER | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| local_order_id | INTEGER | Không | Bắt buộc truyền | Đơn local. FK: local_orders.id. | 1 |
| server_variant_id | INTEGER | Không | Bắt buộc truyền | SKU server, tham chiếu logic. | 1 |
| sku_snapshot | VARCHAR(80) | Không | Bắt buộc truyền | SKU lúc bán. | DEMO-JUICE-250 |
| name_snapshot | VARCHAR(180) | Không | Bắt buộc truyền | Tên lúc bán. | Nước trái cây Demo 250 ml |
| quantity | TEXT decimal scale 3 | Không | Bắt buộc truyền | Số lượng theo đơn vị cơ sở. | 1.000 |
| unit_price | INTEGER | Không | Bắt buộc truyền | Đơn giá local. | 20000 |
| discount_amount | INTEGER | Không | Bắt buộc truyền | Giảm giá phân bổ. | 0 |
| line_total | INTEGER | Không | Bắt buộc truyền | Tiền dòng. | 20000 |
| created_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-20 03:00:00 |

**Quan hệ:** local_order_id -> local_orders.id; N:1

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "local_order_id": 1,
    "server_variant_id": 1,
    "sku_snapshot": "DEMO-JUICE-250",
    "name_snapshot": "Nước trái cây Demo 250 ml",
    "quantity": "1.000",
    "unit_price": 20000,
    "discount_amount": 0,
    "line_total": 20000,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-20 03:00:00"
  }
]
```

## 103. sync_outbox

**Nhóm:** 17. POS local offline | **Phase:** 4 | **Nơi lưu:** SQLite cục bộ POS - không phải MySQL trung tâm

Thao tác local chờ gửi server; bền vững qua restart.

**Khóa và index:** PK(id); UQ(operation,idempotency_key); IX(status,next_retry_at)

**Quy tắc:** Ghi local order và outbox cùng transaction. Payload mẫu là phần rút gọn, không phải request API hoàn chỉnh. Không tạo key mới khi retry.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | INTEGER | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| local_order_id | INTEGER | Có | NULL | Đơn liên quan. FK: local_orders.id. | 1 |
| operation | VARCHAR(80) | Không | Bắt buộc truyền | Tên thao tác đồng bộ. | orders.create_offline |
| idempotency_key | VARCHAR(120) | Không | Bắt buộc truyền | Key cố định qua mọi lần thử. | offline:20000000-0000-4000-8000-000000000001 |
| payload_json | TEXT (JSON) | Không | Bắt buộc truyền | Snapshot request không chứa token. | {"client_order_id":"20000000-0000-4000-8000-000000000001","local_order_id":1} |
| status | VARCHAR(40) | Không | Bắt buộc truyền | Trạng thái gửi. Giá trị: pending,processing,succeeded,conflict,failed. | pending |
| attempts | INT | Không | Bắt buộc truyền | Số lần đã thử. | 0 |
| next_retry_at | TEXT ISO-8601 UTC | Có | NULL | Mốc retry với backoff. | NULL |
| last_error | TEXT | Có | NULL | Lỗi lần gần nhất đã lọc bí mật. | NULL |
| created_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-20 03:00:00 |

**Quan hệ:** local_order_id -> local_orders.id; N:1; có thể NULL

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "local_order_id": 1,
    "operation": "orders.create_offline",
    "idempotency_key": "offline:20000000-0000-4000-8000-000000000001",
    "payload_json": {
      "client_order_id": "20000000-0000-4000-8000-000000000001",
      "local_order_id": 1
    },
    "status": "pending",
    "attempts": 0,
    "next_retry_at": null,
    "last_error": null,
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-20 03:00:00"
  }
]
```

## 104. sync_checkpoints

**Nhóm:** 17. POS local offline | **Phase:** 4 | **Nơi lưu:** SQLite cục bộ POS - không phải MySQL trung tâm

Mốc tải dữ liệu tăng dần.

**Khóa và index:** PK(id); UQ(resource,scope_key)

**Quy tắc:** Chỉ cập nhật checkpoint sau khi áp dụng dữ liệu local thành công; không suy luận ý nghĩa cursor.

| Cột | Kiểu dữ liệu | NULL | Mặc định | Ý nghĩa / quan hệ | Ví dụ bản ghi đầu |
| --- | --- | --- | --- | --- | --- |
| id | INTEGER | Không | AUTO_INCREMENT | Khóa chính nội bộ. | 1 |
| resource | VARCHAR(80) | Không | Bắt buộc truyền | Tên loại dữ liệu. | catalog |
| scope_key | VARCHAR(120) | Không | Bắt buộc truyền | Chi nhánh hoặc phạm vi tải. | branch:1 |
| cursor | VARCHAR(512) | Có | NULL | Cursor/ETag opaque do server trả. | DEMO-CURSOR-001 |
| last_success_at | TEXT ISO-8601 UTC | Có | NULL | Lần hoàn tất đồng bộ. | 2026-12-19 03:00:00 |
| created_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm tạo, UTC. | 2026-12-19 03:00:00 |
| updated_at | TEXT ISO-8601 UTC | Không | Ứng dụng ghi | Thời điểm sửa gần nhất, UTC. | 2026-12-20 03:00:00 |

**Quan hệ:** Không có FK vật lý được khai báo.

**Dữ liệu mẫu đầy đủ (JSON, chỉ để đọc/đối chiếu):**

```json
[
  {
    "id": 1,
    "resource": "catalog",
    "scope_key": "branch:1",
    "cursor": "DEMO-CURSOR-001",
    "last_success_at": "2026-12-19 03:00:00",
    "created_at": "2026-12-19 03:00:00",
    "updated_at": "2026-12-20 03:00:00"
  }
]
```

## Ma trận khóa ngoại

| Bảng con.cột | Bảng cha | Quan hệ | NULL |
| --- | --- | --- | --- |
| customers.user_id | users.id | 0..1:1 | Có |
| customer_addresses.customer_id | customers.id | N:1 | Không |
| role_permissions.role_id | roles.id | N:1 | Không |
| role_permissions.permission_id | permissions.id | N:1 | Không |
| user_global_roles.user_id | users.id | N:1 | Không |
| user_global_roles.role_id | roles.id | N:1 | Không |
| branch_users.branch_id | branches.id | N:1 | Không |
| branch_users.user_id | users.id | N:1 | Không |
| branch_user_roles.branch_user_id | branch_users.id | N:1 | Không |
| branch_user_roles.role_id | roles.id | N:1 | Không |
| auth_sessions.user_id | users.id | N:1 | Không |
| auth_sessions.pos_terminal_id | pos_terminals.id | N:1 | Có |
| refresh_tokens.auth_session_id | auth_sessions.id | N:1 | Không |
| refresh_tokens.parent_token_id | refresh_tokens.id | 0..1:1 | Có |
| account_challenges.user_id | users.id | N:1 | Có |
| push_devices.auth_session_id | auth_sessions.id | N:1 | Không |
| branch_business_hours.branch_id | branches.id | N:1 | Không |
| branch_date_overrides.branch_id | branches.id | N:1 | Không |
| stock_locations.branch_id | branches.id | N:1 | Không |
| categories.parent_id | categories.id | N:1 | Có |
| products.brand_id | brands.id | N:1 | Có |
| product_categories.product_id | products.id | N:1 | Không |
| product_categories.category_id | categories.id | N:1 | Không |
| product_variants.product_id | products.id | N:1 | Không |
| product_variants.unit_id | units.id | N:1 | Không |
| product_barcodes.variant_id | product_variants.id | N:1 | Không |
| product_images.product_id | products.id | N:1 | Không |
| product_images.variant_id | product_variants.id | N:1 | Có |
| branch_products.branch_id | branches.id | N:1 | Không |
| branch_products.variant_id | product_variants.id | N:1 | Không |
| branch_prices.branch_id | branches.id | N:1 | Không |
| branch_prices.variant_id | product_variants.id | N:1 | Không |
| branch_prices.created_by | users.id | N:1 | Không |
| supplier_products.supplier_id | suppliers.id | N:1 | Không |
| supplier_products.variant_id | product_variants.id | N:1 | Không |
| purchase_orders.branch_id | branches.id | N:1 | Không |
| purchase_orders.supplier_id | suppliers.id | N:1 | Không |
| purchase_orders.created_by | users.id | N:1 | Không |
| purchase_orders.approved_by | users.id | N:1 | Có |
| purchase_order_items.purchase_order_id | purchase_orders.id | N:1 | Không |
| purchase_order_items.variant_id | product_variants.id | N:1 | Không |
| inventory_lots.variant_id | product_variants.id | N:1 | Không |
| inventory_balances.stock_location_id | stock_locations.id | N:1 | Không |
| inventory_balances.variant_id | product_variants.id | N:1 | Không |
| inventory_lot_balances.inventory_balance_id | inventory_balances.id | N:1 | Không |
| inventory_lot_balances.lot_id | inventory_lots.id | N:1 | Không |
| inventory_documents.branch_id | branches.id | N:1 | Không |
| inventory_documents.supplier_id | suppliers.id | N:1 | Có |
| inventory_documents.purchase_order_id | purchase_orders.id | N:1 | Có |
| inventory_documents.stock_transfer_id | stock_transfers.id | N:1 | Có |
| inventory_documents.return_id | returns.id | N:1 | Có |
| inventory_documents.created_by | users.id | N:1 | Không |
| inventory_documents.approved_by | users.id | N:1 | Có |
| inventory_document_items.inventory_document_id | inventory_documents.id | N:1 | Không |
| inventory_document_items.stock_location_id | stock_locations.id | N:1 | Không |
| inventory_document_items.variant_id | product_variants.id | N:1 | Không |
| inventory_document_items.lot_id | inventory_lots.id | N:1 | Có |
| inventory_document_items.purchase_order_item_id | purchase_order_items.id | N:1 | Có |
| inventory_document_items.stock_transfer_item_id | stock_transfer_items.id | N:1 | Có |
| inventory_document_items.return_item_id | return_items.id | N:1 | Có |
| inventory_movements.inventory_balance_id | inventory_balances.id | N:1 | Không |
| inventory_movements.lot_id | inventory_lots.id | N:1 | Có |
| inventory_movements.document_item_id | inventory_document_items.id | N:1 | Có |
| inventory_movements.order_item_id | order_items.id | N:1 | Có |
| stock_reservations.order_item_id | order_items.id | N:1 | Không |
| stock_reservations.inventory_balance_id | inventory_balances.id | N:1 | Không |
| stock_reservations.lot_id | inventory_lots.id | N:1 | Có |
| stock_transfers.from_location_id | stock_locations.id | N:1 | Không |
| stock_transfers.to_location_id | stock_locations.id | N:1 | Không |
| stock_transfers.created_by | users.id | N:1 | Không |
| stock_transfer_items.stock_transfer_id | stock_transfers.id | N:1 | Không |
| stock_transfer_items.variant_id | product_variants.id | N:1 | Không |
| stock_transfer_items.lot_id | inventory_lots.id | N:1 | Có |
| stock_counts.stock_location_id | stock_locations.id | N:1 | Không |
| stock_counts.created_by | users.id | N:1 | Không |
| stock_counts.adjustment_document_id | inventory_documents.id | N:1 | Có |
| stock_count_items.stock_count_id | stock_counts.id | N:1 | Không |
| stock_count_items.variant_id | product_variants.id | N:1 | Không |
| stock_count_items.lot_id | inventory_lots.id | N:1 | Có |
| carts.customer_id | customers.id | N:1 | Có |
| carts.branch_id | branches.id | N:1 | Không |
| cart_items.cart_id | carts.id | N:1 | Không |
| cart_items.variant_id | product_variants.id | N:1 | Không |
| orders.branch_id | branches.id | N:1 | Không |
| orders.customer_id | customers.id | N:1 | Có |
| orders.created_by | users.id | N:1 | Có |
| orders.pos_terminal_id | pos_terminals.id | N:1 | Có |
| orders.cashier_shift_id | cashier_shifts.id | N:1 | Có |
| order_items.order_id | orders.id | N:1 | Không |
| order_items.variant_id | product_variants.id | N:1 | Không |
| order_addresses.order_id | orders.id | N:1 | Không |
| order_status_history.order_id | orders.id | N:1 | Không |
| order_status_history.changed_by | users.id | N:1 | Có |
| order_adjustments.order_id | orders.id | N:1 | Không |
| order_adjustments.order_item_id | order_items.id | N:1 | Có |
| order_adjustments.promotion_id | promotions.id | N:1 | Có |
| order_adjustments.coupon_id | coupons.id | N:1 | Có |
| payments.order_id | orders.id | N:1 | Không |
| payments.received_by | users.id | N:1 | Có |
| payments.cashier_shift_id | cashier_shifts.id | N:1 | Có |
| payment_events.payment_id | payments.id | N:1 | Có |
| refunds.payment_id | payments.id | N:1 | Không |
| refunds.return_id | returns.id | N:1 | Có |
| refunds.requested_by | users.id | N:1 | Không |
| refunds.approved_by | users.id | N:1 | Có |
| returns.order_id | orders.id | N:1 | Không |
| returns.receiving_branch_id | branches.id | N:1 | Không |
| returns.requested_by | users.id | N:1 | Có |
| returns.approved_by | users.id | N:1 | Có |
| returns.replacement_order_id | orders.id | N:1 | Có |
| return_items.return_id | returns.id | N:1 | Không |
| return_items.order_item_id | order_items.id | N:1 | Không |
| promotion_time_windows.promotion_id | promotions.id | N:1 | Không |
| promotion_branches.promotion_id | promotions.id | N:1 | Không |
| promotion_branches.branch_id | branches.id | N:1 | Không |
| promotion_variants.promotion_id | promotions.id | N:1 | Không |
| promotion_variants.variant_id | product_variants.id | N:1 | Không |
| promotion_categories.promotion_id | promotions.id | N:1 | Không |
| promotion_categories.category_id | categories.id | N:1 | Không |
| promotion_membership_tiers.promotion_id | promotions.id | N:1 | Không |
| promotion_membership_tiers.membership_tier_id | membership_tiers.id | N:1 | Không |
| coupons.promotion_id | promotions.id | N:1 | Không |
| coupon_redemptions.coupon_id | coupons.id | N:1 | Không |
| coupon_redemptions.customer_id | customers.id | N:1 | Có |
| coupon_redemptions.order_id | orders.id | N:1 | Không |
| customer_memberships.customer_id | customers.id | 0..1:1 | Không |
| customer_memberships.membership_tier_id | membership_tiers.id | N:1 | Không |
| membership_history.customer_id | customers.id | N:1 | Không |
| membership_history.from_tier_id | membership_tiers.id | N:1 | Có |
| membership_history.to_tier_id | membership_tiers.id | N:1 | Không |
| customer_notes.customer_id | customers.id | N:1 | Không |
| customer_notes.branch_id | branches.id | N:1 | Có |
| customer_notes.author_id | users.id | N:1 | Không |
| customer_tag_assignments.customer_id | customers.id | N:1 | Không |
| customer_tag_assignments.customer_tag_id | customer_tags.id | N:1 | Không |
| loyalty_accounts.customer_id | customers.id | 0..1:1 | Không |
| loyalty_entries.loyalty_account_id | loyalty_accounts.id | N:1 | Không |
| loyalty_entries.order_id | orders.id | N:1 | Có |
| loyalty_entries.refund_id | refunds.id | N:1 | Có |
| post_categories.parent_id | post_categories.id | N:1 | Có |
| posts.post_category_id | post_categories.id | N:1 | Có |
| posts.author_id | users.id | N:1 | Không |
| comments.post_id | posts.id | N:1 | Không |
| comments.user_id | users.id | N:1 | Không |
| comments.parent_id | comments.id | N:1 | Có |
| comments.moderated_by | users.id | N:1 | Có |
| content_pages.updated_by | users.id | N:1 | Không |
| deliveries.order_id | orders.id | 0..1:1 | Không |
| delivery_assignments.delivery_id | deliveries.id | N:1 | Không |
| delivery_assignments.branch_user_id | branch_users.id | N:1 | Không |
| delivery_assignments.assigned_by | users.id | N:1 | Không |
| delivery_events.delivery_id | deliveries.id | N:1 | Không |
| delivery_events.assignment_id | delivery_assignments.id | N:1 | Có |
| delivery_events.actor_id | users.id | N:1 | Có |
| cod_collections.delivery_id | deliveries.id | N:1 | Không |
| cod_collections.payment_id | payments.id | 0..1:1 | Không |
| cod_collections.collector_branch_user_id | branch_users.id | N:1 | Không |
| cod_settlements.branch_id | branches.id | N:1 | Không |
| cod_settlements.shipper_branch_user_id | branch_users.id | N:1 | Không |
| cod_settlements.received_by | users.id | N:1 | Có |
| cod_settlement_items.cod_settlement_id | cod_settlements.id | N:1 | Không |
| cod_settlement_items.cod_collection_id | cod_collections.id | 0..1:1 | Không |
| pos_terminals.branch_id | branches.id | N:1 | Không |
| cashier_shifts.pos_terminal_id | pos_terminals.id | N:1 | Không |
| cashier_shifts.cashier_branch_user_id | branch_users.id | N:1 | Không |
| cashier_shifts.closed_by | users.id | N:1 | Có |
| cash_movements.cashier_shift_id | cashier_shifts.id | N:1 | Không |
| cash_movements.payment_id | payments.id | N:1 | Có |
| cash_movements.refund_id | refunds.id | N:1 | Có |
| cash_movements.cod_settlement_id | cod_settlements.id | N:1 | Có |
| cash_movements.created_by | users.id | N:1 | Không |
| receipt_print_logs.order_id | orders.id | N:1 | Không |
| receipt_print_logs.pos_terminal_id | pos_terminals.id | N:1 | Không |
| receipt_print_logs.printed_by | users.id | N:1 | Không |
| audit_logs.actor_id | users.id | N:1 | Có |
| audit_logs.branch_id | branches.id | N:1 | Có |
| app_settings.updated_by | users.id | N:1 | Không |
| branch_settings.branch_id | branches.id | N:1 | Không |
| branch_settings.updated_by | users.id | N:1 | Không |
| notifications.user_id | users.id | N:1 | Không |
| sessions.user_id | users.id | N:1 | Có |
| cached_prices.cached_variant_id | cached_variants.id | N:1 | Không |
| local_order_items.local_order_id | local_orders.id | N:1 | Không |
| sync_outbox.local_order_id | local_orders.id | N:1 | Có |

## Ràng buộc liên bảng cần test

Scope quyền: global role chỉ vào user_global_roles; branch role chỉ vào branch_user_roles. Shipper/thu ngân phải còn active và thuộc chi nhánh của đơn/terminal.

Khớp tài nguyên: return_item.order_item thuộc order của return; adjustment item thuộc order; lot SKU khớp balance/document/order SKU; image variant thuộc product; comment parent thuộc cùng post.

Tiền/tồn: số lượng trả không vượt số bán chưa trả; hoàn tiền không vượt payment còn được hoàn; phân bổ COD không vượt tiền thực thu; phiếu kho posted không được sửa trực tiếp.

Đồng thời: đặt hàng tranh tồn, coupon cuối cùng, mở hai ca, phân công hai shipper, refresh token dùng lại, webhook lặp/out-of-order và timeout lúc tạo đơn phải có test thực.

Idempotency: cùng key/cùng payload trả cùng kết quả; cùng key/khác payload trả conflict. Không tạo key mới khi retry. Consumer outbox phải chịu được phát lại.

Lịch sử: snapshot giá/tên/địa chỉ không bị cập nhật theo dữ liệu master. Order hoàn một phần giữ grand_total gốc; số còn thu/ròng hoàn được tính từ bảng giao dịch.

Bảo mật: client không quyết định giá/quyền branch; không lưu token rõ trong DB/log; push token và địa chỉ có quyền/retention. Khóa bí mật nằm trong secret manager/env an toàn, không app_settings.

## Checklist phê duyệt trước migration

[ ] Chốt bán hàng cân ký và cách lưu precision. [ ] Chốt quy đổi thùng/lốc/hộp.

[ ] Chốt giá gồm/chưa gồm thuế, phí ship, cách làm tròn và phân bổ giảm giá khi hoàn một phần.

[ ] Chốt thời hạn giữ tồn, thời điểm xuất tồn và xử lý hàng hết hạn/đang vận chuyển.

[ ] Chốt coupon cộng dồn, quota, trả lượt sau hủy/hoàn. [ ] Chốt kỳ xét hạng và có tích điểm hay không.

[ ] Chốt một hay nhiều POS dùng chung két. [ ] Chốt COD nộp một lần hay nhiều lần và nơi ghi nhận quỹ.

[ ] Chốt một đơn một chi nhánh/một delivery. [ ] Chốt chính sách trả khác chi nhánh.

[ ] Chọn phiên bản Laravel và driver thực tế; các bảng kỹ thuật/notifications phải khớp schema framework nếu dùng built-in.

[ ] Kiểm tra index theo query thật và EXPLAIN khi đã có dữ liệu. Danh sách IX ở tài liệu là điểm khởi đầu, không bảo đảm hiệu năng mọi truy vấn.

## Hướng dẫn AI triển khai tiếp

Đọc AGENTS.md, tài liệu kiến trúc, bản database này, docs/tasks.md và docs/handoff.md. Kiểm tra repo hiện tại trước khi tạo/sửa migration.

Không coi tài liệu là schema đã duyệt cuối cùng. Giữ nguyên các quyết định đã chốt, ghi rõ câu hỏi nghiệp vụ chặn task. Không tự bật các phần optional.

Chọn một nhóm bảng theo phase, dựng migration với FK/UQ/CHECK/index, viết factory/seeder an toàn và kiểm tra rollback trên DB local mới. Không reset DB có dữ liệu của người dùng.

Dữ liệu mẫu trong bản xuất không phải SQL thực thi. Hash/token/payload giả lập cần thay bằng giá trị do framework sinh trong seed local; không tạo account production với mật khẩu mẫu.

Kiểm thử FK, trường nullable, unique có NULL, đồng thời và phép tính tiền/tồn. Sau mỗi task cập nhật file đã sửa, lệnh đã chạy, PASS/FAIL/NOT_RUN, điểm dừng và bước tiếp theo.

Các mục ngoài phạm vi (packaging, nhiều kiện, kế toán...) cần thiết kế bổ sung trước khi phát triển; không nhét ID quan hệ vào JSON chỉ để tránh tạo bảng.

## Kết quả kiểm tra bản xuất

- Mọi cột bắt buộc, enum, độ dài VARCHAR, PK/UQ được mô tả và FK của mẫu: PASS
- Tồn mẫu: 100 - 2 + 1 - 1 = 98; balance và lot balance khớp: PASS
- Đơn 1 = 36.000 VND; đơn 2 = 25.000 VND; dòng hàng và payments khớp: PASS
- Hoàn tiền 18.000; tiền két 100.000 + 36.000 - 18.000 = 118.000: PASS
- COD thu/bàn giao 25.000; điểm tùy chọn 36 - 18 + 20 = 38: PASS

Các kiểm tra trên áp dụng mô hình và dữ liệu minh họa; không thay thế test migration/MySQL/SQLite/Laravel/WPF thực tế.
