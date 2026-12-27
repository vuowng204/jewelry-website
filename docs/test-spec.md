# Tài liệu Đặc tả Kiểm thử (Test Specification) — Jewelry Website

Tài liệu này mô tả chi tiết các module đã triển khai trong codebase (Laravel 13 + Filament 3) làm cơ sở viết **Unit Test** và **Feature Test**.

---

## 1. Module Auth & Profile

### 1.1. Đăng ký, Đăng nhập, Quên mật khẩu, Xác thực Email (Laravel Breeze)
- **Files & Methods:**
  - `routes/auth.php`
  - `app/Http/Controllers/Auth/*` (`AuthenticatedSessionController`, `RegisteredUserController`, `PasswordResetLinkController`, `NewPasswordController`, `VerifyEmailController`, `PasswordController`, `EmailVerificationPromptController`, `EmailVerificationNotificationController`, `ConfirmablePasswordController`)
  - `app/Models/User.php` (`canAccessPanel()`, `hasRole()`, `isAdmin()`, `isStaff()`, `isUser()`)
  - `app/Enums/UserRole.php` (`Admin`, `Staff`, `User`)
- **Middleware / Auth:** `guest` cho login/register/reset-password; `auth` cho logout/verify-email/password.update.
- **Output mong đợi:** Redirect về `/dashboard` hoặc `/` sau khi đăng nhập/đăng ký thành công; `302` redirect về `/login` nếu chưa xác thực.
- **Side effect DB:** Insert/update bảng `users`, tạo/xóa session.

### 1.2. Quản lý Hồ sơ & Lịch sử đơn hàng (`ProfileController`)
- **Files & Methods:**
  - `routes/web.php`: `GET /profile` (`profile.edit`), `PATCH /profile` (`profile.update`), `DELETE /profile` (`profile.destroy`)
  - `app/Http/Controllers/ProfileController.php`: `edit()`, `update()`, `destroy()`
  - `app/Http/Requests/ProfileUpdateRequest.php`
  - `app/Services/OrderService.php`: `recentForUser()`, `countForUser()`
- **Input & Validation:**
  - `edit()`: query `orders_limit` (kẹp trong khoảng `5..50`, mặc định `5`).
  - `update()`: `name`, `email` (unique ngoại trừ user hiện tại).
  - `destroy()`: `password` (`required`, `current_password`, error bag `userDeletion`).
- **Output mong đợi:**
  - `edit()`: View `profile.edit` (`200`) kèm `orders`, `totalOrders`, `hasMoreOrders`, `nextOrdersLimit`.
  - `update()`: Redirect `profile.edit` với `status = profile-updated`.
  - `destroy()`: Logout, invalidate session, redirect `/`.
- **Side effect DB:**
  - `update()`: Cập nhật `users.name`, `users.email`; nếu đổi `email` thì đặt `email_verified_at = null`.
  - `destroy()`: Xóa bản ghi `users`.
- **Nhánh rẽ & Điều kiện biên:**
  - `orders_limit < 5` → ép về `5`; `orders_limit > 50` → ép về `50`.
  - `[CẦN RÀ SOÁT NGHIỆP VỤ]`: `ProfileUpdateRequest` chưa cho phép cập nhật `phone` và `address` trực tiếp từ trang Profile (hiện chỉ tự động lưu khi đặt hàng ở `OrderService::placeOrder()`).

---

## 2. Module Product, Category & Pages

### 2.1. Danh sách & Lọc sản phẩm (`ProductController@index`)
- **Files & Methods:**
  - `routes/web.php`: `GET /san-pham` (`products.index`)
  - `app/Http/Controllers/ProductController.php`: `index()`
  - `app/Http/Requests/FilterProductRequest.php`: `rules()`, `filters()`
  - `app/Services/ProductService.php`: `list()`, `materials()`
  - `app/Services/CategoryService.php`: `listActive()`
- **Input & Validation:**
  - `category` (`nullable|string|max:255`), `price` (`nullable|array`), `material` (`nullable|array`), `q` (`nullable|string|max:255`), `sort` (`nullable|string`).
