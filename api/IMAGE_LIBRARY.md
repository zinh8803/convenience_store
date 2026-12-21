# Kho ảnh dùng chung

Ảnh sản phẩm, SKU, banner và bìa bài viết dùng chung `resources`. Mỗi hàng trong `resource_links` tham chiếu một ảnh và một vị trí sử dụng. Với sản phẩm, `variant_id` có thể để trống để áp dụng cho mọi SKU. Mô tả và thứ tự thuộc về liên kết. Mỗi banner và bài viết có tối đa một liên kết ảnh.

## API

Các thao tác quản trị cần quyền tương ứng tên route hoặc vai trò toàn chuỗi `chain_admin`.

| Phương thức | Đường dẫn | Cách dùng |
|---|---|---|
| POST | `/api/v1/admin/resources` | multipart/form-data, trường `image`, JPEG/PNG/WebP/GIF tối đa 5 MiB và 8192 × 8192 px. Trả 201 cho ảnh mới, 200 nếu đã có. |
| GET | `/api/v1/admin/resources` | Danh sách phân trang, kèm số liên kết `links_count`. |
| POST | `/api/v1/admin/products/{productId}/images` | Gửi `resource_id` và tùy chọn `variant_id`, `sort_order`, `alt_text`. |
| DELETE | `/api/v1/admin/products/{productId}/images/{linkId}` | Chỉ gỡ liên kết theo `id` của ảnh trong danh sách sản phẩm. |
| POST hoặc PATCH | `/api/v1/cms/banners`, `/api/v1/cms/posts` | Truyền `resource_id` cùng các trường nội dung. Thêm `/{id}` khi PATCH. |

Ví dụ sau khi tải ảnh có `data.id = 15`, gắn vào sản phẩm 9 bằng `POST /api/v1/admin/products/9/images` với `{"resource_id":15,"alt_text":"Trà xanh","sort_order":1}`. Dùng lại ảnh đó bằng `PATCH /api/v1/cms/banners/3` với `{"resource_id":15}`.

Bỏ qua trường ảnh khi PATCH để giữ nguyên. Gửi `{"resource_id":null}` để gỡ bìa bài viết. Banner luôn cần ảnh. CMS vẫn nhận `image_path` hoặc `cover_path` cũ thay cho ID. API đọc vẫn trả đường dẫn cũ theo từng loại nội dung.

Gắn ảnh lần đầu trả HTTP 201. Gửi lại cùng `product_id`, `variant_id` và `resource_id` trả HTTP 200 cùng ID liên kết và giữ nguyên mô tả, thứ tự ban đầu. Ảnh chung có `variant_id` bằng null. Danh sách và chi tiết SKU đều trả ảnh chung cùng ảnh riêng của SKU, xếp theo `sort_order` rồi ID liên kết.

## Lưu trữ và chuyển đổi

Chạy `php artisan migrate` từ thư mục `api` sau khi sao lưu và tạm dừng ghi dữ liệu. Migration 000016 gom đường dẫn giống hệt nhau, giữ ID ảnh sản phẩm và chuyển liên kết sang bảng mới. Rollback khôi phục đường dẫn đang gắn, không giữ metadata ảnh chưa sử dụng.

Tệp mới nằm trong `storage/app/private/images` trên disk local. Đường dẫn `/api/v1/images/{name}` đọc được công khai, không cần storage:link. Chỉ dùng kho này cho hình ảnh được phép công khai. Chứng từ giao hàng vẫn lưu riêng. Các đường dẫn cũ được giữ nguyên, không tải lại hoặc sao chép tệp.

## Rollback về phiên bản cũ

Tạm dừng ghi và sao lưu database cùng thư mục ảnh. Khi 000016 là migration mới nhất, chạy `php artisan migrate:rollback --step=1` bằng code hiện tại trước khi đổi phiên bản. Migration sao chép ảnh upload đang được sử dụng sang `public/catalog-images/`, kiểm tra SHA-256 và ghi đường dẫn tĩnh vào các bảng cũ. Nếu thiếu ảnh hoặc không thể ghi bản sao, khôi phục tệp hoặc quyền ghi rồi thử lại. Migration kiểm tra tệp trước khi sửa schema.

Giữ thư mục `public/catalog-images/` khi đổi bản phát hành, kể cả khi triển khai lại từ Git. Nếu web server chuyển sang thư mục khác, sao chép hoặc mount thư mục này vào public của bản cũ và kiểm tra URL `/catalog-images/{name}` trả đúng ảnh.

Kiểm thử từ `api` bằng `php -d extension=pdo_sqlite vendor/bin/phpunit --filter ImageLibraryTest` nếu PHP chưa bật pdo_sqlite mặc định.
