# Sóng Xanh Books

Website bán sách tiếng Việt bằng Laravel, có giao diện khách hàng và trang quản trị, chế độ sáng/tối và animation hỗ trợ giảm chuyển động.

## Chức năng

- Tìm kiếm, lọc sách, xem bìa và thông tin sách.
- Giỏ hàng cập nhật trực tiếp, đặt hàng, theo dõi đơn, đánh giá và hồ sơ cá nhân.
- Quản lý sách, danh mục, nhãn, nhà cung cấp, nhập kho, đơn hàng, người dùng và báo cáo.
- Thanh toán COD và kiểm tra chuyển khoản SePay khi đã cấu hình.

## Cài đặt

Cần PHP 8.3 trở lên, Composer, Node.js, npm và MySQL. Có thể dùng SQLite để chạy cục bộ.

```bash
# 1. Clone dự án về máy
git clone https://github.com/lethihuyennhung/php.git
cd php

# 2. Cài đặt thư viện PHP
composer install
npm ci

# 3. Tạo file môi trường và khóa ứng dụng
cp .env.example .env
php artisan key:generate

# 4. Cập nhật thông tin kết nối database trong .env, tạo database và chạy migration
mysql -u root -e "CREATE DATABASE IF NOT EXISTS bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate --seed
npm run build

# 5. Chạy server
php artisan serve
```

Trên PowerShell, dùng `Copy-Item .env.example .env` thay cho `cp` nếu cần. Khi dùng SQLite, tạo file `database/database.sqlite`, đặt `DB_CONNECTION=sqlite` và `DB_DATABASE` thành đường dẫn tuyệt đối tới file này trước khi chạy migration.

Mở `http://127.0.0.1:8000`. Không đưa `.env` hoặc database cục bộ lên Git.

## Tài khoản dùng thử

| Vai trò | Email | Mật khẩu |
| :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@bookstore.vn` | `password123` |
| **Khách hàng 1 (User)** | `user@bookstore.vn` | `password123` |
| **Khách hàng 2 (User)** | `minhanh@gmail.com` | `password123` |

Danh mục seed có 30 đầu sách kèm bìa và thông tin tham khảo. Giá, tồn kho, số liệu và đơn hàng dùng để minh họa. Đổi mật khẩu tài khoản mẫu trước khi triển khai thực tế.

## Kiểm thử

```bash
php artisan test
npm run build
```

## Thanh toán chuyển khoản

Điền `SEPAY_API_TOKEN`, `SEPAY_BANK_ID`, `SEPAY_BANK_NAME`, `SEPAY_ACCOUNT_NO` và `SEPAY_ACCOUNT_NAME` trong `.env`. Khi chưa cấu hình, trang thanh toán không tạo mã QR. Khóa API chỉ được sử dụng phía máy chủ.

## Dữ liệu
- `users`: Tài khoản Admin & Khách hàng (`is_admin`, `is_active`, `phone`, `address`, `avatar`)
- `suppliers`: Nhà cung cấp / Nhà xuất bản sách
- `categories`: Thể loại sách
- `books`: Sách (`supplier_id`, `category_id`, `title`, `slug`, `author`, `isbn`, `cover_image`, `price`, `sale_price`, `stock_quantity`, `pages`, `published_year`, `is_featured`, `is_active`)
- `tags` & `book_tag`: Nhãn sách (Quan hệ N-N)
- `import_receipts` & `import_receipt_details`: Phiếu nhập kho sách từ Nhà cung cấp
- `carts` & `cart_items`: Giỏ hàng của khách hàng
- `orders` & `order_items`: Đơn đặt hàng & Chi tiết đơn hàng
- `reviews`: Đánh giá & Bình luận sách (1–5 sao)
