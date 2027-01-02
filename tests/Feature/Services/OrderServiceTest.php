<?php

namespace Tests\Feature\Services;

use App\Enum\OrderStatus;
use App\Enum\PaymentStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    private OrderService $orders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orders = new OrderService;
    }

    // ---- quote -----------------------------------------------------------------

    public function test_quote_of_an_empty_or_missing_cart_is_rejected(): void
    {
        $user = $this->makeUser();

        try {
            $this->orders->quote($user);
            $this->fail('No cart: expected a validation error.');
        } catch (ValidationException $exception) {
            $this->assertSame('Giỏ hàng đang trống.', $exception->errors()['checkout'][0]);
        }

        $this->addToCart($user, $this->makeProduct())->delete();
        $this->expectException(ValidationException::class);
        $this->orders->quote($user);
    }

    public function test_quote_prices_each_cart_line_at_the_current_display_price(): void
    {
        $user = $this->makeUser();
        $ring = $this->makeProduct(attributes: ['price' => 1000000, 'sale_price' => 800000]);
        $chain = $this->makeProduct(attributes: ['price' => 500000]);
        $this->addToCart($user, $ring, 2);
        $this->addToCart($user, $chain, 1);

        $lines = $this->orders->quote($user)->values();

        $this->assertCount(2, $lines);
        $this->assertSame(800000, $lines[0]['unit_price']);
        $this->assertSame(1600000, $lines[0]['line_total']);
        $this->assertSame(2, $lines[0]['quantity']);
        $this->assertTrue($lines[0]['product']->is($ring));
        $this->assertSame(500000, $lines[1]['unit_price']);
        $this->assertSame(2100000, $lines->sum('line_total'));
    }

    public function test_quote_for_buy_now_ignores_the_cart_and_uses_quantity_one(): void
    {
        $user = $this->makeUser();
        $this->addToCart($user, $this->makeProduct(), 3);
        $direct = $this->makeProduct(attributes: ['price' => 250000]);

        $lines = $this->orders->quote($user, $direct)->values();

        $this->assertCount(1, $lines);
        $this->assertSame(1, $lines[0]['quantity']);
        $this->assertSame(250000, $lines[0]['line_total']);
    }

    public function test_quote_rejects_out_of_stock_and_inactive_products_naming_the_product(): void
    {
        $user = $this->makeUser();
        $this->addToCart($user, $this->makeProduct(attributes: ['name' => 'Nhẫn Hết Hàng', 'stock' => 1]), 1)
            ->product->update(['stock' => 0]);

        try {
            $this->orders->quote($user);
            $this->fail('Expected failure for out-of-stock product.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Nhẫn Hết Hàng', $exception->errors()['checkout'][0]);
        }

        $inactive = $this->makeProduct(attributes: ['is_active' => false]);
        $this->expectException(ValidationException::class);
        $this->orders->quote($this->makeUser(), $inactive);
    }

    public function test_quote_signature_depends_on_the_live_price(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['price' => 100000]);
        $this->addToCart($user, $product, 1);

        $before = $this->orders->quoteSignature($this->orders->quote($user));
        $product->update(['sale_price' => 90000]);
        $after = $this->orders->quoteSignature($this->orders->quote($user));

        $this->assertNotSame($before, $after);
    }

    // ---- placeOrder ------------------------------------------------------------

    /** @return array<string, mixed> */
    private function checkoutData(\App\Models\User $user, ?\App\Models\Product $product = null, array $override = []): array
    {
        return array_replace([
            'checkout_token' => (string) Str::uuid(),
            'quote_signature' => $this->orders->quoteSignature($this->orders->quote($user, $product)),
            'customer_name' => 'Người Mua',
            'customer_phone' => '0900000000',
            'customer_address' => '1 Test Street',
            'customer_note' => 'Gói quà',
            'payment_method' => 'cod',
        ], $override);
    }

    public function test_place_order_from_cart_snapshots_lines_reduces_stock_and_clears_cart(): void
    {
        $user = $this->makeUser();
        $ring = $this->makeProduct(attributes: ['name' => 'Nhẫn', 'price' => 1000000, 'sale_price' => 800000, 'stock' => 5, 'thumbnail' => 't.jpg', 'material' => 'Vàng 18K']);
        $this->addToCart($user, $ring, 2);

        $order = $this->orders->placeOrder($user, $this->checkoutData($user));

        $this->assertMatchesRegularExpression('/^LJ-[A-Z0-9]{12}$/', $order->order_code);
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame($user->email, $order->customer_email);
        $this->assertSame('Gói quà', $order->customer_note);
        $this->assertSame(PaymentStatus::Unpaid->value, $order->payment_status);
        $this->assertSame(OrderStatus::Pending->value, $order->status);
        $this->assertEquals(1600000, $order->total_amount);

        $item = $order->items()->sole();
        $this->assertSame('Nhẫn', $item->product_name);
        $this->assertSame('Vàng 18K', $item->product_material);
        $this->assertSame('t.jpg', $item->product_thumbnail);
        $this->assertSame(800000, $item->unit_price);
        $this->assertSame(1000000, $item->original_price);
        $this->assertSame(2, $item->quantity);
        $this->assertSame(1600000, $item->line_total);

        $this->assertSame(3, $ring->fresh()->stock);
        $this->assertDatabaseEmpty('cart_items');
    }

    public function test_buy_now_keeps_the_cart_and_orders_one_unit(): void
    {
        $user = $this->makeUser();
        $cartItem = $this->addToCart($user, $this->makeProduct(), 2);
        $direct = $this->makeProduct(attributes: ['stock' => 4]);

        $order = $this->orders->placeOrder($user, $this->checkoutData($user, $direct), $direct);

        $this->assertSame(1, $order->items()->sole()->quantity);
        $this->assertSame(3, $direct->fresh()->stock);
        $this->assertModelExists($cartItem);
    }

    public function test_place_order_is_idempotent_for_the_same_checkout_token(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['stock' => 5]);
        $this->addToCart($user, $product, 1);
        $data = $this->checkoutData($user);

        $first = $this->orders->placeOrder($user, $data);
        $second = $this->orders->placeOrder($user, $data);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Order::query()->count());
        $this->assertSame(4, $product->fresh()->stock, 'stock is only taken once');
    }

    public function test_same_token_from_another_user_does_not_return_someone_elses_order(): void
    {
        $owner = $this->makeUser();
        $other = $this->makeUser();
        $this->addToCart($owner, $this->makeProduct(), 1);
        $this->addToCart($other, $this->makeProduct(), 1);
        $token = (string) Str::uuid();

        $ownerOrder = $this->orders->placeOrder($owner, $this->checkoutData($owner, null, ['checkout_token' => $token]));
        $otherOrder = $this->orders->placeOrder($other, $this->checkoutData($other, null, ['checkout_token' => $token]));

        $this->assertFalse($ownerOrder->is($otherOrder));
        $this->assertSame($other->id, $otherOrder->user_id);
    }

    public function test_place_order_rejects_a_stale_signature_without_side_effects(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['price' => 100000, 'stock' => 5]);
        $this->addToCart($user, $product, 1);
        $data = $this->checkoutData($user);
        $product->update(['price' => 120000]);

        try {
            $this->orders->placeOrder($user, $data);
            $this->fail('A changed price must invalidate the quote.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('checkout', $exception->errors());
        }

        $this->assertDatabaseEmpty('orders');
        $this->assertSame(5, $product->fresh()->stock);
        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_place_order_with_an_empty_cart_fails(): void
    {
        $user = $this->makeUser();

        $this->expectException(ValidationException::class);

        $this->orders->placeOrder($user, [
            'checkout_token' => (string) Str::uuid(), 'quote_signature' => str_repeat('0', 64),
            'customer_name' => 'x', 'customer_phone' => '0900000000', 'customer_address' => 'x', 'payment_method' => 'cod',
        ]);
    }

    // ---- cancel ----------------------------------------------------------------

    public function test_cancel_returns_stock_once_and_records_the_time(): void
    {
        $user = $this->makeUser();
        $ring = $this->makeProduct(attributes: ['stock' => 10]);
        $chain = $this->makeProduct(attributes: ['stock' => 5]);
        $this->addToCart($user, $ring, 3);
        $this->addToCart($user, $chain, 1);
        $order = $this->orders->placeOrder($user, $this->checkoutData($user));
        $this->assertSame([7, 4], [$ring->refresh()->stock, $chain->refresh()->stock]);

        $stale = Order::query()->findOrFail($order->id);
        $this->orders->cancel($order, ['admin_note' => 'Khách đổi ý']);
        $this->orders->cancel($stale);

        $this->assertSame([10, 5], [$ring->refresh()->stock, $chain->refresh()->stock]);
        $this->assertSame(OrderStatus::Cancelled->value, $order->status);
        $this->assertSame('Khách đổi ý', $order->admin_note);
        $this->assertNotNull($order->cancelled_at);
    }

    public function test_cancel_skips_items_whose_product_was_deleted(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();
        $order = $this->orders->placeOrder($user, $this->checkoutData($user, $product), $product);
        $product->delete();

        $this->assertSame(OrderStatus::Cancelled->value, $this->orders->cancel($order)->status);
    }

    public function test_cancel_rolls_stock_back_when_saving_the_order_fails(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['stock' => 10]);
        $order = $this->orders->placeOrder($user, $this->checkoutData($user, $product), $product);
        Order::updating(fn () => throw new \RuntimeException('save failed'));

        try {
            $this->orders->cancel($order);
            $this->fail('Expected the save to fail.');
        } catch (\RuntimeException) {
            $this->assertSame(9, $product->refresh()->stock);
            $this->assertSame(OrderStatus::Pending->value, $order->refresh()->status);
        }
    }

    // ---- profile helpers -------------------------------------------------------

    public function test_recent_for_user_returns_newest_first_limited_and_only_selected_columns(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $old = $this->makeOrder($user, ['created_at' => now()->subDays(3)]);
        $mid = $this->makeOrder($user, ['created_at' => now()->subDays(2)]);
        $new = $this->makeOrder($user, ['created_at' => now()->subDay()]);
        $this->makeOrder($other);

        $recent = $this->orders->recentForUser($user, 2);

        $this->assertSame([$new->id, $mid->id], $recent->pluck('id')->all());
        $this->assertNotContains($old->id, $recent->pluck('id')->all());
        $this->assertArrayNotHasKey('customer_address', $recent->first()->getAttributes());
        $this->assertCount(3, $this->orders->recentForUser($user));
    }

    public function test_count_for_user_counts_only_their_orders_and_excludes_deleted_ones(): void
    {
        $user = $this->makeUser();
        $this->makeOrder($user);
        $this->makeOrder($user)->delete();
        $this->makeOrder($this->makeUser());

        $this->assertSame(1, $this->orders->countForUser($user));
        $this->assertSame(0, $this->orders->countForUser($this->makeUser()));
    }
}
