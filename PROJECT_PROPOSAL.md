# 📄 PROJECT PROPOSAL (Bản cập nhật theo dự án thực tế)

## 📌 1. Thông tin chung

- **Tên đề tài:** Website Cửa Hàng Trang Sức — Luna Jewelry (Jewelry E-Commerce Application)
- **Nhóm sinh viên:**
  - Đinh Quốc Vương - 0030368
  - Đinh Đình Huy - 0013368
  - Đoàn Viết Huy - 0013568
- **Giảng viên hướng dẫn:** Phạm Hữu Tùng

---

## 🎯 2. Problem Statement (Bài toán)

### Vấn đề hiện tại
- Mua bán trang sức truyền thống và qua mạng xã hội còn phân tán, thiếu sự minh bạch thông tin và uy tín.
- Khách hàng gặp khó khăn trong việc tìm kiếm, lựa chọn theo nhu cầu cụ thể (chất liệu Vàng/Bạc/Kim cương, mẫu mã, khoảng giá).
- Số lượng tồn kho không được cập nhật theo thời gian thực, dễ dẫn đến tình trạng sản phẩm đã hết hàng nhưng khách vẫn đặt mua.
- Quy trình đặt hàng, chốt đơn và quản lý đơn mua trang sức còn thủ công, tốn nhiều thời gian xác nhận.
- Quản lý cửa hàng gặp khó khăn trong việc theo dõi tồn kho, đơn hàng, khách hàng và thống kê doanh thu bán hàng.

### Giải pháp đề xuất
- Xây dựng hệ thống website bán trang sức trực tuyến sử dụng **Laravel 13** kết hợp **Filament 3** giúp tự động hóa quy trình bán hàng và quản trị.
- **Phía Khách hàng (Storefront):**
  - Tìm kiếm tức thì (**Instant Product Search**) và lọc sản phẩm theo danh mục, chất liệu, khoảng giá, sắp xếp.
  - Xem thông tin chi tiết sản phẩm, bộ sưu tập hình ảnh và các sản phẩm liên quan.
  - Thêm vào giỏ hàng, hoặc **Mua ngay**, đặt hàng với **COD** hoặc **Chuyển khoản VietQR thủ công**.
  - Tự động **ghi nhớ số điện thoại và địa chỉ giao hàng** cho các đơn hàng sau.
  - Quản lý tài khoản cá nhân, xem lịch sử, **xem chi tiết từng đơn hàng** và hủy đơn khi đang chờ xác nhận.
- **Phía Quản trị (Admin Panel - Filament 3):**
  - Quản lý Danh mục, Sản phẩm (kèm nhiều ảnh), và Đơn hàng.
  - Xác nhận thanh toán chuyển khoản VietQR thủ công và cập nhật trạng thái đơn hàng.
  - Cập nhật tồn kho tự động theo thời gian thực (trừ kho khi đặt, hoàn kho khi hủy).
  - Theo dõi thống kê tổng quan (doanh thu, đơn hàng, sản phẩm) qua Dashboard Widget.

---

## 👥 3. Stakeholders

| Actor | Mô tả | Mục tiêu |
| --- | --- | --- |
| **User (Khách hàng)** | Người mua sắm trên website | Tìm kiếm, xem thông tin, đặt mua trang sức và theo dõi đơn hàng |
| **Admin / Staff** | Quản trị viên / Nhân viên cửa hàng | Vận hành cửa hàng, quản lý sản phẩm, kho hàng, xác nhận thanh toán & xử lý đơn hàng |

---

## 🧭 4. Mục tiêu hệ thống (Objectives)

- **Quản lý tập trung:** Quản lý thông tin sản phẩm trang sức, danh mục, hình ảnh, kho hàng và đơn hàng chính xác trên Filament Admin.
- **Tự động hóa quy trình:** Tự động hóa giỏ hàng, tính toán đơn hàng, trừ/hoàn tồn kho và gửi thông báo xác nhận đơn hàng.
- **Cập nhật real-time:** Cập nhật số lượng tồn kho ngay khi phát sinh đơn hàng mới hoặc khi đơn hàng bị hủy.
- **Tối ưu trải nghiệm (UX/UI):** Giao diện thiết kế sang trọng với Tailwind CSS & Alpine.js, hỗ trợ tìm kiếm tức thì và ghi nhớ địa chỉ giao hàng.
- **Hỗ trợ ra quyết định:** Cung cấp số liệu thống kê tổng quan trên trang quản trị.

