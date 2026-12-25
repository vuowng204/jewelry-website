# Kiểm thử

| Thư mục | Loại | Quy ước |
|---|---|---|
| `tests/Unit` | Unit test **thuần** | Không chạm database, không gọi HTTP. Model được dựng trong bộ nhớ (`new Product([...])`, `setRelation()`), không `save()`. Enum, policy, service helper chạy trên `PHPUnit\Framework\TestCase`; chỉ những test cần helper của Laravel (`asset()`, validator, `abort()`) mới dùng `Tests\TestCase`. Không dùng `RefreshDatabase`. |
| `tests/Feature` | Kiểm thử tích hợp | Dùng SQLite in-memory + `RefreshDatabase`: service có query, controller/route, auth, phân quyền, checkout. |
| `tests/Support` | Helper | `BuildsStoreData` (tạo user/danh mục/sản phẩm/đơn), `MakesFormRequests`. |

Admin (Filament) có test cho quyền truy cập, quyền xóa, validation và hủy đơn (`tests/Feature/Filament`), nhưng bị loại khỏi báo cáo coverage (`phpunit.xml`).

## Chạy test

```sh
composer test            # toàn bộ
composer test:unit       # chỉ unit
composer test:feature    # chỉ feature
composer test:coverage   # đo coverage -> coverage/html/index.html, coverage/clover.xml
```

> Khi chạy bằng AI agent, `laravel/pao` rút gọn output. Đặt `PAO_DISABLE=1` để xem output đầy đủ của PHPUnit.

## Đo coverage cần driver (PCOV hoặc Xdebug)

PHP trên máy phải nạp một trong hai extension. Nếu không có, PHPUnit báo
`No code coverage driver available` và không chạy test.

**PCOV (nhẹ, nhanh – khuyến nghị)**
1. Tải bản `php_pcov` khớp phiên bản PHP, thread-safety (TS/NTS) và x64 từ
   <https://downloads.php.net/~windows/pecl/releases/pcov/>, chép `php_pcov.dll` vào thư mục `ext` của PHP.
2. Thêm vào `php.ini`:
   ```ini
   extension=pcov
   pcov.enabled=1
   ```
3. Kiểm tra: `php -m | findstr pcov`

**Xdebug**: cài extension, đặt `xdebug.mode=coverage` (script `composer test:coverage` đã set `XDEBUG_MODE=coverage`).

CI (`.github/workflows/ci.yml`) bật PCOV bằng `coverage: pcov`, in bảng coverage ở log và đính kèm báo cáo HTML dạng artifact `coverage-report`.
