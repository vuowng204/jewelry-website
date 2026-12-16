<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    public function test_login_and_register_screens_render_for_guests(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }

    public function test_user_can_log_in_and_lands_on_the_home_page(): void
    {
        $user = $this->makeUser(email: 'login@example.test');

        $this->post('/login', ['email' => 'login@example.test', 'password' => 'password'])
            ->assertRedirect(route('home.index', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_redirects_back_to_the_intended_page(): void
    {
        $user = $this->makeUser();
        $this->get(route('cart.show'))->assertRedirect(route('login'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('cart.show'));
    }

    public function test_wrong_password_or_unknown_email_is_rejected(): void
    {
        $user = $this->makeUser();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_requires_an_email_and_a_password(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        Event::fake([Lockout::class]);
        $user = $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        Event::assertDispatched(Lockout::class);
        RateLimiter::clear(strtolower($user->email).'|127.0.0.1');
    }

    public function test_a_successful_login_clears_the_failure_counter(): void
    {
        $user = $this->makeUser();
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertSame(0, RateLimiter::attempts(strtolower($user->email).'|127.0.0.1'));
    }

    public function test_logged_in_users_are_bounced_from_guest_pages(): void
    {
        $this->actingAs($this->makeUser());

        $this->get('/login')->assertRedirect();
        $this->get('/register')->assertRedirect();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->makeUser())->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_dashboard_requires_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->actingAs($this->makeUser())->get('/dashboard')->assertOk();
    }

    public function test_staff_and_admin_can_log_in_through_the_storefront_form_too(): void
    {
        foreach ([UserRole::Staff, UserRole::Admin] as $role) {
            $user = $this->makeUser($role);
            $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }
}