- **Output mong đợi:** View `products.index` (`200`) với danh sách sản phẩm phân trang và bộ lọc đã chuẩn hóa.
- **Nhánh rẽ & Điều kiện biên:**
  - `price` hoặc `sort` không nằm trong `ProductService::PRICE_RANGES` / `SORT_OPTIONS` → bị loại bỏ/fallback về mặc định.
  - Chỉ hiển thị sản phẩm `is_active = true` thuộc danh mục `is_active = true`.

### 2.2. Chi tiết sản phẩm (`ProductController@show`)
- **Files & Methods:**
  - `routes/web.php`: `GET /{category:slug}/{product:slug}` (`products.show`, `scopeBindings()`)
  - `app/Http/Controllers/ProductController.php`: `show()`
  - `app/Services/ProductService.php`: `detail()`, `related()`
  - `app/Models/Product.php`: `canFulfill()`, `displayPrice` (`display_price`), `hasDiscount` (`has_discount`), `galleryUrls()`
- **Output mong đợi:** View `products.show` (`200`); `404` nếu `product` không thuộc `category` (nhờ `scopeBindings()`) hoặc không active.

### 2.3. Instant Product Search (`ProductController@search`)
- **Files & Methods:**
  - `routes/web.php`: `GET /san-pham/tim-kiem` (`products.search`)
  - `app/Http/Controllers/ProductController.php`: `search()`
- **Input:** Query `q` (string).
- **Output mong đợi:** JSON `200` dạng `{"data": [{id, name, price, thumbnail, url}, ...]}` tối đa 6 sản phẩm.
- **Nhánh rẽ & Điều kiện biên:**
  - `q` rỗng hoặc toàn khoảng trắng (`mb_strlen(trim($q)) < 1`) → trả về `{"data": []}` ngay, không query DB.
  - `price` dùng `$product->display_price` (lấy `sale_price` nếu `has_discount`, ngược lại lấy `price`).
  - `[CẦN RÀ SOÁT NGHIỆP VỤ]`: Chưa có throttle/rate-limit riêng cho route `products.search`.

### 2.4. Các trang thông tin (`PageController`)
- **Files & Methods:** `routes/web.php`, `app/Http/Controllers/PageController.php` (`about()`, `news()`, `services()`).
- **Output mong đợi:** View `pages.about`, `pages.news`, `pages.services` (`200`). Nếu `slug` không hợp lệ → fallback về topic/policy mặc định.

---

## 3. Module Cart (Giỏ hàng)

- **Files & Methods:**
  - `routes/web.php` (nhóm `auth`):
    - `GET /gio-hang` (`cart.show`) → `CartController@show`
    - `POST /gio-hang/san-pham/{product}` (`cart.items.store`) → `CartItemController@store`
    - `PATCH /gio-hang/{item}` (`cart.items.update`, `whereNumber('item')`) → `CartItemController@update`
    - `DELETE /gio-hang/{item}` (`cart.items.destroy`, `whereNumber('item')`) → `CartItemController@destroy`
  - `app/Http/Requests/StoreCartItemRequest.php`, `UpdateCartItemRequest.php`
  - `app/Services/CartService.php`: `getOrCreateForUser()`, `items()`, `addItem()`, `updateItem()`, `removeItem()`, `checkQuantity()`
- **Input & Validation:**
  - `quantity`: `required|integer|min:1|max:2147483647`.
- **Auth:** Yêu cầu đăng nhập (`auth` middleware). `updateItem` và `removeItem` truy vấn qua `$user->cart()->firstOrFail()->items()->findOrFail($itemId)` nên chặn sửa/xóa item của user khác (`404`).
- **Output mong đợi:**
  - `show()`: View `cart.show` (`200`) với `items`, `subtotal`, `canCheckout`.
  - `store()` / `update()` / `destroy()`: Redirect `cart.show`.
