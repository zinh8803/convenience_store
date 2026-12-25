# Chuỗi cửa hàng tiện lợi • Nghiệp vụ và kế hoạch triển khai

**Ưu tiên hiện tại — Nghiệm thu liên kênh.** Rà soát cả 5 Phase. Xem [kết quả kiểm thử và điều kiện phát hành](PHASE_5.md).

[Tiếp tục công việc](#resume) · [Quy tắc ghi tiến độ](#workflow) · [Phase 1](#phase-1) · [Các phase sau](#phase-2) · [API cần bổ sung](#gaps) · [Tra cứu hai PDF](#index) · [ERD](#nv26) · [38 tuyến API](#api18) · [Bàn giao](#handoff)

<a id="resume"></a>

## 1. Đọc trước khi code hoặc tiếp quản

**Tệp theo dõi thiết kế và tiến độ thực tế.** Cả 5 Phase đã vào dev qua PR #9 và các PR trước. Xem [rà soát 29 đầu việc](AUDIT_PHASE_1_5.md). Đọc CURRENT_STATE và log mới nhất trước khi tiếp tục.

<!-- CURRENT_STATE_BEGIN -->
```yaml
updated_at: "2026-12-25 10:05 +07:00"
timezone: "Asia/Ho_Chi_Minh"
active_phase: P5
task: P5-03
status: VERIFY
owner: Codex
worktree: "D:/laragon/www/convenience_store"
branch: codex/phase-5-extensions
base_commit: 5319f63312a16f0163c3a903b271b1545b57f983
last_verified_commit: null
last_log: LOG-0019
goal: "Bảy chức năng mở rộng Phase 5 tại FM01, FM02 và FM03"
last_verified: "Đã thử nghiệp vụ trên Edge, MySQL, SQLite, build web, app và POS. Xem PHASE_5_EXTENSIONS.md."
last_change: "Phiên bản công thức, nhập kg, tách lốc, chặng vận chuyển, giao đối tác, hóa đơn và phiếu ngoại tuyến."
files_changed: [api/app, api/database, api/routes, api/tests, web/src, pos/PHASE_4.md, feature, TASKS.md]
uncommitted: "Xem git status trên nhánh mở rộng"
tests_run: ["PHPUnit", "Edge", "Vitest", "Node test", "Expo export", "WPF Release", "MySQL restore"]
tests_pending: ["Đối tác thật", "Thiết bị vật lý", "Redis và tải ở môi trường triển khai"]
data_changes: "MySQL và Redis QA riêng. Không thay đổi store_data."
blockers: ["Chưa có sandbox nhà cung cấp, thiết bị thật và hạ tầng nghiệm thu"]
next_action: "Nghiệm thu cân, giao hàng và hóa đơn với thiết bị và nhà cung cấp thực tế."
resume_at: "feature/PHASE_5_EXTENSIONS.md"
next_task: P5-03
```
<!-- CURRENT_STATE_END -->

**Đường đọc ngắn khi ít token.** Đọc khối trên, tìm bản ghi thực tế có mã trong `last_log`, mở thẻ có mã `task` và các liên kết ở dòng “Đọc cùng”. Chỉ tải nhóm bảng, hợp đồng API và ca thử liên quan. Nếu trạng thái vẫn là `TODO`, bắt đầu tại [P1-01](#p1-01).

### Lệnh tìm đúng đoạn trong file dài

Từ thư mục chứa file, trên PowerShell có thể tìm theo mã thay cho đọc toàn bộ. Đổi hai giá trị ví dụ thành `task` và `last_log` hiện hành.

```powershell
$file = "NGHIEP_VU_VA_KE_HOACH_TRIEN_KHAI.md"
Get-Content -LiteralPath $file -Encoding UTF8 -TotalCount 45
Select-String -Path $file -Encoding UTF8 -Pattern "^<!-- TASK P1-01 BEGIN -->$","^<!-- LOG-0000 -->$" -Context 0,13
```

Với Bash, chạy `rg -n -A 13 '^<!-- (TASK P1-01 BEGIN|LOG-0000) -->$' NGHIEP_VU_VA_KE_HOACH_TRIEN_KHAI.md`. Mã đầu việc và mã bản ghi không đổi khi số dòng thay đổi.

Nếu công cụ giới hạn cửa sổ ngữ cảnh, tìm tiêu đề theo mã, ví dụ `### NV08`, `### API06`, hoặc `<a id="g06">`. Chỉ đọc tới tiêu đề cùng cấp tiếp theo. Các nhóm bảng ở cuối tệp có thể mở riêng bằng mốc `<a id="tbl-stock_holds">`.

<a id="workflow"></a>

## 2. Quy trình ghi tiến độ cho người và AI

### Cách đặt tài liệu trong dự án

Đặt bản làm việc của tệp này ở gốc repository hoặc trong `docs/`. Dùng chung bản được theo dõi bằng Git cho các phiên. Nếu làm việc ở hai máy, bảo đảm AI sau có cả **phiên bản tài liệu mới nhất và đúng mã nguồn, gồm cả phần chưa commit**. Có thể chuyển qua commit đã được phép, bản vá kèm tệp mới hoặc cùng workspace. Một dòng ghi chú không thể thay thế diff bị mất.

Nếu dự án có `AGENTS.md`, có thể thêm đoạn sau vào hướng dẫn của repository để mọi phiên biết phải cập nhật tài liệu này. Sửa đường dẫn nếu đặt trong `docs/`.

```text
Khi làm chức năng chuỗi cửa hàng, đọc phần CURRENT_STATE của NGHIEP_VU_VA_KE_HOACH_TRIEN_KHAI.md.
Tìm đúng mã task và log gần nhất. Kiểm tra git status, diff và test có liên quan.
Trước khi sửa, ghi phạm vi và bước dự định. Sau mỗi thay đổi có thể kiểm chứng, cập nhật
ghi chú của task, thêm log và cập nhật CURRENT_STATE trong cùng bản làm việc.
Nếu bị gián đoạn, ưu tiên ghi bước kế tiếp, tệp/hàm, lỗi và lệnh kiểm tra. Không dùng
lịch sử chat làm bằng chứng đã xong. Chỉ đánh dấu DONE khi đạt tiêu chí nghiệm thu.
```

### Khi bắt đầu, trong lúc code và trước khi dừng

| Khi nào | Cần làm ngay | Dấu hiệu cho người tiếp quản |
|---|---|---|
| Bắt đầu một việc | Đối chiếu nhánh, HEAD, thay đổi có sẵn và bản ghi gần nhất. Ghi mục tiêu, mã việc và bước sắp làm **trước khi sửa**. | `DOING`, có điểm bắt đầu và phạm vi file. |
| Sau một thay đổi nhỏ | Sau một migration, hàm, endpoint, màn hình hoặc lần chạy test, ghi kết quả thực tế. Nếu việc kéo dài, chia bước theo phần có thể kiểm tra độc lập. | Có đường dẫn tương đối, tên hàm hoặc tuyến, việc xong và việc dở. |
| Đổi hướng hoặc bị lỗi | Ghi điều đã thử, kết quả, điều còn nghi ngờ, thông tin cần có và cách tái hiện tối thiểu. | Phân biệt nguyên nhân đã xác minh với phỏng đoán. |
| Gần hết token hoặc hết thời gian | Không mở thêm phạm vi. Lưu tệp, kiểm tra diff, ghi ngay bản bàn giao ngắn. Nếu việc đang chạy, ghi cách kiểm tra nó trước khi chạy lại. | `PAUSED` hoặc `BLOCKED` cùng một bước tiếp theo rõ ràng. |
| Xong một việc | Chạy kiểm thử đúng phạm vi và kiểm tra hồi quy. Ghi bằng chứng, cập nhật tiêu chí, đánh dấu checkbox và chuyển con trỏ. | `DONE` chỉ khi đã kiểm chứng. Nếu còn thiếu test thì giữ `VERIFY`. |
| Tiếp quản sau khi bị cắt đột ngột | Dùng quy trình khôi phục ở dưới. Nếu log và mã không khớp, ghi một bản ghi đối chiếu mới trước khi tiếp tục. | Không lặp migration, không xóa phần làm dở, không đoán kết quả. |

**Ba điểm phải cập nhật trong cùng lần lưu.** (1) Ghi thêm vào [nhật ký](#log) với mã tăng dần. (2) Ghi trạng thái, tóm tắt và mã log vào thẻ đúng chức năng. (3) Cập nhật `CURRENT_STATE` sau cùng với cùng mã log. Nếu chỉ còn đủ thời gian ghi một chỗ, ưu tiên khối đầu tệp, đánh dấu thiếu log và bổ sung ngay khi mở lại. Không thay lịch sử bằng tóm tắt mới.

| Trạng thái | Ý nghĩa |
|---|---|
| `TODO` | Chưa bắt đầu. Đang nằm trong kế hoạch của phase tương ứng. |
| `DOING` | Đang thực hiện một bước cụ thể. |
| `PAUSED` | Dừng có chủ đích hoặc sắp hết ngữ cảnh. Ghi rõ đang dở đoạn nào. |
| `BLOCKED` | Có trở ngại cụ thể. Ghi điều kiện gỡ và việc độc lập có thể tiếp tục. |
| `VERIFY` | Đã viết thay đổi nhưng còn kiểm thử hoặc nghiệm thu. |
| `DONE` | Đã đạt tiêu chí tại thẻ, có bằng chứng đối chiếu được. Chỉ trạng thái này được dùng `[x]`. |

**Khôi phục khi lần trước chưa kịp ghi log**

1. Xem lệnh và tiến trình còn chạy nếu có. Trong repo Git, đọc `git status --short --branch`, `git log -1 --oneline`, `git diff --stat`, `git diff` và `git diff --cached`. Xem cả file chưa được Git theo dõi. Nếu chưa có commit, ghi rõ điều đó.
2. So với `base_commit`, `last_verified_commit`, `files_changed` và `last_log`. Tách thay đổi của người khác. Không tự reset, checkout đè, clean, force push hoặc bỏ file chưa rõ chủ.
3. Xem các hàm, migration, seed, cấu hình và test đã thay đổi. Trên môi trường thử đã xác nhận, có thể dùng `php artisan migrate:status` để xem trạng thái. Không chạy lại lệnh ghi dữ liệu, webhook, thanh toán hoặc gửi OTP chỉ vì thiếu log.
4. Chạy lại ca thử nhỏ nhất an toàn. Ghi rõ phần xác nhận được, phần chưa biết, nhánh/tệp còn thiếu và bước tiếp theo. Nếu workspace khác chưa có diff, yêu cầu lấy đúng bản thay đổi trước khi tự dựng lại.
5. Nếu AI không có quyền ghi file thì trả nguyên đoạn cần cập nhật cho người giữ repository. Không khẳng định đã lưu. Tệp Markdown không tự chạy, không tự lưu khi công cụ bị ngắt hoặc hết token.

<a id="handoff"></a>

### Mẫu bản ghi cho mỗi lần bàn giao

Sao chép mẫu thành một mục mới ngay dưới dấu `LOG_INSERT_HERE`. Dùng thời điểm thực tế theo giờ Việt Nam. Mã log chỉ cấp một lần. Không ghi thông tin khách thật, mật khẩu, OTP, khóa, cookie, token, giá trị biến môi trường bí mật hay payload thanh toán.

```markdown
<!-- LOG-NNNN -->
#### LOG-NNNN · YYYY-MM-DD HH:mm +07:00 · P1-xx · PAUSED

- Người/AI, nhánh, commit gốc và commit đã kiểm tra gần nhất — …
- Mục tiêu, tiêu chí đang làm và phần đã xác minh xong — …
- Phần thay đổi của phiên này — đường dẫn tương đối, lớp/hàm, route, migration, file mới.
- Điểm dừng chính xác — file, tên hàm hoặc component, điều kiện đang thiếu và vì sao.
- Dữ liệu — migration đã chạy ở đâu, seed nào, trạng thái worker hoặc tác vụ còn chạy.
- Đã thử — lệnh, thư mục chạy, kết quả, số test, lỗi đã rút gọn và cách tái hiện.
- Chưa thử — ca nào, lý do, rủi ro và thay đổi chưa commit hoặc chưa chuyển sang máy khác.
- Quyết định và trở ngại — lựa chọn, giả định, phần cần chủ dự án xác nhận.
- Làm tiếp ngay — đúng một thao tác đầu tiên và kết quả mong đợi. Sau đó mới chuyển việc.
```

**Ví dụ minh họa, không phải tiến độ dự án.** “P1-11, PAUSED. Đang kiểm tra gửi lại đơn tại `CheckoutService::placeOrder`. Cần kiểm tra nhánh tra khóa đã xử lý trước khi dùng proof. Tệp và test thực tế phải đối chiếu với repo. Bước tiếp theo là tìm test đặt cùng giỏ hai lần bằng cùng khóa. Kỳ vọng nhận cùng ID, tồn chỉ giữ một lần. Chưa có kết quả test.” Khi ghi thật, thay bằng tên tệp, lệnh, thông báo lỗi và kết quả quan sát được.

<a id="log"></a>

### Nhật ký thực tế · mới nhất ở trên

<!-- LOG_INSERT_HERE -->

<!-- LOG-0019 -->
#### LOG-0019 · 2026-12-25 10:05 +07:00 · P5-03 · VERIFY

- Người dùng yêu cầu triển khai cả bảy đề xuất. Xem [hướng dẫn và bằng chứng nghiệm thu](PHASE_5_EXTENSIONS.md).
- Đã kiểm tra nghiệp vụ theo quyền trên ba cửa hàng QA. Đối tác giao hàng và phát hành hóa đơn dùng mô phỏng. Chưa kết nối cân vật lý hoặc triển khai cho dữ liệu thật.

<!-- LOG-0018 -->
#### LOG-0018 · 2026-12-25 00:37 +07:00 · P1-01 đến P5-03 · VERIFY

- [Rà soát theo đầu việc](AUDIT_PHASE_1_5.md) trên nền dev 440afe0 sau PR #9. Đã sửa xác minh liên hệ, khôi phục tài khoản, theo dõi hoàn tiền và thử lại thông báo.
- Kiểm thử cục bộ bằng MySQL, SQLite, Redis và Edge. Chưa mở dịch vụ thật hoặc triển khai. Cần nghiệm thu nhà cung cấp và thiết bị.

#### LOG-0017 · 2026-12-25 00:02 +07:00 · Review PR #9 · VERIFY

- [PR #9](https://github.com/zinh8803/convenience_store/pull/9) vào dev. Đã tái hiện và sửa hai lỗi hoàn tiền. Xem hợp đồng Idempotency-Key trong [hướng dẫn Phase 5](PHASE_5.md).
- SQLite đạt 112 bài, MySQL QA đạt 26 bài liên quan. Web đạt lint, typecheck, 6 bài và build.

#### LOG-0016 · 2026-12-24 23:51 +07:00 · P5-01 đến P5-03 · VERIFY

- Hiển thị giao dịch thành công chưa vào lô. Edge kiểm tra đối soát thu, 26 khoản hoàn phân trang tại FM02 và cách ly FM01.
- Thử POS khi ngắt Redis, đọc trực tiếp và phục hồi cache. Giữ kết nối thật nguyên cấu hình. Xem [báo cáo](PHASE_5.md).
- MySQL riêng và SQLite đạt 110 bài, 3.564 kiểm tra mỗi bộ. Web đạt 6 bài, lint, typecheck và build.

#### LOG-0015 · 2026-12-24 09:58 +07:00 · P5-01 đến P5-03 · VERIFY

- Tách codex/phase-5-partners từ dev sau PR #8. Áp dụng migration 000025 trên store_data và giữ kênh mô phỏng tắt.
- Kiểm tra MySQL và SQLite mỗi bộ 110 bài, 3.524 kiểm tra. Khôi phục QA, đối chiếu 112 bảng. Đã xử lý khóa chéo khi mở ca, thu hồi phiên và xem trước giá khi đổi chi nhánh.
- [Kết quả từng kênh, phạm vi còn mở và cách quay lui](PHASE_5.md). Chưa có cổng thật.


<!-- LOG-0014 -->
#### LOG-0014 · 2026-12-24 01:19 +07:00 · P4-01 đến P4-03 · VERIFY

- Codex · [PR #8](https://github.com/zinh8803/convenience_store/pull/8) từ `codex/phase-4-pos` vào `dev`. Đã review `b631ff6`.
- Chặn mở ca sai chi nhánh và hoàn tiền mặt POS ngoài sổ quỹ. Xóa liên kết thành viên khi bỏ món cuối. Khóa giỏ sau xác nhận QR/thẻ mô phỏng, chỉ quản lý được hủy xác nhận. Giữ điểm và voucher khi chuyển về tiền mặt trước xác nhận.
- SQLite đạt 105 bài với 3.354 kiểm tra. MySQL riêng đạt 11 bài POS với 267 kiểm tra. Edge đạt 14 kiểm tra tại FM02. Web đạt 5 bài, lint, typecheck và build.
- Không thêm migration. Còn nghiệm thu thiết bị và nhà cung cấp thanh toán thật.

<!-- LOG-0013 -->
#### LOG-0013 · 2026-12-24 01:11 +07:00 · P4-01 đến P4-03 · VERIFY

- Codex · `codex/phase-4-pos` từ `dev` tại `82a1133` sau PR #7. Hướng dẫn trong `pos/PHASE_4.md`.
- Thêm POS trên web và Windows, ghép màn hình, bán hàng dùng chung giá và tồn, điểm, trả hàng, in lại, nộp COD, kiểm quỹ và duyệt chênh lệch.
- SQLite đạt 100 bài với 3.288 kiểm tra. MySQL riêng đạt 100 bài với 3.285 kiểm tra và sau bổ sung kiểm tra gửi lại biên nhận, chạy lại 6 bài POS với 201 kiểm tra. Edge đạt 3.630 kiểm tra quyền cũ, 749 kiểm tra quyền POS, 33 kiểm tra hai màn hình tại FM01–FM03.
- Đã thử tranh đơn vị tồn cuối, mất phản hồi quét và thanh toán, in lại, thu hồi phiên màn hình, kiểm quỹ thiếu 10.000 đồng. Sửa lỗi thứ tự khóa JSON trên MySQL và giới hạn tần suất tính chung theo IP.
- Web đạt 5 bài, shared 8, app khách 6, shipper 2. Windows Release mở được hai màn hình. Chưa nghiệm thu phần cứng và thanh toán thật. Đã dọn hai cơ sở dữ liệu QA.

<!-- LOG-0012 -->
#### LOG-0012 · 2026-12-24 00:38 +07:00 · P3-01 và P3-02 · VERIFY

- Codex · [PR #7](https://github.com/zinh8803/convenience_store/pull/7) từ `codex/phase-3-customer` vào `dev`. Đã review `660277b`.
- Đồng bộ các yêu cầu làm mới phiên, dừng đặt hàng khi đổi tài khoản, xác định kênh bán theo phiên và thống nhất cách tính báo giá khi bỏ trống phương thức nhận hàng.
- Đã tái hiện 4 lỗi trước khi sửa. SQLite đạt 94 bài với 3.078 kiểm tra. PhaseThreeTest trên MySQL riêng đạt 6 bài với 118 kiểm tra. App khách đạt 6 bài, lint, kiểm tra kiểu và xuất bundle web, Android, iOS.
- Không thay đổi cấu trúc dữ liệu. Còn nghiệm thu thiết bị và dịch vụ bên ngoài theo LOG-0011.

<!-- LOG-0011 -->
#### LOG-0011 · 2026-12-24 00:30 +07:00 · P3-01 đến P3-03 · VERIFY

- Codex · `codex/phase-3-customer` từ `dev` tại `aaef4cf`. Xem `apps/app-customer/PHASE_3.md`.
- App khách dùng phiên riêng, giỏ chung với web, báo giá ký, tra cứu đơn khi mất mạng, theo dõi giao, hỗ trợ, trả hàng và tùy chọn thông báo.
- Laravel đạt 92 bài với 3.062 kiểm tra trên mỗi hệ SQLite và MySQL riêng. Edge đạt 3.630 kiểm tra quyền với 32 tài khoản tại FM01–FM03. Web đạt 5 bài, shared 8, app shipper 2 và app khách 4. Lint, kiểm tra kiểu, build web và Expo export ba nền tảng đạt.
- Edge kiểm tra đổi tài khoản, địa chỉ, bình luận, thanh toán mô phỏng, đơn dùng điểm tới shipper, mất phản hồi COD, yêu cầu trả hàng và đối chiếu kho tại ba chi nhánh.
- Chỉ thêm bảng tùy chọn thông báo vào store_data. Đã dọn MySQL thử nghiệm. Nghiệm thu máy thật iOS và Android, push, SMS và ví bên ngoài.

<!-- LOG-0010 -->
#### LOG-0010 · 2026-12-23 23:56 +07:00 · P2-02 và P2-03 · VERIFY

- Codex · `codex/phase-2-shipper` · [PR #6](https://github.com/zinh8803/convenience_store/pull/6) vào dev. Bản được rà soát là `ff92905`.
- Review PR #6 · Đóng phân công khi hủy, kiểm tra quyền duyệt thiếu COD theo chi nhánh, ngăn tự đối soát, giới hạn hẹn giao lại trong ca. Dùng mật khẩu ngẫu nhiên cho fixture.
- Tái hiện bốn lỗi trước khi sửa. SQLite đạt 88 bài với 2.949 kiểm tra. PhaseTwoTest trên MySQL riêng đạt 12 bài với 217 kiểm tra. Web đạt 5 bài và build, app đạt 2 bài. Lint và typecheck đạt ở cả hai.
- Không thêm migration. Còn nghiệm thu thiết bị và dịch vụ thật như LOG-0009.

<!-- LOG-0009 -->
#### LOG-0009 · 2026-12-23 23:47 +07:00 · P2-01 đến P2-03 · VERIFY

- Codex · `codex/phase-2-shipper` từ `dev` tại `0d86206`. Thay đổi đang ở local.
- Laravel thêm ShipperSessionController, ShipperDeliveryController, migration 000022 và PhaseTwoTest. AdminPortal và apps/app-shiper dùng chung đơn, kho và COD. Hướng dẫn trong `apps/app-shiper/PHASE_2.md`.
- Laravel đạt 84 bài và 2.891 kiểm tra trên từng hệ SQLite và MySQL riêng. Edge đạt 3.630 kiểm tra quyền với 32 tài khoản tại FM01, FM02, FM03. Ba luồng app kết ca thành công. Web đạt 5 bài, shared đạt 8, app đạt 2. Lint, kiểm tra kiểu, build web và Expo export Android, iOS, web đạt.
- FM01 ngắt phản hồi sau khi ghi 40.000 đồng, đồng bộ thấy một khoản thu. FM02 giao lỗi, quầy nhận lại. FM03 nộp 109.900 trên 110.000 đồng, quản lý duyệt và giữ chênh lệch. Đã dọn hai schema QA và dừng máy chủ thử. Chỉ chạy migration bổ sung 000022 trên store_data. Giữ 15 đơn, 3 chi nhánh, 36 tài khoản, 9 phiếu chuyển và tổng tồn 1.353.
- Chưa chạy trên máy Android/iOS thật, chưa gửi push hoặc OTP qua nhà cung cấp thật. Bước tiếp theo là mở bản development build trên thiết bị để kiểm tra lưu phiên, camera và thông báo.


<!-- LOG-0008 -->
#### LOG-0008 · 2026-12-18 · P1-06 · DOING

- Tiếp tục theo yêu cầu: triển khai CMS bài viết, duyệt/hẹn giờ/phiên bản, banner theo phạm vi, bình luận một cấp và kiểm duyệt/báo cáo. Giữ MySQL 3307/store_data; test riêng store_data_test.
- Nội dung hiển thị dạng văn bản an toàn; public chỉ đọc bản phát hành đang hiệu lực. Không cache public để gỡ bài có hiệu lực ngay. Hoãn liên kết SKU tới P1-07.


<!-- LOG-0007 -->
#### LOG-0007 · 2026-12-18 · P1-05 · VERIFY

- Hoàn tất chuyển sang MySQL của người dùng ở 3307/store_data; giữ tài khoản và dữ liệu cũ. Cấu hình app/test/example đã đổi. Instance riêng 13307, thư mục .runtime/mysql và script tạo database riêng đã xóa. Test guard chỉ cho store_data_test trên cùng server.
- Migration 2026_12_18_000004 đã chạy trên store_data: giờ tuần, ngoại lệ, vùng giao, địa chỉ và danh sách role được ủy quyền. Cấp permission mới cho role hệ thống hiện có; seeder cập nhật tương ứng cho database test.
- Backend: BranchOperationsService/StoreAvailabilityService/WorkforceService/AddressService; controller/routes và RoleGrantService mở rộng theo whitelist. Giờ Việt Nam, khoảng giờ không chồng; ngày đặc biệt ưu tiên; Haversine và vùng nhỏ nhất; audit transaction cho thao tác quản trị. Hồ sơ kép giữ độc lập, ca chồng bị chặn, ngừng phân công mất quyền, chuyển quản lý thu hồi grant cũ.
- Frontend: admin /cua-hang và /nhan-su có form nghiệp vụ; shop /cua-hang tìm cửa hàng theo tên/địa chỉ cửa hàng hoặc tọa độ, geolocation, thêm/sửa/ẩn địa chỉ và chọn cửa hàng thường mua. Không có dịch vụ chuyển địa chỉ chữ thành tọa độ; giữ P1-05 VERIFY cho phần này.
- Kiểm chứng: 54 PHP PASS/262 assertions trên store_data_test; 8 Vitest PASS; typecheck và hai Vite builds PASS; 8 Edge E2E hồi quy PASS/50.9s; 1 Edge P1-05 PASS/30.4s, thêm/ẩn địa chỉ, mở cấu hình và nhân sự, viewport 390px không tràn. Đã xem ảnh docs/screenshots/store-finder-mobile.png và branch-operations.png. Pint/Prettier đã format.
- README và docs/API_OPERATIONS.md mô tả cấu hình thật và hợp đồng mới. P1-04 vẫn VERIFY vì SMS thật/HTTPS/onboarding TOTP. Danh mục, đặt đơn và thanh toán chưa triển khai. Tiếp theo có thể làm P1-06 CMS trên local.



<!-- LOG-0006 -->
#### LOG-0006 · 2026-12-18 · P1-05 · DOING

- Theo yêu cầu chủ dự án: dùng MySQL hiện có 127.0.0.1:3307, user root, database store_data. Không lưu mật khẩu trong log.
- Kiểm tra store_data trống, đã chuyển 23 bảng/6 migration/6 tài khoản từ database dev cũ; cấu hình .env/.env.testing/.env.example đã đổi. Test dùng store_data_test trên cùng instance, guard ngăn chạy RefreshDatabase vào store_data.
- Đã shutdown instance tự tạo port 13307, xác minh cổng đóng, kiểm tra đường dẫn tuyệt đối đúng workspace rồi xóa .runtime/mysql; đã xóa scripts/setup-local-db.ps1. Không xóa hoặc dừng MySQL của người dùng. Bản dump chuyển tạm đã xóa sau import thành công.
- Phạm vi tiếp theo: P1-05 tạo/sửa cửa hàng, giờ/ngoại lệ/vùng giao, tìm cửa hàng theo tọa độ/địa chỉ nhập, sổ địa chỉ cá nhân; quản trị nhân sự/phân công/ca và ủy quyền role có phạm vi. Chạy migration mới trên store_data và test riêng.


<!-- LOG-0005 -->
#### LOG-0005 · 2026-12-18 00:22 +07:00 · P1-03 DONE / P1-04 VERIFY

- Đã hoàn tất P1-03 (22 test riêng): users/customer/employee, branch/assignment/shift, CHAIN/BRANCH grants, phạm vi server và audit rollback. Ngày vào/nghỉ việc xét ngày Việt Nam, mốc hết quyền/ca xét UTC. PATCH branch chỉ cho name/online_enabled; role grants chỉ CHAIN roles.manage tới khi có ủy quyền P1-05.
- P1-04 local: Sanctum CSRF, cookie HttpOnly host-only, rotate session ID, registry MySQL có HMAC binding/hạn/idle/thu hồi. API và TypeScript Me/Session đã đối chiếu YAML. TOTP secret mã hóa, chống dùng lại; reauth 5 phút, kiểm tra thêm TOTP khi thu hồi có phiên nhân viên.
- Đăng ký chưa tạo user trước khi chứng minh sở hữu phone; proposed credential hash được mã hóa theo challenge. OTP 5 phút/5 lần thử, throttle gửi lại, dùng một lần; reset thu hồi mọi session và không reset TOTP. Mã OTP chỉ trong private mailbox local. Không có SMS provider thật.
- UI: web khách /tai-khoan có đăng nhập, đăng ký, xác minh, khôi phục và thiết bị. Admin có form TOTP, danh sách đúng chi nhánh được phân công và /tai-khoan quản lý phiên. Thao tác thu hồi có xác nhận rõ phạm vi; reauth xong yêu cầu người dùng chọn/xác nhận thao tác lại.
- Kiểm thử: PHP 47 PASS/211 assertions; Vitest 8 PASS; TypeScript và Vite build hai web PASS; Edge 8 PASS (29.7s), bao gồm hai context độc lập, cookie host-only, thiếu CSRF trả 419, TOTP admin đúng branch, đăng ký/verify OTP private. Sau bổ sung kiểm tra session trong transaction và mốc ngày Việt Nam đã chạy lại PHP đạt. Mobile login 390px không tràn; ảnh đã xem tại docs/screenshots/*login-mobile.png.
- Dữ liệu: MySQL 8.0.30 riêng .runtime/mysql port 13307 vẫn đang chạy. Database dev đã migrate/seed và dev:accounts; test suite chỉ được dùng convenience_store_test. E2E để lại một customer giả. Không chạm dữ liệu MySQL 3306. Root/app credential tự sinh trong file ignore; không in hoặc chép vào log này.
- Các server preview đang chạy nền: Laravel 8000, shop.localhost:5173, admin.localhost:5174. Log server .runtime/*.log. Không bật queue worker/scheduler vì chưa có job nghiệp vụ.
- Cách thử tay: đọc README.md; tài khoản/password/TOTP dev nằm ở .runtime/dev-accounts.json, chỉ dùng local. OTP khách lấy bằng php artisan dev:otp <challenge> tại apps/api. Không đưa credential/mailbox lên Git.
- Giới hạn: chưa xác minh HTTPS local/Secure cookie bằng chứng chỉ tin cậy, chưa có SMS thật hoặc onboarding TOTP cho nhân viên vận hành. Giữ P1-04 VERIFY, không đánh dấu nghiệm thu production. Chưa làm danh mục hàng/đơn/thu tiền.
- Tiếp theo: đọc P1-05 và dựng nhân sự/cửa hàng/vùng giao local. Nghiệm thu vận hành P1-04 khi có cấu hình HTTPS/OTP. README và docs/API_AUTH.md là hợp đồng đang triển khai.



<!-- LOG-0004 -->
#### LOG-0004 · 2026-12-18 · P1-03 DONE / P1-04 DOING

- P1-03 có 21 ca mới đạt trên MySQL 8.0.30 riêng, port 13307; dev/test là hai database riêng. Migration và seed dev đã chạy, không sửa instance 3306. Credential trong file local ignore, không in ra.
- Schema G01/G02, service quyền theo kênh/chi nhánh/trạng thái/thời hạn, role grants CHAIN/BRANCH, audit cùng transaction; seed hai chi nhánh, hai khách, admin, quản lý A, nhân viên B. Quản lý A có thêm customer profile để kiểm chứng tách kênh.
- Test đã sửa cách dựng URL host trong Laravel test harness; kiểm thử dùng host thật thay vì chỉ override server variable.
- Tiếp tục P1-04: Sanctum CSRF + cookie, registry phiên web, TOTP nhân viên, đăng ký/xác minh/reset qua OTP local adapter, thu hồi một/các/tất cả phiên và UI đăng nhập/thiết bị. Chưa chọn nhà cung cấp SMS, chỉ làm adapter local được gắn nhãn; không gửi SMS thật.


<!-- LOG-0003 -->
#### LOG-0003 · 2026-12-18 · P1-03 · DOING

- Tiếp tục yêu cầu triển khai. Đã đọc CURRENT_STATE, G01/G02/G03 và graphify query.
- Phạm vi: migrations tổ chức/quyền, model, permission service theo kênh/chi nhánh/thời hạn, HTTP API kiểm chứng, audit trong transaction, seed 2 chi nhánh + 5 tài khoản giả, tests MySQL.
- MySQL Laragon hiện tại từ chối root không mật khẩu; không dò mật khẩu và không thay đổi instance hiện tại. Dựng MySQL test riêng trong .runtime với port riêng và credential local được ignore.
- Chưa mở đăng nhập web; session thực và OTP thuộc P1-04. Kiểm thử dùng phiên có kênh do server đặt.


<!-- LOG-0002 -->
#### LOG-0002 · 2026-12-17 23:54 +07:00 · P1-01/P1-02 · DONE

- Workspace chưa có Git. Không có mã ứng dụng cũ bị ghi đè. Phạm vi đã ghi tại LOG-0001.
- Đã dựng apps/api Laravel 12.77.0 trên PHP 8.2.28; apps/shop, apps/admin React + Vite 7; packages/shared dùng chung. Predis đã cài; khóa dependency Composer/npm.
- API: GET /api/v1/health trả data + UTC, X-Request-Id; lỗi JSON ổn định không lộ exception. GET /api/v1/me guest 401, user chưa xác minh kênh/quyền 403. IdentityPolicy cố ý từ chối tới P1-03/P1-04. Không có login/token thực.
- UI: hai layout, điều hướng, tìm kiếm chuyển tuyến, trang rỗng, trạng thái chờ/lỗi/retry và guard admin. Dữ liệu hàng hóa/giỏ/chi nhánh chưa triển khai, có thông báo rõ ràng. Tên Tiệm gần nhà là tên hiển thị tạm.
- Kiểm chứng: npm run typecheck và npm run build đạt; npm test 8 ca đạt; php artisan test 9 ca/27 assertions đạt; Pint đạt; npm run test:e2e 4 ca Edge đạt, exit 0. E2E kiểm tra proxy health, refresh tuyến tìm kiếm, mobile 390px, guard không tải API nghiệp vụ và retry.
- Đã sửa lỗi API guest thiếu Accept JSON dẫn đến redirect route login không tồn tại (500); nay trả 401 đúng. Lần E2E đầu chạy trong sandbox qua cả 4 ca nhưng treo dọn tiến trình Windows, đã dừng và chạy lại với quyền quản lý tiến trình; lần sau kết thúc đầy đủ 4 passed (16.1s).
- Ảnh desktop/mobile đã xem tại docs/screenshots. Hướng dẫn chạy trong README.md; hợp đồng đang triển khai trong docs/API_FOUNDATION.md. YAML gốc giữ nguyên vì chứa toàn bộ mục tiêu, không đồng nghĩa tất cả endpoint đã chạy.
- Không chạy migration/seed, không ghi MySQL hoặc Redis. Chỉ sinh APP_KEY local trong .env được ignore. Không ghi bí mật vào tài liệu. Worker/scheduler chưa bật vì chưa có job nghiệp vụ.
- graphify update . đã tạo graphify-out; cảnh báo bỏ trích PDF do thiếu pypdf, không ảnh hưởng AST mã nguồn.
- Điểm tiếp tục: P1-03 bước 1, đọc schema và dựng danh tính/chi nhánh/quyền; dùng DB dev riêng. P1-04 mới mở Sanctum, OTP và session. Không xem guard khung là xác thực đã hoàn tất.



<!-- LOG-0001 -->
#### LOG-0001 · 2026-12-17 · P1-01 · DOING

- Kiểm kê: chỉ có feature/ và .agents/, chưa có Git hoặc mã ứng dụng. Không có graphify-out/.
- Môi trường: PHP 8.2.28, Composer 2.4.1, Node 22.22.3, npm 10.9.8.
- Phạm vi trước khi sửa: apps/api (Laravel 12 tương thích PHP hiện có), apps/shop và apps/admin (React + Vite), packages/shared, cấu hình và hướng dẫn chạy local.
- Kế tiếp: khởi tạo dependency, API health, hai web; chạy kiểm thử rồi cập nhật trạng thái thực tế.


<!-- LOG-0000 -->
#### LOG-0000 · 17/12/2026 · Khởi tạo tài liệu

- Đã tập hợp nghiệp vụ, hợp đồng API, ERD và nội dung kiểm thử từ hai PDF. Thứ tự triển khai mới ưu tiên web khách và admin.
- Chưa ghi nhận mã ứng dụng, branch, commit, migration hoặc test sản phẩm nào trong lần lập tài liệu này.
- Việc tiếp theo là [P1-01](#p1-01). Kiểm kê mã nguồn hiện có trước khi khởi tạo mới.

<!-- LOG_END -->

### Prompt chuyển cho AI tiếp theo

```text
Hãy đọc CURRENT_STATE, bản ghi last_log mới nhất và thẻ task đang hoạt động trong
NGHIEP_VU_VA_KE_HOACH_TRIEN_KHAI.md. Đối chiếu repository và thay đổi chưa commit.
Nếu bị ngắt giữa chừng, xác minh phần đã làm trước khi code tiếp. Báo ngắn việc đã
kiểm chứng, điểm dừng và bước tiếp theo, rồi thực hiện đúng phạm vi tôi giao.
Ưu tiên Phase 1 gồm web bán hàng và admin cùng API liên quan. Chỉ mở phase sau
khi tôi yêu cầu. Ghi tiến độ vào file trước và sau từng bước, cả khi test thất bại.
Không đánh dấu xong nếu thiếu bằng chứng. Không ghi bí mật. Trước khi hết ngữ cảnh,
cập nhật nhật ký, thẻ việc và khối đầu file để một AI khác có thể tiếp quản.
```

<a id="plan"></a>

## 3. Lộ trình áp dụng từ bản Markdown này

Mục tiêu đầu tiên là **một khách đặt được đơn trên web và nhân viên xử lý trọn đơn đó từ admin**. Kế hoạch dưới đây thay cho thứ tự trong NV25. Các phần đặc tả phía sau cung cấp quy tắc chi tiết cho từng giai đoạn. Đọc mô tả một chức năng tương lai không đồng nghĩa với việc phải triển khai nó ngay.

| Phase | Phạm vi | Điều kiện kết thúc dự kiến |
|---|---|---|
| [1 · Web khách và admin](#phase-1) | Làm trước. Cùng API Laravel, đăng nhập, phân quyền, CMS, giá, kho, CRM, đơn, thu tiền và xử lý sau bán. | Chạy được vòng bán hàng trên hai web với hai chi nhánh thử, COD và một cổng sandbox. |
| [2 · App shipper](#phase-2) | React Native cho nhân viên giao, ca, bàn giao, sự cố và nộp COD. | Giao đơn từ web tới đúng shipper và khóa đối soát thu hộ. |
| [3 · App khách](#phase-3) | React Native cho người mua, dùng lại API và dữ liệu toàn chuỗi. | Khách mua trên app, theo dõi trên web, quản lý phiên chéo thiết bị. |
| [4 · POS](#phase-4) | Máy bán hàng, màn hình khách, máy quét, biên nhận và kiểm quỹ. | Một ca bán khớp quỹ, kho, điểm và đơn trực tuyến. |
| [5 · Mở rộng và vận hành](#phase-5) | Bổ sung đối tác, tự động hóa đối soát, theo dõi, phục hồi và triển khai rộng. | Có kiểm thử liên kênh, quy trình xử lý sự cố và kết quả chạy thử tại chi nhánh. |

**Quyết định phạm vi đề xuất.** Chỉ thứ tự ưu tiên hai web là yêu cầu đã chốt. Thứ tự phase 2–5, kết thúc cụ thể của từng phase, một cổng sandbox và cách vận hành tạm dưới đây là đề xuất. Các hạn mức tiền, thời lượng phiên, điều kiện đổi trả và ưu đãi mẫu vẫn cần duyệt. Không kích hoạt thanh toán thật từ ví dụ.

### Cách hoàn tất đơn web khi chưa có app shipper

- Trên admin, nhân viên có quyền tiếp nhận và soạn đơn. Quản lý chọn nhân viên giao đang trong ca đúng chi nhánh. Ghi người được giao, người thao tác và thời điểm riêng biệt.
- Đề xuất dùng một màn hình điều phối trên web admin để xác nhận bàn giao, ghi bằng chứng, tiền thực thu và sự cố theo xác nhận thực tế. Chỉ người được cấp quyền mới được ghi. Không mượn tài khoản shipper hoặc gắn giả kênh `SHIPPER_APP`. Duy trì các kiểm tra ca, chi nhánh và nhật ký giống ứng dụng sau này.
- Khi chạy thử có thể dùng đơn và bằng chứng giả trong môi trường thử riêng. Trước khi mở giao thật phải duyệt phương án điều phối hoặc chờ app shipper. Nếu chưa duyệt, không tự động đánh dấu đã giao hoặc đã thu tiền.
- App ở Phase 2 sẽ dùng cùng dịch vụ giao và cùng lịch sử. Khi chuyển kênh phải giữ một nhiệm vụ cho mỗi đơn, một lần xuất kho và một lần ghi COD. Chốt cách xử lý các đơn đang giao trước khi bật app.

### Quy ước dùng thẻ công việc

Thực hiện theo mã trong từng phase. “Cần trước” liệt kê phụ thuộc trực tiếp quan trọng. Mỗi thẻ có một ô tiến độ để ghi tóm tắt, mốc dừng và mã nhật ký ngay tại phần đang code. Dùng `NVxx` cho trang nghiệp vụ, `APIxx` cho trang hướng dẫn API, `Gxx` cho nhóm bảng. [Bảng tra cứu](#index) dẫn tới từng phần mà không cần mở PDF.

<a id="phase-1"></a>

### Phase 1 · Web khách hàng và admin

Đang ưu tiên. Bắt đầu bằng một đường đi nhỏ qua cả hai web và Laravel. Sau đó mở rộng theo thứ tự bên dưới. Làm tới đâu kiểm tra và ghi log tới đó.

| Các bước | Mục tiêu kiểm chứng | Đi tới |
| --- | --- | --- |
| 01–04 | Hai web khởi động, đăng nhập đúng vai trò, khóa phiên từ xa. | [P1-01](#p1-01) |
| 05–08 | Admin cấu hình cửa hàng, xuất bản tin, tạo hàng. Khách thấy đúng giá và tồn. | [P1-05](#p1-05) |
| 09–12 | Giỏ có mã, điểm và báo giá. Chốt COD hoặc thanh toán thử một lần. | [P1-09](#p1-09) |
| 13–15 | Xử lý đơn, giao, hỗ trợ, trả và hoàn với nhật ký theo người. | [P1-13](#p1-13) |
| 16–17 | Đối chiếu, thử lỗi, nghiệm thu và bàn giao. | [P1-16](#p1-16) |

<a id="p1-01"></a>

<!-- TASK P1-01 BEGIN -->

#### P1-01 · Kiểm kê và chạy dự án

- [x] **Trạng thái** `DONE`
- **Cần trước** — Không có. **Đọc cùng** — [NV18](#nv18) · [NV19](#nv19) · [NV20](#nv20) · [NV21](#nv21) · [API16](#api16).
- **Bước 1** — Tìm hướng dẫn repository, cấu trúc, lockfile, scripts và phiên bản thực tế. Nếu chưa có dự án, ghi nhận điều đó rồi dựng Laravel và hai ứng dụng React + Vite trong phạm vi được giao.
- **Bước 2** — Chạy riêng hai web với một API kiểm tra dịch vụ. Ghi cấu hình mẫu không chứa bí mật, cách bật MySQL, Redis, worker và scheduler theo môi trường.
- **Nghiệm thu** — Có đường dẫn, lệnh khởi động, build và test tái lập được. Mỗi web hiển thị được một trang và gọi đúng API thử. Ghi lỗi sẵn có trước khi sửa.
- **Ghi chú tại phần đang code** — LOG-0002: DONE. Laravel API apps/api, React/Vite apps/shop + apps/admin; lockfile, .env.example, README có lệnh cài/chạy/build/test và bật MySQL/Redis/worker/scheduler. Edge kiểm chứng cả hai web gọi health qua proxy. Chưa chạy DB/seed; liveness không đại diện readiness.

<!-- TASK P1-01 END -->

<a id="p1-02"></a>

<!-- TASK P1-02 BEGIN -->

#### P1-02 · Khung hai giao diện và hợp đồng dữ liệu

- [x] **Trạng thái** `DONE`
- **Cần trước** — [P1-01](#p1-01). **Đọc cùng** — [NV18](#nv18) · [NV19](#nv19) · [NV22](#nv22) · [API03](#api03) · [API11](#api11).
- **Bước 1** — Tạo layout cửa hàng, layout quản trị, tuyến công khai và tuyến bảo vệ. Dùng Atomic Design cho nút, ô tìm, giá, bảng và vùng nội dung. Chuẩn bị trạng thái chờ, rỗng, lỗi và thử lại.
- **Bước 2** — Chia sẻ kiểu dữ liệu, định dạng VND, thời gian và client HTTP có request_id. Tách cookie theo host. Dựng module Laravel theo Controller, DTO, Policy, Service và Repository.
- **Nghiệm thu** — Web khách dùng tốt trên điện thoại và desktop. Không tải dữ liệu admin khi chưa có quyền. Phản hồi 204 không bị đọc như JSON.
- **Ghi chú tại phần đang code** — LOG-0002: DONE cho khung. Layout responsive, route guard admin, atoms/molecules/organisms, DTO/Policy/Service/Repository, client same-origin/CSRF/204/request_id và định dạng VND/UTC. 8 Vitest + 4 E2E đạt, 390px không tràn ngang. Chưa mở login; IdentityPolicy từ chối mặc định tới P1-03/P1-04. Cookie thực/HTTPS phải kiểm lại tại P1-04.

<!-- TASK P1-02 END -->

<a id="p1-03"></a>

<!-- TASK P1-03 BEGIN -->

#### P1-03 · Danh tính, chi nhánh và bộ quyền cơ sở

- [x] **Trạng thái** `DONE`
- **Cần trước** — [P1-01](#p1-01). **Đọc cùng** — [NV17](#nv17) · [NV20](#nv20) · [G01](#g01) · [G02](#g02) · [G03](#g03).
- **Bước 1** — Tạo migration theo module và seed riêng cho môi trường thử. Có hai chi nhánh A, B, hai khách, quản trị chuỗi, quản lý A và nhân viên B.
- **Bước 2** — Phân biệt users, customers và employees. Tạo phân công, ca và vai trò, kiểm tra phạm vi ở server. Ghi nhật ký thay đổi quyền.
- **Nghiệm thu** — Một user có hai hồ sơ vẫn giữ đúng quyền theo kênh. Tài khoản A không đọc hoặc sửa tài nguyên B bằng đổi ID. Có test HTTP từ chối.
- **Ghi chú tại phần đang code** — LOG-0004: DONE; migration/seed trên MySQL riêng port 13307; 21 ca HTTP/MySQL mới đạt, kiểm tra chéo chi nhánh, kênh, thời hạn, ca và audit rollback. Bước tiếp: session thực P1-04.

<!-- TASK P1-03 END -->

<a id="p1-04"></a>

<!-- TASK P1-04 BEGIN -->

#### P1-04 · Đăng ký, đăng nhập và thu hồi phiên web

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-02](#p1-02) · [P1-03](#p1-03). **Đọc cùng** — [API04](#api04) · [API07](#api07) · [API08](#api08) · [API09](#api09) · [API10](#api10) · [G03](#g03).
- **Bước 1** — Làm đăng ký khách, xác minh số điện thoại, đặt lại mật khẩu, đăng nhập hai host, OTP nhân viên, đăng xuất và trang thiết bị. Chốt thêm hợp đồng chưa có trong YAML.
- **Bước 2** — Sanctum SPA, CSRF, hạn phiên, xác thực lại, khóa một phiên, các phiên khác hoặc mọi phiên. Bổ sung các thuộc tính phiên web cần thiết. Chưa cấp refresh token mobile.
- **Nghiệm thu** — Hai trình duyệt đăng nhập độc lập. Thu hồi một máy không làm mất máy còn lại. Kiểm tra 401, 403 và 419. Không lưu bí mật trong localStorage.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Đăng ký, xác minh, OTP, mất mật khẩu, thu hồi phiên và lỗi CSRF. Chờ kênh gửi thật.

<!-- TASK P1-04 END -->

<a id="p1-05"></a>

<!-- TASK P1-05 BEGIN -->

#### P1-05 · Quản trị nhân sự, cửa hàng và vùng giao

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-04](#p1-04). **Đọc cùng** — [NV05](#nv05) · [NV16](#nv16) · [NV17](#nv17) · [G01](#g01) · [G02](#g02) · [G03](#g03).
- **Bước 1** — Admin tổng tạo cửa hàng, giờ phục vụ, ngoại lệ, vùng, phí, bàn giao quản lý. Quản lý chi nhánh vận hành giờ mở cửa, ca và quyền trong danh sách được ủy quyền.
- **Bước 2** — Khách tìm và chọn cửa hàng bằng vị trí hoặc địa chỉ nhập tay. Cho thêm, sửa, ẩn địa chỉ của mình. Báo lý do nếu chưa phục vụ.
- **Nghiệm thu** — Đúng biên vùng giao, lịch nghỉ ưu tiên lịch tuần. Tắt nhận đơn tại A không ảnh hưởng B. Nhân viên ngừng phân công mất quyền nghiệp vụ.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Lịch nghỉ, vùng giao, địa chỉ, phân công và quyền. Tìm theo tên, GPS hoặc tọa độ. Chưa có dịch vụ chuyển địa chỉ tự do thành tọa độ.

<!-- TASK P1-05 END -->

<a id="p1-06"></a>

<!-- TASK P1-06 BEGIN -->

#### P1-06 · Landing page, CMS và bình luận

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-04](#p1-04) · [P1-05](#p1-05). **Đọc cùng** — [NV04](#nv04) · [G04](#g04) · [API18](#api18).
- **Bước 1** — Admin soạn bài, duyệt, hẹn giờ, phục hồi phiên bản, xếp banner và gắn phạm vi. Làm hàng chờ bình luận và báo cáo vi phạm.
- **Bước 2** — Web hiển thị giới thiệu, tin, bài chi tiết, ưu đãi, cửa hàng, CTA mua và bình luận một cấp. Hoãn liên kết sản phẩm tới khi có SKU ở P1-07.
- **Nghiệm thu** — Bài chưa phát hành không lộ qua slug. Gỡ bài làm mất liên kết và cache. Bình luận chờ duyệt không công khai, nội dung không thực thi mã lạ.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Phiên bản bài, xuất bản, bình luận, báo cáo, banner riêng từng cửa hàng.

<!-- TASK P1-06 END -->

<a id="p1-07"></a>

<!-- TASK P1-07 BEGIN -->

#### P1-07 · Danh mục, biến thể và giá theo cửa hàng

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-05](#p1-05). **Đọc cùng** — [NV05](#nv05) · [G04](#g04) · [G05](#g05) · [G06](#g06).
- **Bước 1** — Admin quản lý ngành hàng, thương hiệu, sản phẩm, ảnh, SKU, barcode và giá bán theo chi nhánh. Lưu lịch sử thay đổi giá.
- **Bước 2** — Web có tìm kiếm, bộ lọc, phân trang, trang chi tiết, thành phần, dị ứng, quy cách, giờ bán và giá. Nối banner CMS tới đúng sản phẩm.
- **Nghiệm thu** — Một sản phẩm có hai SKU độc lập. Kiểm tra barcode giữ số 0 đầu, ngừng bán riêng tại một cửa hàng và phản hồi giá cũ về trễ.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · SKU, barcode, giá và tình trạng bán khi đổi cửa hàng.

<!-- TASK P1-07 END -->

<a id="p1-08"></a>

<!-- TASK P1-08 BEGIN -->

#### P1-08 · Nhập hàng, theo lô và kiểm kê

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-07](#p1-07). **Đọc cùng** — [NV14](#nv14) · [G06](#g06) · [G14](#g14).
- **Bước 1** — Admin nhập theo phiếu và lô, xử lý cách ly, hết hạn, hao hụt, kiểm kê và duyệt chênh lệch. Cảnh báo hàng cận hạn.
- **Bước 2** — Service tính tồn bán được theo lô, trừ lượng giữ và tồn an toàn. FEFO xét cả thời gian giao. Web hiển thị hết hàng đúng chi nhánh.
- **Nghiệm thu** — Nhập một lô sắp hết hạn và một lô đủ hạn. Chỉ lô hợp lệ được bán. Hai yêu cầu tranh món cuối chỉ một thành công. Người lập không tự duyệt.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Hạn lô, đặt giữ, tranh món cuối, kiểm kê, điều chuyển, nhận một phần và chia thiếu theo SKU.

<!-- TASK P1-08 END -->

<a id="p1-09"></a>

<!-- TASK P1-09 BEGIN -->

#### P1-09 · Ưu đãi, điểm và hạng thành viên

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-06](#p1-06) · [P1-08](#p1-08). **Đọc cùng** — [NV08](#nv08) · [NV09](#nv09) · [NV10](#nv10) · [G07](#g07) · [G09](#g09) · [G13](#g13).
- **Bước 1** — Admin cấu hình Đồng, Bạc, Vàng, giờ giảm, trần lượt, cộng dồn, mã theo nhóm SKU, cá nhân và phí giao. Có trạng thái nháp, hoạt động và dừng.
- **Bước 2** — Khách xem hạng, lịch sử điểm, mã và điều kiện. Viết PricingService và LoyaltyService, làm tròn, phân bổ, giữ, hoàn, đảo điểm và xác thực đổi điểm.
- **Nghiệm thu** — Kiểm thử mốc 13 giờ, mã cuối, đổi vượt trần, thay đổi hạng và đơn mẫu 74.000 đồng. Chưa tính điểm cho đơn chưa giao.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Mốc hết hạn, tranh mã cuối, đơn 74.000 đồng, điểm và hạng.

<!-- TASK P1-09 END -->

<a id="p1-10"></a>

<!-- TASK P1-10 BEGIN -->

#### P1-10 · Giỏ hàng, địa chỉ và báo giá

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-09](#p1-09). **Đọc cùng** — [NV05](#nv05) · [NV06](#nv06) · [NV08](#nv08) · [API12](#api12) · [G08](#g08).
- **Bước 1** — Cho xem hàng trước đăng nhập, xác thực trước khi đặt. Chọn cách giữ giỏ tạm, hỏi khi gộp hoặc đổi cửa hàng. Cập nhật số lượng tuyệt đối và ghi chú.
- **Bước 2** — Báo giá theo địa chỉ, phiên bản giỏ, mã, điểm, phí và hạn. Hiển thị thay đổi khi giảm giá hết giờ, lô hết hàng hoặc địa chỉ ngoài vùng.
- **Nghiệm thu** — Từ chối đổi chi nhánh vẫn giữ giỏ cũ. Hai tab cập nhật cùng phiên bản phải phát hiện xung đột. Báo giá chưa giữ kho hay điểm.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Đổi chi nhánh, giữ giỏ cũ, cảnh báo giá mới và món hết hàng, báo giá lại.

<!-- TASK P1-10 END -->

<a id="p1-11"></a>

<!-- TASK P1-11 BEGIN -->

#### P1-11 · Chốt đơn và chống tạo trùng

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-10](#p1-10). **Đọc cùng** — [NV06](#nv06) · [NV07](#nv07) · [NV21](#nv21) · [NV23](#nv23) · [API12](#api12) · [API13](#api13) · [G06](#g06) · [G08](#g08) · [G14](#g14).
- **Bước 1** — Khách xác nhận báo giá. Mỗi ý định có Idempotency-Key. Ghi đơn, địa chỉ, dòng hàng, số giữ kho, hạn mức, điểm, lần thử thu và outbox trong một giao dịch.
- **Bước 2** — Tạo luồng tra cứu khi timeout. Tách đơn, tiền và giao. Admin có hàng chờ tra theo mã và cửa hàng. Chỉ gọi dịch vụ ngoài sau khi commit.
- **Nghiệm thu** — Cùng khóa cùng yêu cầu trả cùng ID. Đổi nội dung trả 409. Lỗi giữa giao dịch không để lại số giữ. Kiểm thử hai người mua món cuối trên MySQL.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Thử lại khi mất phản hồi, xung đột khóa và tranh tồn trên MySQL.

<!-- TASK P1-11 END -->

<a id="p1-12"></a>

<!-- TASK P1-12 BEGIN -->

#### P1-12 · COD và thanh toán trực tuyến thử nghiệm

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-11](#p1-11). **Đọc cùng** — [NV11](#nv11) · [API13](#api13) · [G10](#g10).
- **Bước 1** — Web chọn COD hoặc một cổng sandbox đã được chọn. Xây adapter, tạo lần thử, chờ xác nhận, trang trở về và truy vấn trạng thái. Tách thông báo máy chủ khỏi URL quay về.
- **Bước 2** — Admin tra khoản thu, mã tham chiếu, thời hạn, webhook sai, trùng, đến muộn và chênh lệch. Nếu chưa có cổng, dùng bộ giả lập cục bộ có nhãn và giữ mục sandbox ở trạng thái chờ.
- **Nghiệm thu** — Đơn COD chờ thu. Webhook hợp lệ chốt một lần. Hết hạn nhả giữ, khoản thu muộn chờ hoàn. Không mở môi trường thật khi mới thử bằng giả lập.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · COD, chuyển khoản và sự kiện mô phỏng, hết hạn và thu muộn. Chờ đối tác.

<!-- TASK P1-12 END -->

<a id="p1-13"></a>

<!-- TASK P1-13 BEGIN -->

#### P1-13 · Quầy xử lý đơn trong admin

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-12](#p1-12). **Đọc cùng** — [NV07](#nv07) · [NV12](#nv12) · [NV16](#nv16) · [NV17](#nv17) · [G08](#g08) · [G11](#g11).
- **Bước 1** — Lọc đơn theo chi nhánh, kênh, tình trạng, ca và thời gian. Xem chi tiết, nhận, từ chối kèm lý do, soạn, kiểm lô và đóng gói.
- **Bước 2** — Khách theo dõi tiến độ, tự hủy khi hợp lệ hoặc gửi yêu cầu hỗ trợ. Chống đồng thời giữa nhận và hủy. Ghi order_events và phát thông báo sau commit.
- **Nghiệm thu** — Hai lệnh xung đột chỉ một chuyển trạng thái hợp lệ. Đơn hủy có lịch sử, giải phóng đúng khoản giữ và sinh hoàn tiền nếu đã thu.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Lọc đơn, chuyển trạng thái, hủy, theo dõi số tiền cần hoàn.

<!-- TASK P1-13 END -->

<a id="p1-14"></a>

<!-- TASK P1-14 BEGIN -->

#### P1-14 · Điều phối giao nội bộ trên web

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-13](#p1-13). **Đọc cùng** — [NV07](#nv07) · [NV12](#nv12) · [API14](#api14) · [G11](#g11).
- **Bước 1** — Áp dụng phương án tạm ở đầu kế hoạch. Màn hình admin chọn người giao đúng ca, ghi người bàn giao, chứng cứ và kết quả. Tạo quyền điều phối riêng và hợp đồng API được kiểm tra ở server.
- **Bước 2** — Xử lý giao thành công, thất bại, giao lại, trả hàng về, tiền COD đã thu và đã nộp. Tránh cấp quyền nhận đơn của shipper cho mọi tài khoản admin.
- **Nghiệm thu** — Chỉ xuất kho một lần. Trả trước không thu COD. Đơn giao xong còn tiền chưa nộp vẫn phải hiện trong báo cáo. Không đóng thật đơn chưa có bằng chứng.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Giao việc, bàn giao, bằng chứng, đối soát tiền đã thu và thiếu.

<!-- TASK P1-14 END -->

<a id="p1-15"></a>

<!-- TASK P1-15 BEGIN -->

#### P1-15 · Tài khoản khách, lịch sử, trả và hoàn

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-14](#p1-14). **Đọc cùng** — [NV09](#nv09) · [NV10](#nv10) · [NV15](#nv15) · [API12](#api12) · [G09](#g09) · [G10](#g10) · [G13](#g13).
- **Bước 1** — Web hiển thị đơn của tôi, chi tiết, mua lại, yêu cầu trả theo dòng, bằng chứng và trạng thái hỗ trợ. Admin tiếp nhận, xác minh, duyệt theo hạn mức và theo dõi khoản hoàn.
- **Bước 2** — Áp dụng đúng số tiền sau phân bổ, kiểm tra số lượng còn trả được, tình trạng lô, đảo điểm và xét lại hạng. Gửi lại yêu cầu không chi lần hai.
- **Nghiệm thu** — Trả một phần cơm hoàn 24.000 đồng, trả 6 điểm đã dùng và đảo 1 điểm tích. Không cộng tồn cho hàng hỏng. Không cho người lập tự duyệt.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Lịch sử hoàn tiền, trả một phần 24.000 đồng, điểm, chống hoàn trùng.

<!-- TASK P1-15 END -->

<a id="p1-16"></a>

<!-- TASK P1-16 BEGIN -->

#### P1-16 · Báo cáo, audit và tác vụ nền

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-15](#p1-15). **Đọc cùng** — [NV16](#nv16) · [NV23](#nv23) · [API09](#api09) · [G02](#g02) · [G10](#g10) · [G14](#g14).
- **Bước 1** — Dashboard tổng và chi nhánh theo dõi đơn, tiền thực thu, hoàn trả, COD, tồn cận hạn, mã, điểm, sai lệch. Lọc và xuất theo quyền. Mở được chi tiết để đối chiếu.
- **Bước 2** — Chạy scheduler cho hạn thanh toán, tin, lô, hạng. Worker gửi thông báo từ outbox. Cấu hình cache theo chi nhánh, xóa cache và giám sát retry.
- **Nghiệm thu** — Một đơn nhiều dòng và lần thử thu vẫn chỉ tính một. Mất Redis không mất sự kiện đã commit. Không lộ dữ liệu cửa hàng khác qua báo cáo hoặc tệp xuất.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Giới hạn chi nhánh, tổng thu và hoàn. Sự kiện lỗi không chặn các sự kiện sau.

<!-- TASK P1-16 END -->

<a id="p1-17"></a>

<!-- TASK P1-17 BEGIN -->

#### P1-17 · Nghiệm thu hai web trước khi mở phase sau

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-16](#p1-16). **Đọc cùng** — [NV24](#nv24) · [NV25](#nv25) · [API15](#api15) · [API16](#api16) · [API17](#api17).
- **Bước 1** — Kiểm thử đường đi từ bài viết tới mua hàng, phân quyền hai cửa hàng, thu hồi phiên, cạnh tranh kho, giao lỗi, hoàn trả, đối soát. Kiểm tra giao diện hẹp và rộng, lỗi tải và truy cập trực tiếp bằng URL.
- **Bước 2** — Ghi kết quả CI, test tích hợp MySQL, kiểm thử trình duyệt, sao lưu và thử khôi phục. Ghi rõ các test chỉ chạy được sau khi có app hoặc POS.
- **Nghiệm thu** — Hoàn tất checklist Phase 1, có bằng chứng, danh sách lỗi tồn và giới hạn phát hành. Không tự mở phase sau hoặc triển khai production.
- **Ghi chú tại phần đang code** — [LOG-0018](AUDIT_PHASE_1_5.md) · Kết quả bên dưới. Giữ điều kiện phát hành cho dịch vụ ngoài.

<!-- TASK P1-17 END -->

[Về điểm tiếp tục](#resume) · [Nhật ký](#log) · [Điều kiện nghiệm thu](#gaps)

<a id="phase-2"></a>

### Phase 2 · App giao hàng nội bộ

Web và app dùng chung vòng đời giao hàng và COD. Xem LOG-0009 và hướng dẫn trong `apps/app-shiper/PHASE_2.md`.

<a id="p2-01"></a>

<!-- TASK P2-01 BEGIN -->

#### P2-01 · App shipper, token và ca

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P1-17](#p1-17). **Đọc cùng** — [API05](#api05) · [API06](#api06) · [API10](#api10) · [G01](#g01) · [G03](#g03).
- **Bước 1** — Làm guard mobile, token dùng một lần, lưu an toàn, kiểm tra quyền và ca, thu hồi thiết bị.
- **Bước 2** — App có vào ca, sẵn sàng, tạm dừng, kết thúc ca. Hoàn thiện đăng ký thiết bị, thu hồi push và lịch sử refresh.
- **Nghiệm thu** — Token hết hạn đồng thời chỉ đổi một lần. Nhân viên hết ca không lấy được nhiệm vụ.
- **Ghi chú tại phần đang code** — LOG-0009 · Phiên shipper và ca, thu hồi, đổi token và đăng ký thiết bị. Đã kiểm tra đổi đồng thời. Còn nghiệm thu SecureStore và push trên máy thật.

<!-- TASK P2-01 END -->

<a id="p2-02"></a>

<!-- TASK P2-02 BEGIN -->

#### P2-02 · Nhận đơn và bàn giao

- [x] **Trạng thái** `DONE`
- **Cần trước** — [P2-01](#p2-01). **Đọc cùng** — [NV12](#nv12) · [API14](#api14) · [G11](#g11).
- **Bước 1** — Danh sách theo chi nhánh, claim theo phiên bản, nhận lại, timeout báo quản lý và kiểm tra quyền xem địa chỉ.
- **Bước 2** — Web admin và app dùng chung nhiệm vụ. Chuyển luồng tạm có kiểm soát, xử lý đơn đang giao.
- **Nghiệm thu** — Hai shipper cùng nhận chỉ một thắng. Người khác chi nhánh không đọc được chi tiết.
- **Ghi chú tại phần đang code** — LOG-0009 · Mở đơn đóng gói, nhận theo phiên bản và ca, quá hạn, trả nhiệm vụ và bàn giao. Hai máy chủ Laravel cùng nhận cho kết quả 200 và 409. Kiểm tra khác chi nhánh đạt.

<!-- TASK P2-02 END -->

<a id="p2-03"></a>

<!-- TASK P2-03 BEGIN -->

#### P2-03 · Giao hàng, sự cố và COD

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P2-02](#p2-02). **Đọc cùng** — [NV12](#nv12) · [NV15](#nv15) · [API14](#api14).
- **Bước 1** — Xác nhận lấy hàng, mã giao, chứng cứ và nộp tiền theo ca. Xử lý không liên hệ được, hẹn lại và trả hàng.
- **Bước 2** — Đồng bộ sau mất mạng, không lưu OTP để gửi lại, đối chiếu từng lần thu và nhận thiếu.
- **Nghiệm thu** — Không thu lặp. Có dấu vết khi mất kết nối, bị khóa giữa ca hoặc nhận tiền thiếu. Chạy hồi quy đơn web.
- **Ghi chú tại phần đang code** — LOG-0009 · Giao bằng mã hoặc ảnh duyệt, lịch hẹn, trả hàng, đối soát COD và đồng bộ sau mất phản hồi. Edge đạt cả ba chi nhánh. Còn nghiệm thu camera thiết bị thật.

<!-- TASK P2-03 END -->

[Về điểm tiếp tục](#resume) · [Nhật ký](#log) · [Điều kiện nghiệm thu](#gaps)

<a id="phase-3"></a>

### Phase 3 · App khách hàng

Đang nghiệm thu. Cùng quy tắc giá, điểm, quyền tài khoản và đơn hàng với web. Giữ phiên, bộ nhớ và giao diện riêng cho React Native.

<a id="p3-01"></a>

<!-- TASK P3-01 BEGIN -->

#### P3-01 · App khách hàng và phiên cá nhân

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P2-03](#p2-03). **Đọc cùng** — [NV04](#nv04) · [NV05](#nv05) · [API05](#api05) · [API07](#api07) · [API15](#api15).
- **Bước 1** — Dùng React Native, chia sẻ kiểu dữ liệu và API. Xem tin, bình luận, địa chỉ, chọn cửa hàng, tài khoản và quản lý thiết bị.
- **Bước 2** — Dùng audience riêng. Xử lý app vào nền, khởi động lại, thu hồi chéo web và push.
- **Nghiệm thu** — Máy bị thu hồi không gọi được API, người đăng nhập sau không thấy dữ liệu cũ.
- **Ghi chú tại phần đang code** — LOG-0011 · Đã thử quyền phiên, chuyển tài khoản và quản lý địa chỉ. Còn kiểm tra SecureStore trên máy thật.

<!-- TASK P3-01 END -->

<a id="p3-02"></a>

<!-- TASK P3-02 BEGIN -->

#### P3-02 · Mua hàng và thanh toán từ app

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P3-01](#p3-01). **Đọc cùng** — [NV06](#nv06) · [NV10](#nv10) · [NV11](#nv11) · [API12](#api12) · [API13](#api13).
- **Bước 1** — Làm danh mục, giỏ, báo giá, điểm, mã, thanh toán, quay về từ ví và lịch sử đơn.
- **Bước 2** — Đồng bộ phiên bản giữa web và app. Xử lý đổi mạng, link mở app và báo giá hết hạn.
- **Nghiệm thu** — Kết quả tính tiền khớp web, yêu cầu lặp không tạo thêm đơn, đơn app vào đúng chi nhánh.
- **Ghi chú tại phần đang code** — LOG-0011 · Đã thử ba chi nhánh, báo giá hết hạn, đổi giỏ, điểm, đặt lặp và ví mô phỏng. Còn ví ngoài.

<!-- TASK P3-02 END -->

<a id="p3-03"></a>

<!-- TASK P3-03 BEGIN -->

#### P3-03 · Theo dõi giao và chăm sóc trên app

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P3-02](#p3-02). **Đọc cùng** — [NV12](#nv12) · [NV15](#nv15) · [G13](#g13) · [G14](#g14).
- **Bước 1** — Nhận trạng thái, khiếu nại, trả hàng, theo dõi hoàn và quản lý tùy chọn thông báo.
- **Bước 2** — Mời xem nội dung riêng sau khi kiểm tra lại phiên, tách tiếp thị và thông báo giao dịch.
- **Nghiệm thu** — Mở thông báo cũ sau đổi tài khoản không lộ đơn. Chạy luồng app khách tới app shipper.
- **Ghi chú tại phần đang code** — LOG-0011 · Đã thử giao COD, hỗ trợ, trả hàng và tùy chọn thông báo. Còn push trên máy thật.

<!-- TASK P3-03 END -->

[Về điểm tiếp tục](#resume) · [Nhật ký](#log) · [Điều kiện nghiệm thu](#gaps)

<a id="phase-4"></a>

### Phase 4 · Quầy POS và màn hình khách

Đang nghiệm thu. Chia sẻ dịch vụ bán hàng, điểm và tồn với kênh trực tuyến. Bổ sung ca máy và quỹ tiền mặt riêng.

<a id="p4-01"></a>

<!-- TASK P4-01 BEGIN -->

#### P4-01 · Máy POS, ca và màn hình khách

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P3-03](#p3-03). **Đọc cùng** — [NV13](#nv13) · [API14](#api14) · [G12](#g12).
- **Bước 1** — Đăng ký máy, mở ca, tiền đầu ca, ghép màn hình bằng mã tạm, quét, cập nhật hai màn hình và tải lại khi mất mạng.
- **Bước 2** — Đọc số điện thoại để tích điểm, che thông tin và yêu cầu xác minh riêng khi tiêu điểm.
- **Nghiệm thu** — Giỏ và phiên bản khớp hai màn hình. Màn hình khách không có quyền ghi. Không trùng ca máy.
- **Ghi chú tại phần đang code** — LOG-0013 · Đã thử ca máy, ghép, đồng bộ, thành viên và mã dùng điểm.

<!-- TASK P4-01 END -->

<a id="p4-02"></a>

<!-- TASK P4-02 BEGIN -->

#### P4-02 · Bán tại quầy và trả hàng

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P4-01](#p4-01). **Đọc cùng** — [NV11](#nv11) · [NV13](#nv13) · [NV14](#nv14) · [NV15](#nv15).
- **Bước 1** — Thu tiền mặt, QR và thiết bị thẻ được hỗ trợ. Ghi đơn, kho, điểm, biên nhận. In lại và xử lý trả hàng.
- **Bước 2** — Kiểm tra tranh hàng giữa POS, web và app. Khi mất mạng, dừng chốt theo phạm vi bản đầu.
- **Nghiệm thu** — Một lần quét gửi lại không cộng thêm. In lại không trừ tồn. Bên thua khi tranh hàng nhận kết quả rõ ràng.
- **Ghi chú tại phần đang code** — LOG-0013 · Đã thử bán hàng, tranh tồn, in lại, hoàn tiền. Còn thiết bị và nhà cung cấp thật.

<!-- TASK P4-02 END -->

<a id="p4-03"></a>

<!-- TASK P4-03 BEGIN -->

#### P4-03 · Đóng ca, kiểm quỹ và đối soát

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P4-02](#p4-02). **Đọc cùng** — [NV15](#nv15) · [NV16](#nv16) · [G11](#g11) · [G12](#g12).
- **Bước 1** — Đối chiếu tiền bán, nộp COD, rút, hoàn, tiền đầu ca và thực đếm. Ghi lý do và phê duyệt chênh lệch.
- **Bước 2** — Đóng phiên hiển thị, tách khóa tài khoản khỏi thao tác đóng ca. Lưu lịch sử in.
- **Nghiệm thu** — Ví dụ kỳ vọng 1.950.000 đồng, thực đếm 1.940.000 đồng phải báo thiếu 10.000 đồng.
- **Ghi chú tại phần đang code** — LOG-0013 · Đã thử nhận COD, kiểm quỹ, phê duyệt và đóng phiên hiển thị.

<!-- TASK P4-03 END -->

[Về điểm tiếp tục](#resume) · [Nhật ký](#log) · [Điều kiện nghiệm thu](#gaps)

<a id="phase-5"></a>

### Phase 5 · Đối tác và vận hành nhiều chi nhánh

Đang kiểm thử cục bộ. Mở rộng có kiểm soát theo kết quả thử trước đó. Các chức năng ngoài phạm vi cần tách thành quyết định riêng.

<a id="p5-01"></a>

<!-- TASK P5-01 BEGIN -->

#### P5-01 · Mở rộng phương thức thanh toán

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P4-03](#p4-03). **Đọc cùng** — [NV11](#nv11) · [G10](#g10) · [API13](#api13).
- **Bước 1** — Bổ sung từng đối tác ví, ngân hàng, thẻ theo hợp đồng. Hoàn thiện đối soát theo lô, phí và hoàn bất đồng bộ.
- **Bước 2** — Thử lỗi, chậm, thu dư, hoàn một phần và khớp dữ liệu đối tác trong sandbox.
- **Nghiệm thu** — Mỗi phương thức có ca thử và khả năng tắt riêng, không ảnh hưởng COD.
- **Ghi chú tại phần đang code** — Đã kiểm tra bốn kênh mô phỏng, hoàn một phần, lô và sai lệch. Chờ hợp đồng và sandbox đối tác. LOG-0015 · [Chi tiết](PHASE_5.md).

<!-- TASK P5-01 END -->

<a id="p5-02"></a>

<!-- TASK P5-02 BEGIN -->

#### P5-02 · Vận hành nhiều chi nhánh

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P5-01](#p5-01). **Đọc cùng** — [NV16](#nv16) · [NV23](#nv23) · [NV25](#nv25).
- **Bước 1** — Kiểm tra tải giờ vàng, cảnh báo chậm đơn, cache, hàng đợi, quyền, lưu bằng chứng, sao lưu và phục hồi.
- **Bước 2** — Chạy thử trên một chi nhánh rồi mở rộng có theo dõi. Chuẩn bị phương án quay lui và người xử lý tiền treo.
- **Nghiệm thu** — Đo được thời gian phục hồi, sai lệch có người xử lý và không rò dữ liệu giữa cửa hàng.
- **Ghi chú tại phần đang code** — Đã kiểm tra ba chi nhánh, tải đọc và khôi phục QA. Cần đo trên môi trường triển khai. LOG-0015 · [Chi tiết](PHASE_5.md).

<!-- TASK P5-02 END -->

<a id="p5-03"></a>

<!-- TASK P5-03 BEGIN -->

#### P5-03 · Nghiệm thu liên kênh và danh mục mở rộng

- [ ] **Trạng thái** `VERIFY`
- **Cần trước** — [P5-02](#p5-02). **Đọc cùng** — [NV03](#nv03) · [NV24](#nv24) · [NV25](#nv25) · [API17](#api17).
- **Bước 1** — Đối chiếu toàn bộ ca T01–T12, A01–A12 và các kiểm thử bổ sung. Ghi lỗi còn mở, điều kiện phát hành và phương án hỗ trợ.
- **Bước 2** — Triển khai định mức nguyên liệu, bán cân ký, tách lốc, chuyển kho nhiều chặng, giao đối tác, hóa đơn và POS offline theo [phạm vi mở rộng](PHASE_5_EXTENSIONS.md).
- **Nghiệm thu** — Có kết quả thật cho từng kênh được bật. Các phần mở rộng chưa duyệt vẫn là đề xuất.
- **Ghi chú tại phần đang code** — LOG-0019 · Đã triển khai và kiểm thử cục bộ. Xem [phạm vi còn chờ nghiệm thu](PHASE_5_EXTENSIONS.md).

<!-- TASK P5-03 END -->

[Về điểm tiếp tục](#resume) · [Nhật ký](#log) · [Điều kiện nghiệm thu](#gaps)

<a id="gaps"></a>

## 4. Phần còn thiếu khi đưa thiết kế thành ứng dụng

### Hợp đồng cần thiết kế thêm cho hai web

Danh sách **38 tuyến gốc** tại [API18](#api18) và [API19](#api19) chưa đủ cho một trang quản trị vận hành trọn vẹn. Giữ nguyên đặc tả gốc để đối chiếu. Những đường dẫn dưới đây chỉ là phương án đặt tên để thảo luận, chưa được bổ sung vào YAML hay cài đặt. Khi bắt đầu một mục, đối chiếu routes thật, ghi hợp đồng request, response, quyền, trường bắt buộc, phân trang và lỗi vào OpenAPI trước khi hai phía tích hợp.

| Thẻ | Nhóm cần bổ sung | Ví dụ tuyến dưới `/api/v1` | Điều kiện cần chốt |
|---|---|---|---|
| P1-03–04 | Đăng ký, xác minh số, khôi phục tài khoản, cấp OTP, thiết lập OTP nhân viên | `POST /auth/register`, `POST /auth/phone/verify`, `POST /auth/password/reset` | Giới hạn lần gửi và thử, hết hạn, dùng một lần và thu hồi phiên khi khôi phục. |
| P1-04–05 | Nhân sự, phiên quản trị, vai trò, phân công và ca | `GET /admin/users/{id}/sessions`, `GET /admin/employees`, `POST /admin/assignments`, `POST /admin/shifts` | Phân biệt xem phiên và được phép thu hồi. Không để quản lý chi nhánh cấp quyền tổng. |
| P1-05 | Cấu hình cửa hàng và sổ địa chỉ | `POST /admin/branches`, `PATCH /admin/branches/{id}`, `POST /me/addresses`, `PATCH /me/addresses/{id}` | Tách cập nhật giờ, vùng và phí. Kiểm tra chủ địa chỉ, không sửa bản chụp đơn cũ. |
| P1-06 | Quản trị CMS, bài và kiểm duyệt bình luận | `GET /posts`, `POST /admin/posts`, `POST /admin/posts/{id}/publish`, `PATCH /admin/comments/{id}` | Bản nháp, lịch, banner, chuyên mục, sửa, gỡ, lý do ẩn, báo cáo và phạm vi chi nhánh. |
| P1-07–08 | Danh mục, chi tiết SKU, giá, kho và duyệt kiểm kê | `GET /branches/{id}/skus/{sku}`, `POST /admin/products`, `POST /admin/stock-receipts`, `POST /admin/stock-counts/{id}/approve` | Giá đúng chi nhánh, hạn sử dụng, tách quyền lập và duyệt, kiểm tra phiên bản khi sửa. |
| P1-09–10 | Ưu đãi, ví điểm, bằng chứng, đổi chi nhánh | `GET /me/loyalty`, `GET /me/coupons`, `POST /me/points/challenge`, `POST /admin/promotions`, `POST /carts/{id}/change-branch` | Phân biệt cấp OTP với xác minh. Chỉ chuyển giỏ sau xác nhận, tính lại số tiền. |
| P1-11–12 | Phương thức thu, thử lại có kiểm soát, webhook và tra soát | `GET /payment-methods`, `POST /orders/{id}/payment-attempts`, `POST /payments/{provider}/webhook` | Webhook được nêu ở NV22 nhưng chưa có trong 38 tuyến. Kiểm tra chữ ký theo hợp đồng đối tác, tiền, mã giao dịch và trùng sự kiện. |
| P1-13 | Danh sách đơn cá nhân và điều hành đơn | `GET /me/orders`, `GET /admin/orders`, `POST /admin/orders/{id}/confirm`, `POST /admin/orders/{id}/ready` | Bổ sung các bước từ chối, bắt đầu soạn, hủy và tra lịch sử. Chỉ cho phép chuyển trạng thái hợp lệ. |
| P1-14 | Luồng web điều phối tạm | `POST /admin/deliveries/{id}/assign`, `POST /admin/deliveries/{id}/record-result`, `POST /admin/cod-batches/{id}/confirm` | Tách thao tác xác nhận hộ khỏi quyền claim của shipper. Không dùng chung khóa hoặc tài khoản. |
| P1-15 | Hỗ trợ và hậu mãi | `POST /me/support-cases`, `GET /me/returns`, `GET /admin/returns`, `POST /admin/refunds` | Phiếu, dòng hàng, số tiền còn được hoàn, người duyệt, đối soát các lần thử lại. |
| P1-16 | Báo cáo và kiểm toán | `GET /admin/reports/sales`, `GET /admin/audit-logs` | Phạm vi cửa hàng, thời gian địa phương, lọc, phân trang, che thông tin nhạy cảm và quyền xuất. |

### Các quyết định cần lưu khi bắt đầu từng phần

| Mã | Vấn đề | Giá trị để thử hoặc hướng lựa chọn | Tình trạng |
|---|---|---|---|
| Q01 | Mua trước đăng nhập | Giỏ tạm theo SKU và số lượng. Đăng nhập trước khi gửi đơn. Hỏi khách khi gộp giỏ. | Đề xuất |
| Q02 | Chính sách điểm và hạng | Dùng bộ số mẫu ở NV09 và NV10. Nếu đảo điểm khi đang giữ điểm cho đơn khác, giữ cam kết cũ và chặn đổi mới cho đến khi bù đủ. | Cần duyệt |
| Q03 | Giờ bán, phí, SLA và hủy | Giờ Việt Nam tại chi nhánh, 10 phút chờ thanh toán và 3 phút chờ người nhận giao chỉ là mốc thử. | Cần duyệt |
| Q04 | Cổng thanh toán và OTP | Chọn nhà cung cấp, phương thức, môi trường thử và cách xử lý sự cố. Ghi tên cấu hình, không ghi giá trị bí mật. | Chưa chọn |
| Q05 | Giao trước khi có app | Màn hình điều phối web có phân quyền riêng và kiểm soát chứng cứ. | Chưa duyệt giao thật |
| Q06 | Xử lý đổi trả, dữ liệu, thiết bị POS | Quy tắc từng nhóm thực phẩm, hạn lưu chứng cứ, phê duyệt hoàn, thiết bị và nhu cầu hóa đơn. | Cần duyệt |
| Q07 | Phần mở rộng xác thực | Tách session web với token app. Thêm thuộc tính phiên từ P1-04 và lịch sử refresh từ P2-01. | Thiết kế, chưa migration |

Khi chốt một quyết định, cập nhật ô tương ứng, ghi người xác nhận, ngày, thẻ bị ảnh hưởng và mã log. Nếu khác quy tắc mẫu trong phần tra cứu, nêu rõ điều khoản mới tại đây và ghi liên kết ngược trong thẻ.

### Nghiệm thu theo thời điểm có đủ kênh

Các ô dưới đây dùng để phân bổ ca thử. Kết quả thật và bằng chứng ghi vào thẻ và nhật ký. Xem [12 ca nghiệp vụ](#nv24) và [12 ca API](#api17) để biết dữ liệu, thao tác và kết quả chi tiết.

| Mốc | Ca chạy đầy đủ khi đủ điều kiện | Ca thử trước và phần phải chạy lại |
|---|---|---|
| P1 | T01–T03, T05, T07, T08, T11, A01–A02, A09. | Dùng hai trình duyệt để thử quyền sở hữu và thu hồi. Giả lập hai đơn web tranh hàng, thử COD có điều phối và lỗi Redis. Không tính các thử nghiệm này thay cho ca thật cần app hoặc POS. |
| P2 | T06, T10, A03–A08, A10, A12 trên kênh shipper có liên quan. | Kiểm tra điện thoại mất mạng, nhân viên ngừng ca và đồng bộ trạng thái từ admin. |
| P3 | Chạy lại T01–T03, T05, T07–T08, A03–A09, A12 trên app khách và web. | Đối chiếu khách đặt trên app, shipper giao, admin đối soát. Kiểm tra mở link từ ví và chuyển tài khoản. |
| P4 | T04, T09, T12, A11 và các ca điểm, kho, trả hàng, quyền liên quan. | Dùng thiết bị thật hoặc ghi rõ giới hạn của bộ giả lập trong bằng chứng. |
| P5 | Chạy lại T01–T12 và A01–A12 trên các kênh đã bật. | Ghi kết quả cho từng cổng, từng kiểu máy và khả năng phục hồi. |

### Các điều kiện để đóng Phase 1

- [ ] Có thể dựng môi trường thử từ cấu hình mẫu và chạy hai web với một API. Không yêu cầu app, máy POS hay khóa thu tiền thật.
- [ ] Admin A đăng bài và tạo mặt hàng. Khách xem được bài hợp lệ, chọn A, áp ưu đãi và chốt đúng đơn mẫu. Tồn, phí và giá của B độc lập.
- [ ] Thu hồi phiên web từ một trình duyệt khác. Không dùng được quyền cũ sau khi khóa phiên hoặc ngừng phân công.
- [ ] Chốt, hủy, giao, thu COD, trả hàng và hoàn tiền theo quyền. Kiểm tra retry, webhook sai hoặc lặp, hết hạn và tranh món cuối.
- [ ] Có bằng chứng cho ít nhất một luồng thanh toán sandbox. Nếu mới dùng giả lập, ghi `BLOCKED` ở phần tích hợp còn thiếu, có thể tiếp tục phần độc lập.
- [ ] Có kiểm tra thiết bị hẹp, trình duyệt desktop, lỗi 401/403/409/419/422/429/503, sự cố Redis, audit và báo cáo không đếm trùng.
- [ ] Có danh sách phần chưa kiểm thử, vấn đề cần chủ chuỗi duyệt và bản bàn giao. Không đánh dấu các phase 2–5 đã triển khai.

<a id="index"></a>

## 5. Tra cứu toàn bộ nội dung của hai PDF

Mã NV01–NV40 và API01–API20 bám theo số trang bản 1.0 ngày 17/12/2026. Bìa và mục lục đã chuyển thành lời giới thiệu và liên kết. Nội dung bảng, ví dụ, luồng, nghiệp vụ, các ca thử và từ điển dữ liệu nằm ngay trong file này. Dùng tiêu đề hoặc mã ổn định để tìm, không phụ thuộc số dòng.

**Ưu tiên khi có khác biệt.** Yêu cầu mới của chủ dự án và các quyết định đã xác nhận ở phần kế hoạch được áp dụng trước lịch triển khai lịch sử NV25. NV03 và các trang khác mô tả toàn bộ phạm vi đích. Đối với token, xem API10 để nhận diện phần chưa có trong mô hình gốc.

<a id="nv01"></a>

### NV01 · Chuỗi cửa hàng tiện lợi

Từ trang giới thiệu và giỏ hàng đến quầy POS, giao hàng nội bộ và quản trị chi nhánh. Nguồn `Nghiep_Vu_Chuoi_Cua_Hang_Tien_Loi.pdf`, 40 trang. Công nghệ React + Vite, React Native, Laravel, MySQL và Redis. 5 kênh sử dụng, 14 nhóm dữ liệu và 84 bảng MySQL.

Đơn mẫu trên bìa gồm 100.000 đồng tiền hàng, trừ 28.000 đồng ưu đãi và 8.000 đồng đổi điểm, cộng 10.000 đồng phí giao. Tổng cộng 74.000 đồng. [Xem phép tính đầy đủ](#nv10).

<a id="nv02"></a>

### NV02 · Mục lục nghiệp vụ

| Phần | Nội dung có thể mở trực tiếp |
| --- | --- |
| Phạm vi và kênh bán | [03 · Một chuỗi, nhiều điểm bán](#nv03) · [04 · Trang chủ, tin tức và bình luận](#nv04) · [05 · Chọn chi nhánh và tìm sản phẩm](#nv05) · [06 · Giỏ hàng và xác nhận đơn](#nv06) |
| Vòng đời giao dịch | [07 · Vòng đời đơn hàng](#nv07) · [08 · Giá theo giờ và mã giảm giá](#nv08) · [09 · Hạng thành viên và điểm thưởng](#nv09) · [10 · Một đơn từ tính giá đến trả hàng](#nv10) · [11 · Thanh toán và hoàn tiền](#nv11) · [12 · Shipper nội bộ theo chi nhánh](#nv12) |
| Vận hành chuỗi | [13 · POS và màn hình phía khách](#nv13) · [14 · Kho theo lô và hạn sử dụng](#nv14) · [15 · Đổi trả, hỗ trợ và kiểm quỹ](#nv15) · [16 · Quản trị và báo cáo](#nv16) · [17 · Ma trận quyền theo vai trò](#nv17) |
| Thiết kế kỹ thuật | [18 · Kiến trúc tổng thể](#nv18) · [19 · Frontend theo Atomic Design](#nv19) · [20 · Mô-đun Laravel và ranh giới dữ liệu](#nv20) · [21 · Repository và Service](#nv21) · [22 · Hợp đồng API dùng chung](#nv22) · [23 · Nhất quán dữ liệu và Redis](#nv23) |
| Kiểm thử và triển khai | [24 · Kịch bản nghiệm thu](#nv24) · [25 · Lộ trình triển khai và quyết định mở](#nv25) |
| ERD và từ điển dữ liệu | [26 · Đọc mô hình MySQL](#nv26) · [27–40 · 14 nhóm bảng](#erd-index) |

<a id="api01"></a>

### API01 · Kết nối API cho web và app

Đăng nhập, quản lý token và thu hồi phiên trên web bán hàng, ứng dụng khách, shipper, quản trị và POS. Nguồn `Huong_Dan_API_Web_App.pdf`, 20 trang. Web React + Vite dùng cookie phiên và CSRF. App React Native dùng Bearer và refresh token. Laravel kiểm tra phiên, phân quyền và xử lý giao dịch. Phạm vi gồm 5 kênh, 38 tuyến đề xuất và 12 ca kiểm thử tích hợp.

<a id="api02"></a>

### API02 · Mục lục hướng dẫn tích hợp

| Phần | Nội dung có thể mở trực tiếp |
| --- | --- |
| Kết nối và đăng nhập | [03 · Chọn cách kết nối cho từng kênh](#api03) · [04 · Web React và Laravel Sanctum](#api04) · [05 · React Native và cặp token](#api05) |
| Token và phiên | [06 · Hết hạn và đổi token an toàn](#api06) · [07 · Quản lý phiên trên nhiều thiết bị](#api07) · [08 · Mất điện thoại khi vẫn còn mở web](#api08) · [09 · Laravel xử lý thu hồi như thế nào?](#api09) · [10 · Bổ sung cho ERD hiện có](#api10) |
| Giao dịch và sự cố | [11 · Một cách xử lý lỗi cho cả hai nền tảng](#api11) · [12 · Từ giỏ hàng đến đơn 74.000 đồng](#api12) · [13 · Đã bấm mua nhưng mạng bị ngắt](#api13) · [14 · Shipper và POS khi có tranh chấp](#api14) · [15 · Bất cập riêng của web và app](#api15) |
| Triển khai và kiểm thử | [16 · Kết nối local và chẩn đoán lỗi](#api16) · [17 · Bộ kiểm thử trước khi tích hợp](#api17) |
| Tra cứu 38 tuyến API | [18 · Đăng nhập, phiên và danh mục](#api18) · [19 · Giỏ, đơn, giao hàng và POS](#api19) |
| Phạm vi và tài liệu tham khảo | [20 · Tài liệu tham khảo](#api20) |

[Mất điện thoại](#api08) · [Đổi token](#api06) · [Mất mạng khi mua](#api13) · [Ma trận quyền](#nv17) · [Sơ đồ hệ thống](#nv18) · [ERD](#nv26)

## 6. Đặc tả nghiệp vụ và kiến trúc

<a id="nv03"></a>

### NV03 · Một chuỗi, nhiều điểm bán

Khách có thể đọc tin, chọn cửa hàng và đặt đồ ăn trên web hoặc ứng dụng. Cửa hàng được chọn chịu trách nhiệm từ lúc nhận đơn đến lúc giao và xử lý sau bán.

#### Phạm vi sản phẩm

| Điểm tiếp xúc | Người dùng | Kết quả cần đạt |
| --- | --- | --- |
| Web công khai | Khách vãng lai, thành viên | Trang giới thiệu, bài viết, bình luận, tìm cửa hàng, giỏ và thanh toán. |
| App khách hàng | Người mua đã chọn địa chỉ hoặc cửa hàng | Xem tin, mua lại, dùng mã, xem điểm, theo dõi giao và yêu cầu hỗ trợ. |
| App giao hàng | Nhân viên giao đang trong ca | Nhận đơn đúng chi nhánh, xác nhận lấy hàng, giao và bàn giao COD. |
| POS hai màn hình | Thu ngân và khách tại quầy | Quét mã, xem giá tức thời, nhận diện thành viên và xuất biên nhận. |
| Quản trị web | Admin tổng, quản lý và nhân viên được cấp quyền | Quản lý nội dung, hàng, giá, tồn, đơn, nhân sự, quyền và báo cáo. |

#### Ranh giới của phiên bản đầu

Hệ thống phục vụ một chuỗi có nhiều chi nhánh. Mỗi đơn dùng hàng của một cửa hàng. Hồ sơ thành viên, điểm và lịch sử mua dùng chung toàn chuỗi. Mỗi SKU là một quy cách bán nguyên đơn vị, chẳng hạn một lon hoặc một hộp cơm.

Món chế biến được quản lý theo suất thành phẩm. Định mức nguyên liệu, hàng cân ký, chuyển kho liên chi nhánh, giao qua đối tác và bán POS khi mất mạng là các phần mở rộng cần thiết kế thêm.

> **Cách đọc các quyết định**
>
> Các kênh, hạng Đồng / Bạc / Vàng và công nghệ là yêu cầu đầu bài. Các ngưỡng tiền, tỷ lệ điểm, thời gian chờ, quy tắc cộng dồn và phạm vi bản đầu là đề xuất để đội sản phẩm duyệt.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P5-03](#p5-03)

<a id="nv04"></a>

### NV04 · Trang chủ, tin tức và bình luận

Landing page vừa giới thiệu chuỗi vừa dẫn khách vào đúng cửa hàng. Quản trị viên có thể thay nội dung và lịch hiển thị mà không cần phát hành lại ứng dụng.

#### Bố cục và hành động trên trang chủ

| Khối nội dung | Quy tắc hiển thị |
| --- | --- |
| Đầu trang | Logo, ô tìm sản phẩm, nút chọn chi nhánh, tài khoản, giỏ. Hiện nhãn chi nhánh đang phục vụ trong suốt quá trình mua. |
| Banner và giới thiệu | Sắp xếp theo vị trí, ngày hiệu lực và phạm vi chi nhánh. Nút mua đưa đến sản phẩm, hỏi cửa hàng nếu chưa chọn. |
| Ưu đãi và ngành hàng | Hiển thị giờ bắt đầu, giờ kết thúc, điều kiện theo hạng và giá tại cửa hàng. Hết giờ thì bỏ giá ưu đãi. |
| Tin mới và cửa hàng | Bài nổi bật, chuyên mục, trang chi tiết, địa chỉ, giờ mở cửa và liên hệ. Web và app dùng chung ID bài viết. |

#### Từ bản nháp đến khi xuất bản

**Trình tự** — Soạn nháp → Gửi duyệt → Lên lịch → Công khai → Gỡ bài

Biên tập viên nhập tiêu đề, slug duy nhất, ảnh, mô tả và nội dung. Người duyệt kiểm tra trước khi xuất bản hoặc trả lại kèm lý do. Mỗi lần sửa lưu một phiên bản. Xem trước cần quyền. Khi gỡ bài, ẩn cả liên kết trên banner và làm mới cache.

#### Kiểm duyệt bình luận

Khách chưa đăng nhập được đọc bài công khai và bình luận đã duyệt. Tài khoản hoạt động có thể gửi, trả lời một cấp, ẩn bình luận của mình và báo cáo vi phạm. Kiểm tra bài còn mở bình luận, làm sạch nội dung và giới hạn tần suất.

> **Tiêu chí nghiệm thu**
>
> Một bình luận đang chờ duyệt chỉ hiện với tác giả và người kiểm duyệt. Sau khi duyệt, cả hai kênh cùng nhìn thấy. Khi ẩn bình luận cha, ẩn nhánh trả lời và lưu người xử lý cùng lý do.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-06](#p1-06) · [P3-01](#p3-01)

<a id="nv05"></a>

### NV05 · Chọn chi nhánh và tìm sản phẩm

Giá, khả năng giao, thời gian chuẩn bị và tình trạng còn hàng phụ thuộc cửa hàng khách chọn. Web và app áp dụng cùng một quy tắc.

1. **Xác định điểm giao** — Khách nhập địa chỉ, ghim vị trí hoặc đồng ý dùng vị trí thiết bị. Nếu từ chối định vị, vẫn tìm được cửa hàng theo tên, khu vực hoặc địa chỉ.
2. **Lọc cửa hàng** — Đối chiếu trạng thái nhận đơn, lịch riêng của ngày rồi đến lịch tuần. Chọn vùng nhỏ nhất có bán kính bao phủ địa chỉ. Hiện phí, giá trị tối thiểu, thời gian dự kiến và lý do nếu không thể giao.
3. **Chọn và ghi nhớ** — Khách xác nhận chi nhánh. Hệ thống có thể gợi ý cửa hàng phù hợp gần nhất, luôn hiển thị tên và địa chỉ chi nhánh đã chọn. Tính lại điều kiện giao khi đổi địa chỉ.

#### Cấu trúc danh mục

| Nhóm hàng | Ví dụ quy cách bán | Thông tin cần hiển thị |
| --- | --- | --- |
| Đồ ăn chế biến | Cơm gà một phần, bánh mì một ổ | Giờ bán, thời gian làm, thành phần, chất gây dị ứng và lưu ý bảo quản. |
| Đồ đóng hộp | Cá hộp 155 g, thịt hộp 200 g | Thương hiệu, khối lượng, nguồn gốc, hướng dẫn và hạn dùng theo lô. |
| Nước và đồ dùng | Nước 500 ml, lốc 6 chai, khăn giấy | SKU, mã vạch, đơn vị bán, hình ảnh, giá niêm yết và giá sau giảm. |

Cho lọc theo danh mục nhiều cấp, thương hiệu, khoảng giá, ưu đãi và tình trạng còn hàng. Trang chi tiết phân biệt biến thể hết hàng với sản phẩm ngừng bán. Không tự quy đổi tồn lốc thành tồn chai khi chưa có nghiệp vụ tách lốc.

> **Ví dụ đổi chi nhánh**
>
> Giỏ tại A có hai hộp cơm và một chai nước. B chỉ còn một hộp cơm. Hiển thị số lượng có thể mua, giá mới, mã mất hiệu lực và phí giao mới. Chỉ chuyển giỏ khi khách xác nhận. Từ chối thì giữ nguyên giỏ A.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-05](#p1-05) · [P1-07](#p1-07) · [P1-10](#p1-10) · [P3-01](#p3-01)

<a id="nv06"></a>

### NV06 · Giỏ hàng và xác nhận đơn

Khách có thể xem hàng trước khi đăng nhập. Đề xuất yêu cầu xác thực số điện thoại trước khi gửi đơn giao để liên hệ, tra cứu và tích điểm.

#### Luồng mua hàng dùng chung cho web và app

1. **Cập nhật giỏ** — Thêm SKU, tăng giảm số lượng, nhập ghi chú chế biến hoặc xóa món. Khi đăng nhập, hỏi cách gộp giỏ nếu khác cửa hàng. Sửa từ hai thiết bị phải kiểm tra phiên bản giỏ.
2. **Nhận báo giá** — Chọn địa chỉ, kiểm tra giờ phục vụ và giá trị tối thiểu trên tiền hàng sau ưu đãi, trước đổi điểm. Hiển thị riêng tiền hàng, mã, điểm, phí giao, phí được giảm, tổng phải trả và giờ dự kiến.
3. **Chốt đơn** — Gửi phiên bản giỏ, báo giá, phương thức thu và khóa chống lặp. Máy chủ tính lại. Nếu giá, phí hoặc số lượng thay đổi, trả chi tiết chênh lệch để khách xác nhận lần nữa.
4. **Giữ nguồn lực** — Trong một giao dịch MySQL, tạo đơn và dòng hàng, lưu địa chỉ, giữ lô, hạn mức ưu đãi và điểm. Đánh dấu giỏ đã chuyển thành đơn. Chỉ liên hệ cổng sau khi dữ liệu đã được ghi.
5. **Theo dõi** — Hiện mã đơn, tình trạng thu tiền, mốc chuẩn bị và giao, cách liên hệ. Gửi thông báo khi cửa hàng xác nhận, shipper lấy hàng, giao xong hoặc có vấn đề.

#### Các nhánh cần có trên giao diện

| Tình huống | Xử lý |
| --- | --- |
| Không còn đủ hàng | Trả danh sách món bị ảnh hưởng và lượng mua tối đa. Không thay món, chuyển chi nhánh hay giảm số lượng khi chưa có đồng ý. |
| Mất kết nối sau khi đặt | Tra cứu theo khóa yêu cầu ban đầu. Nếu đã tạo đơn, mở lại đơn đó và tiếp tục thanh toán. |
| Mua lại đơn cũ | Tạo giỏ mới. Kiểm tra lại từng SKU, giá và phí theo cửa hàng hiện tại. Đơn cũ giữ nguyên bản chụp. |

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-10](#p1-10) · [P1-11](#p1-11) · [P3-02](#p3-02)

<a id="nv07"></a>

### NV07 · Vòng đời đơn hàng

Mã đơn gắn ba tiến trình riêng gồm thực hiện đơn, thanh toán và giao hàng. Lịch sử chuyển trạng thái ghi thời điểm, người thực hiện và lý do.

#### Các chuyển trạng thái chính của đơn giao

| Trạng thái hiện tại | Điều kiện chuyển | Kết quả |
| --- | --- | --- |
| PENDING_PAYMENT | Cổng xác nhận đúng đơn, đủ tiền và còn giữ hàng. | Sang PLACED. Hết hạn thì sang CANCELLED và trả tài nguyên. |
| PLACED | Đơn COD hoặc trả trước đã xác minh, chờ cửa hàng. | Nhân viên nhận thành CONFIRMED hoặc từ chối có lý do. |
| CONFIRMED | Nhân viên bắt đầu lấy hàng, bếp nhận món. | Sang PREPARING. Khách cần liên hệ cửa hàng nếu muốn hủy. |
| PREPARING | Soạn đúng quy cách, số lượng và lô. Hoàn tất đóng gói. | Sang READY. Phát một nhiệm vụ cho shipper đúng chi nhánh. |
| READY | Người nhận nhiệm vụ xác minh mã bàn giao tại quầy. | Xuất kho một lần và chuyển OUT_FOR_DELIVERY. |
| OUT_FOR_DELIVERY | Có bằng chứng giao và đã thu đủ, hoặc phát sinh sự cố. | Sang COMPLETED hoặc DELIVERY_EXCEPTION. |
| DELIVERY_EXCEPTION | Quản lý quyết định giao lại hoặc nhận hàng về. | Giao lại giữ nguyên lần xuất kho. Chỉ hủy sau khi xác nhận hàng về và cách xử lý. |

#### Ai được hủy và khi nào?

Khách tự hủy đơn giao ở PENDING_PAYMENT hoặc PLACED. Sau khi cửa hàng xác nhận, khách gửi yêu cầu cho quản lý. Trước lúc xuất kho, giải phóng số giữ và ghi hao hụt riêng nếu món đã làm phải hủy. Đơn đã thu tiền phát sinh yêu cầu hoàn.

Đơn tại quầy đi thẳng tới COMPLETED khi đã thu đủ và xuất hàng, có thể chờ ở PENDING_PAYMENT nếu dùng QR. Sau hoàn tất, dùng phiếu trả hàng để lưu vết. Trạng thái hoàn tiền thuộc nghiệp vụ thanh toán.

> **Điều kiện bất biến**
>
> Cửa hàng nhận đơn và khách hủy cùng lúc phải khóa cùng bản ghi đơn. Lệnh tới sau đọc trạng thái mới và trả kết quả hiện tại nếu chuyển trạng thái không còn hợp lệ.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-11](#p1-11) · [P1-13](#p1-13) · [P1-14](#p1-14)

<a id="nv08"></a>

### NV08 · Giá theo giờ và mã giảm giá

Dùng chung một dịch vụ tính giá cho mọi kênh. Mỗi khoản giảm có nguồn gốc, điều kiện áp dụng và số tiền phân bổ để truy ngược khi đổi trả.

#### Thứ tự tính được đề xuất

1. **Chọn giá cơ sở** — Lấy giá SKU tại chi nhánh. Kiểm tra thời gian máy chủ theo giờ cửa hàng, thứ trong tuần, kênh, SKU, hạng và giới hạn mỗi người. Khoảng giờ gồm đầu và loại cuối, ví dụ 11:00 đến trước 13:00.
2. **Áp dụng giảm theo dòng** — Chọn một ưu đãi tự động tốt nhất cho mỗi SKU. Nếu mức giảm bằng nhau, ưu tiên priority lớn hơn, sau đó ID nhỏ hơn. Giới hạn phần được giảm theo số lượng và mức trần.
3. **Xét mã của khách** — Mỗi đơn nhận tối đa một mã nhập tay. Xét giá trị tối thiểu trên dòng đủ điều kiện sau giảm tự động. Nếu không cho cộng dồn, so hai phương án trên cùng giỏ, báo khách nếu mã không có lợi.
4. **Trừ điểm và tính giao hàng** — Trừ điểm trong giới hạn, không trừ vào phí. Áp một ưu đãi giao hàng hợp lệ, không vượt phí gốc. Hiển thị tổng cuối và lý do khi mã bị từ chối.

#### Phân bổ và làm tròn

Tính bằng VND nguyên. Với tỷ lệ, 1.000 điểm cơ bản (bps) tương ứng 10%. Giảm phần trăm làm tròn xuống sau khi áp trần. Phân bổ mã theo tỷ trọng giá trị còn lại của từng dòng đủ điều kiện. Các đồng dư được chia theo phần lẻ giảm dần, hòa thì theo ID dòng.

```text
tiền hàng thuần = tổng niêm yết - giảm trên hàng - giá trị điểm
phải trả = tiền hàng thuần + phí giao gốc - giảm phí giao
```

> **Ràng buộc hạn mức**
>
> Giữ hạn mức cùng giao dịch đặt hàng. Khóa chương trình và mã theo thứ tự ID, đếm cả lượt đang giữ và đã dùng. Khi hủy trước hoàn tất thì trả lượt. Đơn hoàn tất rồi trả hàng không tự cấp lại mã.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-09](#p1-09) · [P1-10](#p1-10)

<a id="nv09"></a>

### NV09 · Hạng thành viên và điểm thưởng

CRM quản lý quyền lợi theo hồ sơ khách toàn chuỗi. Mức dưới đây là bộ số liệu minh họa để lập trình và kiểm thử, cần phê duyệt trước khi kinh doanh.

#### Chính sách mẫu theo chi tiêu trong 365 ngày gần nhất

| Hạng | Chi tiêu hợp lệ | Tích điểm | Quyền lợi mẫu |
| --- | --- | --- | --- |
| Đồng | Từ 0 đến dưới 3 triệu đồng | 1% | Tích điểm từ đơn đầu tiên, nhận mã chào mừng một lần. |
| Bạc | Từ 3 đến dưới 10 triệu đồng | 2% | Mã giảm 10% nhóm món trưa, tối đa 20.000 đồng, một lần mỗi tháng. |
| Vàng | Từ 10 triệu đồng | 3% | Mã giảm 15%, tối đa 30.000 đồng và hai lượt hỗ trợ phí giao mỗi tháng. |

#### Quy tắc tích, giữ và đổi

Quy đổi mẫu 1 điểm = 500 đồng. Điểm cộng bằng phần nguyên của tiền hàng thuần nhân tỷ lệ hạng rồi chia 500. Loại phí giao, phần đã giảm, giá trị điểm đổi và hàng đã trả. Dùng hạng lúc chốt đơn để tính điểm cho đơn đó. Khi giữ điểm, khóa dòng dữ liệu điểm và tính số khả dụng bằng số dư trừ số đang giữ, tối thiểu bằng 0.

Khi đổi, xác thực chủ tài khoản bằng OTP hoặc xác nhận trên app. Điểm dùng tối đa bằng 20% giá trị hàng sau ưu đãi, làm tròn xuống theo đơn vị điểm và không vượt số khả dụng. Giữ điểm đến khi đơn hoàn tất hoặc bị hủy. Đề xuất điểm chưa hết hạn trong bản đầu.

Khi hoàn tất, ghi bút toán trừ điểm đã giữ và cộng điểm mới đúng một lần. Đánh giá lại hạng sau đơn, sau trả hàng và trong tác vụ đêm. Đơn đưa khách vượt ngưỡng sẽ có hiệu lực hạng mới từ lần mua sau.

> **Khách đọc số điện thoại ở POS**
>
> Thu ngân chỉ thấy tên rút gọn, số đã che và hạng để khách xác nhận. Số điện thoại đủ để ghi nhận tích điểm cho hồ sơ đã xác minh. Muốn tiêu điểm phải có bước xác thực bổ sung. Khách từ chối vẫn mua được.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-09](#p1-09) · [P1-15](#p1-15)

<a id="nv10"></a>

### NV10 · Một đơn từ tính giá đến trả hàng

Ví dụ lúc 11:45 tại chi nhánh A. Khách hạng Bạc đặt hai phần cơm và hai chai nước. Chương trình giờ trưa cho cộng dồn với mã và ưu đãi giao hàng.

#### Bảng tính minh họa · Đơn vị VND

| Thành phần | Phép tính | Số tiền |
| --- | --- | --- |
| Giá niêm yết | 2 × 40.000 + 2 × 10.000 | 100.000 |
| Giảm theo giờ | 25% × 80.000 tiền cơm | −20.000 |
| Mã Bạc 10% | 10% × 80.000, chưa chạm trần | −8.000 |
| Đổi 16 điểm | 16 × 500, dưới trần 14.400 | −8.000 |
| Phí giao sau hỗ trợ | 15.000 − 5.000 | +10.000 |
| Khách phải trả | 64.000 tiền hàng + 10.000 phí | 74.000 |

#### Chia khoản giảm về từng dòng

| Dòng hàng | Sau giờ vàng | Mã Bạc | Đổi điểm | Thực trả |
| --- | --- | --- | --- | --- |
| Cơm × 2 | 60.000 | 6.000 | 6.000 | 48.000 |
| Nước × 2 | 20.000 | 2.000 | 2.000 | 16.000 |
| Tổng | 80.000 | 8.000 | 8.000 | 64.000 |

Khi giao thành công và thu đủ 74.000 đồng, hệ thống trừ 16 điểm đã giữ, cộng 2 điểm mới theo phần nguyên của 64.000 × 2% / 500. Chi tiêu xét hạng tăng 64.000 đồng.

> **Giả sử được duyệt trả một phần cơm**
>
> Hoàn 24.000 đồng theo giá thực trả, trả lại 6 điểm đã dùng và giữ nguyên phí giao. Tiền hàng còn 40.000 đồng nên quyền tích chỉ còn 1 điểm. Ghi giảm 1 điểm thưởng và giảm chi tiêu xét hạng 24.000 đồng. Không tính lại giá theo giờ hiện tại.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-09](#p1-09) · [P1-15](#p1-15) · [P3-02](#p3-02)

<a id="nv11"></a>

### NV11 · Thanh toán và hoàn tiền

Mỗi đơn có thể thử thanh toán nhiều lần. Chỉ một khoản thu hợp lệ được dùng để chốt đơn. Khoản thu dư hoặc đến muộn phải được theo dõi riêng.

#### Ma trận phương thức dự kiến

| Phương thức | Kênh | Điều kiện ghi nhận |
| --- | --- | --- |
| Tiền mặt tại quầy | POS | Nhập số khách đưa, tính tiền thừa, ghi tiền thực nhận vào đúng ca. |
| Thu hộ khi giao (COD) | Web, app | Shipper thu đúng số còn phải thu. Tách tiền đã thu khách khỏi tiền đã nộp quầy. |
| Chuyển khoản, QR động | Web, app, POS | Sinh mã theo từng lần thử, kiểm tra mã tham chiếu, số tiền, tiền tệ và xác nhận từ hệ thống thu. |
| Ví điện tử | Web, app, POS nếu hỗ trợ | Có thể tích hợp MoMo, ZaloPay qua bộ kết nối riêng. Quay lại app để xem trạng thái do máy chủ xác nhận. |
| ATM nội địa, thẻ quốc tế | Web, app, máy thẻ tại quầy | Dùng trang thanh toán của đối tác hoặc thiết bị tại quầy. Lưu mã giao dịch, không lưu mã bảo mật thẻ. |

#### Từ lần thử đến đối soát

Mở payment ở PENDING với mã tham chiếu duy nhất. Xác minh thông báo từ cổng trước khi đổi sang PAID, FAILED hoặc EXPIRED. Trang chuyển hướng chỉ kích hoạt truy vấn lại. Khi chưa rõ kết quả, báo “Đang kiểm tra” và tra cứu giao dịch cũ trước khi cho trả lại.

Đối soát theo nhà cung cấp và kỳ. Ghép từng khoản thu, hoàn, phí và mã tham chiếu. Đưa giao dịch thiếu, trùng, sai số tiền hoặc chưa xác định vào hàng chờ kiểm tra. Không thay đổi trạng thái đơn chỉ vì chênh lệch báo cáo.

> **Hoàn một phần hoặc toàn bộ**
>
> Khóa khoản thu, trừ cả phần đã hoàn và đang chờ hoàn khỏi hạn mức. Lập yêu cầu hoàn có mã riêng, theo dõi PENDING, SUCCEEDED hoặc FAILED. Nếu thất bại, đối chiếu trước khi thử lại. Nhà cung cấp, phí và kênh cụ thể cần được chuỗi lựa chọn.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-12](#p1-12) · [P3-02](#p3-02) · [P4-02](#p4-02) · [P5-01](#p5-01)

<a id="nv12"></a>

### NV12 · Shipper nội bộ theo chi nhánh

Nhân viên chỉ nhận nhiệm vụ của chi nhánh đang vào ca. Khách có thể theo dõi các mốc giao ngay trên web và ứng dụng.

1. **Vào ca** — Kiểm tra hồ sơ còn hoạt động, phân công, quyền giao, giờ ca và trạng thái sẵn sàng. Danh sách chờ chỉ hiện mã, khu vực, quãng đường ước tính và khoản COD.
2. **Nhận đơn** — Khi cửa hàng đóng gói xong, tạo một nhiệm vụ OFFERED. Nhân viên bấm nhận. Máy chủ cập nhật có điều kiện theo phiên bản, chi nhánh và ca. Chỉ người thắng chuyển được sang ACCEPTED.
3. **Lấy hàng** — Mở địa chỉ chi tiết cho người đã nhận, kiểm tra mã đơn, số túi và niêm phong. Quầy xác nhận giao hàng cho shipper. Chuyển PICKED_UP và xuất lô tương ứng một lần.
4. **Giao cho khách** — App hiển thị khoản phải thu chính xác, bằng 0 nếu đã trả trước. Xác nhận giao qua mã dùng một lần hoặc bằng chứng đã được duyệt. Với COD, ghi nhận tiền và hoàn tất đơn trong cùng giao dịch.
5. **Bàn giao tiền** — Tổng hợp các khoản COD chưa nộp theo ca. Quầy kiểm đếm, xác nhận số thực nhận và ghi chênh lệch. Chỉ đóng lô nộp sau khi đã khớp hoặc có xử lý được duyệt.

#### Xử lý khi quá trình giao bị gián đoạn

| Sự cố | Hành động |
| --- | --- |
| Chưa ai nhận | Sau 3 phút theo cấu hình mẫu, báo quản lý để điều phối nhân viên khác trong cùng chi nhánh. Không tự đẩy sang cửa hàng khác. |
| Trả nhiệm vụ | Trước khi lấy hàng, ghi lý do, kết thúc lượt cũ và mở lại nhiệm vụ. Sau khi lấy hàng, quản lý phải xác nhận bàn giao vật lý. |
| Không liên lạc được | Ghi thời điểm, lý do và chuyển EXCEPTION. Có thể hẹn giao lại hoặc chuyển RETURNING rồi RETURNED. Kiểm tra hàng thực nhận trước khi nhập lại hoặc hủy. |

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-13](#p1-13) · [P1-14](#p1-14) · [P2-02](#p2-02) · [P2-03](#p2-03) · [P3-03](#p3-03)

<a id="nv13"></a>

### NV13 · POS và màn hình phía khách

Quầy thu ngân và màn hình khách dùng cùng mã máy, mã giỏ và phiên bản dữ liệu. Khách nhìn thấy từng món ngay khi thu ngân quét.

#### Trình tự một giao dịch tại quầy

1. **Mở ca máy** — Thu ngân đăng nhập đúng cửa hàng, khai tiền đầu ca và ghép màn hình khách bằng mã tạm thời. Khóa bản ghi máy khi mở để tránh hai ca hoạt động đồng thời.
2. **Quét sản phẩm** — Đọc mã vạch dưới dạng chuỗi. Gộp mã trùng bằng tăng số lượng, báo khi mã lạ, hết hạn hoặc ngừng bán. Sửa số lượng, bỏ món và tính lại giá trên cả hai màn hình.
3. **Nhận diện khách** — Tra số điện thoại đã chuẩn hóa, cho khách xác nhận tên che bớt. Có thể bỏ qua, đăng ký có xác thực hoặc quét mã thành viên. Nhập voucher và xác thực khi dùng điểm.
4. **Thu tiền và hoàn tất** — Tiền mặt tính lại tiền thừa. QR hoặc thẻ phải có kết quả xác nhận. Khi đủ tiền, ghi đơn, xuất lô, ghi sổ quỹ nếu là tiền mặt, chốt điểm và tạo biên nhận duy nhất.
5. **Kết thúc** — In hoặc gửi biên nhận. In lỗi được in lại từ bản chụp mà không thu tiền lần hai. Xóa thông tin khách trên màn hình, sau đó mở giỏ mới.

#### Nội dung hiển thị theo từng thời điểm

| Mốc | Màn hình thu ngân | Màn hình khách |
| --- | --- | --- |
| Đang quét | Mã, giá, tồn, số lượng, nút sửa | Dòng vừa quét, đơn giá, số lượng, giảm giá, tạm tính. |
| Thanh toán | Phương thức, khách đưa, còn thiếu | Tổng cuối, mã QR nếu có, trạng thái, tiền thừa, điểm dự kiến. |
| Mất kết nối | Tạm dừng chốt đơn, tải lại phiên | Báo đang kết nối lại, đồng bộ bản mới nhất và loại sự kiện cũ. |

> **Giới hạn phiên hiển thị**
>
> Màn hình phụ chỉ đọc dữ liệu giỏ của máy đã ghép. Không hiển thị số điện thoại đầy đủ, địa chỉ, ghi chú nội bộ, giá vốn hoặc quyền thu ngân. Khi đóng ca, thu hồi phiên ghép.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P4-01](#p4-01) · [P4-02](#p4-02)

<a id="nv14"></a>

### NV14 · Kho theo lô và hạn sử dụng

Web, app khách và POS dùng cùng nguồn tồn tại chi nhánh. Với thực phẩm, lô gần hết hạn được ưu tiên xuất trước nếu vẫn đủ thời gian sử dụng khi giao.

```text
tồn bán được = max(0, tổng (tồn thực - đã giữ) của lô hợp lệ
                  - tồn an toàn của SKU tại cửa hàng)
```

#### Từ lúc nhận hàng đến khi xuất kho

| Tác vụ | Dữ liệu và quy tắc |
| --- | --- |
| Nhập hàng | Chọn nhà cung cấp, phiếu, SKU, số lô, giá vốn, số lượng và hạn. Món chế biến nhập theo mẻ. SKU bắt buộc theo hạn phải có ngày giờ hết hạn. |
| Kiểm tra lô | Chỉ dùng lô được phép bán, đủ thời gian còn lại đến lúc dự kiến giao cộng biên an toàn. Loại lô cách ly, hỏng và hết hạn. Lô không theo hạn xếp cuối. |
| Giữ chỗ | Khóa dòng branch_skus rồi các lô theo thứ tự thống nhất. Chọn lô theo FEFO, chia một dòng đơn qua nhiều lô nếu cần. Thiếu một món thì hủy toàn bộ lần giữ. |
| Bán hoặc hủy | Khi xuất, giảm đồng thời tồn thực và số giữ, ghi sổ âm. Hủy trước xuất chỉ giải phóng số giữ. Khi trả sau xuất, chỉ ghi tăng nếu hàng đạt yêu cầu. |
| Kiểm kê | Chụp tồn sổ, đếm theo lô, ghi lý do lệch. Kiểm tra giao dịch xen giữa trước khi duyệt. Người duyệt khác người lập. Điều chỉnh bằng bút toán mới. |

#### Trường hợp còn đúng một sản phẩm

Lô có 1 hộp, chưa giữ, tồn an toàn bằng 0. Đơn app giữ thành công trước, thu ngân chốt sau sẽ nhận kết quả hết hàng. Nếu đơn app hết hạn trước khi thu, tác vụ giải phóng trả lại 1 hộp. Thu ngân tải lại giỏ để tiếp tục.

> **Khi lô đã giữ không còn đủ hạn**
>
> Kiểm tra lại trước bàn giao. Thử chuyển sang lô khác cùng SKU và cùng cửa hàng trong một giao dịch. Nếu không đủ, báo cửa hàng để xin khách hủy hoặc đặt lại. Không giao thực phẩm từ lô đã bị chặn.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-08](#p1-08) · [P4-02](#p4-02)

<a id="nv15"></a>

### NV15 · Đổi trả, hỗ trợ và kiểm quỹ

Mọi điều chỉnh sau bán phải truy được đơn gốc, dòng hàng, khoản thu, người duyệt và trạng thái xử lý thực tế.

#### Quy trình trả hàng

**Trình tự** — Tạo phiếu → Kiểm tra → Phê duyệt → Hoàn tiền → Đóng phiếu

Khách gửi yêu cầu từ lịch sử mua hoặc nhân viên tra mã biên nhận. Chọn dòng, số lượng, lý do và bằng chứng nếu cần. Phiếu hỗ trợ gắn với đơn và người phụ trách. Quản lý xem lịch sử để tránh duyệt vượt số đã mua trừ số đã trả hoặc đang chờ.

Mỗi đơn vị được trả theo phần tiền thực trả trên dòng, có trừ ưu đãi và điểm. Nếu phép chia có dư, tính theo chênh lệch lũy kế trước và sau lần trả để lần cuối khớp tổng. Hoàn toàn bộ do cửa hàng không giao được có thể bao gồm phí giao đã thu.

| Đối tượng | Cách ghi nhận |
| --- | --- |
| Hàng vật lý | Đối chiếu phân bổ lô đã xuất. Hàng nguyên vẹn được duyệt mới nhập lại. Hàng cần cách ly hoặc tiêu hủy không làm tăng tồn bán được. Không trừ kho lần hai. |
| Điểm và hạng | Trả lại phần điểm đã dùng, tính lại điểm được hưởng trên giá trị còn lại, ghi bút toán đảo. Nếu đảo điểm khiến số dư thấp hơn điểm đang giữ, giữ cam kết cũ, khóa lượt đổi mới và bù nợ từ lần tích sau. |
| Tiền và lịch sử | Chờ xác nhận hoàn từ đơn vị thu hoặc chứng từ chi tiền. Ghi riêng khoản hoàn thất bại và báo người phụ trách. Đơn gốc giữ nguyên dữ liệu lúc bán. |

#### Kiểm quỹ cuối ca

```text
tiền kỳ vọng = đầu ca + bán tiền mặt + COD nộp vào máy
              + nộp bổ sung - chi hoàn tiền mặt - rút quỹ
chênh lệch   = tiền đếm thực tế - tiền kỳ vọng
```

> **Ví dụ cuối ca**
>
> Đầu ca 500.000, bán tiền mặt 1.200.000, nhận COD 300.000 và chi hoàn 50.000 đồng. Tiền kỳ vọng 1.950.000 đồng. Nếu đếm được 1.940.000, ghi thiếu 10.000 và chuyển quản lý duyệt. Không cộng doanh số QR vào két.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-15](#p1-15) · [P2-03](#p2-03) · [P3-03](#p3-03) · [P4-02](#p4-02) · [P4-03](#p4-03)

<a id="nv16"></a>

### NV16 · Quản trị và báo cáo

Admin tổng đặt chuẩn chung cho chuỗi. Quản lý chi nhánh vận hành cửa hàng trong phạm vi được giao và chỉ thay đổi các cấu hình được ủy quyền.

#### Chức năng quản trị

| Màn hình | Admin tổng | Quản lý chi nhánh |
| --- | --- | --- |
| Cửa hàng | Tạo chi nhánh, cấu hình vùng, phí, giờ mở cửa và kênh bán. | Cập nhật lịch đặc biệt, tạm ngưng nhận đơn, xem năng lực trong ca. |
| Sản phẩm và giá | Quản lý cây ngành hàng, SKU, mã vạch, thương hiệu và giá. | Bật tắt bán tại cửa hàng, đề nghị sửa giá. Chỉ sửa trực tiếp khi được cấp quyền. |
| Tin và ưu đãi | Duyệt nội dung, đặt lịch, phân bổ chiến dịch, cấu hình hạng. | Soạn tin chi nhánh, xem chương trình áp dụng và hiệu quả tại cửa hàng. |
| Nhân viên | Quản lý danh tính, bộ quyền, phân công liên chi nhánh và khóa tài khoản. | Xếp ca, gán vai trò được phép và thu hồi quyền tại cửa hàng. |
| Đơn và tiền | Xem toàn chuỗi, cấu hình phương thức thu và xử lý đối soát. | Điều phối đơn, duyệt trả, xác nhận COD và kiểm tra lệch quỹ. |

#### Chỉ số cần chốt công thức

Lọc theo ngày kinh doanh địa phương, chi nhánh, kênh, SKU, hạng và phương thức thu. Số đơn hoàn tất lấy theo completed_at. Doanh số hàng thuần lấy tổng net_vnd trừ tiền hàng đã hoàn thành công trong kỳ. Theo dõi phí giao và hỗ trợ phí riêng.

Tỷ lệ giao thành công bằng số nhiệm vụ giao thành công chia số nhiệm vụ đã kết thúc, loại nhiệm vụ còn mở. Thời gian soạn từ lúc xác nhận đến READY. Theo dõi thêm số đơn bị hủy theo lý do, khoản COD chưa nộp, lượng hàng cận hạn và hao hụt.

> **Tránh đếm trùng**
>
> Gộp chi tiết theo từng đơn trước khi nối dữ liệu dòng hàng, thanh toán và ưu đãi. Một đơn có ba dòng hàng, hai lần thử trả tiền và một lần thu thành công chỉ được tính là một đơn bán.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-05](#p1-05) · [P1-13](#p1-13) · [P1-16](#p1-16) · [P4-03](#p4-03) · [P5-02](#p5-02)

<a id="nv17"></a>

### NV17 · Ma trận quyền theo vai trò

Quyền được xét theo thao tác, chi nhánh, ca làm việc và bản ghi cụ thể. Các ô dưới đây là cấu hình khởi điểm cho quản trị viên.

#### Phân quyền đề xuất

| Thao tác | Tổng | QL CN | Thu ngân | Kho | Soạn | Giao |
| --- | --- | --- | --- | --- | --- | --- |
| Tạo chi nhánh, quyền tổng | D | – | – | – | – | – |
| Gán quyền tại cửa hàng | D | D\* | – | – | – | – |
| Duyệt tin, quản lý hạng | D | X | – | – | – | – |
| Soạn tin chi nhánh | L | L | – | – | – | – |
| Chỉnh giá và chiến dịch | D | X\* | X | X | X | – |
| Nhập lô, lập kiểm kê | X | L | – | L | X | – |
| Duyệt điều chỉnh tồn | D | D | – | – | – | – |
| Mở ca, bán tại POS | X | X | L | – | – | – |
| Tiếp nhận, soạn đơn | X | L | – | X | L | – |
| Phân công giao lại | X | D | – | – | – | – |
| Nhận và giao nhiệm vụ | – | X | – | – | – | L\* |
| Lập yêu cầu hoàn | L | L | L | – | – | – |
| Duyệt hoàn, lệch quỹ | D | D\* | – | – | – | – |
| Nộp / nhận tiền COD | X | D | L | – | – | L |
| Xem báo cáo doanh thu | X | X | X\* | – | – | – |

X là xem, L là thực hiện, D là quản trị hoặc duyệt, dấu gạch là không cấp. Dấu * giới hạn theo danh sách vai trò được phép gán, ủy quyền giá, nhiệm vụ của mình, hạn mức duyệt hoặc báo cáo của chính ca máy.

#### Rào chắn khi cấp quyền

Tách vai trò biên tập và kiểm duyệt CMS, chăm sóc khách hàng và đối soát nếu có nhân sự chuyên trách. Khách chỉ truy cập hồ sơ và đơn của mình. Người lập phiếu không tự duyệt. Nhân viên kiêm nhiệm chỉ dùng các quyền trong chi nhánh đang chọn, không cộng dồn quyền từ nơi khác.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-03](#p1-03) · [P1-05](#p1-05) · [P1-13](#p1-13)

<a id="nv18"></a>

### NV18 · Kiến trúc tổng thể

Đề xuất một ứng dụng Laravel chia theo mô-đun, dùng chung MySQL. Một nhóm nhỏ có thể triển khai API, worker và lịch chạy từ cùng mã nguồn, giữ giao dịch bán hàng trong một cơ sở dữ liệu.

```mermaid
flowchart TB
    W["React + Vite · Web, quản trị, POS"]
    C["React Native · Ứng dụng khách hàng"]
    S["React Native · Ứng dụng shipper"]
    B["Laravel API · Policy → Service → Repository"]
    M[("MySQL")]
    R[("Redis")]
    Q["Worker và Scheduler"]
    I["Cổng thanh toán, thông báo và kho tệp"]
    W --> B
    C --> B
    S --> B
    B --> M
    B --> R
    B --> Q
    Q --> I
    B --> I
```

Hai ứng dụng di động và các giao diện web truy cập Laravel. Policy kiểm tra quyền, Service xử lý nghiệp vụ, Repository làm việc với dữ liệu. Các mô-đun gồm CMS, CRM, Admin, Employee, Customer, User, bán hàng, kho và giao nhận. MySQL lưu giao dịch và nhật ký. Redis phục vụ cache, hàng đợi. Worker và Scheduler xử lý outbox, lịch chạy, cổng thanh toán, thông báo và kho lưu tệp.

#### Trách nhiệm của từng thành phần

| Thành phần | Phạm vi |
| --- | --- |
| React + Vite | Tách điểm vào cho web bán hàng, quản trị và POS. Màn hình khách chạy ở chế độ chỉ đọc. Các ứng dụng dùng chung thư viện giao diện và kiểu dữ liệu. |
| React Native | Hai ứng dụng riêng cho khách và shipper. Chia sẻ mã gọi API và định dạng giá. Tách phiên đăng nhập, thông báo và quyền thiết bị. |
| Laravel API | Xử lý quyền, quy tắc bán, chuyển trạng thái và giao dịch. Webhook vào bộ kết nối thanh toán. Worker đồng bộ sự kiện và gửi thông báo. |
| MySQL và Redis | MySQL lưu đơn, kho, tiền, điểm và lịch sử. Redis tăng tốc truy vấn đọc, giới hạn tần suất, làm hàng đợi và phát cập nhật gần thời gian thực. |

> **Phương án triển khai ban đầu**
>
> Có thể bắt đầu trên một VPS với Nginx, PHP-FPM, worker, scheduler, MySQL và Redis. Lưu ảnh và bằng chứng ngoài thư mục công khai, sao lưu sang nơi độc lập. Chỉ tách dịch vụ khi đo được nhu cầu về tải hoặc vận hành.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-01](#p1-01) · [P1-02](#p1-02)

<a id="nv19"></a>

### NV19 · Frontend theo Atomic Design

Dùng Atomic Design để tổ chức thành phần giao diện. Luồng đặt hàng, trạng thái dữ liệu và quyền truy cập được tổ chức theo tính năng của từng ứng dụng.

| Cấp độ | Ví dụ thành phần | Trách nhiệm |
| --- | --- | --- |
| Atoms | Button, Text, Price, Badge, Input | Kiểu chữ, trạng thái lỗi, kích thước, định dạng giá và khả năng thao tác bằng bàn phím. |
| Molecules | SearchBox, QuantityPicker, CouponField | Kết hợp một số thành phần nhỏ để nhập liệu, báo lỗi và phát sự kiện. |
| Organisms | ProductGrid, CartSummary, ScannerPanel, DeliveryCard | Hiển thị một vùng chức năng hoàn chỉnh trên màn hình. |
| Templates | StoreLayout, CheckoutLayout, PosLayout | Tổ chức vị trí thanh điều hướng, vùng nội dung, giỏ và khung tổng tiền. |
| Pages | Home, BranchPicker, Checkout, OrderTracking, DriverJobs | Kết nối dữ liệu theo tuyến, xử lý tải, lỗi, hết hàng, hết phiên và chuyển trang. |

#### Cấu trúc mã đề xuất

```text
apps/store-web      apps/admin-web       apps/pos-web
apps/customer-app   apps/driver-app
packages/tokens     packages/api-client  packages/contracts
packages/ui-web     packages/ui-native   packages/formatters

src/ui/{atoms,molecules,organisms,templates}
src/features/{cms,catalog,cart,checkout,loyalty,delivery}
src/pages           src/navigation       src/services
```

#### Quy tắc phối hợp giữa các màn hình

Chia sẻ token màu, khoảng cách, kiểu dữ liệu và định dạng VND. Web dùng phần tử DOM, app dùng thành phần native. Mỗi truy vấn giỏ hoặc giá phải gắn đúng cửa hàng. Khi đổi chi nhánh, hủy yêu cầu cũ và bỏ kết quả về trễ.

> **Ví dụ tại POS**
>
> ScannerPanel phát sự kiện quét. Tính năng giỏ gửi mã vạch và phiên bản tới API. CartSummary và màn hình khách nhận cùng kết quả đã tính. Khi nối lại, lấy bản chụp mới trước khi nhận các thay đổi tiếp theo.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-01](#p1-01) · [P1-02](#p1-02)

<a id="nv20"></a>

### NV20 · Mô-đun Laravel và ranh giới dữ liệu

Tài liệu hiểu “CMR” trong yêu cầu là CRM, tức quản lý quan hệ khách hàng. User, Customer và Employee có trách nhiệm riêng, dù cùng dùng một danh tính đăng nhập.

| Mô-đun | Nghiệp vụ sở hữu | Ví dụ điểm vào |
| --- | --- | --- |
| User | Đăng nhập, xác minh, phiên, thiết bị, thu hồi truy cập. | AuthService, SessionRepository |
| Customer | Hồ sơ, sổ địa chỉ, cửa hàng thường mua, lịch sử của chính khách. | CustomerService, AddressRepository |
| Employee | Hồ sơ nhân sự, phân công chi nhánh, mở ca và tình trạng nhận việc. | ShiftService, AssignmentRepository |
| Admin | Quản trị chi nhánh, vai trò, ủy quyền, kiểm tra phạm vi và nhật ký. | RoleGrantService, BranchPolicy |
| CMS | Bài, banner, phiên bản, lịch xuất bản, bình luận và kiểm duyệt. | PostService, CommentRepository |
| CRM | Hạng, điểm, đồng ý tiếp thị, chăm sóc và quyền lợi cá nhân. | LoyaltyService, PointEntryRepository |
| Catalog, Inventory | Danh mục, SKU, giá, mã quét, tồn theo lô, giữ hàng, xuất và kiểm kê. | StockService, LotRepository |
| Promotion, Sales | Giỏ, báo giá, hạn mức, đơn, phân bổ giảm và phiếu trả. | PricingService, CheckoutService |
| Payment, POS | Giao dịch, hoàn tiền, biên nhận, ca máy, quỹ và đối soát. | PaymentService, RegisterService |
| Delivery, Integration | Nhiệm vụ giao, COD, sự kiện, thông báo và kết nối ngoài. | DispatchService, OutboxRepository |

#### Giao tiếp giữa các mô-đun

Admin dùng các dịch vụ nghiệp vụ tương ứng với thao tác được cấp. Chẳng hạn, duyệt yêu cầu trả gọi ReturnService và PaymentService. Mỗi mô-đun sở hữu việc ghi dữ liệu của mình. Truy vấn báo cáo tổng hợp có thể dùng lớp chỉ đọc riêng.

> **Giới hạn quyền**
>
> Phân quyền bằng middleware và Policy ở Laravel, kiểm tra lại trong service khi xử lý tác vụ nền. Repository nhận phạm vi chi nhánh đã xác thực. Đường dẫn có branch_id chỉ thể hiện lựa chọn của người dùng.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-01](#p1-01) · [P1-03](#p1-03)

<a id="nv21"></a>

### NV21 · Repository và Service

Một trường hợp sử dụng có một nơi điều phối giao dịch. Repository truy vấn, khóa và lưu bản ghi. Service quyết định một thao tác có hợp lệ và những thay đổi nào phải đi cùng nhau.

**Trình tự** — HTTP → Policy → Service → Repository → MySQL

#### Cấu trúc bên trong một mô-đun

```text
app/Modules/Sales/
  Http/Controllers/CheckoutController.php
  Http/Requests/PlaceOrderRequest.php
  Data/PlaceOrderData.php
  Services/CheckoutService.php
  Contracts/OrderRepository.php
  Repositories/EloquentOrderRepository.php
  Models/Order.php
  Policies/OrderPolicy.php
  Events/OrderPlaced.php
```

#### Ví dụ điều phối CheckoutService.placeOrder

1. **Kiểm tra đầu vào** — FormRequest kiểm tra kiểu dữ liệu và trường bắt buộc. Policy kiểm tra chủ giỏ và quyền kênh. Controller tạo DTO và chuyển sang service.
2. **Mở giao dịch** — Nhận khóa chống lặp. Khóa giỏ và các bản ghi nguồn theo thứ tự cố định. Kiểm tra giỏ còn hiệu lực, chi nhánh, giá, địa chỉ, khuyến mãi, tài khoản điểm và lô còn bán.
3. **Ghi đồng bộ** — Các repository ghi đơn, dòng đơn, địa chỉ, giữ chỗ và lần thử thu. Ghi order_events cùng outbox_events. Nếu bất kỳ phần nào lỗi, rollback toàn bộ và trả lỗi có mã.
4. **Sau commit** — Tạo phiên thanh toán bằng mã tham chiếu đã lưu. Worker phát thông báo từ outbox. Nếu đối tác chậm, trả trạng thái đang xử lý và cho phép tra cứu bằng mã đơn.

> **Điểm cần kiểm thử**
>
> Đăng ký interface với implementation trong Service Provider. Dùng kiểm thử đơn vị cho tính giá và chuyển trạng thái. Dùng MySQL thật để thử khóa dòng và hai yêu cầu đồng thời. Không giữ transaction khi gọi cổng hoặc gửi thông báo.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-01](#p1-01) · [P1-11](#p1-11)

<a id="nv22"></a>

### NV22 · Hợp đồng API dùng chung

Đề xuất dùng JSON dưới tiền tố /api/v1. Tên tuyến minh họa các thao tác chính. Phía khách gửi ý định và mã tham chiếu, máy chủ trả giá trị hợp lệ sau khi kiểm tra.

| Phương thức và đường dẫn | Dữ liệu và kết quả |
| --- | --- |
| GET /home · GET /posts/{slug} | Nội dung đang công khai theo cửa hàng, thời gian, bài viết và danh sách bình luận đã duyệt. |
| POST /posts/{id}/comments | Nội dung, mã bình luận cha tùy chọn. Trả mã bình luận và trạng thái kiểm duyệt. |
| GET /branches · GET /branches/{id}/skus | Lọc theo tọa độ, danh mục, tìm kiếm và tính sẵn có. Trả phí dự kiến, giá và thời hạn báo giá. |
| PUT /carts/{id}/items/{sku} | Số lượng tuyệt đối, ghi chú, phiên bản giỏ. Trả giỏ mới. Số lượng 0 là xóa dòng. |
| POST /carts/{id}/quote | Địa chỉ, mã, số điểm. Trả tổng chi tiết, lý do từ chối ưu đãi và mã báo giá có hạn. |
| POST /orders · GET /orders/{id} | Gửi mã giỏ, phiên bản, báo giá, phương thức thu và khóa chống lặp. Trả đơn, số tiền và bước tiếp theo. |
| POST /orders/{id}/cancel | Lý do và trạng thái mong đợi. Trả đơn đã hủy hoặc yêu cầu hỗ trợ nếu đã quá mốc. |
| POST /payments/{provider}/webhook | Xác minh nguồn và số tiền. Ghi sự kiện duy nhất. Xử lý lại cùng sự kiện không thu lần hai. |
| POST /deliveries/{id}/claim | Lấy nhân viên từ phiên, kiểm tra ca và phiên bản. Xung đột trả 409 và làm mới danh sách. |
| POST /deliveries/{id}/complete | Mã giao, bằng chứng, COD và khóa chống lặp. Trả trạng thái đơn cùng biên nhận thu hộ. |
| POST /pos/sessions/{id}/scan | Mã vạch, mã giỏ, phiên bản. Trả các dòng, mức giảm, tổng và phiên bản màn hình. |
| POST /returns · POST /returns/{id}/approve | Tách người tạo và người duyệt. Xác minh giới hạn hàng trả và tiền hoàn còn lại. |

> **Quy ước lỗi**
>
> 401 khi phiên không hợp lệ, 403 khi thiếu quyền, 404 khi tài nguyên nằm ngoài phạm vi cần che, 409 khi dữ liệu đã đổi, 422 khi sai điều kiện nghiệp vụ. Kèm mã lỗi ổn định, request_id và chi tiết có thể hiển thị.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-02](#p1-02)

<a id="nv23"></a>

### NV23 · Nhất quán dữ liệu và Redis

MySQL là nơi xác nhận kết quả giao dịch. Nếu cache bị xóa, hệ thống vẫn phải tái tạo được giá, tồn kho, nhiệm vụ giao và số dư từ dữ liệu bền vững.

#### Xử lý đồng thời

| Rủi ro | Quy tắc kỹ thuật |
| --- | --- |
| Gửi lại yêu cầu | Lưu Idempotency-Key theo người dùng và thao tác, kèm băm nội dung. Cùng khóa, cùng nội dung trả kết quả cũ. Khác nội dung trả 409. Mã nội bộ của đơn sinh từ cả ba thành phần trên. |
| Giành đơn giao | Trong transaction kiểm tra ca rồi cập nhật theo id, branch_id, version và state = OFFERED. Chỉ khi số dòng thay đổi bằng 1 mới ghi lượt nhận. |
| Hết hạn và cổng báo thu | Hai luồng khóa cùng đơn và lần thử thu. Nếu hủy trước thì khoản thu đến sau chuyển sang xử lý hoàn. Nếu đã thu trước, tác vụ dọn không được nhả hàng. |
| Sự kiện gửi hai lần | Outbox ghi cùng transaction. Worker đánh dấu đã phát sau khi gửi. Bên nhận dùng khóa sự kiện duy nhất cho tích điểm, xuất kho, thu COD và tạo thông báo. |

#### Dữ liệu tạm và tác vụ nền

Khóa đọc gợi ý gồm home:{branch}:{version}, catalog:{branch}:{version} và post:{slug}. Đặt hạn ngắn cho danh mục, xóa cache khi đổi nội dung hoặc giá và không giữ giá khuyến mãi qua mốc hết giờ. Giỏ và số dư cá nhân không dùng cache chung.

Scheduler quét thời hạn thanh toán mỗi phút, xuất bản bài hẹn giờ, phát hiện lô cận hạn và xét hạng ban đêm. Khi Redis gián đoạn, đọc lại MySQL, giữ sự kiện chưa gửi trong outbox và phục hồi hàng đợi khi có thể.

> **Điểm cần theo dõi**
>
> Cảnh báo khi có đơn đã trả tiền chưa được nhận, webhook chưa khớp, sự kiện tồn đọng, lô hết hạn đang giữ hoặc COD cuối ca còn thiếu. Gắn request_id xuyên suốt API, nhật ký và worker. Loại thông tin xác thực và dữ liệu thanh toán nhạy cảm khỏi log.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-11](#p1-11) · [P1-16](#p1-16) · [P5-02](#p5-02)

<a id="nv24"></a>

### NV24 · Kịch bản nghiệm thu

Chạy cùng bộ dữ liệu trên hai cửa hàng A và B. Dùng hai phiên độc lập cho các tình huống tranh chấp. Mỗi ca cần kiểm tra cả giao diện và dữ liệu sau giao dịch.

| Mã | Điều kiện và thao tác | Kết quả cần quan sát |
| --- | --- | --- |
| T01 | Khách mở bài hẹn giờ rồi gửi bình luận sau khi đăng nhập. | Trước giờ không hiện bài. Sau giờ hiện cả web và app. Bình luận chờ duyệt chưa xuất hiện công khai. |
| T02 | Đổi từ A sang B, một món hết và giá món khác tăng. | Hiện chênh lệch. Từ chối giữ nguyên giỏ A. Xác nhận mới tạo giỏ B với lựa chọn hợp lệ. |
| T03 | Báo giá lúc 12:59, chốt lúc 13:00 khi ưu đãi vừa hết. | Báo giá mới không còn giảm. Yêu cầu xác nhận lại trước khi tạo đơn hoặc thu tiền. |
| T04 | POS và app chốt cùng một SKU còn một đơn vị. | Chỉ một bên được giữ hoặc xuất. Tổng tồn không âm. Bên còn lại nhận thông tin hết hàng. |
| T05 | Hai khách dùng đồng thời mã chỉ còn một lượt. | Chỉ một lượt được giữ. Nếu đơn thắng bị hủy hợp lệ, hạn mức trở lại đúng một lượt. |
| T06 | Hai shipper ở A và một ở B cùng nhận đơn A. | Một người A thắng. Người A còn lại thấy đã có người nhận. Người B không đọc được địa chỉ. |
| T07 | Gửi lặp cùng webhook rồi gửi thành công sau khi một đơn khác đã hết hạn. | Đơn đầu thu một lần. Đơn đã hủy không tự mở lại, có hồ sơ xử lý khoản thu muộn. |
| T08 | Đơn mẫu trang 10 được hoàn một phần cơm. | Hoàn 24.000 đồng và 6 điểm dùng, đảo 1 điểm tích. Gửi lại cùng yêu cầu không phát sinh lần hai. |
| T09 | Thu ngân nhập số điện thoại và thử đổi điểm không xác thực. | Tích được khi hoàn tất đơn. Đổi bị chặn. Màn hình khách chỉ hiện thông tin đã che. |
| T10 | Shipper đã thu tiền, quầy chưa nhận, sau đó nhận thiếu. | Đơn hoàn tất, COD còn treo. Ghi đúng số nhận và số thiếu, không cộng doanh số lần nữa. |
| T11 | Quản lý A đổi branch_id sang B hoặc duyệt phiếu tự lập. | Bị từ chối. Dữ liệu không đổi và có vết kiểm tra thao tác. |
| T12 | Ngắt Redis, kết nối lại màn hình rồi in lại biên nhận. | Tải bản chụp mới nhất, gửi bù sự kiện còn thiếu. Một đơn, một lần trừ tồn và một lần tích điểm. |

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-17](#p1-17) · [P5-03](#p5-03)

<a id="nv25"></a>

### NV25 · Lộ trình triển khai và quyết định mở

> **Lộ trình cũ, chỉ dùng để đối chiếu.** Đây là thứ tự trong PDF ban đầu. Khi thực hiện, dùng [Phase 1 web khách và admin](#phase-1) và các phase 2–5 ở đầu tài liệu. Các mục cần phê duyệt dưới đây vẫn còn giá trị.

Thử nghiệm tại một chi nhánh trước, sau đó bổ sung cửa hàng thứ hai để kiểm tra cách ly dữ liệu và phân quyền. Mỗi giai đoạn có điều kiện hoàn thành cụ thể.

| Giai đoạn | Phạm vi xây dựng | Điều kiện chuyển bước |
| --- | --- | --- |
| 1. Nền dữ liệu | Danh tính, phân quyền, chi nhánh, danh mục, SKU, giá, lô và nhật ký. | Nhập hàng, tra mã và kiểm tra được quyền giữa A và B. |
| 2. Quầy bán | POS, màn hình khách, tiền mặt, điểm, mã, ca máy và trả hàng. | Bán và chốt được một ca, cân tiền, tồn và điểm. |
| 3. Bán trực tuyến | CMS, web, app khách, báo giá, đơn, COD, một cổng thử nghiệm và app shipper. | Hoàn tất đơn từ cả web lẫn app. Kiểm tra hủy, giao lỗi, hoàn và đối soát. |
| 4. Mở rộng chuỗi | Bổ sung phương thức thu, chiến dịch theo hạng, báo cáo, theo dõi tải và cảnh báo. | Chạy đủ 12 ca nghiệm thu, kiểm tra phục hồi dữ liệu và rà soát quyền. |

#### Danh sách cần chủ chuỗi phê duyệt

01   Khu vực giao, mức tối thiểu, phí, thời gian chuẩn bị, giới hạn một shipper và mốc hủy. Mốc chờ thanh toán đề xuất là 10 phút, cần khớp thời hạn của từng cổng.

02   Ngưỡng hạng, tỷ lệ tích, trần đổi, điều kiện duy trì hạng, hạn điểm, quyền cộng dồn và chính sách bù khi chương trình hết lượt.

03   Cổng ví, ngân hàng, thiết bị quẹt thẻ, máy quét, máy in và loại màn hình thực tế. Xác định nhu cầu kết nối hệ thống hóa đơn riêng. Biên nhận POS trong thiết kế chỉ ghi nhận giao dịch bán hàng.

04   Điều kiện đổi trả từng nhóm thực phẩm, thời hạn khiếu nại, hạn mức duyệt hoàn, lưu bằng chứng giao, lưu thông tin cá nhân và quy trình hủy hàng.

> **Điều kiện chạy thật**
>
> Thử khôi phục bản sao lưu vào môi trường tách biệt. Chốt ai được dừng nhận đơn, ai xử lý tiền treo và ai trực khi thiết bị lỗi. Thử với thiết bị của cửa hàng và môi trường kiểm thử của từng đối tác trước khi mở kênh thu thật.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-17](#p1-17) · [P5-02](#p5-02) · [P5-03](#p5-03)

## 7. Hướng dẫn tích hợp API và quản lý phiên

<a id="api03"></a>

### API03 · Chọn cách kết nối cho từng kênh

Một tài khoản có thể là khách hàng và nhân viên. Laravel phải nhận biết người đang dùng, kênh đang mở và hành động được phép trên từng tài nguyên.

| Ứng dụng | Host và kênh phiên | Cách xác thực và giới hạn |
| --- | --- | --- |
| React + Vite | shop.cuahang.example CUSTOMER_WEB | Cookie Laravel qua Sanctum SPA. Khách chỉ đọc và sửa hồ sơ, giỏ và đơn của mình. |
| Quản trị web | admin.cuahang.example ADMIN_WEB | Cookie riêng của host, thêm OTP nhân viên. Kiểm tra quyền toàn chuỗi hoặc chi nhánh. |
| POS tại quầy | pos.cuahang.example POS_WEB | Cookie riêng, OTP, phân công, ca làm và ca máy. Màn hình khách có phiên chỉ đọc riêng. |
| React Native khách | api.cuahang.example CUSTOMER_APP | Bearer cho API, refresh token cho đúng tuyến đổi token. Có thể dùng song song với website. |
| React Native shipper | api.cuahang.example SHIPPER_APP | Cặp token riêng, OTP nhân viên. Mỗi lần nhận hoặc giao phải kiểm tra ca và cửa hàng. |

#### Quy ước chung cho đội web, app và Laravel

Toàn bộ tuyến viết tắt trong hướng dẫn dùng tiền tố /api/v1, trừ /sanctum/csrf-cookie. Tệp OpenAPI đã ghi đường dẫn đầy đủ. ID MySQL được gửi dưới dạng chuỗi để JavaScript không làm tròn. Tiền là VND nguyên, thời điểm là UTC và có hậu tố Z.

```http
GET /api/v1/me
Accept: application/json

{"data":{"user_id":"42","session_id":"91","display_name":"An",
 "audience":"CUSTOMER_WEB","branch_ids":[],
 "permissions":["orders.create"]}}
```

> **Ranh giới tin cậy**
>
> Đây là hợp đồng đề xuất. Các host .example là địa chỉ minh họa. Chỉ gọi host đã cấu hình cho từng kênh qua HTTPS. Khi có cả cookie phiên lẫn Bearer trên một tuyến bảo vệ, từ chối yêu cầu thay vì đoán danh tính.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-02](#p1-02)

<a id="api04"></a>

### API04 · Web React và Laravel Sanctum

Đề xuất để Nginx chuyển tiếp /api và /sanctum trên cùng host với giao diện. Cấu hình này dùng được cho web khách, quản trị và POS với cookie tách riêng từng host. [1, 2]

**Trình tự** — Mở trang → Lấy CSRF → Đăng nhập → GET /me → Mở dữ liệu

#### Ví dụ phía React với Axios

```typescript
import axios from "axios"

const web = axios.create({
  baseURL: window.location.origin,
  withCredentials: true, withXSRFToken: true,
  headers: { Accept: "application/json" }
})

export async function signIn(phone: string, password: string) {
  await web.get("/sanctum/csrf-cookie")
  await web.post("/api/v1/auth/web/login", { phone, password })
  return (await web.get("/api/v1/me")).data.data
}
```

Đây là ví dụ cho khách hàng. Quản trị và thu ngân gửi thêm otp trong thân đăng nhập. Chỉ cho phép đường dẫn nội bộ trên client này. Khi tải lại trang, gọi GET /me để khôi phục giao diện, không lưu mật khẩu hay token đăng nhập trong localStorage.

#### Thiết lập phía Laravel

1. **Khởi tạo ngữ cảnh web** — Bật statefulApi() trong bootstrap/app.php. Khai báo đúng host SPA và cổng khi chạy local. Dùng middleware web cho đăng nhập, bảo vệ CSRF và giới hạn tần suất. Chỉ chấp nhận host được cấu hình.
2. **Tách hai cookie** — store_session là cookie phiên HttpOnly, Secure, SameSite=Lax, Path=/ và bỏ Domain để chỉ gửi về host đã đặt. XSRF-TOKEN cần đọc được để Axios gửi giá trị đã giải mã vào X-XSRF-TOKEN khi ghi.
3. **Sau khi xác thực** — Đổi ID phiên Laravel. Lưu liên kết với auth_sessions ở phía máy chủ. Các tuyến web kiểm tra cả phiên Laravel và trạng thái phiên nghiệp vụ. Phản hồi danh tính dùng Cache-Control: no-store.

> **Nếu gặp 419**
>
> Lấy lại cookie CSRF một lần. Nếu đang đăng nhập, kiểm tra GET /me trước khi gửi lại thao tác. Khi phiên đã mất, quay về đăng nhập. Không bỏ kiểm tra CSRF để chữa lỗi.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-04](#p1-04)

<a id="api05"></a>

### API05 · React Native và cặp token

Đề xuất dùng hai chuỗi bí mật ngẫu nhiên, không chứa thông tin khách hàng. Access token để gọi API. Refresh token chỉ dùng để đổi cặp mới trên đúng host di động.

#### Đăng nhập qua POST /auth/mobile/login

```json
{
  "phone": "+84900000000",
  "password": "<mat-khau-nhap-tu-form>",
  "audience": "CUSTOMER_APP",
  "device_label": "iPhone cua An"
}
```

App shipper gửi SHIPPER_APP và thêm otp nhân viên. Laravel xác minh quyền trước khi cấp phiên. Tên thiết bị do người dùng cung cấp chỉ giúp nhận diện trong danh sách phiên. Không dùng tên máy hoặc push token để xác thực.

#### Phản hồi 200 và yêu cầu lấy thông tin

```http
{"data":{
  "session_id":"92", "token_type":"Bearer",
  "access_token":"<access-token>", "expires_in":600,
  "refresh_token":"<refresh-token>",
  "session_expires_at":"2027-01-16T04:45:00Z"
}}

GET /api/v1/me
Authorization: Bearer <access-token>
Accept: application/json
```

| Dữ liệu | Quy tắc lưu trên thiết bị |
| --- | --- |
| Access token | Giữ trong bộ nhớ. Sau khi khởi động lại, nếu còn refresh token hợp lệ thì đổi lấy cặp mới. Không đính kèm vào URL hoặc gửi sang cổng thanh toán. |
| Refresh token | Dùng iOS Keychain hoặc kho mã hóa với khóa được bảo vệ bởi Android Keystore. Không dùng AsyncStorage, Redux persist, báo lỗi hay log. [3] |
| Khi đăng xuất | Hủy tác vụ đang chờ, xóa khóa cục bộ và bộ nhớ đệm cá nhân. Chỉ chấp nhận kết quả mạng khớp phiên và tài khoản hiện hành. |

> **Phần phải tự xây dựng**
>
> Sanctum được dùng cho phiên web. Hợp đồng access và refresh ở đây cần guard di động, dịch vụ xoay token và bảng lịch sử riêng. Không giả định Sanctum tự cấp cặp này. [1, 4]

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P2-01](#p2-01) · [P3-01](#p3-01)

<a id="api06"></a>

### API06 · Hết hạn và đổi token an toàn

Mỗi phiên app là một nhóm token độc lập. Đổi thành công giữ nguyên session_id và thay cả hai token. Mốc thời gian dưới đây là cấu hình gợi ý để chạy thử. [4, 5]

| Kênh | Hạn không hoạt động | Hạn tuyệt đối | Access token |
| --- | --- | --- | --- |
| Web khách | 30 phút | 12 giờ | Cookie phiên |
| App khách | 7 ngày | 30 ngày | 10 phút |
| Shipper | 30 phút | Hết ca hoặc 12 giờ | 5 phút |
| Admin và POS | 15 phút | 8 giờ hoặc hết ca nếu có | Cookie phiên |

Máy chủ lấy mốc hết hiệu lực sớm nhất. Chỉ tính hoạt động thật của người dùng, không để ping, polling hoặc job nền tự kéo dài phiên. Kể cả vừa đổi token, phiên vẫn dừng tại hạn tuyệt đối. POS tự khóa giao diện khi bỏ quầy.

```http
POST /api/v1/auth/mobile/refresh
Content-Type: application/json
{"refresh_token":"<refresh-token-hien-tai-trong-kho-bao-mat>"}
```

#### Nhiều API cùng trả 401 ACCESS_EXPIRED

1. **Gộp yêu cầu trong cùng phiên** — So access token của yêu cầu lỗi với token hiện tại. Nếu app vừa đổi xong, dùng bản mới. Nếu chưa, tạo một Promise dùng chung theo session_id cho các yêu cầu đang chờ.
2. **Đổi một lần** — POST /auth/mobile/refresh chỉ gửi refresh_token trong JSON. Không gắn Bearer, cookie hoặc interceptor tự refresh. Máy chủ khóa phiên, kiểm tra hạn, đánh dấu token cũ đã dùng và cấp cặp mới trong cùng giao dịch.
3. **Cập nhật trước khi chạy tiếp** — Kiểm tra phiên và lượt đăng nhập trước khi lưu. Ghi refresh token mới an toàn rồi mới dùng access token trong bộ nhớ. Nếu lưu lỗi, đăng nhập lại. Chỉ thử lại một lần với yêu cầu đọc hoặc lệnh có khóa chống lặp ban đầu.

> **Khi mất phản hồi lúc đổi token**
>
> Chọn cách xử lý thận trọng cho bản đầu. Nếu không biết máy chủ đã đổi hay chưa, không tự gửi lại refresh token cũ. Yêu cầu đăng nhập lại. Khi một refresh token đã dùng xuất hiện lần nữa, thu hồi cả phiên đó và cảnh báo người dùng.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P2-01](#p2-01)

<a id="api07"></a>

### API07 · Quản lý phiên trên nhiều thiết bị

Màn hình Tài khoản → Bảo mật → Thiết bị đang đăng nhập lấy dữ liệu từ GET /auth/sessions. Hiển thị kênh, tên thiết bị, lần dùng cuối, hạn và nhãn phiên hiện tại.

#### Ví dụ một tài khoản đang có ba phiên

| ID | Thiết bị | Kênh | Thao tác |
| --- | --- | --- | --- |
| 91 | Chrome trên laptop | CUSTOMER_WEB | Đang sử dụng |
| 92 | iPhone cá nhân | CUSTOMER_APP | Đăng xuất máy này |
| 93 | Máy tính bảng | CUSTOMER_APP | Đăng xuất máy này |

#### Các thao tác máy chủ cần hỗ trợ

| Tuyến API | Kết quả |
| --- | --- |
| POST /auth/logout | Thu hồi phiên đang gọi, không cần nhập lại mật khẩu. Web hủy phiên Laravel. Trả 204. |
| POST /auth/reauth | Kiểm tra lại mật khẩu. Thêm OTP nếu có phiên nhân viên liên quan. Trả valid_until, chỉ hiệu lực 5 phút trên phiên hiện tại. |
| DELETE /auth/sessions/92 | Chỉ hủy phiên 92 thuộc người đang gọi. Phiên 91 và 93 vẫn dùng được. Trả 204 nếu phiên đã thu hồi còn lưu. |
| POST /auth/logout-others | Giữ phiên đang gọi và đóng các phiên khác của cùng user_id, kể cả khi khác kênh. |
| POST /auth/logout-all | Đóng tất cả phiên hiện có, gồm phiên gọi. Ứng dụng về màn hình đăng nhập sau 204. |

Ba thao tác cuối yêu cầu xác thực lại còn hạn. Nếu API trả 403 REAUTH_REQUIRED, mở bước xác minh rồi cho người dùng xác nhận thao tác ban đầu. DELETE trỏ vào phiên hiện tại trả 409 CURRENT_SESSION. Khi đó dùng nút đăng xuất thông thường.

> **Tránh đăng xuất nhầm**
>
> Hộp xác nhận cần ghi rõ thiết bị, số phiên bị ảnh hưởng và phạm vi toàn tài khoản. Nếu một nhân viên cũng là khách hàng, “Đăng xuất tất cả” có thể ngắt cả phiên làm việc. Không tự đóng sổ quỹ hoặc đánh dấu đã giao hàng.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-04](#p1-04) · [P3-01](#p3-01)

<a id="api08"></a>

### API08 · Mất điện thoại khi vẫn còn mở web

Tình huống mẫu dùng phiên 91 trên laptop để khóa điện thoại có phiên 92. Mục tiêu là chặn mọi lần gọi tiếp theo của thiết bị bị mất, kể cả khi access token vẫn còn hạn.

```mermaid
sequenceDiagram
    participant W as Laptop 91
    participant B as Laravel API
    participant P as Điện thoại 92
    W->>B: DELETE /auth/sessions/92
    B->>B: Ghi revoked_at cho phiên 92
    B-->>W: 204
    P->>B: GET /me
    B-->>P: 401
    W->>B: GET /me
    B-->>W: 200
```

Phiên 91 gửi yêu cầu thu hồi. Sau khi ghi thành công, phiên 92 bị chặn.

#### Trình tự xử lý từ laptop

1. **Xác nhận đúng phiên** — Gọi GET /auth/sessions. Đối chiếu nhãn thiết bị, thời điểm và kênh. Nếu không chắc máy nào bị mất, chọn đăng xuất các phiên khác.
2. **Xác minh và thu hồi** — Gọi POST /auth/reauth, sau đó DELETE /auth/sessions/92 với cookie và X-XSRF-TOKEN. Chờ 204, tải lại danh sách. Không đưa mã token lên màn hình quản lý.
3. **Kiểm chứng trong môi trường thử** — Dùng chính phiên thử 92 gọi GET /me và thử refresh. Cả hai đều phải bị từ chối. Phiên 91 vẫn nhận 200. Nếu nghi lộ mật khẩu, đổi mật khẩu và thu hồi toàn bộ phiên.

#### Nếu chính điện thoại đang ngoại tuyến

Không cần điện thoại có mạng để máy chủ vô hiệu hóa phiên. Tuy nhiên, dữ liệu đã tải trước đó có thể vẫn nằm trên máy. Ứng dụng cần che thông tin nhạy cảm khi vào nền và kiểm tra lại phiên trước khi khôi phục màn hình riêng tư.

> **Người dùng bấm đăng xuất lúc mất mạng**
>
> Xóa bí mật trên thiết bị và báo “Đã đăng xuất trên máy này, chưa xác nhận thu hồi trên máy chủ”. Không giữ lại token để tự gửi sau. Từ một phiên khác còn tin cậy, người dùng có thể đóng phiên cũ từ xa.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-04](#p1-04)

<a id="api09"></a>

### API09 · Laravel xử lý thu hồi như thế nào?

Mọi tuyến được bảo vệ phải kiểm tra phiên đang hoạt động. Đổi quyền hoặc thu hồi có hiệu lực từ lần kiểm tra phía máy chủ tiếp theo, độc lập với việc thiết bị đã nhận thông báo hay chưa. [2, 5]

**Trình tự** — Guard → Phiên → Policy → Service → Ghi dữ liệu

#### Trách nhiệm của dịch vụ quản lý phiên

1. **Xác định người và phạm vi** — Guard xác thực cookie trên web hoặc Bearer trên app. Đọc auth_sessions từ MySQL chính, đối chiếu user_id, audience, revoked_at, hạn và trạng thái tài khoản. Không dùng cache dương dài hạn cho phép truy cập.
2. **Khóa theo thứ tự thống nhất** — Đăng nhập, refresh và thu hồi khóa dòng users trước, sau đó khóa các phiên theo ID tăng dần rồi đến token liên quan. Kiểm tra lại quyền và trạng thái sau khi lấy khóa. Tránh tạo phiên lọt giữa hai bước thu hồi.
3. **Ghi nhận quyết định** — Đặt revoked_at và lý do, vô hiệu hóa refresh token, ghi audit_logs và outbox_events trong cùng giao dịch. Phiên web từ xa còn cookie vẫn bị middleware từ chối. Chỉ xóa liên kết push nếu không còn phiên phù hợp.
4. **Sau commit** — Ngắt kênh realtime gắn với phiên, dọn dữ liệu phiên khi có thể, thông báo các thiết bị còn tin cậy. Đối với logout web hiện tại, gọi logout(), invalidate() và regenerateToken() trước khi kết thúc phản hồi.

#### Quyền của quản trị viên

```http
POST /api/v1/admin/users/42/sessions/92/revoke
Content-Type: application/json
{"reason":"Nhan vien bao mat thiet bi"}
```

Chỉ ADMIN_WEB có quyền sessions.revoke.global và vừa xác thực lại. Đối chiếu chủ phiên, ghi người xử lý và lý do. Quản lý cửa hàng chỉ được ngừng phân công thuộc phạm vi của mình. Thay đổi đó phải chặn tác vụ nhân viên tại chi nhánh liên quan ngay cả khi phiên khách vẫn hợp lệ.

> **Yêu cầu đang chạy dở**
>
> Thu hồi không hoàn tác giao dịch đã commit. Với hoàn tiền, thu COD và xuất kho, khóa và kiểm tra lại phiên, ca, quyền trong giao dịch ghi. Nếu thao tác đã hoàn thành, đọc trạng thái thật rồi xử lý bù theo nghiệp vụ.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-04](#p1-04) · [P1-16](#p1-16)

<a id="api10"></a>

### API10 · Bổ sung cho ERD hiện có

Trang 29 của đặc tả gốc đã có users liên kết tới devices và auth_sessions. Bảng thiết bị phục vụ thông báo. Mã nhận push không có quyền đăng nhập hoặc thay cho refresh token.

#### Giữ bảng auth_sessions làm bản ghi phiên gốc

| Cột hoặc nhóm cột | Cách sử dụng |
| --- | --- |
| id, user_id, audience | Một lần đăng nhập tạo một dòng. Dùng id dạng chuỗi làm session_id công khai. Middleware vẫn phải kiểm tra chủ phiên. |
| device_id, token_hash | device_id cho phép NULL. Trên app, token_hash lưu băm access token hiện hành. Trên web, băm chuỗi ngẫu nhiên gắn với phiên Laravel phía server. |
| expires_at, revoked_at | Hạn tuyệt đối và mốc thu hồi. Không xóa ngay bản ghi vì cần đối chiếu và ghi nhận việc tái sử dụng token. |
| Đề xuất thêm | device_label VARCHAR(80), last_seen_at DATETIME(3), access_expires_at và reauth_at DATETIME(3) cho phép NULL, revoke_reason VARCHAR(80) cho phép NULL. |

#### Bảng mới đề xuất cho lịch sử đổi token

```text
auth_refresh_tokens
  id             BIGINT UNSIGNED  PK
  session_id     BIGINT UNSIGNED  FK -> auth_sessions.id
  token_hash     CHAR(64)         UNIQUE
  created_at     DATETIME(3)      NOT NULL
  expires_at     DATETIME(3)      NOT NULL
  used_at        DATETIME(3)      NULL
  revoked_at     DATETIME(3)      NULL
  INDEX (session_id, used_at, revoked_at)
```

Sinh độc lập từng bí mật bằng bộ tạo số ngẫu nhiên mật mã, tối thiểu 32 byte. Chỉ trả bản rõ khi cấp. Băm SHA-256 dạng hex trước khi lưu. Tách miền băm theo loại token. Giữ bản băm đã dùng đến hết hạn nhóm phiên để kiểm tra việc dùng lại.

> **Khi chuyển sang migration**
>
> Đây là thay đổi thiết kế, chưa sửa schema cũ. Thêm cột nullable trước, điền last_seen_at từ created_at rồi siết ràng buộc. Khóa phiên khi xoay để chỉ có một refresh token còn dùng được. Nếu phát hiện dùng lại, commit thu hồi trước khi trả 401, tránh rollback do ném lỗi.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-04](#p1-04) · [P2-01](#p2-01)

<a id="api11"></a>

### API11 · Một cách xử lý lỗi cho cả hai nền tảng

Frontend quyết định hành động theo HTTP status và error.code. Giữ request_id để hỗ trợ tra cứu. Tránh dùng nội dung thông báo hiển thị làm điều kiện rẽ nhánh.

```http
HTTP 401
{"error":{"code":"ACCESS_EXPIRED",
          "message":"Phiên truy cập đã hết hạn."},
 "request_id":"rq_42"}
```

| Phản hồi | Việc client cần làm |
| --- | --- |
| 401 ACCESS_EXPIRED | Chỉ app đổi token một lần theo trang 6. Nếu vừa được cấp token mới, tránh khởi tạo lần đổi thứ hai cho phản hồi cũ. |
| 401 SESSION_REVOKED hoặc REFRESH_REUSED | Ngừng hàng đợi, xóa dữ liệu của đúng phiên, yêu cầu đăng nhập lại. Không gọi refresh. |
| 401 INVALID_TOKEN hoặc SESSION_EXPIRED | Bỏ phản hồi thuộc thế hệ đăng nhập cũ. Nếu là phiên hiện tại thì đăng nhập lại. INVALID_CREDENTIALS khi đăng nhập chỉ báo sai thông tin. |
| 403 FORBIDDEN | Kiểm tra quyền, chi nhánh, ca hoặc kênh. Không refresh. Với REAUTH_REQUIRED mới yêu cầu xác thực lại. |
| 404 NOT_FOUND | Ẩn dữ liệu đã mất quyền truy cập. Với tra cứu đơn sau timeout, chờ và kiểm tra lại trước khi kết luận. |
| 409 VERSION_CONFLICT | Tải lại giỏ, nhiệm vụ hoặc phiên bản hiện hành. QUOTE_CHANGED cần khách đồng ý giá mới. IDEMPOTENCY_CONFLICT cần kiểm tra nội dung gửi. |
| 419 CSRF_MISMATCH | Chỉ dành cho web. Làm mới CSRF một lần rồi kiểm tra phiên. Không gọi tuyến refresh của app. |
| 422 VALIDATION_FAILED | Hiện lỗi vào trường tương ứng theo error.fields. Không tự gửi lại cùng nội dung. |
| 429 hoặc 503 | Tôn trọng Retry-After nếu có. Giới hạn số lần thử lại, tăng thời gian chờ có độ lệch ngẫu nhiên. Không lặp lệnh thu tiền chưa rõ kết quả. |

> **Đặt giới hạn cho interceptor**
>
> Bỏ qua login, reauth và refresh trong bộ tự đổi token. Một yêu cầu chỉ được tự phát lại một lần. 204 là thành công không có nội dung, vì vậy không gọi response.json() trên phản hồi này.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-02](#p1-02)

<a id="api12"></a>

### API12 · Từ giỏ hàng đến đơn 74.000 đồng

Ví dụ nối tiếp đơn hàng ở trang 10 tài liệu gốc. Dùng giỏ 18, phiên bản 7, chi nhánh 7 và địa chỉ 21. Khách có mã Bạc và muốn đổi 16 điểm.

#### 01   Chọn cửa hàng và cập nhật giỏ

GET /branches để chọn cửa hàng. GET /branches/7/skus trả giá và lượng bán được. POST /carts với branch_id bằng "7" để mở giỏ. PUT /carts/18/items/120 với qty bằng 2 và version hiện tại. Mỗi lần cập nhật dùng phiên bản vừa nhận, rồi thêm SKU nước.

#### 02   Xin báo giá và xác nhận điểm

```http
POST /api/v1/carts/18/quote
{"version":7,"address_id":"21","coupon":"BAC10","points":16}

{"data":{"quote_id":"q_51","version":7,
 "expires_at":"2026-12-17T04:50:00Z","subtotal_vnd":100000,
 "discount_vnd":28000,"points_vnd":8000,"shipping_vnd":15000,
 "ship_discount_vnd":5000,"total_vnd":74000}}
```

Khi có đổi điểm, xác minh mã qua POST /me/points/verify với quote_id và otp. Nhận points_proof một lần gắn đúng người, báo giá và số điểm. Nếu bỏ đổi điểm thì xin báo giá mới. Không tính lại tiền bên giao diện.

#### 03   Gửi đúng một ý định mua

```http
POST /api/v1/orders
Idempotency-Key: db269210-ed0b-465d-b20f-546531db8240
Content-Type: application/json

{"cart_id":"18","version":7,"quote_id":"q_51",
 "payment_method":"COD","points_proof":"<proof>"}
```

Kèm cookie và CSRF trên web, hoặc Bearer trên app. Với COD, ví dụ trả 201, data.id bằng "802", state bằng PLACED và payment_status bằng PENDING. GET /orders/802 để cập nhật tình trạng đơn.

> **Nếu báo giá vừa hết hạn**
>
> Kiểm tra phía server ngay trước khi chốt. Nếu giá hoặc hạn mức thay đổi, trả 409, cho khách xem lại chi tiết rồi tạo ý định mới sau khi xác nhận. Mỗi báo giá phải thuộc đúng khách, chi nhánh và phiên bản giỏ.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-10](#p1-10) · [P1-11](#p1-11) · [P1-15](#p1-15) · [P3-02](#p3-02)

<a id="api13"></a>

### API13 · Đã bấm mua nhưng mạng bị ngắt

Timeout chỉ nói rằng client chưa nhận được kết quả. Đơn có thể đã được tạo. Dùng Idempotency-Key để nhận diện một thao tác xuyên suốt quá trình khôi phục. [7]

**Trình tự** — Gửi đơn → Mất mạng → Tra khóa → Đọc đơn → Hiển thị

```http
GET /api/v1/me/order-lookup
Idempotency-Key: db269210-ed0b-465d-b20f-546531db8240
Accept: application/json
```

| Kết quả tra cứu | Cách xử lý |
| --- | --- |
| 200 và đơn 802 | Mở đơn 802. Nếu đang chờ trả trước, hiển thị trạng thái của lần thanh toán hiện có. Không yêu cầu thanh toán lại ngay. |
| 409 IN_PROGRESS | Thông báo đang xác nhận. Kiểm tra lại sau khoảng chờ có giới hạn, chẳng hạn 2, 4 rồi 8 giây. |
| 404 NOT_FOUND | Giao dịch có thể chưa commit. Nếu còn nguyên yêu cầu hợp lệ, gửi lại tối đa một lần với chính khóa ban đầu. Không tự tạo khóa mới. |
| Không còn dữ liệu gốc | Đăng nhập lại đúng tài khoản, kiểm tra đơn theo khóa và lịch sử đơn. Nếu vẫn chưa rõ, yêu cầu hỗ trợ qua request_id. Không lưu OTP để phát lại. |

#### Phía Laravel phải bảo đảm điều gì?

Dùng khóa duy nhất (actor_id, scope, request_key) trong idempotency_keys. Băm nội dung nghiệp vụ chuẩn hóa, gồm tài nguyên, số tiền liên quan và phiên bản. Kiểm tra quyền trước khi trả kết quả cũ. Cùng khóa nhưng đổi nội dung trả 409. Mọi hiệu ứng của giao dịch và resource_id phải được ghi nhất quán.

Khi yêu cầu lặp đã thành công, đọc kết quả cũ trước khi kiểm tra lại bằng chứng một lần. Đề xuất giữ bản ghi chống lặp ít nhất 24 giờ. Riêng đơn giữ thêm orders.request_key và ràng buộc duy nhất theo cart_id để bảo vệ sau khi dọn khóa.

> **Khách quay lại từ ví điện tử**
>
> Khi quay về từ ví, web hoặc app chỉ đọc trạng thái đơn. Máy chủ xác minh thông báo từ đối tác, khớp mã, số tiền và tiền tệ, xử lý một lần theo (provider, event_id). Thu muộn sau hủy chuyển sang đối soát và hoàn, không tự mở đơn lại.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-11](#p1-11) · [P1-12](#p1-12) · [P3-02](#p3-02) · [P5-01](#p5-01)

<a id="api14"></a>

### API14 · Shipper và POS khi có tranh chấp

Mất mạng tại quầy và trong lúc giao đều có thể dẫn đến thao tác lặp. Mỗi lần quét hàng hoặc xác nhận thu tiền cần một khóa riêng, giữ lại đúng khóa khi gửi lại.

#### App shipper và thao tác bàn giao

| Tuyến minh họa | Điều kiện xử lý |
| --- | --- |
| GET /deliveries?view=OFFERED | Chỉ hiện nhiệm vụ thuộc ca hiện tại. Chưa nhận đơn thì chỉ xem khu vực, không có địa chỉ chi tiết. |
| POST /deliveries/40/claim | Gửi version bằng 3 và khóa chống lặp. Chỉ một người được chuyển sang ACCEPTED. Trả 409 ALREADY_CLAIMED cho người đến sau. |
| POST /deliveries/40/handover | Nhân viên quầy xác nhận mã và phiên bản mới bằng phiên web có quyền. Ghi PICKED_UP, xuất lô một lần. |
| POST /deliveries/40/complete | Gửi version mới, delivery_otp và collected_vnd. COD của đơn mẫu là 74000, đơn trả trước là 0. Không gửi trạng thái PAID do app tự đặt. |
| POST /deliveries/40/issues | Nhân viên báo sự cố, mã lý do, chi tiết và phiên bản. Quản lý xác minh trước khi giao lại. |

#### POS hai màn hình

GET /pos/sessions/31/cart lấy giỏ ca máy. POST /pos/sessions/31/scan gửi cart_id, barcode dạng chuỗi và version. Cùng một lần quét gửi lại dùng khóa cũ. Quét thêm chiếc thứ hai dùng khóa mới. Màn hình khách bỏ bản tin có version cũ và tải lại bản chụp sau khi nối lại.

POST /pos/sessions/31/cash-sale gửi tổng dự kiến và tiền nhận. Máy chủ chốt giá, ghi tiền thừa, tồn và biên nhận cùng giao dịch. Mất phản hồi thì tra giao dịch hoặc gửi lại nguyên khóa. Việc in lại chỉ đọc biên nhận đã có.

> **Khi nhân viên bị khóa giữa ca**
>
> Dừng thao tác mới, giữ nguyên trạng thái đơn và sổ quỹ đã chốt. Nếu đã thu COD mà chưa rõ kết quả, không thu khách lần nữa. Quản lý đối chiếu nhiệm vụ, khoản thu và tiền thực giữ trước khi giao ca. Phiên POS và ca máy là hai bản ghi khác nhau.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-14](#p1-14) · [P2-02](#p2-02) · [P2-03](#p2-03) · [P4-01](#p4-01)

<a id="api15"></a>

### API15 · Bất cập riêng của web và app

Bảng dưới đây là các rủi ro cần thử trong dự án. Đây chưa phải kết quả phát hiện lỗi trên một hệ thống đang chạy.

| Môi trường | Triệu chứng và nguyên nhân | Biện pháp và cách kiểm tra |
| --- | --- | --- |
| Web nhiều tab | Một tab đăng xuất nhưng tab khác còn màn hình quản trị. | Phát tín hiệu đăng xuất giữa các tab cùng origin. Khi tab hiện lại, kiểm tra phiên. Từ chối thao tác trên server dù tab chưa nhận tín hiệu. |
| Web qua hai host | Đăng nhập trả 200 nhưng GET /me lại 401 vì cookie không được gửi. | Ưu tiên proxy cùng host. Kiểm tra cookie, domain, HTTPS, đường dẫn và host SPA. Không mở rộng cookie quản trị sang web khách. |
| Web dùng CMS | Bình luận hoặc bài chứa HTML không tin cậy có thể chạy mã trong trình duyệt. | Hiển thị bình luận dạng văn bản, làm sạch HTML của CMS theo danh sách cho phép, giới hạn nguồn script. HttpOnly không ngăn mọi tác vụ do mã trên trang thực hiện. |
| App vào nền | Ứng dụng mở lại sau khi phiên hoặc ca đã hết, dữ liệu giao cũ vẫn còn. | Che địa chỉ khi vào nền. Khi quay lại, kiểm tra phiên, tải ca và nhiệm vụ. Khóa nút giao khi chưa xác minh xong. |
| App mất mạng | Một lần nhấn tạo nhiều lần gửi khi thiết bị chuyển Wi-Fi sang 4G. | Giữ khóa theo ý định. Lưu mã tra cứu tối thiểu theo tài khoản, không xếp hàng tự phát lại lệnh có OTP hoặc thanh toán. |
| App cũ | Bản phát hành cũ không hiểu trạng thái đơn mới. | Giữ trường cũ trong v1, thêm trường tùy chọn. Gặp giá trị lạ thì hiển thị “Đang cập nhật” và tải lại, không tự coi là hoàn tất. |
| Cả hai kênh | Đổi người dùng hoặc cửa hàng mà phản hồi từ tài khoản trước về muộn. | Chia khóa cache theo user, audience và branch. Bỏ phản hồi lệch phiên. Với đổi cửa hàng, yêu cầu xác nhận giỏ và giá mới. |

> **Trường hợp phải kiểm tra trên thiết bị thật**
>
> Đăng nhập bằng A, mở chi tiết giao hàng rồi chuyển sang B trên cùng điện thoại. Kiểm tra lịch sử điều hướng, ảnh xem trước, thông báo và dữ liệu nền. Không được thấy địa chỉ, đơn hay điểm của A.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-17](#p1-17) · [P3-01](#p3-01)

<a id="api16"></a>

### API16 · Kết nối local và chẩn đoán lỗi

Dùng một môi trường thử riêng với tài khoản giả, ít nhất hai chi nhánh và hai phiên khác nhau. Địa chỉ dưới đây là ví dụ cho môi trường phát triển. [1, 6, 9]

#### Web Vite và điện thoại thật

Khi chạy trên Windows, cấu hình proxy Vite cho cả /api và /sanctum đến Laravel. Ví dụ dưới đây giả định Laravel đang nghe ở 127.0.0.1:8000. Chạy trang web bằng HTTPS local đã được tin cậy để thử cookie Secure. Proxy cần giữ đúng host được Laravel cho phép.

```typescript
// Trích vite.config.ts trên máy phát triển
server: {
  proxy: {
    "/api":     { target: "http://127.0.0.1:8000" },
    "/sanctum": { target: "http://127.0.0.1:8000" }
  }
}
```

Trên điện thoại thật, localhost chỉ chính điện thoại. Dùng địa chỉ HTTPS của môi trường thử mà máy truy cập được, với chứng chỉ hợp lệ. Không tắt kiểm tra chứng chỉ. Biến cấu hình frontend chỉ chứa địa chỉ công khai, không chứa khóa cổng hoặc bí mật Laravel.

#### Phân biệt lỗi trình duyệt và lỗi xác thực

| Triệu chứng | Cách kiểm tra theo thứ tự |
| --- | --- |
| Postman chạy, web lỗi CORS | Xem OPTIONS và Origin. Với cookie khác origin, chỉ cho phép origin cụ thể, bật credentials, khai báo method và các header cần dùng. Không đặt wildcard với credentials. [6] |
| CORS qua nhưng web lỗi 419 | Xem cookie XSRF-TOKEN, header X-XSRF-TOKEN, cấu hình stateful và port. Một host khác có thể không đọc được cookie host-only. Quay về proxy cùng host. |
| App lỗi 401 liên tục | Xem đúng host, kênh, hạn và mã lỗi. Không cho interceptor gọi lại chính refresh. Đối chiếu request_id phía Laravel, không in token. |

> **Nhập hợp đồng vào Postman**
>
> Chọn Import, nạp tệp YAML thành collection và đổi máy chủ mẫu thành môi trường thử. Trong luồng web, giữ cookie jar, gửi Origin phù hợp và header CSRF. Với app, bỏ cookie web và chỉ gắn Bearer cho tuyến bảo vệ. Kiểm tra CORS bằng trình duyệt thật.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-01](#p1-01) · [P1-17](#p1-17)

<a id="api17"></a>

### API17 · Bộ kiểm thử trước khi tích hợp

Những ca dưới đây là tiêu chí nghiệm thu đề xuất cho API sau khi xây dựng Laravel. Chạy bằng dữ liệu giả và đối chiếu cả phản hồi lẫn thay đổi trong MySQL.

| Mã | Thao tác | Kết quả cần đạt |
| --- | --- | --- |
| A01 | Lấy CSRF, đăng nhập web, tải lại rồi gọi GET /me. | Trả đúng user và phiên. JavaScript không đọc được cookie phiên. Không có access token trong localStorage. |
| A02 | Bỏ header CSRF khi web gửi lệnh ghi yêu cầu CSRF. | Trả 419 theo hợp đồng, không tạo đơn. Kiểm tra lại trên trình duyệt với middleware đang bật. |
| A03 | Mười yêu cầu app gặp ACCESS_EXPIRED cùng lúc. | Chỉ một lần đổi token cho phiên. Các lệnh phù hợp thử lại tối đa một lần. |
| A04 | Dùng lại refresh token cũ của phiên thử sau một lần đổi thành công. | Trả 401 REFRESH_REUSED. Token mới của cùng phiên bị vô hiệu. Phiên trên thiết bị khác vẫn hoạt động. |
| A05 | Từ laptop thu hồi điện thoại đang mở app. | Điện thoại không đọc được /me, không đổi được token. Laptop vẫn truy cập được. Luồng realtime bị ngắt. |
| A06 | Chọn logout-others rồi đăng nhập thêm một máy và chọn logout-all. | Lần đầu giữ đúng máy hiện tại. Lần sau mọi phiên đang tồn tại đều bị từ chối. |
| A07 | Yêu cầu xóa phiên của người khác, hoặc dùng phiên khách nhận đơn giao. | Trả 404 ngoài phạm vi hoặc 403 sai quyền. Không sửa bản ghi, không rò thông tin người khác. |
| A08 | Thu hồi phiên trong lúc refresh và trong lúc app đang đăng xuất. | Dù thứ tự commit thế nào, không còn token hợp lệ sau thu hồi. Phản hồi đến muộn không phục hồi phiên. |
| A09 | Tắt mạng sau khi chốt đơn 74.000 đồng rồi gửi lại cùng khóa. | Một đơn, một lượt giữ kho, một lượt giữ mã. Đổi giỏ nhưng giữ khóa phải bị từ chối. |
| A10 | Hai shipper nhận cùng nhiệm vụ. Sau đó app gửi lặp xác nhận COD. | Chỉ một người nhận. Chỉ một bản ghi thu COD, không ghi nhận giao hoặc trừ kho hai lần. |
| A11 | POS gửi lại một lần quét rồi quét thật sản phẩm thứ hai. | Gửi lại không tăng số lượng. Lần quét vật lý mới tăng một. Màn hình khách khớp phiên bản. |
| A12 | Đổi người dùng trên máy chung khi phản hồi cũ đang trên đường về. | Không còn dữ liệu, thông báo riêng, khóa hay màn hình của tài khoản cũ. |

> **Bằng chứng cần lưu**
>
> Ghi mã ca thử, thời gian, request_id, mã đơn, mã phiên đã rút gọn và kết quả đối chiếu. Loại bỏ cookie, token, mật khẩu, OTP, địa chỉ và số điện thoại khỏi ảnh chụp hoặc nhật ký.

[Mục lục](#index) · [Điểm tiếp tục](#resume) · Thẻ liên quan — [P1-17](#p1-17) · [P5-03](#p5-03)

<a id="api18"></a>

### API18 · Đăng nhập, phiên và danh mục

Thêm `/api/v1` trước tuyến, trừ `/sanctum/csrf-cookie`. Cột “Khóa” cho biết khi nào cần gửi header `Idempotency-Key`. Cột “HTTP” là phản hồi thành công. Cột cuối là thẻ bắt đầu áp dụng trong lộ trình mới.

| Lệnh | Tuyến | Kênh | Khóa | HTTP | Việc đầu tiên |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/sanctum/csrf-cookie` | Web | – | 204 | [P1-04](#p1-04) |
| `POST` | `/auth/web/login` | Web | – | 200 | [P1-04](#p1-04) |
| `POST` | `/auth/mobile/login` | App | – | 200 | [P2-01](#p2-01) |
| `POST` | `/auth/mobile/refresh` | App | – | 200 | [P2-01](#p2-01) |
| `GET` | `/me` | Cá nhân | – | 200 | [P1-04](#p1-04) |
| `POST` | `/auth/reauth` | Cá nhân | – | 200 | [P1-04](#p1-04) |
| `GET` | `/auth/sessions` | Cá nhân | – | 200 | [P1-04](#p1-04) |
| `POST` | `/auth/logout` | Cá nhân | – | 204 | [P1-04](#p1-04) |
| `DELETE` | `/auth/sessions/{id}` | Cá nhân | – | 204 | [P1-04](#p1-04) |
| `POST` | `/auth/logout-others` | Cá nhân | – | 204 | [P1-04](#p1-04) |
| `POST` | `/auth/logout-all` | Cá nhân | – | 204 | [P1-04](#p1-04) |
| `POST` | `/admin/users/{userId}/sessions/{sessionId}/revoke` | Admin tổng | – | 204 | [P1-04](#p1-04) |
| `GET` | `/home` | Công khai | – | 200 | [P1-06](#p1-06) |
| `GET` | `/posts/{slug}` | Công khai | – | 200 | [P1-06](#p1-06) |
| `POST` | `/posts/{id}/comments` | Khách | Có | 201 | [P1-06](#p1-06) |
| `GET` | `/branches` | Công khai | – | 200 | [P1-05](#p1-05) |
| `GET` | `/branches/{id}/skus` | Công khai | – | 200 | [P1-07](#p1-07) |
| `GET` | `/me/addresses` | Khách | – | 200 | [P1-05](#p1-05) |
| `POST` | `/carts` | Khách | Có | 201 | [P1-10](#p1-10) |

> **Cách đọc bảng**
>
> Web cần cookie tiền đăng nhập cùng CSRF cho tuyến login. App chỉ gửi thông tin đăng nhập hoặc refresh token vào hai tuyến cấp token. “Cá nhân” yêu cầu phiên của chính người dùng, trên web hoặc app.

<a id="api19"></a>

### API19 · Giỏ, đơn, giao hàng và POS

Thêm `/api/v1` trước tuyến, trừ `/sanctum/csrf-cookie`. Cột “Khóa” cho biết khi nào cần gửi header `Idempotency-Key`. Cột “HTTP” là phản hồi thành công. Cột cuối là thẻ bắt đầu áp dụng trong lộ trình mới.

| Lệnh | Tuyến | Kênh | Khóa | HTTP | Việc đầu tiên |
| --- | --- | --- | --- | --- | --- |
| `GET` | `/carts/{id}` | Khách | – | 200 | [P1-10](#p1-10) |
| `PUT` | `/carts/{id}/items/{sku}` | Khách | Có | 200 | [P1-10](#p1-10) |
| `POST` | `/carts/{id}/quote` | Khách | – | 200 | [P1-10](#p1-10) |
| `POST` | `/me/points/verify` | Khách | – | 200 | [P1-10](#p1-10) |
| `POST` | `/orders` | Khách | Có | 201 | [P1-11](#p1-11) |
| `GET` | `/me/order-lookup` | Khách | Tra | 200 | [P1-11](#p1-11) |
| `GET` | `/orders/{id}` | Khách | – | 200 | [P1-11](#p1-11) |
| `POST` | `/orders/{id}/cancel` | Khách | Có | 200 | [P1-13](#p1-13) |
| `POST` | `/returns` | Khách | Có | 201 | [P1-15](#p1-15) |
| `POST` | `/returns/{id}/approve` | Quản lý | Có | 200 | [P1-15](#p1-15) |
| `GET` | `/deliveries` | Shipper | – | 200 | [P2-02](#p2-02) |
| `GET` | `/deliveries/{id}` | Shipper | – | 200 | [P2-02](#p2-02) |
| `POST` | `/deliveries/{id}/claim` | Shipper | Có | 200 | [P2-02](#p2-02) |
| `POST` | `/deliveries/{id}/handover` | NV quầy | Có | 200 | [P1-14](#p1-14) |
| `POST` | `/deliveries/{id}/complete` | Shipper | Có | 200 | [P2-03](#p2-03) |
| `POST` | `/deliveries/{id}/issues` | Shipper | Có | 200 | [P2-03](#p2-03) |
| `GET` | `/pos/sessions/{id}/cart` | POS | – | 200 | [P4-01](#p4-01) |
| `POST` | `/pos/sessions/{id}/scan` | POS | Có | 200 | [P4-01](#p4-01) |
| `POST` | `/pos/sessions/{id}/cash-sale` | POS | Có | 200 | [P4-02](#p4-02) |

> **Cách đọc bảng**
>
> “Tra” dùng lại khóa đã gửi cho POST /orders. Mỗi ý định ghi mới dùng UUID riêng. Nhân viên quầy và quản lý dùng phiên web có đúng quyền. Tất cả lệnh ghi trên trình duyệt phải có CSRF.

Lưu ý về việc bàn giao hàng. Tuyến web `POST /deliveries/{id}/handover` có thể dùng từ Phase 1 khi nhân viên có quyền xác nhận tại quầy. Các thao tác claim và complete bằng phiên shipper chỉ dùng từ Phase 2. Luồng ghi nhận tạm trên admin cần hợp đồng riêng như đã nêu ở [các khoảng trống](#gaps).

<a id="api20"></a>

### API20 · Phạm vi và tài liệu tham khảo

Đối chiếu với Đặc tả chuỗi cửa hàng tiện lợi v1.0, đặc biệt các trang 10, 18–23, 29, 34 và 36–40. Các quyết định về thời hạn, mã lỗi, host, loại token và tên tuyến là đề xuất cho dự án.

> **Giới hạn của bộ tài liệu**
>
> Tệp OpenAPI 3.0.3 mô tả 38 tuyến đề xuất. Chưa triển khai API, migration hay chạy thử trên thiết bị. Hệ thống cấp OTP, thiết lập TOTP nhân viên, ghép màn hình POS, phát push và webhook riêng của từng cổng cần đặc tả theo đối tác được chọn.

#### Nguồn kỹ thuật của bản hướng dẫn API

Luồng app mượn nguyên tắc xoay refresh token của RFC 9700. Thiết kế nội bộ này không tuyên bố triển khai đầy đủ OAuth 2.0.

1. [Laravel Sanctum · SPA Authentication](https://laravel.com/docs/13.x/sanctum#spa-authentication) — Cookie, miền stateful, CSRF và Axios.
2. [Laravel Authentication · Logging Out](https://laravel.com/docs/13.x/authentication#logging-out) — Hủy phiên cục bộ và tạo lại CSRF token.
3. [React Native · Security](https://reactnative.dev/docs/security) — Lưu dữ liệu nhạy cảm và giới hạn của AsyncStorage.
4. [IETF · RFC 9700, mục 4.14](https://www.rfc-editor.org/rfc/rfc9700.html#section-4.14) — Xoay refresh token và xử lý việc sử dụng lại.
5. [OWASP · Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html) — Hạn tuyệt đối, hạn không hoạt động, kết thúc và quản lý phiên từ xa.
6. [MDN · Cross-Origin Resource Sharing](https://developer.mozilla.org/en-US/docs/Web/HTTP/Guides/CORS) — CORS có thông tin xác thực, Origin và giới hạn của wildcard.
7. [IETF · RFC 9110, mục 9.2.2](https://www.rfc-editor.org/rfc/rfc9110.html#section-9.2.2) — Ý nghĩa của yêu cầu có thể lặp lại và giới hạn thử lại tự động.
8. [OpenAPI Initiative · OpenAPI 3.0.3](https://spec.openapis.org/oas/v3.0.3.html) — Cấu trúc hợp đồng, security schemes và mô tả phản hồi.
9. [Postman · Import data into Postman](https://learning.postman.com/docs/getting-started/importing-and-exporting/importing-data/) — Nhập OpenAPI thành collection để kiểm tra tích hợp.

## 8. Mô hình quan hệ và từ điển dữ liệu

<a id="nv26"></a>

### NV26 · Đọc mô hình MySQL

14 nhóm bên dưới chứa **84 bảng, 851 cột, 182 khóa ngoại và 41 ràng buộc CHECK** của mô hình gốc. Mỗi nhóm tương ứng một trang ERD, gồm sáu bảng. Bảng `auth_refresh_tokens` và cột phiên bổ sung ở [API10](#api10) là phần mở rộng dự kiến, chưa cộng vào thống kê này.

- **Quan hệ.** Trong sơ đồ, `||` là đúng một, `o|` hoặc `|o` là không hoặc một, `o{` là không đến nhiều. Mỗi đường nối có tên cột khóa ngoại ở bảng con. Sơ đồ rút gọn theo các đường nối chính của PDF. Mọi liên kết chi tiết, kể cả khóa ghép và liên kết ngoài nhóm, được ghi dưới từng bảng.
- **Thuộc tính.** `PK` là khóa chính tự tăng. `U` là duy nhất một cột. `UQ` là duy nhất theo bộ cột. Cột “NULL” ghi khả năng để trống. `UNSIGNED` là số nguyên không âm. Thời điểm `DATETIME(3)` lưu UTC. Các cột không ghi mặc định cần được service hoặc migration xử lý theo ngữ cảnh.
- **Khóa ngoại.** Đọc từ trái sang phải theo đúng thứ tự cột. Khóa ghép bảo đảm đúng phạm vi chi nhánh, đơn hoặc SKU khi đã được khai báo. Các khóa dùng `ON UPDATE RESTRICT` và `ON DELETE RESTRICT` theo SQL gốc. Các điều kiện nhiều dòng vẫn phải kiểm tra trong Service và transaction.
- **Dùng tệp thiết kế.** Nếu dựng từ SQL gốc, chọn một database MySQL 8.4 trống và nạp một lần, tạo bảng trước rồi gắn khóa ngoại. `Schema_Cua_Hang.sql` là nguồn chuẩn cho CHECK và mặc định. `ERD_Cua_Hang.dbml` dùng để chỉnh sơ đồ. Không nhập SQL đầy đủ chồng lên database đã có migrations. Lập kế hoạch migration theo thẻ, chú ý các bảng phụ thuộc lẫn nhau. `OpenAPI_Cua_Hang.yaml` chứa hợp đồng 38 tuyến.

<a id="erd-index"></a>

#### Tra cứu nhanh theo nhóm

| Nhóm | Nội dung | Trang gốc | Bảng trong nhóm |
| --- | --- | --- | --- |
| [G01](#g01) | Tài khoản và tổ chức | [NV27](#nv27) | [`users`](#tbl-users), [`customers`](#tbl-customers), [`employees`](#tbl-employees), [`branches`](#tbl-branches), [`assignments`](#tbl-assignments), [`shifts`](#tbl-shifts) |
| [G02](#g02) | Phân quyền và nhật ký | [NV28](#nv28) | [`roles`](#tbl-roles), [`permissions`](#tbl-permissions), [`role_permissions`](#tbl-role_permissions), [`global_roles`](#tbl-global_roles), [`branch_roles`](#tbl-branch_roles), [`audit_logs`](#tbl-audit_logs) |
| [G03](#g03) | Địa chỉ và phạm vi phục vụ | [NV29](#nv29) | [`branch_hours`](#tbl-branch_hours), [`branch_exceptions`](#tbl-branch_exceptions), [`delivery_zones`](#tbl-delivery_zones), [`addresses`](#tbl-addresses), [`devices`](#tbl-devices), [`auth_sessions`](#tbl-auth_sessions) |
| [G04](#g04) | Nội dung và tương tác | [NV30](#nv30) | [`post_categories`](#tbl-post_categories), [`posts`](#tbl-posts), [`post_revisions`](#tbl-post_revisions), [`landing_blocks`](#tbl-landing_blocks), [`comments`](#tbl-comments), [`comment_reports`](#tbl-comment_reports) |
| [G05](#g05) | Danh mục và quy cách bán | [NV31](#nv31) | [`categories`](#tbl-categories), [`brands`](#tbl-brands), [`products`](#tbl-products), [`skus`](#tbl-skus), [`barcodes`](#tbl-barcodes), [`product_images`](#tbl-product_images) |
| [G06](#g06) | Giá, lô hàng và giữ tồn | [NV32](#nv32) | [`branch_skus`](#tbl-branch_skus), [`price_history`](#tbl-price_history), [`suppliers`](#tbl-suppliers), [`stock_lots`](#tbl-stock_lots), [`stock_holds`](#tbl-stock_holds), [`stock_movements`](#tbl-stock_movements) |
| [G07](#g07) | Chương trình ưu đãi | [NV33](#nv33) | [`promotions`](#tbl-promotions), [`promotion_branches`](#tbl-promotion_branches), [`promotion_skus`](#tbl-promotion_skus), [`promotion_windows`](#tbl-promotion_windows), [`promotion_tiers`](#tbl-promotion_tiers), [`coupons`](#tbl-coupons) |
| [G08](#g08) | Giỏ hàng và đơn bán | [NV34](#nv34) | [`carts`](#tbl-carts), [`cart_items`](#tbl-cart_items), [`orders`](#tbl-orders), [`order_items`](#tbl-order_items), [`order_addresses`](#tbl-order_addresses), [`order_events`](#tbl-order_events) |
| [G09](#g09) | Ưu đãi đã dùng và trả hàng | [NV35](#nv35) | [`promotion_uses`](#tbl-promotion_uses), [`discount_lines`](#tbl-discount_lines), [`returns`](#tbl-returns), [`return_items`](#tbl-return_items), [`return_lots`](#tbl-return_lots), [`return_events`](#tbl-return_events) |
| [G10](#g10) | Thanh toán và đối soát | [NV36](#nv36) | [`payment_methods`](#tbl-payment_methods), [`payments`](#tbl-payments), [`payment_events`](#tbl-payment_events), [`refunds`](#tbl-refunds), [`settlements`](#tbl-settlements), [`settlement_lines`](#tbl-settlement_lines) |
| [G11](#g11) | Giao nội bộ và tiền thu hộ | [NV37](#nv37) | [`deliveries`](#tbl-deliveries), [`delivery_attempts`](#tbl-delivery_attempts), [`delivery_events`](#tbl-delivery_events), [`cod_batches`](#tbl-cod_batches), [`cod_collections`](#tbl-cod_collections), [`delivery_issues`](#tbl-delivery_issues) |
| [G12](#g12) | POS và màn hình khách | [NV38](#nv38) | [`registers`](#tbl-registers), [`register_sessions`](#tbl-register_sessions), [`displays`](#tbl-displays), [`receipts`](#tbl-receipts), [`cash_entries`](#tbl-cash_entries), [`receipt_prints`](#tbl-receipt_prints) |
| [G13](#g13) | CRM và khách hàng thân thiết | [NV39](#nv39) | [`tiers`](#tbl-tiers), [`loyalty_accounts`](#tbl-loyalty_accounts), [`tier_history`](#tbl-tier_history), [`point_holds`](#tbl-point_holds), [`point_entries`](#tbl-point_entries), [`crm_consents`](#tbl-crm_consents) |
| [G14](#g14) | Vận hành và tích hợp | [NV40](#nv40) | [`outbox_events`](#tbl-outbox_events), [`notifications`](#tbl-notifications), [`support_cases`](#tbl-support_cases), [`idempotency_keys`](#tbl-idempotency_keys), [`stock_counts`](#tbl-stock_counts), [`count_items`](#tbl-count_items) |

<a id="g01"></a>

<a id="nv27"></a>

### NV27 · G01 · Tài khoản và tổ chức

Một người có thể vừa là khách hàng vừa là nhân viên. Chỉ phiên nhân viên mới được sử dụng quyền vận hành.

```mermaid
erDiagram
    direction TB
    users ||..o| customers : "user_id"
    users ||..o| employees : "user_id"
    employees ||..o{ assignments : "employee_id"
    assignments ||..o{ shifts : "assignment_id"
    branches ||..o{ assignments : "branch_id"
```

[`users`](#tbl-users) · [`customers`](#tbl-customers) · [`employees`](#tbl-employees) · [`branches`](#tbl-branches) · [`assignments`](#tbl-assignments) · [`shifts`](#tbl-shifts)

<a id="tbl-users"></a>

#### `users` · Danh tính đăng nhập

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `phone` | `VARCHAR(20)` | Không | U |
| `email` | `VARCHAR(190)` | Có | U |
| `password_hash` | `VARCHAR(255)` | Có | – |
| `display_name` | `VARCHAR(100)` | Không | – |
| `phone_verified_at` | `DATETIME(3)` | Có | – |
| `email_verified_at` | `DATETIME(3)` | Có | – |
| `status` | `VARCHAR(24)` | Không | – |
| `last_login_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

<a id="tbl-customers"></a>

#### `customers` · Hồ sơ người mua

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | Không | U · FK → [`users`](#tbl-users) |
| `member_no` | `VARCHAR(32)` | Không | U |
| `birthday` | `DATE` | Có | – |
| `joined_at` | `DATETIME(3)` | Không | – |
| `preferred_branch_id` | `BIGINT UNSIGNED` | Có | FK → [`branches`](#tbl-branches) |
| `status` | `VARCHAR(20)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **FK** — `(user_id)` → [`users`](#tbl-users) `(id)`
- **FK** — `(preferred_branch_id)` → [`branches`](#tbl-branches) `(id)`

<a id="tbl-employees"></a>

#### `employees` · Hồ sơ nhân sự

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | Không | U · FK → [`users`](#tbl-users) |
| `staff_no` | `VARCHAR(32)` | Không | U |
| `full_name` | `VARCHAR(150)` | Không | – |
| `hired_on` | `DATE` | Không | – |
| `left_on` | `DATE` | Có | – |
| `status` | `VARCHAR(24)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **FK** — `(user_id)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `left_on IS NULL OR left_on >= hired_on`

<a id="tbl-branches"></a>

#### `branches` · Cửa hàng thực hiện đơn

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(24)` | Không | U |
| `name` | `VARCHAR(140)` | Không | – |
| `address` | `VARCHAR(255)` | Không | – |
| `phone` | `VARCHAR(20)` | Không | – |
| `latitude` | `DECIMAL(10,7)` | Không | – |
| `longitude` | `DECIMAL(10,7)` | Không | – |
| `timezone` | `VARCHAR(50)` | Không | – |
| `status` | `VARCHAR(24)` | Không | – |
| `online_enabled` | `TINYINT UNSIGNED` | Không | – |
| `prep_minutes` | `SMALLINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(status, online_enabled)`
- **CHECK** — `latitude BETWEEN -90 AND 90`
- **CHECK** — `longitude BETWEEN -180 AND 180`

<a id="tbl-assignments"></a>

#### `assignments` · Phân công tại chi nhánh

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `employee_id` | `BIGINT UNSIGNED` | Không | FK → [`employees`](#tbl-employees) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `starts_at` | `DATETIME(3)` | Không | – |
| `ends_at` | `DATETIME(3)` | Có | – |
| `status` | `VARCHAR(24)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(employee_id, branch_id)` · `(id, branch_id)`
- **Chỉ mục khai báo** — `(branch_id, status)`
- **FK** — `(employee_id)` → [`employees`](#tbl-employees) `(id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **CHECK** — `ends_at IS NULL OR ends_at > starts_at`

<a id="tbl-shifts"></a>

#### `shifts` · Ca làm việc và trạng thái nhận đơn

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `assignment_id` | `BIGINT UNSIGNED` | Không | FK → [`assignments`](#tbl-assignments) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `start_at` | `DATETIME(3)` | Không | – |
| `end_at` | `DATETIME(3)` | Không | – |
| `checked_in_at` | `DATETIME(3)` | Có | – |
| `checked_out_at` | `DATETIME(3)` | Có | – |
| `available` | `TINYINT UNSIGNED` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, branch_id)`
- **Chỉ mục khai báo** — `(branch_id, status, available)` · `(assignment_id, start_at)`
- **FK** — `(assignment_id, branch_id)` → [`assignments`](#tbl-assignments) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **CHECK** — `end_at > start_at`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g02"></a>

<a id="nv28"></a>

### NV28 · G02 · Phân quyền và nhật ký

Tách nơi gán quyền toàn chuỗi và quyền tại cửa hàng. Dịch vụ kiểm tra loại vai trò trước khi gán và khi thực thi.

```mermaid
erDiagram
    direction TB
    employees ||..o{ global_roles : "employee_id"
    roles ||..o{ global_roles : "role_id"
    roles ||..o{ role_permissions : "role_id"
    permissions ||..o{ role_permissions : "permission_id"
    assignments ||..o{ branch_roles : "assignment_id"
    roles ||..o{ branch_roles : "role_id"
    users |o..o{ audit_logs : "actor_id"
    users ||..o| employees : "user_id"
    employees ||..o{ assignments : "employee_id"
```

[`roles`](#tbl-roles) · [`permissions`](#tbl-permissions) · [`role_permissions`](#tbl-role_permissions) · [`global_roles`](#tbl-global_roles) · [`branch_roles`](#tbl-branch_roles) · [`audit_logs`](#tbl-audit_logs)

<a id="tbl-roles"></a>

#### `roles` · Vai trò nghiệp vụ

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(50)` | Không | U |
| `name` | `VARCHAR(100)` | Không | – |
| `scope` | `VARCHAR(16)` | Không | – |
| `enabled` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **CHECK** — `scope IN ('CHAIN','BRANCH')`

<a id="tbl-permissions"></a>

#### `permissions` · Quyền theo thao tác

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(100)` | Không | U |
| `module` | `VARCHAR(40)` | Không | – |
| `description` | `VARCHAR(255)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

<a id="tbl-role_permissions"></a>

#### `role_permissions` · Quyền được cấp cho vai trò

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `role_id` | `BIGINT UNSIGNED` | Không | FK → [`roles`](#tbl-roles) |
| `permission_id` | `BIGINT UNSIGNED` | Không | FK → [`permissions`](#tbl-permissions) |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(role_id, permission_id)`
- **FK** — `(role_id)` → [`roles`](#tbl-roles) `(id)`
- **FK** — `(permission_id)` → [`permissions`](#tbl-permissions) `(id)`

<a id="tbl-global_roles"></a>

#### `global_roles` · Quyền toàn chuỗi của nhân viên

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `employee_id` | `BIGINT UNSIGNED` | Không | FK → [`employees`](#tbl-employees) |
| `role_id` | `BIGINT UNSIGNED` | Không | FK → [`roles`](#tbl-roles) |
| `granted_by` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `expires_at` | `DATETIME(3)` | Có | – |
| `revoked_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(employee_id, role_id)`
- **FK** — `(employee_id)` → [`employees`](#tbl-employees) `(id)`
- **FK** — `(role_id)` → [`roles`](#tbl-roles) `(id)`
- **FK** — `(granted_by)` → [`users`](#tbl-users) `(id)`

<a id="tbl-branch_roles"></a>

#### `branch_roles` · Quyền theo phân công

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `assignment_id` | `BIGINT UNSIGNED` | Không | FK → [`assignments`](#tbl-assignments) |
| `role_id` | `BIGINT UNSIGNED` | Không | FK → [`roles`](#tbl-roles) |
| `granted_by` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `expires_at` | `DATETIME(3)` | Có | – |
| `revoked_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(assignment_id, role_id)`
- **FK** — `(assignment_id)` → [`assignments`](#tbl-assignments) `(id)`
- **FK** — `(role_id)` → [`roles`](#tbl-roles) `(id)`
- **FK** — `(granted_by)` → [`users`](#tbl-users) `(id)`

<a id="tbl-audit_logs"></a>

#### `audit_logs` · Vết thao tác quan trọng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `actor_id` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `branch_id` | `BIGINT UNSIGNED` | Có | FK → [`branches`](#tbl-branches) |
| `action` | `VARCHAR(100)` | Không | – |
| `entity_type` | `VARCHAR(60)` | Không | – |
| `entity_key` | `VARCHAR(80)` | Không | – |
| `before_data` | `JSON` | Có | – |
| `after_data` | `JSON` | Có | – |
| `reason` | `VARCHAR(255)` | Có | – |
| `request_id` | `VARCHAR(64)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(branch_id, created_at)` · `(entity_type, entity_key)` · `(request_id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g03"></a>

<a id="nv29"></a>

### NV29 · G03 · Địa chỉ và phạm vi phục vụ

Giờ địa phương dùng thứ từ 1 đến 7. Một ngày có nhiều khoảng mở cửa. Giờ đặc biệt thay thế lịch tuần của ngày đó.

```mermaid
erDiagram
    direction TB
    branches ||..o{ branch_exceptions : "branch_id"
    branches ||..o{ branch_hours : "branch_id"
    customers ||..o{ addresses : "customer_id"
    users ||..o| customers : "user_id"
    users ||..o{ devices : "user_id"
    branches ||..o{ delivery_zones : "branch_id"
    branches |o..o{ customers : "preferred_branch_id"
    users ||..o{ auth_sessions : "user_id"
```

[`branch_hours`](#tbl-branch_hours) · [`branch_exceptions`](#tbl-branch_exceptions) · [`delivery_zones`](#tbl-delivery_zones) · [`addresses`](#tbl-addresses) · [`devices`](#tbl-devices) · [`auth_sessions`](#tbl-auth_sessions)

<a id="tbl-branch_hours"></a>

#### `branch_hours` · Lịch tuần, phút trong ngày

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `weekday` | `TINYINT UNSIGNED` | Không | – |
| `start_min` | `SMALLINT UNSIGNED` | Không | – |
| `end_min` | `SMALLINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(branch_id, weekday, start_min)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **CHECK** — `weekday BETWEEN 1 AND 7`
- **CHECK** — `start_min < end_min AND end_min <= 1440`

<a id="tbl-branch_exceptions"></a>

#### `branch_exceptions` · Ngày lễ hoặc thay đổi lịch

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `service_date` | `DATE` | Không | – |
| `closed` | `TINYINT UNSIGNED` | Không | – |
| `intervals` | `JSON` | Có | – |
| `reason` | `VARCHAR(255)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(branch_id, service_date)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`

<a id="tbl-delivery_zones"></a>

#### `delivery_zones` · Vùng giao theo bán kính, tính bằng mét

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `label` | `VARCHAR(80)` | Không | – |
| `radius_m` | `INT UNSIGNED` | Không | – |
| `minimum_vnd` | `BIGINT UNSIGNED` | Không | – |
| `fee_vnd` | `BIGINT UNSIGNED` | Không | – |
| `eta_minutes` | `SMALLINT UNSIGNED` | Không | – |
| `enabled` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(branch_id, radius_m)` · `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **CHECK** — `radius_m > 0`

<a id="tbl-addresses"></a>

#### `addresses` · Sổ địa chỉ cá nhân

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `customer_id` | `BIGINT UNSIGNED` | Không | FK → [`customers`](#tbl-customers) |
| `label` | `VARCHAR(60)` | Không | – |
| `recipient` | `VARCHAR(100)` | Không | – |
| `phone` | `VARCHAR(20)` | Không | – |
| `full_address` | `VARCHAR(255)` | Không | – |
| `latitude` | `DECIMAL(10,7)` | Không | – |
| `longitude` | `DECIMAL(10,7)` | Không | – |
| `instructions` | `VARCHAR(255)` | Có | – |
| `archived_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(customer_id, archived_at)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`

<a id="tbl-devices"></a>

#### `devices` · Thiết bị nhận thông báo

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `client` | `VARCHAR(20)` | Không | – |
| `platform` | `VARCHAR(20)` | Không | – |
| `token_hash` | `CHAR(64)` | Không | U |
| `token_cipher` | `TEXT` | Không | – |
| `last_seen_at` | `DATETIME(3)` | Không | – |
| `revoked_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(user_id, client)`
- **FK** — `(user_id)` → [`users`](#tbl-users) `(id)`

<a id="tbl-auth_sessions"></a>

#### `auth_sessions` · Phiên đăng nhập có thể thu hồi

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `device_id` | `BIGINT UNSIGNED` | Có | FK → [`devices`](#tbl-devices) |
| `audience` | `VARCHAR(24)` | Không | – |
| `token_hash` | `CHAR(64)` | Không | U |
| `expires_at` | `DATETIME(3)` | Không | – |
| `revoked_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(user_id, expires_at)`
- **FK** — `(user_id)` → [`users`](#tbl-users) `(id)`
- **FK** — `(device_id)` → [`devices`](#tbl-devices) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g04"></a>

<a id="nv30"></a>

### NV30 · G04 · Nội dung và tương tác

Bài viết dùng chung trên web và app. Nội dung trang chủ có thể liên kết tới bài viết, sản phẩm hoặc một chi nhánh.

```mermaid
erDiagram
    direction TB
    post_categories |o..o{ posts : "category_id"
    posts ||..o{ comments : "post_id"
    comments ||..o{ comment_reports : "comment_id"
    posts ||..o{ post_revisions : "post_id"
    posts |o..o{ landing_blocks : "post_id"
    products |o..o{ landing_blocks : "product_id"
```

[`post_categories`](#tbl-post_categories) · [`posts`](#tbl-posts) · [`post_revisions`](#tbl-post_revisions) · [`landing_blocks`](#tbl-landing_blocks) · [`comments`](#tbl-comments) · [`comment_reports`](#tbl-comment_reports)

<a id="tbl-post_categories"></a>

#### `post_categories` · Chuyên mục tin tức

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `name` | `VARCHAR(120)` | Không | – |
| `slug` | `VARCHAR(180)` | Không | U |
| `display_order` | `SMALLINT UNSIGNED` | Không | – |
| `enabled` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

<a id="tbl-posts"></a>

#### `posts` · Bài viết hoặc trang giới thiệu

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `category_id` | `BIGINT UNSIGNED` | Có | FK → [`post_categories`](#tbl-post_categories) |
| `author_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `branch_id` | `BIGINT UNSIGNED` | Có | FK → [`branches`](#tbl-branches) |
| `kind` | `VARCHAR(24)` | Không | – |
| `slug` | `VARCHAR(180)` | Không | U |
| `title` | `VARCHAR(240)` | Không | – |
| `summary` | `TEXT` | Có | – |
| `body` | `LONGTEXT` | Không | – |
| `cover_url` | `VARCHAR(500)` | Có | – |
| `status` | `VARCHAR(24)` | Không | – |
| `allow_comments` | `TINYINT UNSIGNED` | Không | – |
| `publish_at` | `DATETIME(3)` | Có | – |
| `unpublish_at` | `DATETIME(3)` | Có | – |
| `reviewer_id` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(status, publish_at)` · `(branch_id, status)`
- **FK** — `(category_id)` → [`post_categories`](#tbl-post_categories) `(id)`
- **FK** — `(author_id)` → [`users`](#tbl-users) `(id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(reviewer_id)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `unpublish_at IS NULL OR unpublish_at > publish_at`

<a id="tbl-post_revisions"></a>

#### `post_revisions` · Phiên bản trước khi sửa

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `post_id` | `BIGINT UNSIGNED` | Không | FK → [`posts`](#tbl-posts) |
| `editor_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `revision` | `INT UNSIGNED` | Không | – |
| `snapshot` | `JSON` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **UQ** — `(post_id, revision)`
- **FK** — `(post_id)` → [`posts`](#tbl-posts) `(id)`
- **FK** — `(editor_id)` → [`users`](#tbl-users) `(id)`

<a id="tbl-landing_blocks"></a>

#### `landing_blocks` · Khối nội dung, banner và nút mua

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `slot` | `VARCHAR(50)` | Không | – |
| `branch_id` | `BIGINT UNSIGNED` | Có | FK → [`branches`](#tbl-branches) |
| `post_id` | `BIGINT UNSIGNED` | Có | FK → [`posts`](#tbl-posts) |
| `product_id` | `BIGINT UNSIGNED` | Có | FK → [`products`](#tbl-products) |
| `title` | `VARCHAR(160)` | Không | – |
| `image_url` | `VARCHAR(500)` | Có | – |
| `button_text` | `VARCHAR(60)` | Có | – |
| `target_url` | `VARCHAR(500)` | Có | – |
| `position` | `SMALLINT UNSIGNED` | Không | – |
| `enabled` | `TINYINT UNSIGNED` | Không | – |
| `starts_at` | `DATETIME(3)` | Có | – |
| `ends_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(slot, enabled, position)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(post_id)` → [`posts`](#tbl-posts) `(id)`
- **FK** — `(product_id)` → [`products`](#tbl-products) `(id)`

<a id="tbl-comments"></a>

#### `comments` · Bình luận và phản hồi một cấp

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `post_id` | `BIGINT UNSIGNED` | Không | FK → [`posts`](#tbl-posts) |
| `customer_id` | `BIGINT UNSIGNED` | Không | FK → [`customers`](#tbl-customers) |
| `parent_id` | `BIGINT UNSIGNED` | Có | FK → [`comments`](#tbl-comments) |
| `body` | `TEXT` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `moderated_by` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `moderated_at` | `DATETIME(3)` | Có | – |
| `reason` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, post_id)`
- **Chỉ mục khai báo** — `(post_id, status, created_at)`
- **FK** — `(post_id)` → [`posts`](#tbl-posts) `(id)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`
- **FK** — `(parent_id, post_id)` → [`comments`](#tbl-comments) `(id, post_id)`
- **FK** — `(moderated_by)` → [`users`](#tbl-users) `(id)`

<a id="tbl-comment_reports"></a>

#### `comment_reports` · Báo cáo vi phạm

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `comment_id` | `BIGINT UNSIGNED` | Không | FK → [`comments`](#tbl-comments) |
| `reporter_id` | `BIGINT UNSIGNED` | Không | FK → [`customers`](#tbl-customers) |
| `reason` | `VARCHAR(255)` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `handled_by` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `handled_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(comment_id, reporter_id)`
- **Chỉ mục khai báo** — `(status, created_at)`
- **FK** — `(comment_id)` → [`comments`](#tbl-comments) `(id)`
- **FK** — `(reporter_id)` → [`customers`](#tbl-customers) `(id)`
- **FK** — `(handled_by)` → [`users`](#tbl-users) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g05"></a>

<a id="nv31"></a>

### NV31 · G05 · Danh mục và quy cách bán

Sản phẩm là nội dung trưng bày. SKU là quy cách có giá, mã quét và tồn riêng. Một đơn vị bán được quản lý theo số nguyên.

```mermaid
erDiagram
    direction TB
    categories ||..o{ products : "category_id"
    products ||..o{ skus : "product_id"
    skus ||..o{ barcodes : "sku_id"
    brands |o..o{ products : "brand_id"
    products ||..o{ product_images : "product_id"
```

[`categories`](#tbl-categories) · [`brands`](#tbl-brands) · [`products`](#tbl-products) · [`skus`](#tbl-skus) · [`barcodes`](#tbl-barcodes) · [`product_images`](#tbl-product_images)

<a id="tbl-categories"></a>

#### `categories` · Cây ngành hàng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `parent_id` | `BIGINT UNSIGNED` | Có | FK → [`categories`](#tbl-categories) |
| `name` | `VARCHAR(120)` | Không | – |
| `slug` | `VARCHAR(160)` | Không | U |
| `position` | `SMALLINT UNSIGNED` | Không | – |
| `active` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(parent_id, position)`
- **FK** — `(parent_id)` → [`categories`](#tbl-categories) `(id)`

<a id="tbl-brands"></a>

#### `brands` · Nhãn hiệu

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `name` | `VARCHAR(120)` | Không | – |
| `slug` | `VARCHAR(160)` | Không | U |
| `logo_url` | `VARCHAR(500)` | Có | – |
| `active` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

<a id="tbl-products"></a>

#### `products` · Hồ sơ sản phẩm

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `category_id` | `BIGINT UNSIGNED` | Không | FK → [`categories`](#tbl-categories) |
| `brand_id` | `BIGINT UNSIGNED` | Có | FK → [`brands`](#tbl-brands) |
| `name` | `VARCHAR(200)` | Không | – |
| `slug` | `VARCHAR(200)` | Không | U |
| `kind` | `VARCHAR(24)` | Không | – |
| `description` | `TEXT` | Có | – |
| `ingredients` | `TEXT` | Có | – |
| `allergens` | `TEXT` | Có | – |
| `storage_note` | `VARCHAR(255)` | Có | – |
| `origin` | `VARCHAR(120)` | Có | – |
| `active` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(category_id, active)` · `(name)`
- **FK** — `(category_id)` → [`categories`](#tbl-categories) `(id)`
- **FK** — `(brand_id)` → [`brands`](#tbl-brands) `(id)`

<a id="tbl-skus"></a>

#### `skus` · Đơn vị bán và biến thể

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `product_id` | `BIGINT UNSIGNED` | Không | FK → [`products`](#tbl-products) |
| `code` | `VARCHAR(64)` | Không | U |
| `variant_name` | `VARCHAR(160)` | Không | – |
| `unit` | `VARCHAR(32)` | Không | – |
| `attributes` | `JSON` | Có | – |
| `net_weight_g` | `INT UNSIGNED` | Có | – |
| `track_expiry` | `TINYINT UNSIGNED` | Không | – |
| `min_shelf_minutes` | `INT UNSIGNED` | Không | – |
| `prep_minutes` | `SMALLINT UNSIGNED` | Không | – |
| `active` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(product_id, active)`
- **FK** — `(product_id)` → [`products`](#tbl-products) `(id)`

<a id="tbl-barcodes"></a>

#### `barcodes` · Mã vạch dạng chuỗi, giữ số 0 đầu

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `barcode` | `VARCHAR(64)` | Không | U |
| `symbology` | `VARCHAR(24)` | Không | – |
| `enabled` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`

<a id="tbl-product_images"></a>

#### `product_images` · Ảnh theo sản phẩm

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `product_id` | `BIGINT UNSIGNED` | Không | FK → [`products`](#tbl-products) |
| `url` | `VARCHAR(500)` | Không | – |
| `alt_text` | `VARCHAR(180)` | Có | – |
| `position` | `SMALLINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(product_id, position)`
- **FK** — `(product_id)` → [`products`](#tbl-products) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g06"></a>

<a id="nv32"></a>

### NV32 · G06 · Giá, lô hàng và giữ tồn

Tồn vật lý và số giữ chỗ nằm trên từng lô. Khóa ghép ràng buộc SKU và chi nhánh giữa dòng đơn, lượt giữ và lô.

```mermaid
erDiagram
    direction TB
    branches ||..o{ branch_skus : "branch_id"
    branch_skus ||..o{ stock_lots : "branch_sku_id"
    stock_lots ||..o{ stock_holds : "lot_id"
    order_items ||..o{ stock_holds : "order_item_id"
    suppliers |o..o{ stock_lots : "supplier_id"
    stock_lots ||..o{ stock_movements : "lot_id"
    branch_skus ||..o{ price_history : "branch_sku_id"
```

[`branch_skus`](#tbl-branch_skus) · [`price_history`](#tbl-price_history) · [`suppliers`](#tbl-suppliers) · [`stock_lots`](#tbl-stock_lots) · [`stock_holds`](#tbl-stock_holds) · [`stock_movements`](#tbl-stock_movements)

<a id="tbl-branch_skus"></a>

#### `branch_skus` · Giá và trạng thái bán tại cửa hàng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `price_vnd` | `BIGINT UNSIGNED` | Không | – |
| `safety_qty` | `INT UNSIGNED` | Không | – |
| `online_enabled` | `TINYINT UNSIGNED` | Không | – |
| `pos_enabled` | `TINYINT UNSIGNED` | Không | – |
| `active` | `TINYINT UNSIGNED` | Không | – |
| `version` | `INT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(branch_id, sku_id)` · `(id, branch_id, sku_id)`
- **Chỉ mục khai báo** — `(branch_id, active)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`

<a id="tbl-price_history"></a>

#### `price_history` · Lịch sử thay đổi giá niêm yết

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_sku_id` | `BIGINT UNSIGNED` | Không | FK → [`branch_skus`](#tbl-branch_skus) |
| `old_vnd` | `BIGINT UNSIGNED` | Có | – |
| `new_vnd` | `BIGINT UNSIGNED` | Không | – |
| `changed_by` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `reason` | `VARCHAR(255)` | Không | – |
| `effective_at` | `DATETIME(3)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(branch_sku_id, effective_at)`
- **FK** — `(branch_sku_id)` → [`branch_skus`](#tbl-branch_skus) `(id)`
- **FK** — `(changed_by)` → [`users`](#tbl-users) `(id)`

<a id="tbl-suppliers"></a>

#### `suppliers` · Nguồn cung và truy xuất lô

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(40)` | Không | U |
| `name` | `VARCHAR(160)` | Không | – |
| `phone` | `VARCHAR(20)` | Có | – |
| `email` | `VARCHAR(190)` | Có | – |
| `active` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

<a id="tbl-stock_lots"></a>

#### `stock_lots` · Số lượng theo lô và hạn sử dụng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_sku_id` | `BIGINT UNSIGNED` | Không | FK → [`branch_skus`](#tbl-branch_skus) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `supplier_id` | `BIGINT UNSIGNED` | Có | FK → [`suppliers`](#tbl-suppliers) |
| `lot_no` | `VARCHAR(80)` | Không | – |
| `received_at` | `DATETIME(3)` | Không | – |
| `expires_at` | `DATETIME(3)` | Có | – |
| `cost_vnd` | `BIGINT UNSIGNED` | Không | – |
| `on_hand` | `INT UNSIGNED` | Không | – |
| `reserved` | `INT UNSIGNED` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(branch_sku_id, lot_no)` · `(id, branch_id, sku_id)`
- **Chỉ mục khai báo** — `(branch_sku_id, status, expires_at)`
- **FK** — `(branch_sku_id, branch_id, sku_id)` → [`branch_skus`](#tbl-branch_skus) `(id, branch_id, sku_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`
- **FK** — `(supplier_id)` → [`suppliers`](#tbl-suppliers) `(id)`
- **CHECK** — `reserved <= on_hand`

<a id="tbl-stock_holds"></a>

#### `stock_holds` · Phân bổ lô cho mỗi dòng hàng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_item_id` | `BIGINT UNSIGNED` | Không | FK → [`order_items`](#tbl-order_items) |
| `lot_id` | `BIGINT UNSIGNED` | Không | FK → [`stock_lots`](#tbl-stock_lots) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `qty` | `INT UNSIGNED` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `expires_at` | `DATETIME(3)` | Có | – |
| `released_at` | `DATETIME(3)` | Có | – |
| `consumed_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(order_item_id, lot_id)`
- **Chỉ mục khai báo** — `(status, expires_at)`
- **FK** — `(order_item_id, branch_id, sku_id)` → [`order_items`](#tbl-order_items) `(id, branch_id, sku_id)`
- **FK** — `(lot_id, branch_id, sku_id)` → [`stock_lots`](#tbl-stock_lots) `(id, branch_id, sku_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`
- **CHECK** — `qty > 0`

<a id="tbl-stock_movements"></a>

#### `stock_movements` · Sổ nhập, xuất, hủy và điều chỉnh

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `lot_id` | `BIGINT UNSIGNED` | Không | FK → [`stock_lots`](#tbl-stock_lots) |
| `order_item_id` | `BIGINT UNSIGNED` | Có | FK → [`order_items`](#tbl-order_items) |
| `actor_id` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `kind` | `VARCHAR(24)` | Không | – |
| `delta_qty` | `INT` | Không | – |
| `balance_after` | `INT UNSIGNED` | Không | – |
| `document_no` | `VARCHAR(80)` | Có | – |
| `reason` | `VARCHAR(255)` | Có | – |
| `event_key` | `VARCHAR(120)` | Không | U |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(lot_id, created_at)` · `(document_no)`
- **FK** — `(lot_id)` → [`stock_lots`](#tbl-stock_lots) `(id)`
- **FK** — `(order_item_id)` → [`order_items`](#tbl-order_items) `(id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `delta_qty <> 0`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g07"></a>

<a id="nv33"></a>

### NV33 · G07 · Chương trình ưu đãi

Không có dòng phạm vi nghĩa là áp dụng toàn bộ trong chiều tương ứng. Khung giờ thuộc múi giờ của chi nhánh.

```mermaid
erDiagram
    direction TB
    branches ||..o{ promotion_branches : "branch_id"
    promotions ||..o{ promotion_branches : "promotion_id"
    promotions ||..o{ promotion_skus : "promotion_id"
    skus ||..o{ promotion_skus : "sku_id"
    promotions ||..o{ promotion_windows : "promotion_id"
    promotions ||..o{ promotion_tiers : "promotion_id"
    tiers ||..o{ promotion_tiers : "tier_id"
    customers |o..o{ coupons : "customer_id"
    promotions ||..o{ coupons : "promotion_id"
```

[`promotions`](#tbl-promotions) · [`promotion_branches`](#tbl-promotion_branches) · [`promotion_skus`](#tbl-promotion_skus) · [`promotion_windows`](#tbl-promotion_windows) · [`promotion_tiers`](#tbl-promotion_tiers) · [`coupons`](#tbl-coupons)

<a id="tbl-promotions"></a>

#### `promotions` · Điều kiện và mức giảm

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(50)` | Không | U |
| `name` | `VARCHAR(150)` | Không | – |
| `kind` | `VARCHAR(20)` | Không | – |
| `channel` | `VARCHAR(16)` | Không | – |
| `benefit` | `VARCHAR(20)` | Không | – |
| `value` | `INT UNSIGNED` | Không | – |
| `max_vnd` | `BIGINT UNSIGNED` | Có | – |
| `min_vnd` | `BIGINT UNSIGNED` | Không | – |
| `priority` | `SMALLINT UNSIGNED` | Không | – |
| `stackable` | `TINYINT UNSIGNED` | Không | – |
| `cap_total` | `INT UNSIGNED` | Có | – |
| `cap_customer` | `INT UNSIGNED` | Có | – |
| `starts_at` | `DATETIME(3)` | Không | – |
| `ends_at` | `DATETIME(3)` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `created_by` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(status, starts_at, ends_at)`
- **FK** — `(created_by)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `starts_at < ends_at`
- **CHECK** — `benefit IN ('BPS','VND')`
- **CHECK** — `benefit <> 'BPS' OR value <= 10000`
- **CHECK** — `kind IN ('FLASH','AUTO','COUPON','SHIPPING')`

<a id="tbl-promotion_branches"></a>

#### `promotion_branches` · Giới hạn cửa hàng áp dụng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `promotion_id` | `BIGINT UNSIGNED` | Không | FK → [`promotions`](#tbl-promotions) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(promotion_id, branch_id)`
- **FK** — `(promotion_id)` → [`promotions`](#tbl-promotions) `(id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`

<a id="tbl-promotion_skus"></a>

#### `promotion_skus` · Quy cách được hưởng giảm giá

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `promotion_id` | `BIGINT UNSIGNED` | Không | FK → [`promotions`](#tbl-promotions) |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `limit_qty` | `INT UNSIGNED` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(promotion_id, sku_id)`
- **FK** — `(promotion_id)` → [`promotions`](#tbl-promotions) `(id)`
- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`

<a id="tbl-promotion_windows"></a>

#### `promotion_windows` · Lịch giảm giá lặp lại hàng tuần

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `promotion_id` | `BIGINT UNSIGNED` | Không | FK → [`promotions`](#tbl-promotions) |
| `weekday` | `TINYINT UNSIGNED` | Không | – |
| `start_min` | `SMALLINT UNSIGNED` | Không | – |
| `end_min` | `SMALLINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(promotion_id, weekday, start_min)`
- **FK** — `(promotion_id)` → [`promotions`](#tbl-promotions) `(id)`
- **CHECK** — `weekday BETWEEN 1 AND 7`
- **CHECK** — `start_min < end_min AND end_min <= 1440`

<a id="tbl-promotion_tiers"></a>

#### `promotion_tiers` · Điều kiện hạng thành viên

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `promotion_id` | `BIGINT UNSIGNED` | Không | FK → [`promotions`](#tbl-promotions) |
| `tier_id` | `BIGINT UNSIGNED` | Không | FK → [`tiers`](#tbl-tiers) |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(promotion_id, tier_id)`
- **FK** — `(promotion_id)` → [`promotions`](#tbl-promotions) `(id)`
- **FK** — `(tier_id)` → [`tiers`](#tbl-tiers) `(id)`

<a id="tbl-coupons"></a>

#### `coupons` · Mã công khai hoặc tặng cá nhân

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `promotion_id` | `BIGINT UNSIGNED` | Không | FK → [`promotions`](#tbl-promotions) |
| `code` | `VARCHAR(64)` | Không | U |
| `customer_id` | `BIGINT UNSIGNED` | Có | FK → [`customers`](#tbl-customers) |
| `cap_total` | `INT UNSIGNED` | Có | – |
| `cap_customer` | `INT UNSIGNED` | Có | – |
| `starts_at` | `DATETIME(3)` | Không | – |
| `ends_at` | `DATETIME(3)` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, promotion_id)`
- **Chỉ mục khai báo** — `(customer_id, status)`
- **FK** — `(promotion_id)` → [`promotions`](#tbl-promotions) `(id)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`
- **CHECK** — `starts_at < ends_at`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g08"></a>

<a id="nv34"></a>

### NV34 · G08 · Giỏ hàng và đơn bán

Đơn giữ bản chụp dòng hàng, địa chỉ và giá. Giỏ chưa làm phát sinh giữ tồn. Kênh POS dùng chung cấu trúc đơn.

```mermaid
erDiagram
    direction TB
    carts ||..o{ cart_items : "cart_id"
    carts ||..o| orders : "cart_id"
    orders ||..o{ order_items : "order_id"
    orders ||..o| order_addresses : "order_id"
    orders ||..o{ order_events : "order_id"
    users |o..o{ order_events : "actor_id"
```

[`carts`](#tbl-carts) · [`cart_items`](#tbl-cart_items) · [`orders`](#tbl-orders) · [`order_items`](#tbl-order_items) · [`order_addresses`](#tbl-order_addresses) · [`order_events`](#tbl-order_events)

<a id="tbl-carts"></a>

#### `carts` · Giỏ theo kênh và cửa hàng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `customer_id` | `BIGINT UNSIGNED` | Có | FK → [`customers`](#tbl-customers) |
| `register_session_id` | `BIGINT UNSIGNED` | Có | FK → [`register_sessions`](#tbl-register_sessions) |
| `channel` | `VARCHAR(16)` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `version` | `INT UNSIGNED` | Không | – |
| `expires_at` | `DATETIME(3)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, branch_id)`
- **Chỉ mục khai báo** — `(customer_id, status)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`
- **FK** — `(register_session_id, branch_id)` → [`register_sessions`](#tbl-register_sessions) `(id, branch_id)`

<a id="tbl-cart_items"></a>

#### `cart_items` · Món được chọn

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `cart_id` | `BIGINT UNSIGNED` | Không | FK → [`carts`](#tbl-carts) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `branch_sku_id` | `BIGINT UNSIGNED` | Không | FK → [`branch_skus`](#tbl-branch_skus) |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `qty` | `INT UNSIGNED` | Không | – |
| `note` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(cart_id, sku_id)`
- **FK** — `(cart_id, branch_id)` → [`carts`](#tbl-carts) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(branch_sku_id, branch_id, sku_id)` → [`branch_skus`](#tbl-branch_skus) `(id, branch_id, sku_id)`
- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`
- **CHECK** — `qty > 0`

<a id="tbl-orders"></a>

#### `orders` · Đầu đơn và các tổng tiền đã chốt

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `number` | `VARCHAR(36)` | Không | U |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `customer_id` | `BIGINT UNSIGNED` | Có | FK → [`customers`](#tbl-customers) |
| `cart_id` | `BIGINT UNSIGNED` | Không | U · FK → [`carts`](#tbl-carts) |
| `register_session_id` | `BIGINT UNSIGNED` | Có | FK → [`register_sessions`](#tbl-register_sessions) |
| `channel` | `VARCHAR(16)` | Không | – |
| `state` | `VARCHAR(24)` | Không | – |
| `subtotal_vnd` | `BIGINT UNSIGNED` | Không | – |
| `discount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `points_vnd` | `BIGINT UNSIGNED` | Không | – |
| `shipping_vnd` | `BIGINT UNSIGNED` | Không | – |
| `ship_discount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `total_vnd` | `BIGINT UNSIGNED` | Không | – |
| `tier_id` | `BIGINT UNSIGNED` | Có | FK → [`tiers`](#tbl-tiers) |
| `earn_bps` | `INT UNSIGNED` | Không | – |
| `pay_before` | `DATETIME(3)` | Có | – |
| `completed_at` | `DATETIME(3)` | Có | – |
| `cancel_reason` | `VARCHAR(255)` | Có | – |
| `request_key` | `VARCHAR(80)` | Không | U |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, branch_id)`
- **Chỉ mục khai báo** — `(branch_id, state, created_at)` · `(customer_id, created_at)` · `(state, pay_before)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`
- **FK** — `(cart_id, branch_id)` → [`carts`](#tbl-carts) `(id, branch_id)`
- **FK** — `(register_session_id, branch_id)` → [`register_sessions`](#tbl-register_sessions) `(id, branch_id)`
- **FK** — `(tier_id)` → [`tiers`](#tbl-tiers) `(id)`
- **CHECK** — `channel IN ('WEB','APP','POS')`
- **CHECK** — `discount_vnd + points_vnd <= subtotal_vnd`
- **CHECK** — `ship_discount_vnd <= shipping_vnd`
- **CHECK** — `total_vnd + discount_vnd + points_vnd + ship_discount_vnd = subtotal_vnd + shipping_vnd`
- **CHECK** — `(channel = 'POS' AND register_session_id IS NOT NULL AND shipping_vnd = 0) OR (channel IN ('WEB','APP') AND register_session_id IS NULL AND customer_id IS NOT NULL)`

<a id="tbl-order_items"></a>

#### `order_items` · Dòng đơn sau phân bổ giảm giá

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `sku_code` | `VARCHAR(64)` | Không | – |
| `item_name` | `VARCHAR(230)` | Không | – |
| `unit` | `VARCHAR(32)` | Không | – |
| `qty` | `INT UNSIGNED` | Không | – |
| `unit_vnd` | `BIGINT UNSIGNED` | Không | – |
| `discount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `points_vnd` | `BIGINT UNSIGNED` | Không | – |
| `net_vnd` | `BIGINT UNSIGNED` | Không | – |
| `note` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(order_id, sku_id)` · `(id, branch_id, sku_id)` · `(id, order_id)`
- **Chỉ mục khai báo** — `(sku_id, created_at)`
- **FK** — `(order_id, branch_id)` → [`orders`](#tbl-orders) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`
- **CHECK** — `qty > 0`
- **CHECK** — `net_vnd + discount_vnd + points_vnd = qty * unit_vnd`

<a id="tbl-order_addresses"></a>

#### `order_addresses` · Địa chỉ giao cố định của đơn

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | U · FK → [`orders`](#tbl-orders) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `zone_id` | `BIGINT UNSIGNED` | Không | FK → [`delivery_zones`](#tbl-delivery_zones) |
| `recipient` | `VARCHAR(100)` | Không | – |
| `phone` | `VARCHAR(20)` | Không | – |
| `full_address` | `VARCHAR(255)` | Không | – |
| `latitude` | `DECIMAL(10,7)` | Không | – |
| `longitude` | `DECIMAL(10,7)` | Không | – |
| `instructions` | `VARCHAR(255)` | Có | – |
| `eta_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **FK** — `(order_id, branch_id)` → [`orders`](#tbl-orders) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(zone_id, branch_id)` → [`delivery_zones`](#tbl-delivery_zones) `(id, branch_id)`

<a id="tbl-order_events"></a>

#### `order_events` · Nhật ký chuyển trạng thái

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `from_state` | `VARCHAR(24)` | Có | – |
| `to_state` | `VARCHAR(24)` | Không | – |
| `actor_id` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `reason` | `VARCHAR(255)` | Có | – |
| `event_key` | `VARCHAR(120)` | Không | U |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(order_id, created_at)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g09"></a>

<a id="nv35"></a>

### NV35 · G09 · Ưu đãi đã dùng và trả hàng

Một ưu đãi có một lượt giữ cho mỗi đơn. Tách số tiền giảm từng dòng để tính tiền hoàn dựa trên giá thực trả.

```mermaid
erDiagram
    direction TB
    coupons |o..o{ promotion_uses : "coupon_id"
    promotion_uses ||..o{ discount_lines : "use_id"
    order_items |o..o{ discount_lines : "order_item_id"
    orders ||..o{ returns : "order_id"
    returns ||..o{ return_items : "return_id"
    order_items ||..o{ return_items : "order_item_id"
    returns ||..o{ return_events : "return_id"
    return_items ||..o{ return_lots : "return_item_id"
    stock_holds ||..o{ return_lots : "hold_id"
```

[`promotion_uses`](#tbl-promotion_uses) · [`discount_lines`](#tbl-discount_lines) · [`returns`](#tbl-returns) · [`return_items`](#tbl-return_items) · [`return_lots`](#tbl-return_lots) · [`return_events`](#tbl-return_events)

<a id="tbl-promotion_uses"></a>

#### `promotion_uses` · Giữ, dùng hoặc trả hạn mức ưu đãi

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `promotion_id` | `BIGINT UNSIGNED` | Không | FK → [`promotions`](#tbl-promotions) |
| `coupon_id` | `BIGINT UNSIGNED` | Có | FK → [`coupons`](#tbl-coupons) |
| `customer_id` | `BIGINT UNSIGNED` | Có | FK → [`customers`](#tbl-customers) |
| `code_snapshot` | `VARCHAR(64)` | Có | – |
| `rules_snapshot` | `JSON` | Không | – |
| `applied_vnd` | `BIGINT UNSIGNED` | Không | – |
| `status` | `VARCHAR(16)` | Không | – |
| `expires_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(order_id, promotion_id)` · `(id, order_id)`
- **Chỉ mục khai báo** — `(promotion_id, status, customer_id)` · `(coupon_id, status, customer_id)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(promotion_id)` → [`promotions`](#tbl-promotions) `(id)`
- **FK** — `(coupon_id, promotion_id)` → [`coupons`](#tbl-coupons) `(id, promotion_id)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`

<a id="tbl-discount_lines"></a>

#### `discount_lines` · Chi tiết giảm trên từng dòng hoặc phí

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `use_id` | `BIGINT UNSIGNED` | Không | FK → [`promotion_uses`](#tbl-promotion_uses) |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `order_item_id` | `BIGINT UNSIGNED` | Có | FK → [`order_items`](#tbl-order_items) |
| `target` | `VARCHAR(16)` | Không | – |
| `amount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(order_id, order_item_id)`
- **FK** — `(use_id, order_id)` → [`promotion_uses`](#tbl-promotion_uses) `(id, order_id)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(order_item_id, order_id)` → [`order_items`](#tbl-order_items) `(id, order_id)`
- **CHECK** — `(target = 'SHIPPING' AND order_item_id IS NULL) OR (target = 'ITEM' AND order_item_id IS NOT NULL)`

<a id="tbl-returns"></a>

#### `returns` · Phiếu trả hàng và quyết định duyệt

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(40)` | Không | U |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `opened_by` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `approved_by` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `status` | `VARCHAR(24)` | Không | – |
| `reason` | `VARCHAR(255)` | Không | – |
| `evidence_key` | `VARCHAR(255)` | Có | – |
| `amount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `points_back` | `INT UNSIGNED` | Không | – |
| `approved_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, order_id)`
- **Chỉ mục khai báo** — `(order_id, status)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(opened_by)` → [`users`](#tbl-users) `(id)`
- **FK** — `(approved_by)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `approved_by IS NULL OR approved_by <> opened_by`

<a id="tbl-return_items"></a>

#### `return_items` · Số lượng, hoàn tiền và hướng xử lý

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `return_id` | `BIGINT UNSIGNED` | Không | FK → [`returns`](#tbl-returns) |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `order_item_id` | `BIGINT UNSIGNED` | Không | FK → [`order_items`](#tbl-order_items) |
| `qty` | `INT UNSIGNED` | Không | – |
| `refund_vnd` | `BIGINT UNSIGNED` | Không | – |
| `restore_points` | `INT UNSIGNED` | Không | – |
| `disposition` | `VARCHAR(24)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(return_id, order_item_id)`
- **FK** — `(return_id, order_id)` → [`returns`](#tbl-returns) `(id, order_id)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(order_item_id, order_id)` → [`order_items`](#tbl-order_items) `(id, order_id)`
- **CHECK** — `qty > 0`

<a id="tbl-return_lots"></a>

#### `return_lots` · Truy vết lô của hàng trả

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `return_item_id` | `BIGINT UNSIGNED` | Không | FK → [`return_items`](#tbl-return_items) |
| `hold_id` | `BIGINT UNSIGNED` | Không | FK → [`stock_holds`](#tbl-stock_holds) |
| `qty` | `INT UNSIGNED` | Không | – |
| `movement_id` | `BIGINT UNSIGNED` | Có | U · FK → [`stock_movements`](#tbl-stock_movements) |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(return_item_id, hold_id)`
- **FK** — `(return_item_id)` → [`return_items`](#tbl-return_items) `(id)`
- **FK** — `(hold_id)` → [`stock_holds`](#tbl-stock_holds) `(id)`
- **FK** — `(movement_id)` → [`stock_movements`](#tbl-stock_movements) `(id)`
- **CHECK** — `qty > 0`

<a id="tbl-return_events"></a>

#### `return_events` · Lịch sử xử lý yêu cầu trả

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `return_id` | `BIGINT UNSIGNED` | Không | FK → [`returns`](#tbl-returns) |
| `actor_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `status` | `VARCHAR(24)` | Không | – |
| `note` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(return_id, created_at)`
- **FK** — `(return_id)` → [`returns`](#tbl-returns) `(id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g10"></a>

<a id="nv36"></a>

### NV36 · G10 · Thanh toán và đối soát

Mỗi lần thử thu có một mã riêng. Thông báo từ cổng, lần hoàn và dữ liệu đối soát được lưu độc lập với tiến độ giao.

```mermaid
erDiagram
    direction TB
    orders ||..o{ payments : "order_id"
    payments ||..o{ refunds : "payment_id"
    payment_methods ||..o{ payments : "method_id"
    payments |o..o{ payment_events : "payment_id"
    settlements ||..o{ settlement_lines : "settlement_id"
    payments |o..o{ settlement_lines : "payment_id"
```

[`payment_methods`](#tbl-payment_methods) · [`payments`](#tbl-payments) · [`payment_events`](#tbl-payment_events) · [`refunds`](#tbl-refunds) · [`settlements`](#tbl-settlements) · [`settlement_lines`](#tbl-settlement_lines)

<a id="tbl-payment_methods"></a>

#### `payment_methods` · Phương thức và nhà cung cấp

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(48)` | Không | U |
| `name` | `VARCHAR(100)` | Không | – |
| `provider` | `VARCHAR(48)` | Không | – |
| `kind` | `VARCHAR(24)` | Không | – |
| `online_enabled` | `TINYINT UNSIGNED` | Không | – |
| `pos_enabled` | `TINYINT UNSIGNED` | Không | – |
| `active` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

<a id="tbl-payments"></a>

#### `payments` · Một lần thử thu tiền cho đơn

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `method_id` | `BIGINT UNSIGNED` | Không | FK → [`payment_methods`](#tbl-payment_methods) |
| `merchant_ref` | `VARCHAR(80)` | Không | U |
| `provider_ref` | `VARCHAR(128)` | Có | – |
| `amount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `currency` | `VARCHAR(3)` | Không | – |
| `status` | `VARCHAR(24)` | Không | – |
| `expires_at` | `DATETIME(3)` | Có | – |
| `paid_at` | `DATETIME(3)` | Có | – |
| `received_vnd` | `BIGINT UNSIGNED` | Có | – |
| `change_vnd` | `BIGINT UNSIGNED` | Có | – |
| `request_key` | `VARCHAR(100)` | Không | U |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(method_id, provider_ref)` · `(id, order_id)`
- **Chỉ mục khai báo** — `(order_id, status)` · `(status, expires_at)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(method_id)` → [`payment_methods`](#tbl-payment_methods) `(id)`
- **CHECK** — `currency = 'VND'`
- **CHECK** — `(received_vnd IS NULL AND change_vnd IS NULL) OR (received_vnd IS NOT NULL AND change_vnd IS NOT NULL AND received_vnd = amount_vnd + change_vnd)`

<a id="tbl-payment_events"></a>

#### `payment_events` · Thông báo cổng đã xác minh

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `payment_id` | `BIGINT UNSIGNED` | Có | FK → [`payments`](#tbl-payments) |
| `refund_id` | `BIGINT UNSIGNED` | Có | FK → [`refunds`](#tbl-refunds) |
| `provider` | `VARCHAR(48)` | Không | – |
| `event_id` | `VARCHAR(140)` | Không | – |
| `event_type` | `VARCHAR(40)` | Không | – |
| `merchant_ref` | `VARCHAR(80)` | Không | – |
| `amount_vnd` | `BIGINT UNSIGNED` | Có | – |
| `payload_hash` | `CHAR(64)` | Không | – |
| `status` | `VARCHAR(24)` | Không | – |
| `received_at` | `DATETIME(3)` | Không | – |
| `processed_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(provider, event_id)`
- **Chỉ mục khai báo** — `(merchant_ref)` · `(status, received_at)`
- **FK** — `(payment_id)` → [`payments`](#tbl-payments) `(id)`
- **FK** — `(refund_id)` → [`refunds`](#tbl-refunds) `(id)`

<a id="tbl-refunds"></a>

#### `refunds` · Hoàn tiền do hủy, thu dư hoặc trả hàng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | FK → [`orders`](#tbl-orders) |
| `payment_id` | `BIGINT UNSIGNED` | Không | FK → [`payments`](#tbl-payments) |
| `return_id` | `BIGINT UNSIGNED` | Có | FK → [`returns`](#tbl-returns) |
| `requested_by` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `amount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `reason` | `VARCHAR(255)` | Không | – |
| `status` | `VARCHAR(24)` | Không | – |
| `request_key` | `VARCHAR(100)` | Không | U |
| `provider_ref` | `VARCHAR(128)` | Có | – |
| `done_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(payment_id, status)` · `(return_id)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(payment_id, order_id)` → [`payments`](#tbl-payments) `(id, order_id)`
- **FK** — `(return_id, order_id)` → [`returns`](#tbl-returns) `(id, order_id)`
- **FK** — `(requested_by)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `amount_vnd > 0`

<a id="tbl-settlements"></a>

#### `settlements` · Kỳ đối soát theo nhà cung cấp

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `provider` | `VARCHAR(48)` | Không | – |
| `batch_no` | `VARCHAR(80)` | Không | – |
| `period_start` | `DATETIME(3)` | Không | – |
| `period_end` | `DATETIME(3)` | Không | – |
| `imported_by` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `status` | `VARCHAR(20)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(provider, batch_no)`
- **FK** — `(imported_by)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `period_start < period_end`

<a id="tbl-settlement_lines"></a>

#### `settlement_lines` · Số tiền khớp hoặc chênh lệch

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `settlement_id` | `BIGINT UNSIGNED` | Không | FK → [`settlements`](#tbl-settlements) |
| `payment_id` | `BIGINT UNSIGNED` | Có | FK → [`payments`](#tbl-payments) |
| `refund_id` | `BIGINT UNSIGNED` | Có | FK → [`refunds`](#tbl-refunds) |
| `external_id` | `VARCHAR(128)` | Không | – |
| `reported_vnd` | `BIGINT` | Không | – |
| `expected_vnd` | `BIGINT` | Có | – |
| `fee_vnd` | `BIGINT UNSIGNED` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `note` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(settlement_id, external_id)`
- **Chỉ mục khai báo** — `(status, created_at)`
- **FK** — `(settlement_id)` → [`settlements`](#tbl-settlements) `(id)`
- **FK** — `(payment_id)` → [`payments`](#tbl-payments) `(id)`
- **FK** — `(refund_id)` → [`refunds`](#tbl-refunds) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g11"></a>

<a id="nv37"></a>

### NV37 · G11 · Giao nội bộ và tiền thu hộ

Mỗi đơn có tối đa một nhiệm vụ giao. Lịch sử nhận lại được lưu theo lượt. Ca đang nhận phải ở cùng chi nhánh.

```mermaid
erDiagram
    direction TB
    orders ||..o| deliveries : "order_id"
    deliveries ||..o{ delivery_attempts : "delivery_id"
    shifts ||..o{ delivery_attempts : "shift_id"
    deliveries ||..o{ delivery_events : "delivery_id"
    deliveries ||..o| cod_collections : "delivery_id"
    cod_batches |o..o{ cod_collections : "batch_id"
    deliveries ||..o{ delivery_issues : "delivery_id"
```

[`deliveries`](#tbl-deliveries) · [`delivery_attempts`](#tbl-delivery_attempts) · [`delivery_events`](#tbl-delivery_events) · [`cod_batches`](#tbl-cod_batches) · [`cod_collections`](#tbl-cod_collections) · [`delivery_issues`](#tbl-delivery_issues)

<a id="tbl-deliveries"></a>

#### `deliveries` · Nhiệm vụ và người đang phụ trách

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | U · FK → [`orders`](#tbl-orders) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `current_shift_id` | `BIGINT UNSIGNED` | Có | FK → [`shifts`](#tbl-shifts) |
| `state` | `VARCHAR(24)` | Không | – |
| `version` | `INT UNSIGNED` | Không | – |
| `offered_at` | `DATETIME(3)` | Không | – |
| `accepted_at` | `DATETIME(3)` | Có | – |
| `picked_at` | `DATETIME(3)` | Có | – |
| `delivered_at` | `DATETIME(3)` | Có | – |
| `proof_key` | `VARCHAR(255)` | Có | – |
| `otp_hash` | `CHAR(64)` | Có | – |
| `otp_expires_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, branch_id)`
- **Chỉ mục khai báo** — `(branch_id, state, offered_at)` · `(current_shift_id, state)`
- **FK** — `(order_id, branch_id)` → [`orders`](#tbl-orders) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(current_shift_id, branch_id)` → [`shifts`](#tbl-shifts) `(id, branch_id)`

<a id="tbl-delivery_attempts"></a>

#### `delivery_attempts` · Mỗi lần nhận và giao lại

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `delivery_id` | `BIGINT UNSIGNED` | Không | FK → [`deliveries`](#tbl-deliveries) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `shift_id` | `BIGINT UNSIGNED` | Không | FK → [`shifts`](#tbl-shifts) |
| `attempt_no` | `SMALLINT UNSIGNED` | Không | – |
| `accepted_at` | `DATETIME(3)` | Không | – |
| `ended_at` | `DATETIME(3)` | Có | – |
| `outcome` | `VARCHAR(24)` | Có | – |
| `reason` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(delivery_id, attempt_no)`
- **Chỉ mục khai báo** — `(shift_id, accepted_at)`
- **FK** — `(delivery_id, branch_id)` → [`deliveries`](#tbl-deliveries) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(shift_id, branch_id)` → [`shifts`](#tbl-shifts) `(id, branch_id)`

<a id="tbl-delivery_events"></a>

#### `delivery_events` · Mốc giao nhận và bàn giao lại

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `delivery_id` | `BIGINT UNSIGNED` | Không | FK → [`deliveries`](#tbl-deliveries) |
| `actor_id` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `state` | `VARCHAR(24)` | Không | – |
| `note` | `VARCHAR(255)` | Có | – |
| `evidence_key` | `VARCHAR(255)` | Có | – |
| `event_key` | `VARCHAR(120)` | Không | U |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(delivery_id, created_at)`
- **FK** — `(delivery_id)` → [`deliveries`](#tbl-deliveries) `(id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`

<a id="tbl-cod_batches"></a>

#### `cod_batches` · Lượt shipper nộp tiền tại quầy

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `shift_id` | `BIGINT UNSIGNED` | Không | FK → [`shifts`](#tbl-shifts) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `received_by` | `BIGINT UNSIGNED` | Có | FK → [`assignments`](#tbl-assignments) |
| `expected_vnd` | `BIGINT UNSIGNED` | Không | – |
| `received_vnd` | `BIGINT UNSIGNED` | Có | – |
| `status` | `VARCHAR(24)` | Không | – |
| `confirmed_at` | `DATETIME(3)` | Có | – |
| `note` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, branch_id)`
- **Chỉ mục khai báo** — `(shift_id, status)`
- **FK** — `(shift_id, branch_id)` → [`shifts`](#tbl-shifts) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(received_by, branch_id)` → [`assignments`](#tbl-assignments) `(id, branch_id)`

<a id="tbl-cod_collections"></a>

#### `cod_collections` · Khoản đã thu từ khách

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `delivery_id` | `BIGINT UNSIGNED` | Không | U · FK → [`deliveries`](#tbl-deliveries) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `shift_id` | `BIGINT UNSIGNED` | Không | FK → [`shifts`](#tbl-shifts) |
| `payment_id` | `BIGINT UNSIGNED` | Không | U · FK → [`payments`](#tbl-payments) |
| `batch_id` | `BIGINT UNSIGNED` | Có | FK → [`cod_batches`](#tbl-cod_batches) |
| `amount_vnd` | `BIGINT UNSIGNED` | Không | – |
| `collected_at` | `DATETIME(3)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(shift_id, batch_id)`
- **FK** — `(delivery_id, branch_id)` → [`deliveries`](#tbl-deliveries) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(shift_id, branch_id)` → [`shifts`](#tbl-shifts) `(id, branch_id)`
- **FK** — `(payment_id)` → [`payments`](#tbl-payments) `(id)`
- **FK** — `(batch_id, branch_id)` → [`cod_batches`](#tbl-cod_batches) `(id, branch_id)`

<a id="tbl-delivery_issues"></a>

#### `delivery_issues` · Sự cố và hướng giải quyết

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `delivery_id` | `BIGINT UNSIGNED` | Không | FK → [`deliveries`](#tbl-deliveries) |
| `opened_by` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `code` | `VARCHAR(40)` | Không | – |
| `details` | `VARCHAR(255)` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `resolved_by` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `resolution` | `VARCHAR(255)` | Có | – |
| `resolved_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(delivery_id, status)`
- **FK** — `(delivery_id)` → [`deliveries`](#tbl-deliveries) `(id)`
- **FK** — `(opened_by)` → [`users`](#tbl-users) `(id)`
- **FK** — `(resolved_by)` → [`users`](#tbl-users) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g12"></a>

<a id="nv38"></a>

### NV38 · G12 · POS và màn hình khách

Ca máy gắn với một ca nhân sự. Màn hình khách chỉ đọc trạng thái hiện tại của máy được ghép cặp.

```mermaid
erDiagram
    direction TB
    branches ||..o{ registers : "branch_id"
    registers ||..o{ register_sessions : "register_id"
    register_sessions ||..o{ receipts : "session_id"
    orders ||..o| receipts : "order_id"
    registers ||..o{ displays : "register_id"
    register_sessions ||..o{ cash_entries : "session_id"
    receipts ||..o{ receipt_prints : "receipt_id"
```

[`registers`](#tbl-registers) · [`register_sessions`](#tbl-register_sessions) · [`displays`](#tbl-displays) · [`receipts`](#tbl-receipts) · [`cash_entries`](#tbl-cash_entries) · [`receipt_prints`](#tbl-receipt_prints)

<a id="tbl-registers"></a>

#### `registers` · Máy tính tiền tại cửa hàng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `code` | `VARCHAR(32)` | Không | – |
| `label` | `VARCHAR(90)` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(branch_id, code)` · `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`

<a id="tbl-register_sessions"></a>

#### `register_sessions` · Ca máy và kiểm quỹ

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `register_id` | `BIGINT UNSIGNED` | Không | FK → [`registers`](#tbl-registers) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `shift_id` | `BIGINT UNSIGNED` | Không | FK → [`shifts`](#tbl-shifts) |
| `opening_vnd` | `BIGINT UNSIGNED` | Không | – |
| `expected_vnd` | `BIGINT UNSIGNED` | Có | – |
| `counted_vnd` | `BIGINT UNSIGNED` | Có | – |
| `opened_at` | `DATETIME(3)` | Không | – |
| `closed_at` | `DATETIME(3)` | Có | – |
| `status` | `VARCHAR(20)` | Không | – |
| `approved_by` | `BIGINT UNSIGNED` | Có | FK → [`assignments`](#tbl-assignments) |
| `difference_reason` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, branch_id)`
- **Chỉ mục khai báo** — `(register_id, status)` · `(shift_id, opened_at)`
- **FK** — `(register_id, branch_id)` → [`registers`](#tbl-registers) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(shift_id, branch_id)` → [`shifts`](#tbl-shifts) `(id, branch_id)`
- **FK** — `(approved_by, branch_id)` → [`assignments`](#tbl-assignments) `(id, branch_id)`

<a id="tbl-displays"></a>

#### `displays` · Thiết bị hiển thị phía khách

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `register_id` | `BIGINT UNSIGNED` | Không | FK → [`registers`](#tbl-registers) |
| `pairing_hash` | `CHAR(64)` | Không | U |
| `paired_at` | `DATETIME(3)` | Không | – |
| `expires_at` | `DATETIME(3)` | Không | – |
| `last_seen_at` | `DATETIME(3)` | Có | – |
| `revoked_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(register_id, revoked_at)`
- **FK** — `(register_id)` → [`registers`](#tbl-registers) `(id)`

<a id="tbl-receipts"></a>

#### `receipts` · Biên nhận sau thanh toán

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `order_id` | `BIGINT UNSIGNED` | Không | U · FK → [`orders`](#tbl-orders) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `session_id` | `BIGINT UNSIGNED` | Không | FK → [`register_sessions`](#tbl-register_sessions) |
| `number` | `VARCHAR(48)` | Không | U |
| `issued_at` | `DATETIME(3)` | Không | – |
| `snapshot` | `JSON` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **FK** — `(order_id, branch_id)` → [`orders`](#tbl-orders) `(id, branch_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(session_id, branch_id)` → [`register_sessions`](#tbl-register_sessions) `(id, branch_id)`

<a id="tbl-cash_entries"></a>

#### `cash_entries` · Sổ tiền mặt của máy

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `session_id` | `BIGINT UNSIGNED` | Không | FK → [`register_sessions`](#tbl-register_sessions) |
| `payment_id` | `BIGINT UNSIGNED` | Có | FK → [`payments`](#tbl-payments) |
| `refund_id` | `BIGINT UNSIGNED` | Có | FK → [`refunds`](#tbl-refunds) |
| `cod_batch_id` | `BIGINT UNSIGNED` | Có | FK → [`cod_batches`](#tbl-cod_batches) |
| `actor_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `kind` | `VARCHAR(24)` | Không | – |
| `delta_vnd` | `BIGINT` | Không | – |
| `reason` | `VARCHAR(255)` | Có | – |
| `event_key` | `VARCHAR(120)` | Không | U |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(session_id, created_at)`
- **FK** — `(session_id)` → [`register_sessions`](#tbl-register_sessions) `(id)`
- **FK** — `(payment_id)` → [`payments`](#tbl-payments) `(id)`
- **FK** — `(refund_id)` → [`refunds`](#tbl-refunds) `(id)`
- **FK** — `(cod_batch_id)` → [`cod_batches`](#tbl-cod_batches) `(id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `delta_vnd <> 0`

<a id="tbl-receipt_prints"></a>

#### `receipt_prints` · In lần đầu và in lại biên nhận

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `receipt_id` | `BIGINT UNSIGNED` | Không | FK → [`receipts`](#tbl-receipts) |
| `actor_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `reason` | `VARCHAR(180)` | Có | – |
| `result` | `VARCHAR(20)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(receipt_id, created_at)`
- **FK** — `(receipt_id)` → [`receipts`](#tbl-receipts) `(id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g13"></a>

<a id="nv39"></a>

### NV39 · G13 · CRM và khách hàng thân thiết

Số dư điểm dùng để đổi ưu đãi. Hạng dựa trên chi tiêu hợp lệ trong kỳ. Hai đại lượng này được tính riêng.

```mermaid
erDiagram
    direction TB
    customers ||..o| loyalty_accounts : "customer_id"
    tiers ||..o{ loyalty_accounts : "tier_id"
    tiers ||..o{ tier_history : "tier_id"
    orders |o..o{ point_entries : "order_id"
    loyalty_accounts ||..o{ point_entries : "account_id"
    loyalty_accounts ||..o{ point_holds : "account_id"
    customers ||..o{ crm_consents : "customer_id"
```

[`tiers`](#tbl-tiers) · [`loyalty_accounts`](#tbl-loyalty_accounts) · [`tier_history`](#tbl-tier_history) · [`point_holds`](#tbl-point_holds) · [`point_entries`](#tbl-point_entries) · [`crm_consents`](#tbl-crm_consents)

<a id="tbl-tiers"></a>

#### `tiers` · Ngưỡng và tỷ lệ tích điểm

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `code` | `VARCHAR(20)` | Không | U |
| `name` | `VARCHAR(50)` | Không | – |
| `min_spend_vnd` | `BIGINT UNSIGNED` | Không | U |
| `earn_bps` | `INT UNSIGNED` | Không | – |
| `benefits` | `JSON` | Có | – |
| `enabled` | `TINYINT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **CHECK** — `earn_bps <= 10000`

<a id="tbl-loyalty_accounts"></a>

#### `loyalty_accounts` · Số dư của một thành viên

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `customer_id` | `BIGINT UNSIGNED` | Không | U · FK → [`customers`](#tbl-customers) |
| `tier_id` | `BIGINT UNSIGNED` | Không | FK → [`tiers`](#tbl-tiers) |
| `balance` | `INT` | Không | – |
| `reserved` | `INT UNSIGNED` | Không | – |
| `rolling_spend_vnd` | `BIGINT UNSIGNED` | Không | – |
| `evaluated_at` | `DATETIME(3)` | Không | – |
| `version` | `INT UNSIGNED` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(tier_id, evaluated_at)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`
- **FK** — `(tier_id)` → [`tiers`](#tbl-tiers) `(id)`

<a id="tbl-tier_history"></a>

#### `tier_history` · Lịch sử xét hạng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `account_id` | `BIGINT UNSIGNED` | Không | FK → [`loyalty_accounts`](#tbl-loyalty_accounts) |
| `tier_id` | `BIGINT UNSIGNED` | Không | FK → [`tiers`](#tbl-tiers) |
| `spend_vnd` | `BIGINT UNSIGNED` | Không | – |
| `effective_at` | `DATETIME(3)` | Không | – |
| `reason` | `VARCHAR(180)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(account_id, effective_at)`
- **FK** — `(account_id)` → [`loyalty_accounts`](#tbl-loyalty_accounts) `(id)`
- **FK** — `(tier_id)` → [`tiers`](#tbl-tiers) `(id)`

<a id="tbl-point_holds"></a>

#### `point_holds` · Giữ điểm chờ chốt đơn

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `account_id` | `BIGINT UNSIGNED` | Không | FK → [`loyalty_accounts`](#tbl-loyalty_accounts) |
| `order_id` | `BIGINT UNSIGNED` | Không | U · FK → [`orders`](#tbl-orders) |
| `points` | `INT UNSIGNED` | Không | – |
| `value_vnd` | `BIGINT UNSIGNED` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `expires_at` | `DATETIME(3)` | Có | – |
| `verified_at` | `DATETIME(3)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(account_id, status)`
- **FK** — `(account_id)` → [`loyalty_accounts`](#tbl-loyalty_accounts) `(id)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **CHECK** — `points > 0`

<a id="tbl-point_entries"></a>

#### `point_entries` · Sổ biến động điểm bất biến

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `account_id` | `BIGINT UNSIGNED` | Không | FK → [`loyalty_accounts`](#tbl-loyalty_accounts) |
| `order_id` | `BIGINT UNSIGNED` | Có | FK → [`orders`](#tbl-orders) |
| `return_id` | `BIGINT UNSIGNED` | Có | FK → [`returns`](#tbl-returns) |
| `actor_id` | `BIGINT UNSIGNED` | Có | FK → [`users`](#tbl-users) |
| `kind` | `VARCHAR(24)` | Không | – |
| `delta` | `INT` | Không | – |
| `balance_after` | `INT` | Không | – |
| `event_key` | `VARCHAR(120)` | Không | U |
| `reason` | `VARCHAR(180)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(account_id, created_at)` · `(order_id, kind)`
- **FK** — `(account_id)` → [`loyalty_accounts`](#tbl-loyalty_accounts) `(id)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(return_id)` → [`returns`](#tbl-returns) `(id)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`
- **CHECK** — `delta <> 0`

<a id="tbl-crm_consents"></a>

#### `crm_consents` · Lịch sử đồng ý nhận tiếp thị

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `customer_id` | `BIGINT UNSIGNED` | Không | FK → [`customers`](#tbl-customers) |
| `channel` | `VARCHAR(24)` | Không | – |
| `granted` | `TINYINT UNSIGNED` | Không | – |
| `policy_version` | `VARCHAR(36)` | Không | – |
| `source` | `VARCHAR(32)` | Không | – |
| `recorded_at` | `DATETIME(3)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(customer_id, channel, recorded_at)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

<a id="g14"></a>

<a id="nv40"></a>

### NV40 · G14 · Vận hành và tích hợp

Lưu sự kiện cùng giao dịch thay đổi dữ liệu. Worker phát thông báo sau commit, theo dõi lỗi và gửi lại có kiểm soát.

```mermaid
erDiagram
    direction TB
    users ||..o{ idempotency_keys : "actor_id"
    users ||..o{ notifications : "user_id"
    outbox_events ||..o{ notifications : "event_id"
    customers ||..o{ support_cases : "customer_id"
    orders |o..o{ support_cases : "order_id"
    branches ||..o{ stock_counts : "branch_id"
    stock_counts ||..o{ count_items : "count_id"
    stock_lots ||..o{ count_items : "lot_id"
```

[`outbox_events`](#tbl-outbox_events) · [`notifications`](#tbl-notifications) · [`support_cases`](#tbl-support_cases) · [`idempotency_keys`](#tbl-idempotency_keys) · [`stock_counts`](#tbl-stock_counts) · [`count_items`](#tbl-count_items)

<a id="tbl-outbox_events"></a>

#### `outbox_events` · Sự kiện chờ chuyển đến worker

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `event_key` | `VARCHAR(120)` | Không | U |
| `topic` | `VARCHAR(80)` | Không | – |
| `entity_key` | `VARCHAR(80)` | Không | – |
| `payload` | `JSON` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `attempts` | `SMALLINT UNSIGNED` | Không | – |
| `next_run_at` | `DATETIME(3)` | Không | – |
| `locked_until` | `DATETIME(3)` | Có | – |
| `published_at` | `DATETIME(3)` | Có | – |
| `last_error` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(status, next_run_at)`

<a id="tbl-notifications"></a>

#### `notifications` · Hộp thư web và di động

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `user_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `event_id` | `BIGINT UNSIGNED` | Không | FK → [`outbox_events`](#tbl-outbox_events) |
| `channel` | `VARCHAR(24)` | Không | – |
| `title` | `VARCHAR(180)` | Không | – |
| `body` | `TEXT` | Không | – |
| `deep_link` | `VARCHAR(255)` | Có | – |
| `status` | `VARCHAR(20)` | Không | – |
| `sent_at` | `DATETIME(3)` | Có | – |
| `read_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(user_id, event_id, channel)`
- **Chỉ mục khai báo** — `(user_id, read_at, created_at)`
- **FK** — `(user_id)` → [`users`](#tbl-users) `(id)`
- **FK** — `(event_id)` → [`outbox_events`](#tbl-outbox_events) `(id)`

<a id="tbl-support_cases"></a>

#### `support_cases` · Yêu cầu chăm sóc khách hàng

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `number` | `VARCHAR(40)` | Không | U |
| `customer_id` | `BIGINT UNSIGNED` | Không | FK → [`customers`](#tbl-customers) |
| `order_id` | `BIGINT UNSIGNED` | Có | FK → [`orders`](#tbl-orders) |
| `branch_id` | `BIGINT UNSIGNED` | Có | FK → [`branches`](#tbl-branches) |
| `assignee_id` | `BIGINT UNSIGNED` | Có | FK → [`employees`](#tbl-employees) |
| `subject` | `VARCHAR(180)` | Không | – |
| `detail` | `TEXT` | Không | – |
| `status` | `VARCHAR(20)` | Không | – |
| `resolution` | `TEXT` | Có | – |
| `closed_at` | `DATETIME(3)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **Chỉ mục khai báo** — `(branch_id, status)` · `(customer_id, created_at)`
- **FK** — `(customer_id)` → [`customers`](#tbl-customers) `(id)`
- **FK** — `(order_id)` → [`orders`](#tbl-orders) `(id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(assignee_id)` → [`employees`](#tbl-employees) `(id)`

<a id="tbl-idempotency_keys"></a>

#### `idempotency_keys` · Chặn thực thi lặp yêu cầu ghi

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `actor_id` | `BIGINT UNSIGNED` | Không | FK → [`users`](#tbl-users) |
| `scope` | `VARCHAR(56)` | Không | – |
| `request_key` | `VARCHAR(100)` | Không | – |
| `request_hash` | `CHAR(64)` | Không | – |
| `response_code` | `SMALLINT UNSIGNED` | Có | – |
| `resource_id` | `VARCHAR(80)` | Có | – |
| `expires_at` | `DATETIME(3)` | Không | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(actor_id, scope, request_key)`
- **Chỉ mục khai báo** — `(expires_at)`
- **FK** — `(actor_id)` → [`users`](#tbl-users) `(id)`

<a id="tbl-stock_counts"></a>

#### `stock_counts` · Phiếu kiểm kê tại chi nhánh

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `opened_by` | `BIGINT UNSIGNED` | Không | FK → [`assignments`](#tbl-assignments) |
| `approved_by` | `BIGINT UNSIGNED` | Có | FK → [`assignments`](#tbl-assignments) |
| `status` | `VARCHAR(20)` | Không | – |
| `counted_at` | `DATETIME(3)` | Có | – |
| `approved_at` | `DATETIME(3)` | Có | – |
| `reason` | `VARCHAR(255)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(id, branch_id)`
- **Chỉ mục khai báo** — `(branch_id, status)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(opened_by, branch_id)` → [`assignments`](#tbl-assignments) `(id, branch_id)`
- **FK** — `(approved_by, branch_id)` → [`assignments`](#tbl-assignments) `(id, branch_id)`
- **CHECK** — `approved_by IS NULL OR approved_by <> opened_by`

<a id="tbl-count_items"></a>

#### `count_items` · Tồn ghi sổ và tồn đếm thực tế

| Thuộc tính | Kiểu MySQL | NULL | Khóa hoặc giá trị mặc định |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | Không | PK · AUTO_INCREMENT |
| `count_id` | `BIGINT UNSIGNED` | Không | FK → [`stock_counts`](#tbl-stock_counts) |
| `lot_id` | `BIGINT UNSIGNED` | Không | FK → [`stock_lots`](#tbl-stock_lots) |
| `branch_id` | `BIGINT UNSIGNED` | Không | FK → [`branches`](#tbl-branches) |
| `sku_id` | `BIGINT UNSIGNED` | Không | FK → [`skus`](#tbl-skus) |
| `book_qty` | `INT UNSIGNED` | Không | – |
| `actual_qty` | `INT UNSIGNED` | Không | – |
| `movement_id` | `BIGINT UNSIGNED` | Có | U · FK → [`stock_movements`](#tbl-stock_movements) |
| `reason` | `VARCHAR(180)` | Có | – |
| `created_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) |
| `updated_at` | `DATETIME(3)` | Không | DEFAULT CURRENT_TIMESTAMP(3) · ON UPDATE CURRENT_TIMESTAMP(3) |

- **UQ** — `(count_id, lot_id)`
- **FK** — `(count_id, branch_id)` → [`stock_counts`](#tbl-stock_counts) `(id, branch_id)`
- **FK** — `(lot_id, branch_id, sku_id)` → [`stock_lots`](#tbl-stock_lots) `(id, branch_id, sku_id)`
- **FK** — `(branch_id)` → [`branches`](#tbl-branches) `(id)`
- **FK** — `(sku_id)` → [`skus`](#tbl-skus) `(id)`
- **FK** — `(movement_id)` → [`stock_movements`](#tbl-stock_movements) `(id)`

[Tra nhóm dữ liệu](#erd-index) · [Mục lục](#index) · [Về công việc hiện tại](#resume)

---

**Khi kết thúc một lượt làm việc**, cập nhật [nhật ký](#log), ghi lại thẻ đã chạm tới và đồng bộ [điểm dừng](#resume). Khi tiếp quản, kiểm tra mã nguồn trước khi dùng kết luận của phiên trước.

