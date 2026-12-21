# Review PR #1

Bổ sung 4 test hồi quy cookie, mobile, quyền chi nhánh và trả hàng. Cả 4 đạt (34 assertions) với SQLite in-memory qua php -d extension=pdo_sqlite vendor/bin/phpunit --filter ReviewTest trong api/.

API đạt 11 test, 585 assertions trên SQLite.

# Review PR #2

Web đạt lint, typecheck, 3 test Node và build với Node 22.22.3.

## Kho ảnh dùng chung

Migration dữ liệu cũ, API upload và tái sử dụng ảnh. 16 test API đạt với 660 assertions trên SQLite, gồm 5 test ảnh. MySQL 8.0.30 tạm đã chạy migrate, rollback một bước và migrate lại thành công. Không thay đổi store_data.

## Sửa review PR #4
Tái hiện cả ba lỗi trên bản cũ. Bổ sung 4 test hồi quy, gồm dừng rollback trước khi sửa schema nếu mất ảnh. PHPUnit đạt 20 test, 713 assertions với SQLite in-memory. MySQL 8.0.30 tạm xác nhận hai tiến trình chỉ tạo một liên kết cho mỗi phạm vi (ảnh chung và SKU), rollback giữ đúng SHA-256 và migrate lại thành công. Không dùng store_data.
