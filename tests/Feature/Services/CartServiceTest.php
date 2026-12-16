<?php

namespace Tests\Feature\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    private CartService $cart;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cart = new CartService;
    }

    public function test_get_or_create_creates_one_cart_per_user_only_once(): void
    {
        $user = $this->makeUser();

        $first = $this->cart->getOrCreateForUser($user);
        $second = $this->cart->getOrCreateForUser($user);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Cart::query()->count());
    }

    public function test_items_is_empty_for_a_user_without_a_cart(): void
    {
        $this->assertCount(0, $this->cart->items($this->makeUser()));
    }

    public function test_items_are_ordered_and_eager_load_product_and_category(): void
    {
        $user = $this->makeUser();
        $first = $this->makeProduct();
        $second = $this->makeProduct();
        $this->addToCart($user, $first);
        $this->addToCart($user, $second);

        $items = $this->cart->items($user);

        $this->assertSame([$first->id, $second->id], $items->pluck('product_id')->values()->all());
        $this->assertTrue($items->first()->relationLoaded('product'));
        $this->assertTrue($items->first()->product->relationLoaded('category'));
    }

    public function test_add_item_creates_then_accumulates_quantity(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['stock' => 5]);

        $this->cart->addItem($user, $product, 2);
        $item = $this->cart->addItem($user, $product, 1);

        $this->assertSame(3, $item->quantity);
        $this->assertSame(1, CartItem::query()->count());
    }

    public function test_add_item_rejects_more_than_the_stock(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['stock' => 3]);
        $this->cart->addItem($user, $product, 3);

        $this->expectException(ValidationException::class);

        try {
            $this->cart->addItem($user, $product, 1);
        } finally {
            $this->assertSame(3, CartItem::query()->sole()->quantity);
        }
    }

    public function test_add_item_rejects_inactive_products_and_inactive_categories(): void
    {
        $user = $this->makeUser();

        foreach ([
            $this->makeProduct(attributes: ['is_active' => false]),
            $this->makeProduct($this->makeCategory(['is_active' => false])),
        ] as $product) {
            try {
                $this->cart->addItem($user, $product, 1);
                $this->fail('Expected a validation error.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('quantity', $exception->errors());
            }
        }

        $this->assertDatabaseEmpty('cart_items');
    }

    public function test_update_item_changes_the_quantity(): void
    {
        $user = $this->makeUser();
        $item = $this->addToCart($user, $this->makeProduct(attributes: ['stock' => 9]), 1);

        $updated = $this->cart->updateItem($user, $item->id, 4);

        $this->assertSame(4, $updated->quantity);
        $this->assertSame(4, $item->fresh()->quantity);
    }

    public function test_update_item_rejects_invalid_quantities(): void
    {
        $user = $this->makeUser();
        $item = $this->addToCart($user, $this->makeProduct(attributes: ['stock' => 2]), 1);

        foreach ([0, 3] as $quantity) {
            try {
                $this->cart->updateItem($user, $item->id, $quantity);
                $this->fail("Quantity {$quantity} should be rejected.");
            } catch (ValidationException) {
                $this->assertSame(1, $item->fresh()->quantity);
            }
        }
    }

    public function test_update_and_remove_fail_for_another_users_item(): void
    {
        $owner = $this->makeUser();
        $stranger = $this->makeUser();
        $this->addToCart($stranger, $this->makeProduct());
        $item = $this->addToCart($owner, $this->makeProduct(), 1);

        try {
            $this->cart->updateItem($stranger, $item->id, 2);
            $this->fail('Should not update a foreign item.');
        } catch (ModelNotFoundException) {
        }

        try {
            $this->cart->removeItem($stranger, $item->id);
            $this->fail('Should not remove a foreign item.');
        } catch (ModelNotFoundException) {
        }

        $this->assertSame(1, $item->fresh()->quantity);
    }

    public function test_update_and_remove_fail_when_the_user_has_no_cart(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->cart->removeItem($this->makeUser(), 1);
    }

    public function test_remove_item_deletes_only_that_item(): void
    {
        $user = $this->makeUser();
        $keep = $this->addToCart($user, $this->makeProduct());
        $drop = $this->addToCart($user, $this->makeProduct());

        $this->cart->removeItem($user, $drop->id);

        $this->assertModelMissing($drop);
        $this->assertModelExists($keep);
    }
}
