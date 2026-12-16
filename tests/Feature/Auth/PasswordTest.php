<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    public function test_reset_link_is_sent_to_a_known_email(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_link_is_not_sent_to_an_unknown_email(): void
    {
        Notification::fake();

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'nobody@example.test'])
            ->assertRedirect('/forgot-password')->assertSessionHasErrors('email');

        Notification::assertNothingSent();
        $this->post('/forgot-password', [])->assertSessionHasErrors('email');
    }

    public function test_reset_screen_renders_with_a_token(): void
    {
        $this->get('/reset-password/some-token')->assertOk();
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = $this->makeUser();
        $token = Password::createToken($user);

        $this->post('/reset-password', [
            'token' => $token, 'email' => $user->email,
            'password' => 'brand-new-password-1', 'password_confirmation' => 'brand-new-password-1',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('brand-new-password-1', $user->fresh()->password));
        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_reset_fails_with_a_bad_token_or_mismatched_confirmation(): void
    {
        $user = $this->makeUser();
        $old = $user->password;

        $this->post('/reset-password', [
            'token' => 'bad', 'email' => $user->email,
            'password' => 'brand-new-password-1', 'password_confirmation' => 'brand-new-password-1',
        ])->assertSessionHasErrors('email');

        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'brand-new-password-1', 'password_confirmation' => 'nope',
        ])->assertSessionHasErrors('password');

        $this->post('/reset-password', [])->assertSessionHasErrors(['token', 'email', 'password']);
        $this->assertSame($old, $user->fresh()->password);
    }

    public function test_authenticated_user_can_change_their_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'changed-password-123', 'password_confirmation' => 'changed-password-123',
        ])->assertRedirect('/profile')->assertSessionHas('status', 'password-updated');

        $this->assertTrue(Hash::check('changed-password-123', $user->fresh()->password));
    }

    public function test_changing_password_requires_the_current_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'wrong',
            'password' => 'changed-password-123', 'password_confirmation' => 'changed-password-123',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->put('/password', ['current_password' => 'password', 'password' => 'x', 'password_confirmation' => 'x'])
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guests_cannot_change_a_password(): void
    {
        $this->put('/password', [])->assertRedirect(route('login'));
    }
}
