<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    private function verificationUrl($user, ?string $hash = null): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
            'id' => $user->id,
            'hash' => $hash ?? sha1($user->getEmailForVerification()),
        ]);
    }

    public function test_notice_is_shown_to_unverified_users_only(): void
    {
        $this->actingAs($this->makeUser())->get('/verify-email')->assertOk();

        $verified = $this->makeUser(attributes: ['email_verified_at' => now()]);
        $this->actingAs($verified)->get('/verify-email')->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_notice_requires_login(): void
    {
        $this->get('/verify-email')->assertRedirect(route('login'));
    }

    public function test_email_can_be_verified_with_a_valid_signed_link(): void
    {
        Event::fake([Verified::class]);
        $user = $this->makeUser();

        $this->actingAs($user)->get($this->verificationUrl($user))
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatched(Verified::class);
    }

    public function test_verifying_twice_is_harmless_and_does_not_fire_the_event_again(): void
    {
        Event::fake([Verified::class]);
        $user = $this->makeUser(attributes: ['email_verified_at' => now()]);

        $this->actingAs($user)->get($this->verificationUrl($user))
            ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

        Event::assertNotDispatched(Verified::class);
    }

    public function test_a_wrong_hash_does_not_verify(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->get($this->verificationUrl($user, sha1('someone-else@example.test')))->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_unsigned_link_does_not_verify(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->get("/verify-email/{$user->id}/".sha1($user->email))
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_another_users_link_does_not_verify_you(): void
    {
        $victim = $this->makeUser();
        $attacker = $this->makeUser();

        $this->actingAs($attacker)->get($this->verificationUrl($victim))->assertForbidden();

        $this->assertFalse($victim->fresh()->hasVerifiedEmail());
    }

    public function test_verification_email_can_be_resent(): void
    {
        Notification::fake();
        $user = $this->makeUser();

        $this->actingAs($user)->from('/verify-email')->post('/email/verification-notification')
            ->assertRedirect('/verify-email')->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_resend_does_nothing_for_verified_users(): void
    {
        Notification::fake();
        $user = $this->makeUser(attributes: ['email_verified_at' => now()]);

        $this->actingAs($user)->post('/email/verification-notification')
            ->assertRedirect(route('dashboard', absolute: false));

        Notification::assertNothingSent();
    }
}
