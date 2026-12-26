<?php

namespace Tests\Feature\Http;

use App\Enum\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class CustomerCancelOrderTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    private User $user;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->makeUser();
        $this->product = $this->makeProduct(attributes: ['stock' => 8]);
    }

    private function makeOrderWithItem(array $attributes = []): Order
    {
        $order = $this->makeOrder($this->user, $attributes);
        $order->items()->create([
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'unit_price' => 1000000,
            'quantity' => 2,
            'line_total' => 2000000,
        ]);

        return $order;
    }

    public function test_customer_cancels_a_pending_order_and_stock_is_returned(): void
    {
        $order = $this->makeOrderWithItem();

        $this->actingAs($this->user)->get('/profile')->assertSee(route('orders.cancel', $order->order_code));
        $this->patch(route('orders.cancel', $order->order_code), ['cancel_reason' => 'Đặt nhầm size'])
            ->assertRedirect(route('profile.edit').'#recent-orders-card')
            ->assertSessionHas('status', 'order-cancelled');

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled->value, $order->status);
        $this->assertSame('Đặt nhầm size', $order->cancel_reason);
        $this->assertNotNull($order->cancelled_at);
        $this->assertSame(10, $this->product->refresh()->stock);
    }

    public function test_the_reason_is_optional_but_limited(): void
    {
        $order = $this->makeOrderWithItem();
        $this->actingAs($this->user)->from('/profile');

        $this->patch(route('orders.cancel', $order->order_code), ['cancel_reason' => str_repeat('a', 256)])
            ->assertSessionHasErrors('cancel_reason');
        $this->assertSame(OrderStatus::Pending->value, $order->refresh()->status);

        $this->patch(route('orders.cancel', $order->order_code))->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Cancelled->value, $order->refresh()->status);
        $this->assertNull($order->cancel_reason);
    }

    #[DataProvider('ordersThatCannotBeCancelled')]
    public function test_other_orders_cannot_be_cancelled(array $attributes): void
    {
        $order = $this->makeOrderWithItem($attributes);

        $this->actingAs($this->user)->get('/profile')->assertDontSee(route('orders.cancel', $order->order_code));
        $this->from('/profile')->patch(route('orders.cancel', $order->order_code))
            ->assertRedirect('/profile')
            ->assertSessionHasErrors('cancel');

        $this->assertSame($attributes['status'], $order->refresh()->status);
        $this->assertSame(8, $this->product->refresh()->stock);
    }

    public static function ordersThatCannotBeCancelled(): array
    {
        return [
            'confirmed' => [['status' => 'confirmed']],
            'shipping' => [['status' => 'shipping']],
            'already cancelled' => [['status' => 'cancelled']],
            'pending but paid' => [['status' => 'pending', 'payment_status' => 'paid']],
        ];
    }

    public function test_guests_and_other_customers_cannot_cancel_the_order(): void
    {
        $order = $this->makeOrderWithItem();

        $this->patch(route('orders.cancel', $order->order_code))->assertRedirect(route('login'));
        $this->actingAs($this->makeUser())->patch(route('orders.cancel', $order->order_code))->assertNotFound();

        $this->assertSame(OrderStatus::Pending->value, $order->refresh()->status);
    }
}