---

## 📦 5. Phạm vi hệ thống (Scope)

### In-Scope
- Đăng ký / Đăng nhập / Quản lý hồ sơ người dùng (Laravel Breeze) và phân quyền (`Admin`, `Staff`, `User`).
- Tìm kiếm tức thì (**Instant Product Search**) và lọc sản phẩm (theo danh mục, chất liệu, khoảng giá, sắp xếp).
- Xem chi tiết sản phẩm (giá gốc/giá khuyến mãi, mô tả, bộ sưu tập ảnh, sản phẩm liên quan).
- Các trang thông tin thương hiệu & chính sách (**Về chúng tôi**, **Tin tức**, **Dịch vụ & Chính sách**).
- Quản lý giỏ hàng (thêm, cập nhật số lượng, xóa sản phẩm) và luồng **Mua ngay**.
- Đặt hàng (Checkout) với **COD** hoặc **hiển thị mã VietQR chuyển khoản thủ công**, tự động ghi nhớ SĐT & địa chỉ cho đơn sau.
- Quản lý đơn hàng của người dùng: xem lịch sử, **xem chi tiết đơn hàng**, hủy đơn khi chưa xác nhận/thanh toán.
- Quản trị hệ thống bằng **Filament 3**: CRUD Danh mục, Sản phẩm, Hình ảnh; Quản lý Đơn hàng, xác nhận thanh toán, chuyển trạng thái và thống kê tổng quan.

### Out-of-Scope
- Tích hợp cổng thanh toán tự động qua Webhook ngân hàng (VNPay, MoMo, ZaloPay).
- Hệ thống AI tư vấn trực tuyến cho khách hàng.

---

## ⚙️ 6. Mô tả hệ thống đề xuất (Solution Overview)

Hệ thống được xây dựng dưới dạng **Web Application trên nền tảng Laravel 13 (PHP 8.3+) theo kiến trúc MVC kết hợp Service Layer**:
- **Storefront (Khách hàng):** Render bằng Blade Templates, Tailwind CSS và Alpine.js; hỗ trợ tìm kiếm tức thì qua JSON API, giỏ hàng, thanh toán COD/VietQR và quản lý đơn hàng cá nhân.
- **Admin Panel:** Xây dựng bằng **Filament 3**, cung cấp giao diện quản trị trực quan cho Danh mục, Sản phẩm, Đơn hàng và Dashboard thống kê.

---

## 🏗️ 7. Kiến trúc dự kiến (Proposed Architecture)

### Lựa chọn kiến trúc
- **Monolithic Architecture / Mô hình MVC + Service Layer** trên nền tảng **Laravel 13**.

### Phân tầng hệ thống
1. **Route & Controller Layer:**
   - Định tuyến HTTP Request (`routes/web.php`, `routes/auth.php`).
   - **Form Request Validation** (`StoreOrderRequest`, `CancelOrderRequest`, `FilterProductRequest`, `ProfileUpdateRequest`,...) kiểm tra dữ liệu đầu vào trước khi xử lý.
   - Controller điều phối dữ liệu sang Service và trả về Blade View hoặc JSON Response.
2. **Service Layer (Business Logic):**
   - Chứa logic nghiệp vụ cốt lõi: `OrderService` (tính giá, tạo đơn, trừ/hoàn kho, lưu địa chỉ khách hàng), `ProductService`, `CategoryService`, `CartService`.
   - Tách biệt nghiệp vụ khỏi Controller giúp code sạch, dễ bảo trì và thuận tiện viết Feature/Unit Test.
3. **Model Layer (Eloquent ORM):**
   - Tương tác với cơ sở dữ liệu (SQLite / MySQL) thông qua **Eloquent ORM**.
   - Các Model chính: `User`, `Category`, `Product`, `ProductImage`, `Cart`, `CartItem`, `Order`, `OrderItem`, `Home`.

---

## 🧱 8. Công nghệ sử dụng (Tech Stack)

