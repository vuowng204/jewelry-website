# Luna Jewelry – Website bán trang sức

![CI](https://github.com/vuowng204/jewelry-website/actions/workflows/ci.yml/badge.svg)
![CD](https://github.com/vuowng204/jewelry-website/actions/workflows/cd.yml/badge.svg)

Website bán trang sức xây dựng bằng Laravel, gồm trang cửa hàng cho khách và trang quản trị cho nhân viên.

## Chức năng chính

**Khách hàng**

- Xem sản phẩm theo danh mục; tìm kiếm, lọc theo giá và chất liệu, sắp xếp, phân trang.
- Đăng ký, đăng nhập, đăng xuất, đặt lại mật khẩu, cập nhật hồ sơ.
- Giỏ hàng, mua ngay, đặt hàng (COD hoặc chuyển khoản) và xem các đơn đã đặt.
- Nhận email khi đơn hàng được xác nhận.

**Quản trị (`/admin`)**

- Quản lý danh mục, sản phẩm và ảnh sản phẩm.
- Quản lý đơn hàng: lọc, xem, chuyển trạng thái, ghi chú nội bộ.
- Phân quyền theo vai trò:

| Vai trò | Vào `/admin` | Thêm, sửa | Xóa |
|---|---|---|---|
| Admin | Có | Có | Có |
| Staff | Có | Có | Không |
| User | Không | Không | Không |

Đơn hàng chỉ được tạo từ trang cửa hàng, không tạo trong trang quản trị.

## Công nghệ

Laravel 13, Filament 3, Blade, Tailwind CSS 3, Alpine.js, Vite, MySQL, PHPUnit, Docker, GitHub Actions.

## Yêu cầu

- PHP 8.3 đến 8.5, bật các extension `intl`, `zip`, `mbstring`, `fileinfo` và `pdo_mysql`
- Composer 2
- Node.js 22.12 trở lên
- MySQL hoặc MariaDB (có thể dùng XAMPP)

Nếu dùng XAMPP, kiểm tra phiên bản bằng `php -v`. Extension chưa bật thì bỏ dấu `;` trước dòng tương ứng trong `php.ini`, ví dụ `extension=intl`.

## Cài đặt

**1. Tải mã nguồn và cài thư viện**

```sh
git clone https://github.com/vuowng204/jewelry-website.git
cd jewelry-website
composer install
npm ci
```

**2. Tạo file `.env`**

```sh
php -r "copy('.env.example', '.env');"
php artisan key:generate
```

**3. Cấu hình database**

Tạo database trống tên `jewelry_website` (ví dụ bằng phpMyAdmin), rồi sửa trong `.env`:

```ini
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=jewelry_website
DB_USERNAME=root
DB_PASSWORD=
```

`APP_URL` phải đúng địa chỉ bạn dùng để mở web **trước khi** chạy bước 4, vì đường dẫn ảnh của sản phẩm mẫu được tạo từ giá trị này.

**4. Tạo bảng, dữ liệu mẫu và liên kết thư mục ảnh**

```sh
php artisan migrate --seed
php artisan storage:link
```

**5. Build giao diện và chạy**

```sh
npm run build
php artisan serve
```

- Cửa hàng: <http://localhost:8000>
- Quản trị: <http://localhost:8000/admin>

Khi sửa giao diện, mở thêm một terminal chạy `npm run dev` để trang tự cập nhật.

## Tài khoản demo

Mật khẩu chung: `password`

| Vai trò | Email |
|---|---|
| Admin | `admin@example.com` |
| Staff | `staff@example.com` |
| User | `user@example.com` |

Dữ liệu mẫu còn có 6 danh mục, 30 sản phẩm và 5 đơn hàng của tài khoản User, mỗi đơn một trạng thái.

> Chỉ dùng các tài khoản này trên máy local. Chạy lại `php artisan db:seed` sẽ đưa dữ liệu mẫu về giá trị ban đầu, kể cả những sản phẩm mẫu bạn đã sửa.

## Cấu hình thêm (không bắt buộc)

| Biến trong `.env` | Tác dụng |
|---|---|
| `MAIL_*` | Mặc định `MAIL_MAILER=log`, email được ghi vào `storage/logs/laravel.log`. Điền thông tin SMTP để gửi thật. |
| `BANK_TRANSFER_QR` | Đường dẫn ảnh QR chuyển khoản, tính từ thư mục `public`, ví dụ `images/qr.png`. |

## Chạy bằng Docker

Cần Docker Desktop, không cần cài PHP, Node hay MySQL trên máy.

1. Sao chép `.env.example` thành `.env`.
2. Tạo khóa ứng dụng, rồi dán kết quả vào dòng `APP_KEY=` trong `.env`:

   ```sh
   docker compose build
   docker compose run --rm --no-deps app php artisan key:generate --show
   ```

3. Khởi động. Các bảng được tạo tự động:

   ```sh
   docker compose up -d
   ```

4. Khi <http://localhost:8088> đã mở được, thêm dữ liệu mẫu:

   ```sh
   docker compose exec app php artisan db:seed
   ```

Dừng bằng `docker compose down`. Dữ liệu vẫn được giữ lại.

## Kiểm thử

```sh
composer test
```

Test dùng SQLite trong bộ nhớ nên không ảnh hưởng database của bạn, nhưng PHP cần bật extension `pdo_sqlite`. Cách chạy từng nhóm test và đo coverage: [tests/README.md](tests/README.md).

GitHub Actions tự chạy test với mỗi pull request vào `main`. Khi code được đưa vào `main`, test chạy lại rồi Docker image được build và đẩy lên Docker Hub.

## Cấu trúc thư mục

| Thư mục | Nội dung |
|---|---|
| `app/Http` | Controller, middleware và form request (validation) |
| `app/Services` | Xử lý nghiệp vụ: sản phẩm, giỏ hàng, đơn hàng |
| `app/Models` | Model và quan hệ giữa các bảng |
| `app/Filament` | Trang quản trị |
| `app/Policies` | Phân quyền theo vai trò |
| `database` | Migration, seeder và factory |
| `resources/views` | Giao diện Blade |
| `routes` | Khai báo đường dẫn |
| `tests` | Unit test và feature test |

## Lỗi thường gặp

| Hiện tượng | Cách xử lý |
|---|---|
| `could not find driver` | Bật extension `pdo_mysql` trong `php.ini`. |
| `Vite manifest not found` | Chạy `npm run build`. |
| Ảnh tải lên từ trang quản trị không hiện | Chạy `php artisan storage:link`. |
| Ảnh sản phẩm mẫu không hiện | Sửa `APP_URL` trong `.env` cho đúng địa chỉ đang mở, rồi chạy lại `php artisan db:seed`. |