- **Side effect DB:** Insert/update/delete trên `carts` và `cart_items` trong `DB::transaction(..., 3)` với `lockForUpdate()` trên `users`.
- **Nhánh rẽ & Điều kiện biên:**
  - `quantity <= 0` hoặc vượt `stock` hoặc sản phẩm/danh mục ngừng bán (`! $product->canFulfill($quantity)`) → ném `ValidationException`.
  - Thêm cùng 1 sản phẩm nhiều lần → cộng dồn `quantity` rồi kiểm tra tồn kho tổng.

---

## 4. Module Order / Checkout / VietQR

### 4.1. Tạo đơn & Thanh toán (`OrderController@create`, `OrderController@store`, `OrderService`)
- **Files & Methods:**
  - `routes/web.php` (nhóm `auth`):
    - `GET /thanh-toan` (`checkout.create`), `POST /thanh-toan` (`checkout.store`)
    - `GET /thanh-toan/mua-ngay/{product}` (`checkout.buy`), `POST /thanh-toan/mua-ngay/{product}` (`checkout.buy.store`)
    - `GET /thanh-toan/hoan-tat/{orderCode}` (`checkout.complete`) → `OrderController@show`
  - `app/Http/Requests/StoreOrderRequest.php`
  - `app/Services/OrderService.php`: `quote()`, `quoteSignature()`, `placeOrder()`
  - `app/Models/Order.php`: `buildVietQrUrl()`, `vietQrUrl()`
  - `config/checkout.php`
- **Input & Validation (`StoreOrderRequest`):**
  - `customer_name`: `required|string|max:255`
  - `customer_phone`: `required|string|regex:/^\+?\d[\d .()\-]{6,19}$/`
  - `customer_address`: `required|string|max:1000`
  - `customer_note`: `nullable|string|max:2000`
  - `payment_method`: `required|in:cod,bank_transfer`
  - `checkout_token`: `required|uuid`
  - `quote_signature`: `required|regex:/^[a-f0-9]{64}$/`
- **Output mong đợi:**
  - `create()`: View `checkout.create` (`200`) hoặc redirect về `cart.show` / `products.index` nếu giỏ rỗng / sản phẩm hết hàng.
  - `store()`: Redirect `checkout.complete` với `order_code`.
  - `show()`: View `checkout.complete` (`200`, hiển thị mã VietQR nếu `bank_transfer` và chưa `paid`), hoặc `404` nếu sai chủ đơn.
- **Side effect DB (`placeOrder` trong `DB::transaction`):**
  - Insert `orders` (`status = pending`, `payment_status = unpaid`, `order_code = LJ-...`).
  - Insert `order_items` (snapshot `unit_price`, `original_price`, `quantity`, `line_total`).
  - Decrement `products.stock` theo `quantity`.
  - Update `users.phone` và `users.address` để ghi nhớ địa chỉ cho đơn sau.
  - Nếu đặt từ giỏ hàng (`$product === null`): xóa toàn bộ `cart_items` của user.
- **Nhánh rẽ & Điều kiện biên:**
  - Trùng `checkout_token` của cùng user → trả về `$existingOrder` (idempotent, không tạo đơn thứ 2, không trừ kho lần 2).
  - Sai `quote_signature` (giá/số lượng thay đổi) → ném `ValidationException`.
  - Hết hàng khi `lockProducts: true` → rollback transaction.

### 4.2. Xem chi tiết đơn hàng & Hủy đơn (`OrderController@detail`, `OrderController@cancel`)
- **Files & Methods:**
  - `routes/web.php` (nhóm `auth`):
    - `GET /don-hang/{orderCode}` (`orders.show`) → `OrderController@detail`
    - `PATCH /don-hang/{orderCode}/huy` (`orders.cancel`) → `OrderController@cancel`
  - `app/Http/Requests/CancelOrderRequest.php` (`cancel_reason`: `nullable|string|max:255`)
  - `app/Services/OrderService.php`: `cancelByCustomer()`, `cancel()`
  - `app/Models/Order.php`: `canBeCancelledByCustomer()`
