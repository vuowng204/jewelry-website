<?php

namespace App\Services;

use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function quote(User $user, ?Product $product = null, bool $lockProducts = false): Collection
    {
        $quantities = $product === null
            ? ($user->cart()->first()?->items()->orderBy('product_id')->pluck('quantity', 'product_id') ?? collect())
            : collect([$product->id => 1]);

        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages(['checkout' => 'Giỏ hàng đang trống.']);
        }

        $products = Product::query()->with('category')->whereKey($quantities->keys()->all())
            ->orderBy('id')->when($lockProducts, fn ($query) => $query->lockForUpdate())->get()->keyBy('id');

        return $quantities->map(function (int $quantity, int $productId) use ($products): array {
            $item = $products->get($productId);

            if (! $item?->canFulfill($quantity)) {
                throw ValidationException::withMessages([
                    'checkout' => $item
                        ? "Sản phẩm «{$item->name}» không còn bán hoặc không đủ số lượng."
                        : 'Một sản phẩm không còn bán. Vui lòng kiểm tra lại giỏ hàng.',
                ]);
            }

            $price = (int) $item->display_price;

            return [
                'product' => $item,
                'quantity' => $quantity,
                'unit_price' => $price,
                'line_total' => $price * $quantity,
            ];
        });
    }

    public function quoteSignature(Collection $lines): string
    {
        return hash('sha256', json_encode(
            $lines->map(fn (array $line): array => [$line['product']->id, $line['quantity'], $line['unit_price']])
                ->values()->all(),
            JSON_THROW_ON_ERROR,
        ));
    }

    public function placeOrder(User $user, array $data, ?Product $product = null): Order
    {
        return DB::transaction(function () use ($user, $data, $product): Order {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $existingOrder = Order::query()->whereBelongsTo($user)
                ->where('checkout_token', $data['checkout_token'])->first();

            if ($existingOrder !== null) {
                return $existingOrder;
            }

            $lines = $this->quote($user, $product, lockProducts: true);

            if (! hash_equals($this->quoteSignature($lines), $data['quote_signature'])) {
                throw ValidationException::withMessages([
                    'checkout' => 'Sản phẩm, số lượng hoặc giá đã thay đổi. Vui lòng kiểm tra lại trước khi đặt hàng.',
                ]);
            }

            $order = Order::query()->create([
                'order_code' => 'LJ-'.Str::upper(Str::random(12)),
                'checkout_token' => $data['checkout_token'],
                'user_id' => $user->id,
                'customer_name' => $data['customer_name'],
                'customer_email' => $user->email,
                'customer_phone' => $data['customer_phone'],
                'customer_address' => $data['customer_address'],
                'customer_note' => $data['customer_note'] ?? null,
                'total_amount' => $lines->sum('line_total'),
                'payment_method' => $data['payment_method'],
                'payment_status' => PaymentStatus::Unpaid->value,
                'status' => OrderStatus::Pending->value,
            ]);

            foreach ($lines as $line) {
                $item = $line['product'];
                $order->items()->create([
                    'product_id' => $item->id,
                    'product_name' => $item->name,
                    'product_slug' => $item->slug,
                    'product_thumbnail' => $item->thumbnail,
                    'product_material' => $item->material,
                    'unit_price' => $line['unit_price'],
                    'original_price' => $item->price,
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);
                $item->decrement('stock', $line['quantity']);
            }

            if ($product === null) {
                $user->cart()->firstOrFail()->items()->delete();
            }

            return $order;
        }, 3);
    }

    /**
     * Hủy đơn và cộng lại tồn kho. Đơn đã hủy thì bỏ qua để không cộng kho hai lần.
     *
     * @param  array<string, mixed>  $attributes  Các trường khác cần lưu cùng lúc (ví dụ ghi chú admin).
     */
    public function cancel(Order $order, array $attributes = []): Order
    {
        DB::transaction(function () use ($order, $attributes): void {
            // [HỦY ĐƠN 6] Đọc lại đơn mới nhất và khóa dòng, để hai người không cùng hủy một lúc.
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status === OrderStatus::Cancelled->value) {
                return;
            }

            // Cập nhật theo thứ tự product_id giống placeOrder() để tránh deadlock.
            foreach ($locked->items()->whereNotNull('product_id')->orderBy('product_id')->get() as $item) {
                // Trả lại số lượng đã mua vào tồn kho.
                Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
            }

            $locked->update([
                // Trường gửi kèm: khách hủy thì có cancel_reason, admin hủy thì có thể có admin_note.
                ...$attributes,
                'status' => OrderStatus::Cancelled->value,
                'cancelled_at' => now(),
            ]);
        }, 3);

        return $order->refresh();
    }

    /**
     * [HỦY ĐƠN 5] Kiểm tra khách có được hủy đơn này không, được thì gọi cancel() để hủy.
     */
    public function cancelByCustomer(User $user, string $orderCode, ?string $reason = null): Order
    {
        // Lỗi giữa chừng thì hoàn tác tất cả; số 3 ở cuối là thử tối đa 3 lần nếu bị deadlock.
        return DB::transaction(function () use ($user, $orderCode, $reason): Order {
            // Chỉ tìm trong đơn của khách này, mã đơn của người khác sẽ ra 404.
            $order = $user->orders()
                ->where('order_code', $orderCode)
                // Khóa dòng đơn hàng, để admin không đổi trạng thái giữa lúc kiểm tra và lúc hủy.
                ->lockForUpdate()
                ->firstOrFail();

            // Kiểm tra lại ở server, vì trạng thái có thể đã đổi từ lúc khách mở trang.
            if (! $order->canBeCancelledByCustomer()) {
                throw ValidationException::withMessages([
                    'cancel' => 'Chỉ hủy được đơn đang chờ xử lý và chưa thanh toán. Vui lòng liên hệ cửa hàng.',
                ]);
            }

            // Dùng lại hàm cancel() mà admin đang dùng, để cộng kho và đổi trạng thái.
            return $this->cancel($order, ['cancel_reason' => $reason]);
        }, 3);
    }

    // Lấy đơn hàng ở profile user
    public function recentForUser(User $user, int $limit = 5): EloquentCollection
    {
        return $user->orders()
            // Cần payment_status để view biết đơn nào được hiện nút hủy.
            ->select(['id', 'order_code', 'status', 'payment_status', 'total_amount', 'created_at'])
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function countForUser(User $user): int
    {
        return $user->orders()->count();
    }
}
