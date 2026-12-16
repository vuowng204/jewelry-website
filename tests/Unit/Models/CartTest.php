<?php

namespace Tests\Unit\Models;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class CartTest extends TestCase
{
    public function test_cart_relations(): void
    {
        $cart = new Cart;

        $this->assertInstanceOf(BelongsTo::class, $cart->user());
        $this->assertInstanceOf(User::class, $cart->user()->getRelated());
        $this->assertInstanceOf(HasMany::class, $cart->items());
        $this->assertSame('cart_id', $cart->items()->getForeignKeyName());
        $this->assertSame(['user_id'], $cart->getFillable());
    }

    public function test_cart_item_relations_and_casts(): void
    {
        $item = new CartItem(['product_id' => 3, 'quantity' => '4']);

        $this->assertSame(4, $item->quantity);
        $this->assertInstanceOf(BelongsTo::class, $item->cart());
        $this->assertInstanceOf(Cart::class, $item->cart()->getRelated());
        $this->assertInstanceOf(BelongsTo::class, $item->product());
        $this->assertInstanceOf(Product::class, $item->product()->getRelated());
        $this->assertSame(['product_id', 'quantity'], $item->getFillable());
    }

    public function test_line_total_uses_the_sale_price_when_discounted(): void
    {
        $item = $this->itemFor(['price' => 1000000, 'sale_price' => 800000], 3);

        $this->assertSame(2400000, $item->lineTotal());
    }

    public function test_line_total_uses_the_regular_price_without_discount(): void
    {
        $item = $this->itemFor(['price' => 1000000, 'sale_price' => null], 2);

        $this->assertSame(2000000, $item->lineTotal());
    }

    public function test_cart_subtotal_is_the_sum_of_line_totals(): void
    {
        $items = collect([
            $this->itemFor(['price' => 1500000, 'sale_price' => null], 2),
            $this->itemFor(['price' => 2000000, 'sale_price' => 1800000], 1),
        ]);

        $this->assertSame(4800000, $items->sum(fn (CartItem $item): int => $item->lineTotal()));
        $this->assertSame(3, $items->sum('quantity'));
    }

    /** @param array<string, mixed> $product */
    private function itemFor(array $product, int $quantity): CartItem
    {
        $item = new CartItem(['quantity' => $quantity]);
        $item->setRelation('product', new Product($product + ['is_active' => true]));

        return $item;
    }
}
