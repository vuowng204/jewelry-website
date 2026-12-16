<?php

namespace Tests\Feature\Http;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

/** Branches of the cart / checkout controllers that StorefrontCheckoutTest does not walk through. */
class CartAndCheckoutEdgeCasesTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    public function test_empty_cart_page_renders_and_cannot_check_out(): void
    {
        $this->actingAs($this->makeUser())->get(route('cart.show'))->assertOk()
            ->assertViewHas('subtotal', 0)->assertViewHas('canCheckout', false);
    }

    public function test_cart_page_shows_subtotal_and_blocks_checkout_when_an_item_is_no_longer_available(): void
    {
        $user = $this->makeUser();
        $ring = $this->makeProduct(attributes: ['price' => 1000000, 'sale_price' => 800000]);
        $chain = $this->makeProduct(attributes: ['price' => 500000]);
        $this->addToCart($user, $ring, 2);
        $this->addToCart($user, $chain, 1);
        $this->actingAs($user);

        $this->get(route('cart.show'))->assertOk()
            ->assertViewHas('subtotal', 2100000)->assertViewHas('canCheckout', true);

        $chain->update(['stock' => 0]);

        $this->get(route('cart.show'))->assertViewHas('canCheckout', false);
        $this->get(route('checkout.create'))->assertRedirect(route('cart.show'))->assertSessionHasErrors('checkout');
    }

    public function test_buy_now_for_an_unavailable_product_goes_back_to_the_catalogue(): void
    {
        $product = $this->makeProduct(attributes: ['is_active' => false]);

        $this->actingAs($this->makeUser())->get(route('checkout.buy', $product))
            ->assertRedirect(route('products.index'))->assertSessionHasErrors('checkout');
    }

    public function test_placing_an_order_that_became_invalid_returns_to_the_form_with_input(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['stock' => 5]);
        $this->addToCart($user, $product, 1);
        $page = $this->actingAs($user)->get(route('checkout.create'));
        $product->update(['price' => 2000000]);

        $this->post(route('checkout.store'), [
            'checkout_token' => $page->viewData('checkoutToken'),
            'quote_signature' => $page->viewData('quoteSignature'),
            'customer_name' => 'Người Mua', 'customer_phone' => '0900000000',
            'customer_address' => 'Địa chỉ', 'payment_method' => 'cod',
        ])->assertRedirect(route('checkout.create'))->assertSessionHasErrors('checkout')
            ->assertSessionHasInput('customer_name', 'Người Mua');

        $this->assertDatabaseEmpty('orders');
    }

    public function test_buy_now_failure_redirects_back_to_the_buy_now_page(): void
    {
        $user = $this->makeUser();
        $product = $this->makeProduct(attributes: ['stock' => 5]);
        $page = $this->actingAs($user)->get(route('checkout.buy', $product));
        $product->update(['stock' => 0]);

        $this->post(route('checkout.buy.store', $product), [
            'checkout_token' => $page->viewData('checkoutToken'),
            'quote_signature' => $page->viewData('quoteSignature'),
            'customer_name' => 'Người Mua', 'customer_phone' => '0900000000',
            'customer_address' => 'Địa chỉ', 'payment_method' => 'bank_transfer',
        ])->assertRedirect(route('checkout.buy', $product))->assertSessionHasErrors('checkout');
    }

    public function test_only_cod_and_bank_transfer_are_accepted_at_checkout(): void
    {
        $user = $this->makeUser();
        $this->addToCart($user, $this->makeProduct());
        $page = $this->actingAs($user)->get(route('checkout.create'));

        $this->post(route('checkout.store'), [
            'checkout_token' => $page->viewData('checkoutToken'),
            'quote_signature' => $page->viewData('quoteSignature'),
            'customer_name' => 'Người Mua', 'customer_phone' => '0900000000',
            'customer_address' => 'Địa chỉ', 'payment_method' => 'momo',
        ])->assertSessionHasErrors('payment_method');
    }

    public function test_completed_order_page_is_not_visible_to_guests_or_for_unknown_codes(): void
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user);

        $this->get(route('checkout.complete', $order->order_code))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('checkout.complete', 'LJ-DOES-NOT-EXIST'))->assertNotFound();
        $this->get(route('checkout.complete', $order->order_code))->assertOk();
    }

    public function test_deleted_orders_are_not_shown_on_the_completion_page(): void
    {
        $user = $this->makeUser();
        $order = $this->makeOrder($user);
        $order->delete();

        $this->actingAs($user)->get(route('checkout.complete', $order->order_code))->assertNotFound();
    }

    public function test_cart_item_routes_only_accept_numeric_ids(): void
    {
        $this->actingAs($this->makeUser());

        $this->patch('/gio-hang/abc', ['quantity' => 1])->assertClientError();
        $this->delete('/gio-hang/abc')->assertClientError();
    }

    public function test_adding_a_missing_product_to_the_cart_is_a_404(): void
    {
        $this->actingAs($this->makeUser())->post(route('cart.items.store', 99999), ['quantity' => 1])->assertNotFound();
    }
}
