# PR #1 · API

Web dùng cookie và CSRF. Mobile dùng Bearer token 15 phút. Quyền theo tên route, chain_admin có quyền toàn chuỗi. Vai trò chi nhánh chỉ được cấp admin.orders.index, admin.orders.show và admin.orders.status. Cần kiểm tra tranh chấp giao dịch trên MySQL.

# PR #2 · Web

Web demo dùng dữ liệu mẫu. Chỉ kiểm tra health của API. Chưa chạy E2E giữa hai nhánh.

## Kho ảnh API

Đã triển khai resources và resource_links cho sản phẩm, SKU, bài viết và banner. Xem api/IMAGE_LIBRARY.md. Migration 000016 chưa áp dụng trên store_data vì 127.0.0.1:3307 từ chối kết nối.

## PR #4
Đã sửa ảnh chi tiết SKU, gắn ảnh lặp và rollback ảnh upload. Xem api/IMAGE_LIBRARY.md để giữ thư mục public/catalog-images khi hạ phiên bản.
