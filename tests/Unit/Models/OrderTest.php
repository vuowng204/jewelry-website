<?php

namespace Tests\Unit\Models;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Tests\TestCase;

class OrderTest extends TestCase
{
    public function test_order_relations(): void
    {
        $order = new Order;

        $this->assertInstanceOf(BelongsTo::class, $order->user());
        $this->assertInstanceOf(User::class, $order->user()->getRelated());
        $this->assertInstanceOf(HasMany::class, $order->items());
        $this->assertSame('order_id', $order->items()->getForeignKeyName());
    }

    public function test_order_uses_soft_deletes(): void
    {
        $this->assertContains(SoftDeletes::class, class_uses_recursive(Order::class));
    }

    public function test_money_columns_are_cast_to_whole_number_strings(): void
    {
        $order = new Order(['total_amount' => 2000000.4, 'shipping_fee' => 30000, 'discount_amount' => '0']);

        $this->assertSame('2000000', $order->total_amount);
        $this->assertSame('30000', $order->shipping_fee);
        $this->assertSame('0', $order->discount_amount);
    }

    public function test_timestamp_columns_are_cast_to_dates(): void
    {
        $order = new Order(['paid_at' => '2026-01-02 03:04:05', 'cancelled_at' => null]);

        $this->assertSame('2026-01-02 03:04:05', $order->paid_at->format('Y-m-d H:i:s'));
        $this->assertNull($order->cancelled_at);
    }

    public function test_subtotal_sums_line_totals_of_loaded_items(): void
    {
        $order = new Order;
        $order->setRelation('items', new Collection([
            new OrderItem(['line_total' => 1500000]),
            new OrderItem(['line_total' => 500000]),
        ]));

        $this->assertSame(2000000, $order->subtotal);
    }

    public function test_subtotal_of_an_empty_order_is_zero(): void
    {
        $order = new Order;
        $order->setRelation('items', new Collection);

        $this->assertSame(0, $order->subtotal);
    }

    public function test_order_item_casts_numbers_and_dates(): void
    {
        $item = new OrderItem([
            'order_id' => '1', 'product_id' => '2', 'unit_price' => '50000.0',
            'original_price' => '70000', 'quantity' => '3', 'line_total' => '150000',
        ]);

        foreach (['order_id' => 1, 'product_id' => 2, 'unit_price' => 50000, 'original_price' => 70000, 'quantity' => 3, 'line_total' => 150000] as $column => $expected) {
            $this->assertSame($expected, $item->{$column}, $column);
        }
    }

    public function test_order_item_relations(): void
    {
        $item = new OrderItem;

        $this->assertInstanceOf(BelongsTo::class, $item->order());
        $this->assertInstanceOf(Order::class, $item->order()->getRelated());
        $this->assertInstanceOf(BelongsTo::class, $item->product());
        $this->assertInstanceOf(Product::class, $item->product()->getRelated());
    }

    public function test_product_image_url_resolution(): void
    {
        $this->assertNull((new ProductImage)->url);
        $this->assertSame('https://cdn.test/a.jpg', (new ProductImage(['path' => 'https://cdn.test/a.jpg']))->url);
        $this->assertSame(asset('storage/p/a.jpg'), (new ProductImage(['path' => '/p/a.jpg']))->url);
        $this->assertInstanceOf(BelongsTo::class, (new ProductImage)->product());
    }
}