- **Output mong đợi:**
  - `detail()`: View `orders.show` (`200`); `404` nếu không phải đơn của user đang đăng nhập.
  - `cancel()`: Redirect `profile.edit#recent-orders-card` với `status = order-cancelled`.
- **Side effect DB:**
  - `cancel()`: Cộng lại `products.stock` theo `order_items` (theo thứ tự `product_id`), cập nhật `orders.status = cancelled`, `cancelled_at = now()`, `cancel_reason`.
- **Nhánh rẽ & Điều kiện biên:**
  - Đơn đã `cancelled` → `cancel()` bỏ qua, không cộng kho lần 2.
  - Đơn không ở trạng thái `pending` hoặc đã `paid` (`! canBeCancelledByCustomer()`) → `cancelByCustomer()` ném `ValidationException`.

---

## 5. Module Filament Admin

- **Files & Methods:**
  - `app/Filament/Resources/CategoryResource.php`
  - `app/Filament/Resources/ProductResource.php`
  - `app/Filament/Resources/OrderResource.php` (actions: `confirmPayment`, `updateStatus`, `edit`)
  - `app/Filament/Widgets/StatsOverview.php`
  - `app/Enum/OrderStatus.php`: `allowedTransitions()`
- **Auth / Policy:** `User::canAccessPanel()` chỉ cho phép `UserRole::Admin` hoặc `UserRole::Staff`.
- **Hành vi chính trên `OrderResource`:**
  - `confirmPayment`: Chỉ hiện khi `payment_status !== 'paid'` và `status !== 'cancelled'`. Khi xác nhận: set `payment_status = paid`, `paid_at = now()`; nếu `status === 'pending'` thì chuyển luôn `status = confirmed`, `confirmed_at = now()`.
  - `updateStatus`: Chỉ cho phép chuyển sang các trạng thái trong `OrderStatus::allowedTransitions($record->status)`. Nếu chọn `Cancelled` → gọi `OrderService::cancel($record)` để hoàn kho.
  - `[CẦN RÀ SOÁT NGHIỆP VỤ]`: Trong `OrderResource::form()`, trường `status` và `payment_status` ở trang Edit vẫn có thể chỉnh tay trực tiếp (ngoài action `updateStatus`), cần cân nhắc khóa hoặc validate chuyển trạng thái ở form Edit để tránh bỏ qua logic hoàn kho khi chọn `cancelled`.

---

## 6. Phân loại Unit Test vs Feature Test

| Loại Test | Phạm vi khuyến nghị |
| --- | --- |
| **Unit Test** (`tests/Unit`) | - `OrderStatus::allowedTransitions()` (mọi trạng thái & chuỗi đầu vào)<br>- `Order::canBeCancelledByCustomer()` (tổ hợp `status` × `payment_status`)<br>- `Order::buildVietQrUrl()` / `vietQrUrl()` (có/không cấu hình `bank_id`, `account_no`, `amount`)<br>- `Product::canFulfill()`, `hasDiscount`, `displayPrice`<br>- `User::hasRole()`, `isAdmin()`, `isStaff()`, `isUser()`, `canAccessPanel()` |
| **Feature Test** (`tests/Feature`) | - Toàn bộ luồng Auth & Profile (`ProfileController`, `orders_limit` biên)<br>- `ProductController` (`index` filter/sort, `show` scopeBindings `404`, `search` JSON)<br>- `CartController` & `CartItemController` (auth, cộng dồn số lượng, vượt tồn kho, chặn sửa/xóa item user khác)<br>- `OrderController` & `OrderService` (checkout từ giỏ/mua ngay, idempotency `checkout_token`, sai `quote_signature`, trừ/hoàn kho, lưu `users.phone`/`address`, xem `orders.show`, hủy đơn)<br>- Filament `OrderResource` (phân quyền `User` bị `403`, `Admin`/`Staff` truy cập được, action `confirmPayment`, action `updateStatus` sang `Cancelled` hoàn kho) |
