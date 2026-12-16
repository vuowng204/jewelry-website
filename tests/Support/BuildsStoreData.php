<?php

namespace Tests\Support;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Small builders for DB-backed (Feature) tests. The project has no UserFactory/ProductFactory. */
trait BuildsStoreData
{
    private int $sequence = 0;

    protected function makeUser(UserRole $role = UserRole::User, ?string $email = null, array $attributes = []): User
    {
        $this->sequence++;

        // Unguarded so tests can set non-fillable columns such as email_verified_at.
        return Model::unguarded(fn () => User::query()->create($attributes + [
            'name' => $role->label().' '.$this->sequence,
            'email' => $email ?? "user{$this->sequence}@example.test",
            'password' => 'password',
            'roles' => $role,
        ]));
    }

    protected function makeCategory(array $attributes = []): Category
    {
        $this->sequence++;

        return Category::query()->create($attributes + [
            'name' => 'Category '.$this->sequence,
            'slug' => 'category-'.$this->sequence,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    protected function makeProduct(?Category $category = null, array $attributes = []): Product
    {
        $this->sequence++;
        $category ??= $this->makeCategory();

        // Unguarded so tests can also pin created_at (it is not mass assignable).
        return Model::unguarded(fn () => $category->products()->create($attributes + [
            'name' => 'Product '.$this->sequence,
            'slug' => 'product-'.$this->sequence,
            'price' => 1000000,
            'sale_price' => null,
            'stock' => 10,
            'material' => 'Vàng',
            'is_active' => true,
            'is_featured' => false,
        ]));
    }

    protected function addToCart(User $user, Product $product, int $quantity = 1): CartItem
    {
        $cart = Cart::query()->firstOrCreate(['user_id' => $user->id]);

        return $cart->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);
    }

    protected function makeOrder(User $user, array $attributes = []): Order
    {
        $this->sequence++;

        return Model::unguarded(fn () => Order::query()->create($attributes + [
            'order_code' => 'LJ-TEST'.str_pad((string) $this->sequence, 5, '0', STR_PAD_LEFT),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '0900000000',
            'customer_address' => '1 Test Street',
            'total_amount' => 100000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]));
    }
}
