<?php

namespace Tests\Feature\Models;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

/**
 * Relations, scopes and casts that only make sense against a real (sqlite) database.
 * The in-memory behaviour of the same models is covered in tests/Unit/Models.
 */
class ModelPersistenceTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    public function test_cart_relations_round_trip(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();
        $item = $this->addToCart($user, $product, 2);
        $cart = Cart::query()->sole();

        $this->assertTrue($cart->user->is($user));
        $this->assertTrue($user->cart->is($cart));
        $this->assertCount(1, $cart->items);
        $this->assertTrue($item->cart->is($cart));
        $this->assertTrue($item->product->is($product));
    }

    public function test_cart_items_are_deleted_with_their_cart(): void
    {
        $this->addToCart($this->makeUser(), $this->makeProduct());

        Cart::query()->sole()->delete();

        $this->assertDatabaseEmpty('cart_items');
    }

    public function test_order_relations_round_trip(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct();
        $order = $this->makeOrder($user, ['total_amount' => 2000000]);
        $item = OrderItem::query()->create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_name' => $product->name,
            'unit_price' => 1000000, 'quantity' => 2, 'line_total' => 2000000,
        ]);

        $this->assertTrue($order->user->is($user));
        $this->assertTrue($user->orders->first()->is($order));
        $this->assertCount(1, $order->items);
        $this->assertTrue($item->order->is($order));
        $this->assertTrue($item->product->is($product));
        $this->assertSame(2000000, $order->fresh()->subtotal);
        $this->assertEquals(2000000, $order->total_amount);
    }

    public function test_orders_are_soft_deleted(): void
    {
        $order = $this->makeOrder($this->makeUser());

        $order->delete();

        $this->assertSoftDeleted($order);
        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, Order::withTrashed()->count());
    }

    public function test_category_hierarchy_scope_and_products(): void
    {
        $parent = $this->makeCategory(['name' => 'Trang sức']);
        $child = $this->makeCategory(['parent_id' => $parent->id, 'name' => 'Dây chuyền']);
        $hidden = $this->makeCategory(['is_active' => false]);
        $product = $this->makeProduct($child);

        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->first()->is($child));
        $this->assertTrue($child->products->first()->is($product));
        $this->assertTrue($product->category->is($child));
        $this->assertEqualsCanonicalizing(
            [$parent->id, $child->id],
            Category::query()->active()->pluck('id')->all(),
        );
        $this->assertFalse(Category::query()->active()->whereKey($hidden->id)->exists());
    }

    public function test_product_scope_casts_and_images_are_ordered(): void
    {
        $category = $this->makeCategory();
        $active = $this->makeProduct($category, ['stock' => '5', 'is_active' => 1, 'is_featured' => 0]);
        $this->makeProduct($category, ['is_active' => false]);
        ProductImage::query()->create(['product_id' => $active->id, 'path' => 'b.jpg', 'sort_order' => 2]);
        ProductImage::query()->create(['product_id' => $active->id, 'path' => 'a.jpg', 'sort_order' => 1]);

        $fresh = Product::query()->active()->sole();

        $this->assertTrue($fresh->is($active));
        $this->assertTrue($fresh->is_active);
        $this->assertFalse($fresh->is_featured);
        $this->assertSame(5, $fresh->stock);
        $this->assertSame(['a.jpg', 'b.jpg'], $fresh->images->pluck('path')->all());
    }

    public function test_new_users_default_to_the_customer_role(): void
    {
        $user = \App\Models\User::query()->create(['name' => 'N', 'email' => 'n@example.test', 'password' => 'x']);

        $this->assertTrue($user->fresh()->isUser());
    }
}
