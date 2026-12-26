# Tổng quan dự án: Jewelry Website

Dự án **Jewelry Website** là một ứng dụng web thương mại điện tử bán trang sức được xây dựng trên nền tảng **Laravel 13**, kết hợp **Filament 3** cho trang quản trị (Admin Panel) và **Laravel Breeze** + **Tailwind CSS** + **Alpine.js** cho giao diện người dùng.

---

## 1. Công nghệ sử dụng (Tech Stack)

- **Backend:** PHP `^8.3`, Laravel Framework `^13.17`
- **Admin Panel:** Filament `^3.2`
- **Authentication:** Laravel Breeze `^2.4`
- **Frontend:** Blade Templates, Tailwind CSS (`^3.1.0` / `@tailwindcss/vite ^4.0.0`), Alpine.js `^3.4.2`, Vite `^8.0.0`
- **Database:** Hỗ trợ SQLite (mặc định khi khởi tạo) / MySQL / PostgreSQL thông qua Eloquent ORM
- **Testing & Code Quality:** PHPUnit `^12.5.12`, Laravel Pint `^1.27`, Mockery, Faker

---

## 2. Kiến trúc & Cấu trúc thư mục chính

```text
app/
├── Filament/                  # Giao diện quản trị (Admin Panel)
│   ├── Resources/             # CRUD cho Category, Product, Order
│   └── Widgets/               # StatsOverview (thống kê tổng quan)
├── Http/
│   └── Controllers/           # Controller xử lý luồng người dùng
│       ├── Auth/              # Đăng nhập, đăng ký, quên mật khẩu (Breeze)
│       ├── HomeController.php # Trang chủ
│       ├── ProductController.php # Danh sách & chi tiết sản phẩm
│       ├── CartController.php # Xem giỏ hàng
│       ├── CartItemController.php # Thêm/sửa/xóa sản phẩm trong giỏ
│       ├── OrderController.php # Thanh toán, mua ngay, hoàn tất & hủy đơn
│       └── ProfileController.php # Quản lý thông tin cá nhân
└── Models/                    # Eloquent Models
    ├── User.php               # Người dùng (có phân quyền roles)
    ├── Category.php           # Danh mục sản phẩm (hỗ trợ slug)
    ├── Product.php            # Sản phẩm (hỗ trợ slug)
    ├── ProductImage.php       # Hình ảnh sản phẩm
    ├── Cart.php               # Giỏ hàng
    ├── CartItem.php           # Chi tiết sản phẩm trong giỏ
    ├── Order.php              # Đơn hàng
    ├── OrderItem.php          # Chi tiết sản phẩm trong đơn hàng
    └── Home.php               # Dữ liệu/cấu hình trang chủ

database/migrations/           # Định nghĩa cấu trúc bảng
routes/web.php                 # Định tuyến web cho người dùng
```

---

## 3. Các tính năng chính

### Phía người dùng (Storefront)
- **Trang chủ (`/`):** Hiển thị thông tin giới thiệu và sản phẩm nổi bật (`HomeController`).
- **Danh mục & Sản phẩm (`/san-pham`, `/{category:slug}/{product:slug}`):** Xem danh sách sản phẩm và chi tiết từng sản phẩm theo đường dẫn thân thiện SEO (slug).
- **Xác thực tài khoản:** Đăng ký, đăng nhập, xác thực email, quản lý hồ sơ (`/profile`, `/dashboard`) qua Laravel Breeze.
- **Giỏ hàng (`/gio-hang`):** Yêu cầu đăng nhập (`auth` middleware). Hỗ trợ thêm sản phẩm vào giỏ, cập nhật số lượng và xóa sản phẩm (`CartController`, `CartItemController`).
- **Đặt hàng & Thanh toán (`/thanh-toan`):**
  - Thanh toán từ giỏ hàng (`/thanh-toan`).
  - Mua ngay một sản phẩm (`/thanh-toan/mua-ngay/{product}`).
  - Xem trang hoàn tất đơn hàng (`/thanh-toan/hoan-tat/{orderCode}`).
  - Hủy đơn hàng (`/don-hang/{orderCode}/huy`).

### Phía quản trị (Admin Panel - Filament)
- Quản lý **Danh mục** (`CategoryResource`).
- Quản lý **Sản phẩm** (`ProductResource`) kèm hình ảnh (`ProductImage`).
- Quản lý **Đơn hàng** (`OrderResource`).
- **Dashboard thống kê** (`StatsOverview` widget).

---

## 4. Hướng dẫn cài đặt & chạy dự án (Local)

### Yêu cầu môi trường
- PHP >= 8.3, Composer
- Node.js & npm

### Các bước cài đặt nhanh
Dự án đã cấu hình sẵn script `setup` trong `composer.json`:

```bash
composer setup
```

Lệnh trên sẽ tự động thực hiện:
1. Cài đặt các gói PHP (`composer install`).
2. Tạo file `.env` từ `.env.example` (nếu chưa có) và sinh `APP_KEY`.
3. Chạy database migrations (`php artisan migrate --force`).
4. Cài đặt các gói JS (`npm install`) và build assets (`npm run build`).

### Chạy môi trường phát triển (Development)
```bash
composer dev
```
Hoặc chạy riêng lẻ:
```bash
php artisan serve
npm run dev
```

### Chạy kiểm thử (Testing) & Format code
- Chạy toàn bộ test: `composer test` (hoặc `php artisan test`)
- Chạy Unit test: `composer test:unit`
- Chạy Feature test: `composer test:feature`
- Format code PHP theo chuẩn Laravel Pint: `vendor/bin/pint`
