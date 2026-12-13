<div align="center">

# Sóng Xanh Books

**Website bán sách trực tuyến tiếng Việt xây dựng bằng Laravel 13**  
*Trải nghiệm mua sắm hiện đại với chế độ Sáng/Tối, giỏ hàng thời gian thực, xác thực thanh toán SePay và hệ thống quản trị toàn diện.*

[![PHP](https://img.shields.io/badge/PHP-%5E8.3-777BB4?style=flat-square)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square)](https://laravel.com/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=flat-square)](https://getbootstrap.com/)
[![Vite](https://img.shields.io/badge/Vite-8-646CFF?style=flat-square)](https://vitejs.dev/)
[![MySQL](https://img.shields.io/badge/MySQL-8%2B-4479A1?style=flat-square)](https://www.mysql.com/)
[![License](https://img.shields.io/badge/License-MIT-22C55E?style=flat-square)](LICENSE)

[Tính năng](#tính-năng-nổi-bật) | [Công nghệ](#công-nghệ-sử-dụng) | [Cài đặt](#hướng-dẫn-cài-đặt) | [Tài khoản mẫu](#tài-khoản-dùng-thử) | [Thanh toán SePay](#cấu-hình-thanh-toán-sepay) | [Cơ sở dữ liệu](#thiết-kế-cơ-sở-dữ-liệu) | [Kiểm thử](#kiểm-thử)

</div>

---

## Giới thiệu

**Sóng Xanh Books** là ứng dụng thương mại điện tử bán sách tiếng Việt được phát triển trên nền tảng **Laravel 13**, tích hợp đầy đủ hai không gian riêng biệt cho **Khách hàng (Storefront)** và **Quản trị viên (Admin Panel)**.

Dự án chú trọng vào cả **trải nghiệm người dùng** (chuyển đổi Sáng/Tối, hỗ trợ giảm chuyển động `prefers-reduced-motion`, tìm kiếm gợi ý nhanh, giỏ hàng mượt mà) lẫn **độ an toàn vận hành** (chống tranh chấp đồng thời khi đặt hàng, xác thực chuyển khoản phía máy chủ, kiểm thử tự động cho các luồng nghiệp vụ và bảo mật).

---

## Tính năng nổi bật

### Không gian Khách hàng (Storefront)
- **Khám phá & tìm kiếm sách:** Duyệt sách theo danh mục, thẻ (tag), sách mới, bán chạy, đang giảm giá; hỗ trợ **tìm kiếm gợi ý trực tiếp** (`/books-suggest`) và xem chi tiết bìa sách, thông tin xuất bản, giá ưu đãi, tồn kho.
- **Giỏ hàng linh hoạt:** Hỗ trợ mua sắm cho cả **khách vãng lai (Session)** và **thành viên (Database)**; tự động gộp giỏ hàng khi đăng nhập hoặc đăng ký; cập nhật số lượng và phản hồi trực tiếp không cần tải lại trang.
- **Đặt hàng & Thanh toán:** Hỗ trợ thanh toán khi nhận hàng (**COD**) và **chuyển khoản ngân hàng qua mã QR SePay** tự động đối chiếu giao dịch.
- **Theo dõi đơn hàng & Mua lại:** Xem lịch sử đơn hàng, chi tiết trạng thái, hủy đơn hợp lệ và đặt mua lại nhanh (`reorder`).
- **Đánh giá & Hồ sơ cá nhân:** Gửi đánh giá 1–5 sao kèm bình luận cho sách; quản lý thông tin cá nhân và đổi mật khẩu.
- **Giao diện hiện đại & Tiếp cận (Accessibility):** Hỗ trợ chế độ **Sáng / Tối**, thiết kế responsive, điều hướng bàn phím (`skip-link`, `aria-live`) và tôn trọng tùy chọn giảm chuyển động của hệ điều hành.

### Không gian Quản trị (Admin Panel — `/admin`)
- **Tổng quan & Báo cáo:** Theo dõi số liệu vận hành tại Dashboard, xem báo cáo thống kê và **xuất dữ liệu CSV** (sách, đơn hàng, báo cáo).
- **Quản lý Kho sách:** Thêm/sửa/xóa sách, cập nhật nhanh (`quick-update`), bật/tắt trạng thái hiển thị hoặc sách nổi bật; quản lý **Danh mục** và **Thẻ sách**.
- **Nhà cung cấp & Nhập kho:** Quản lý danh sách nhà cung cấp (tìm kiếm AJAX), lập và tra cứu **Phiếu nhập kho** (`import_receipts`) tự động cập nhật tồn kho.
- **Quản lý Đơn hàng:** Tra cứu, lọc đơn hàng, cập nhật trạng thái xử lý và trạng thái thanh toán.
- **Người dùng & Kiểm duyệt đánh giá:** Khóa/mở khóa tài khoản, phân quyền quản trị, đặt lại mật khẩu; duyệt, ẩn hoặc xóa đánh giá của khách hàng.

### Bảo mật & Độ tin cậy
- **Kiểm soát truy cập chặt chẽ:** Middleware phân quyền `CheckAdmin`, tự động thu hồi phiên nếu tài khoản bị khóa (`EnsureActiveAccount`), và kiểm tra tham số truy vấn (`ValidateQueryParameters`).
- **Chống spam & Brute-force:** Giới hạn tần suất (`throttle`) trên các luồng đăng nhập, đăng ký, kiểm tra và xác nhận thanh toán.
- **An toàn giao dịch đồng thời:** Sử dụng session locking (`->block(10, 10)`) trên các thao tác giỏ hàng và đặt hàng để tránh race condition.
- **Xác thực thanh toán phía máy chủ:** Đối chiếu chính xác tài khoản nhận, số tiền, mã đơn hàng qua SePay API và lưu `payment_transaction_id` để ngăn dùng một giao dịch cho nhiều đơn hàng.
- **Upload tệp an toàn:** Xác định phần mở rộng ảnh bìa sách từ phía máy chủ thay vì tin cậy tên tệp người dùng gửi lên.

---

## Công nghệ sử dụng

| Thành phần | Công nghệ |
| :--- | :--- |
| **Backend** | PHP `^8.3`, Laravel `^13.17` |
| **Frontend** | Blade Templates, Bootstrap 5, Bootstrap Icons, Custom CSS/JS |
| **Build Tool** | Vite 8, Tailwind CSS 4 |
| **Cơ sở dữ liệu** | MySQL 8+ (hoặc SQLite cho môi trường cục bộ) |
| **Thanh toán** | COD, SePay Bank Transfer Verification API |
| **Kiểm thử & Code Style** | PHPUnit 12, Laravel Pint, Mockery |

---

## Hướng dẫn cài đặt

### Yêu cầu hệ thống
- **PHP** `>= 8.3` (kèm các extension phổ biến: `pdo_mysql` hoặc `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`)
- **Composer** `>= 2.x`
- **Node.js** `>= 20.x` & **npm**
- **MySQL** `>= 8.0` (hoặc **SQLite** nếu muốn chạy nhanh cục bộ)

### Cài đặt với MySQL

```bash
# 1. Clone dự án
git clone https://github.com/lethihuyennhung/php.git
cd php

# 2. Cài đặt thư viện PHP và Frontend
composer install
npm ci

# 3. Khởi tạo file môi trường và tạo APP_KEY
cp .env.example .env
php artisan key:generate
```

> [!NOTE]
> Trên **Windows PowerShell**, dùng `Copy-Item .env.example .env` thay cho lệnh `cp`.

```bash
# 4. Tạo database (cập nhật DB_USERNAME, DB_PASSWORD trong .env nếu cần)
mysql -u root -e "CREATE DATABASE IF NOT EXISTS bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 5. Chạy migration, nạp dữ liệu mẫu và build assets
php artisan migrate --seed
npm run build

# 6. Khởi chạy máy chủ phát triển
php artisan serve
```

Truy cập ứng dụng tại: **`http://127.0.0.1:8000`**

<details>
<summary><strong>Chạy nhanh với SQLite (không cần cài MySQL)</strong></summary>

1. Tạo file rỗng `database/database.sqlite`:
   - Linux/macOS: `touch database/database.sqlite`
   - Windows PowerShell: `New-Item database/database.sqlite -ItemType File`
2. Cập nhật file `.env`:
   ```env
   DB_CONNECTION=sqlite
   DB_DATABASE=/duong/dan/tuyet/doi/toi/database/database.sqlite
   ```
3. Chạy `php artisan migrate --seed`, `npm run build` và `php artisan serve`.

</details>

> [!CAUTION]
> Tuyệt đối không commit file `.env` hoặc file database cục bộ chứa thông tin nhạy cảm lên Git.

---

## Tài khoản dùng thử

Sau khi chạy `php artisan migrate --seed`, hệ thống sẽ tự động khởi tạo **30 đầu sách kèm ảnh bìa**, danh mục, thẻ, nhà cung cấp, phiếu nhập kho, đơn hàng và đánh giá mẫu cùng các tài khoản sau:

| Vai trò | Email | Mật khẩu | Trang mặc định sau đăng nhập |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@bookstore.vn` | `password123` | `/admin/suppliers` (và `/admin`) |
| **Khách hàng 1 (User)** | `user@bookstore.vn` | `password123` | `/` |
| **Khách hàng 2 (User)** | `minhanh@gmail.com` | `password123` | `/` |

> [!WARNING]
> Giá bán, tồn kho và đơn hàng trong dữ liệu seed chỉ mang tính minh họa. Hãy đổi toàn bộ mật khẩu mặc định trước khi triển khai lên môi trường thực tế.

---

## Cấu hình thanh toán SePay

Để bật tính năng tạo mã QR và tự động kiểm tra chuyển khoản ngân hàng, cấu hình các biến sau trong file `.env`:

| Biến môi trường | Mô tả | Ví dụ |
| :--- | :--- | :--- |
| `SEPAY_API_TOKEN` | API Token từ tài khoản SePay (chỉ dùng phía server) | `your_sepay_api_token` |
| `SEPAY_BANK_ID` | Mã ngân hàng thụ hưởng | `MB` |
| `SEPAY_BANK_NAME` | Tên hiển thị ngân hàng | `"MB Bank (Ngân hàng Quân Đội)"` |
| `SEPAY_ACCOUNT_NO` | Số tài khoản nhận thanh toán | `0123456789` |
| `SEPAY_ACCOUNT_NAME` | Tên chủ tài khoản | `NGUYEN VAN A` |

Khi chưa cấu hình đầy đủ thông tin SePay, trang thanh toán sẽ không tạo mã QR và không cho phép tự xác nhận thanh toán chuyển khoản.

---

## Thiết kế cơ sở dữ liệu

Hệ thống gồm **13 bảng nghiệp vụ chính** liên kết chặt chẽ giữa kho sách, nhập hàng, giỏ hàng, đơn hàng và đánh giá:

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    USERS ||--o| CARTS : owns
    USERS ||--o{ REVIEWS : writes
    USERS ||--o{ IMPORT_RECEIPTS : creates

    SUPPLIERS ||--o{ BOOKS : supplies
    SUPPLIERS ||--o{ IMPORT_RECEIPTS : provides
    CATEGORIES ||--o{ BOOKS : classifies

    BOOKS ||--o{ BOOK_TAG : tagged
    TAGS ||--o{ BOOK_TAG : labels
    BOOKS ||--o{ IMPORT_RECEIPT_DETAILS : stocked_in
    IMPORT_RECEIPTS ||--o{ IMPORT_RECEIPT_DETAILS : contains
    BOOKS ||--o{ CART_ITEMS : added_to
    CARTS ||--o{ CART_ITEMS : contains
    BOOKS ||--o{ ORDER_ITEMS : ordered_in
    ORDERS ||--o{ ORDER_ITEMS : contains
    BOOKS ||--o{ REVIEWS : receives
```

<details>
<summary><strong>Chi tiết các bảng dữ liệu</strong></summary>

- `users`: Tài khoản Admin và Khách hàng (`is_admin`, `is_active`, `phone`, `address`, `avatar`).
- `suppliers`: Thông tin nhà cung cấp / nhà xuất bản (`tax_code`, `is_active`, ...).
- `categories`: Thể loại sách (`name`, `slug`, `description`).
- `books`: Thông tin sách (`supplier_id`, `category_id`, `title`, `slug`, `author`, `isbn`, `cover_image`, `price`, `sale_price`, `stock_quantity`, `pages`, `published_year`, `is_featured`, `is_active`).
- `tags` & `book_tag`: Nhãn sách (quan hệ nhiều–nhiều).
- `import_receipts` & `import_receipt_details`: Phiếu nhập kho và chi tiết từng đầu sách nhập từ nhà cung cấp.
- `carts` & `cart_items`: Giỏ hàng gắn với tài khoản người dùng.
- `orders` & `order_items`: Đơn đặt hàng (`order_code`, `payment_method`, `payment_status`, `payment_transaction_id`, `status`, ...) và chi tiết sản phẩm trong đơn.
- `reviews`: Đánh giá 1–5 sao, bình luận và trạng thái kiểm duyệt (`is_approved`).

</details>

---

## Cấu trúc thư mục

```text
php/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # Controllers cho Storefront & Admin/
│   │   ├── Middleware/           # CheckAdmin, EnsureActiveAccount, ValidateQueryParameters
│   │   └── Requests/             # Form Request validation
│   ├── Models/                   # 12 Eloquent Models nghiệp vụ
│   └── Support/                  # Tiện ích xuất CSV (Csv.php)
├── database/
│   ├── data/books.json           # Dữ liệu danh mục 30 đầu sách mẫu
│   ├── factories/                # Factories cho kiểm thử & seed
│   ├── migrations/               # Lịch sử schema cơ sở dữ liệu
│   ├── seeders/                  # DatabaseSeeder & BookCatalogSeeder
│   └── bookstore.sql             # File SQL tham khảo
├── public/
│   ├── css/ & js/                # Style, theme sáng/tối & motion
│   ├── images/books/             # Ảnh bìa sách
│   └── vendor/                   # Bootstrap 5 & Bootstrap Icons cục bộ
├── resources/views/
│   ├── admin/                    # Giao diện quản trị
│   ├── auth/                     # Đăng nhập & Đăng ký
│   ├── books/, cart/, orders/    # Giao diện mua sắm khách hàng
│   ├── components/ & layouts/    # Blade components & shell layout
├── routes/web.php                # Định tuyến toàn bộ ứng dụng
└── tests/Feature/                # Bộ kiểm thử nghiệp vụ, giao diện & bảo mật
```

---

## Kiểm thử

Dự án đi kèm bộ kiểm thử tự động bao phủ luồng thương mại điện tử, dữ liệu mẫu, kiểm tra đầu vào, hiển thị giao diện và hồi quy bảo mật (`SecurityRegressionTest`, `CommerceRegressionTest`, `AuditWorkflowTest`, `InputValidationTest`, `InterfaceRenderingTest`, `BookCatalogSeederTest`).

```bash
# Chạy toàn bộ bộ test PHPUnit
php artisan test

# Kiểm tra build production frontend
npm run build

# Định dạng mã nguồn theo chuẩn Laravel Pint
./vendor/bin/pint --test
```

---

## Giấy phép

Dự án được phát hành theo giấy phép [MIT License](https://opensource.org/licenses/MIT).
