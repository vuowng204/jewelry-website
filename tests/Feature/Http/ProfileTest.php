<?php

namespace Tests\Feature\Http;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    public function test_profile_pages_require_login(): void
    {
        $this->get('/profile')->assertRedirect(route('login'));
        $this->patch('/profile', [])->assertRedirect(route('login'));
        $this->delete('/profile', [])->assertRedirect(route('login'));
    }

    public function test_profile_page_shows_recent_orders_and_totals(): void
    {
        $user = $this->makeUser();
        $mine = $this->makeOrder($user, ['order_code' => 'LJ-MINE00000001']);
        $this->makeOrder($this->makeUser(), ['order_code' => 'LJ-OTHER0000001']);

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee($mine->order_code)->assertDontSee('LJ-OTHER0000001')
            ->assertViewHas('totalOrders', 1)
            ->assertViewHas('hasMoreOrders', false)
            ->assertViewHas('nextOrdersLimit', 10);
    }

    public function test_orders_are_limited_to_five_by_default_with_a_link_to_load_more(): void
    {
        $user = $this->makeUser();
        foreach (range(1, 7) as $i) {
            $this->makeOrder($user);
        }

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 5)
            ->assertViewHas('totalOrders', 7)
            ->assertViewHas('hasMoreOrders', true);

        $this->get('/profile?orders_limit=10')->assertViewHas('orders', fn ($orders) => $orders->count() === 7)
            ->assertViewHas('hasMoreOrders', false);
    }

    public function test_orders_limit_is_clamped_between_5_and_50(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->get('/profile?orders_limit=1')->assertViewHas('nextOrdersLimit', 10);
        $this->get('/profile?orders_limit=-20')->assertViewHas('nextOrdersLimit', 10);
        $this->get('/profile?orders_limit=9999')->assertViewHas('nextOrdersLimit', 55);
        $this->get('/profile?orders_limit=abc')->assertViewHas('nextOrdersLimit', 10);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->from('/profile')->patch('/profile', ['name' => 'Tên Mới', 'email' => $user->email])
            ->assertRedirect(route('profile.edit'))->assertSessionHas('status', 'profile-updated');

        $this->assertSame('Tên Mới', $user->fresh()->name);
    }

    public function test_changing_the_email_clears_verification_but_keeping_it_does_not(): void
    {
        $user = $this->makeUser(attributes: ['email_verified_at' => now()]);

        $this->actingAs($user)->patch('/profile', ['name' => $user->name, 'email' => $user->email]);
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->patch('/profile', ['name' => $user->name, 'email' => 'changed@example.test']);
        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertSame('changed@example.test', $user->fresh()->email);
    }

    public function test_profile_update_validation(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        $this->actingAs($user);

        $this->patch('/profile', [])->assertSessionHasErrors(['name', 'email']);
        $this->patch('/profile', ['name' => 'X', 'email' => $other->email])->assertSessionHasErrors('email');
        $this->patch('/profile', ['name' => 'X', 'email' => 'UPPER@example.test'])->assertSessionHasErrors('email');
        $this->patch('/profile', ['name' => 'X', 'email' => 'bad'])->assertSessionHasErrors('email');
    }

    public function test_role_cannot_be_changed_through_the_profile_form(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->patch('/profile', ['name' => 'X', 'email' => $user->email, 'roles' => 'admin']);

        $this->assertTrue($user->fresh()->isUser());
    }

    public function test_account_can_be_deleted_with_the_correct_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertGuest();
        $this->assertModelMissing($user);
    }

    public function test_account_is_kept_when_the_password_is_wrong_or_missing(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->from('/profile')->delete('/profile', ['password' => 'wrong'])
            ->assertRedirect('/profile')->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->delete('/profile', [])->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertModelExists($user);
    }

    public function test_deleting_an_account_removes_its_cart_and_orders(): void
    {
        $user = $this->makeUser();
        $this->addToCart($user, $this->makeProduct());
        $this->makeOrder($user);

        $this->actingAs($user)->delete('/profile', ['password' => 'password']);

        $this->assertDatabaseEmpty('carts');
        $this->assertDatabaseEmpty('cart_items');
        $this->assertSame(0, Order::withTrashed()->count());
        $this->assertSame(0, User::query()->count());
    }
}
