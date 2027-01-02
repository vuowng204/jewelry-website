<?php

namespace Database\Seeders;

use App\Enum\OrderStatus;
use App\Enum\PaymentMethod;
use App\Enum\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    // Không gửi email xác nhận khi seed đơn mẫu.
    use WithoutModelEvents;

    /**
     * Đơn hàng mẫu của khách demo. Cần chạy sau UserSeeder và ProductSeeder.
     */
    public function run(): void
    {
        $customer = User::query()->where('email', 'user@example.com')->firstOrFail();

        $orders = [
            [
                'order_code' => 'LJ-DEMO0001',
                'status' => OrderStatus::Pending,
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => PaymentStatus::Unpaid,
                'created_at' => now()->subHours(2),
                'items' => ['nhan-nguyet-quang' => 1],
            ],
            [
                'order_code' => 'LJ-DEMO0002',
                'status' => OrderStatus::Confirmed,
                'payment_method' => PaymentMethod::BankTransfer,
                'payment_status' => PaymentStatus::Paid,
                'created_at' => now()->subDays(2),
                'paid_at' => now()->subDays(2)->addHour(),
                'confirmed_at' => now()->subDay(),
                'items' => ['bong-tai-ngoc-trai' => 1, 'vong-tay-charm-rose' => 2],
            ],
            [
                'order_code' => 'LJ-DEMO0003',
                'status' => OrderStatus::Shipping,
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => PaymentStatus::Unpaid,
                'created_at' => now()->subDays(4),
                'confirmed_at' => now()->subDays(3),
                'shipped_at' => now()->subDay(),
                'items' => ['day-chuyen-mat-trang' => 1],
            ],
            [
                'order_code' => 'LJ-DEMO0004',
                'status' => OrderStatus::Completed,
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => PaymentStatus::Paid,
                'created_at' => now()->subDays(10),
                'confirmed_at' => now()->subDays(9),
                'shipped_at' => now()->subDays(8),
                'completed_at' => now()->subDays(6),
                'paid_at' => now()->subDays(6),
                'items' => ['nhan-cuoi-diamond' => 2, 'charm-hinh-trai-tim' => 1],
            ],
            [
                'order_code' => 'LJ-DEMO0005',
                'status' => OrderStatus::Cancelled,
                'payment_method' => PaymentMethod::Cod,
                'payment_status' => PaymentStatus::Unpaid,
                'created_at' => now()->subDays(7),
                'cancelled_at' => now()->subDays(6),
                'cancel_reason' => 'Khách đổi ý',
                'items' => ['vong-tay-da-ruby' => 1],
            ],
        ];

        foreach ($orders as $order) {
            $this->seedOrder($customer, $order);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function seedOrder(User $customer, array $data): void
    {
        $quantities = $data['items'];
        unset($data['items']);

        $items = collect($quantities)->map(function (int $quantity, string $slug): array {
            $product = Product::query()->where('slug', $slug)->firstOrFail();
            $price = (int) $product->display_price;

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'product_slug' => $product->slug,
                'product_thumbnail' => $product->thumbnail,
                'product_material' => $product->material,
                'unit_price' => $price,
                'original_price' => $product->price,
                'quantity' => $quantity,
                'line_total' => $price * $quantity,
            ];
        });

        // withTrashed: đơn mẫu đã xóa mềm vẫn giữ order_code (unique), nên khôi phục thay vì tạo mới.
        $order = Order::withTrashed()->firstOrNew(['order_code' => $data['order_code']]);

        $order->forceFill([
            'paid_at' => null,
            'confirmed_at' => null,
            'shipped_at' => null,
            'completed_at' => null,
            'cancelled_at' => null,
            'cancel_reason' => null,
            ...$data,
            'status' => $data['status']->value,
            'payment_method' => $data['payment_method']->value,
            'payment_status' => $data['payment_status']->value,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '0900000000',
            'customer_address' => '1 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh',
            'total_amount' => $items->sum('line_total'),
            'deleted_at' => null,
        ])->save();

        $order->items()->delete();
        $order->items()->createMany($items->values()->all());
    }
}