| Layer | Technology |
| --- | --- |
| **Backend** | PHP ^8.3, Laravel Framework ^13.17 |
| **Admin Panel** | Filament ^3.2 |
| **Authentication** | Laravel Breeze ^2.4 |
| **Frontend** | Blade Templates, Tailwind CSS, Alpine.js, Vite |
| **Database** | SQLite (Local/Test) / MySQL |
| **Testing & Quality** | PHPUnit ^12.5, Laravel Pint, Mockery, Faker |
| **Tools** | Git / GitHub, VS Code |

---

## 🧩 9. Danh sách chức năng chính (Core Features)

1. **Xác thực & Phân quyền (Auth):** Đăng ký, đăng nhập, quên mật khẩu, phân quyền `Admin`, `Staff`, `User`.
2. **Danh mục & Sản phẩm (Catalog):** Quản lý danh mục, sản phẩm kèm nhiều ảnh, giá bán/giá khuyến mãi, chất liệu, tồn kho.
3. **Tìm kiếm & Lọc nâng cao:** Instant Product Search trên thanh điều hướng; lọc theo danh mục, chất liệu, khoảng giá và sắp xếp.
4. **Giỏ hàng & Đặt hàng (Cart & Checkout):** Thêm/sửa/xóa giỏ hàng, Mua ngay, thanh toán COD hoặc VietQR thủ công, ghi nhớ SĐT & địa chỉ giao hàng.
5. **Quản lý tồn kho tự động:** Trừ tồn kho real-time khi đặt hàng và hoàn kho tự động khi hủy đơn.
6. **Trang cá nhân & Đơn hàng:** Cập nhật hồ sơ, đổi mật khẩu, xem lịch sử đơn hàng, xem chi tiết đơn hàng và hủy đơn.
7. **Quản trị Filament:** CRUD Danh mục/Sản phẩm, xử lý trạng thái đơn hàng, xác nhận thanh toán chuyển khoản, thống kê tổng quan (`StatsOverview`).

---

## 📅 10. Kế hoạch phát triển (10 tuần)

- **Tuần 1–2: Khảo sát, Phân tích & Thiết kế hệ thống:** Viết Project Proposal, khảo sát nghiệp vụ, vẽ sơ đồ UML (Use Case, Activity, Sequence, Class Diagram), thiết kế ERD, khởi tạo GitHub & Jira.
- **Tuần 3–4: Thiết kế Database & Kiến trúc Laravel:** Chuẩn hóa các bảng dữ liệu (`users`, `categories`, `products`, `product_images`, `carts`, `cart_items`, `orders`, `order_items`), ánh xạ sang Eloquent Models & Relationships.
- **Tuần 5–6: Khởi tạo môi trường & Khung dự án:** Cài đặt Laravel 13, Laravel Breeze, Filament 3, Tailwind CSS/Alpine.js; viết Migrations, Seeders, Factories và dựng khung Blade Layout (`layoutmaster`, `header`, `footer`).
- **Tuần 7–8: Lập trình chức năng Core:**
  - *Storefront:* Trang chủ, Danh sách & Chi tiết sản phẩm, Instant Search, Giỏ hàng, Checkout (COD & VietQR), Ghi nhớ địa chỉ, Chi tiết đơn hàng trong Tài khoản, Các trang Về chúng tôi / Tin tức / Dịch vụ.
  - *Admin (Filament):* CRUD Danh mục & Sản phẩm, Quản lý Đơn hàng, Xác nhận thanh toán, Widget thống kê.
- **Tuần 9–10: Kiểm thử, Triển khai & Hoàn thiện:** Viết & chạy Feature/Unit Tests (PHPUnit), format code (Laravel Pint), kiểm thử toàn bộ luồng nghiệp vụ, triển khai lên Server và hoàn thiện báo cáo + slide demo.

---

## 📊 11. Kết quả dự kiến

- **Hệ thống Web Laravel 13 hoàn chỉnh:** Vận hành ổn định trên môi trường Local và Server Deploy, giao diện sang trọng, phản hồi nhanh.
- **Nghiệp vụ đầy đủ & chính xác:** Đáp ứng trọn vẹn quy trình mua hàng (tìm kiếm, giỏ hàng, thanh toán COD/VietQR, theo dõi & hủy đơn) và quản trị trên Filament 3.
- **Tài liệu & Mã nguồn chất lượng:** Đầy đủ tài liệu phân tích thiết kế (UML, ERD), mã nguồn chuẩn mực với bộ kiểm thử PHPUnit đạt chuẩn.
