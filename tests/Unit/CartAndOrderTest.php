<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_relationships_work_as_expected(): void
    {
        // Arrange
        $user = User::create([
            'name' => 'Buyer',
            'email' => 'buyer-cart@example.com',
            'password' => bcrypt('password'),
            'roles' => UserRole::User,
        ]);

        $category = Category::create([
            'name' => 'Bông tai',
            'slug' => 'bong-tai-cart',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Bông tai bạc',
            'slug' => 'bong-tai-bac-cart',
            'price' => 1000000,
            'stock' => 20,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $cart = Cart::create(['user_id' => $user->id]);
        $cartItem = $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        // Act
        $cartUser = $cart->user;
        $cartItems = $cart->items;
        $itemProduct = $cartItem->product;

        // Assert
        $this->assertTrue($cartUser->is($user));
        $this->assertCount(1, $cartItems);
        $this->assertTrue($itemProduct->is($product));
    }

    public function test_order_relationships_work_as_expected(): void
    {
        // Arrange
        $user = User::create([
            'name' => 'Buyer',
            'email' => 'buyer-order@example.com',
            'password' => bcrypt('password'),
            'roles' => UserRole::User,
        ]);

        $category = Category::create([
            'name' => 'Bông tai',
            'slug' => 'bong-tai-order',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Bông tai bạc',
            'slug' => 'bong-tai-bac-order',
            'price' => 1000000,
            'stock' => 20,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $order = Order::create([
            'user_id' => $user->id,
            'order_code' => 'ORD-TEST-001',
            'customer_name' => 'Buyer',
            'customer_email' => 'buyer-order@example.com',
            'customer_phone' => '0901234567',
            'customer_address' => '123 Le Loi',
            'total_amount' => 2000000,
            'status' => 'pending',
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => 1000000,
            'quantity' => 2,
            'line_total' => 2000000,
        ]);

        // Act
        $orderUser = $order->user;
        $orderItems = $order->items;
        $itemProduct = $orderItem->product;

        // Assert
        $this->assertTrue($orderUser->is($user));
        $this->assertCount(1, $orderItems);
        $this->assertTrue($itemProduct->is($product));
        $this->assertEquals(2000000, $order->total_amount);
    }

    public function test_cart_total_quantity_and_amount_calculation(): void
    {
        // Arrange
        $user = User::create([
            'name' => 'Buyer',
            'email' => 'buyer-multi@example.com',
            'password' => bcrypt('password'),
            'roles' => UserRole::User,
        ]);

        $category = Category::create([
            'name' => 'Vòng tay',
            'slug' => 'vong-tay',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $productA = Product::create([
            'category_id' => $category->id,
            'name' => 'Vòng tay A',
            'slug' => 'vong-tay-a',
            'price' => 1500000,
            'stock' => 10,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $productB = Product::create([
            'category_id' => $category->id,
            'name' => 'Vòng tay B',
            'slug' => 'vong-tay-b',
            'price' => 2000000,
            'stock' => 10,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $cart = Cart::create(['user_id' => $user->id]);
        $cart->items()->create(['product_id' => $productA->id, 'quantity' => 2]);
        $cart->items()->create(['product_id' => $productB->id, 'quantity' => 1]);

        // Act
        $items = $cart->items()->with('product')->get();
        $totalQuantity = $items->sum('quantity');
        $totalAmount = $items->sum(fn ($item) => $item->quantity * ($item->product->sale_price ?? $item->product->price));

        // Assert
        $this->assertSame(3, $totalQuantity);
        $this->assertEquals(5000000, $totalAmount);
    }
}
