<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\StoreOrderItemRequest;
use App\Http\Requests\UpdateOrderItemRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OtherRequestsTest extends TestCase
{
    /** @return array<string, array{class-string}> */
    public static function disabledRequests(): array
    {
        return [
            'store order item' => [StoreOrderItemRequest::class],
            'update order item' => [UpdateOrderItemRequest::class],
            'update order' => [UpdateOrderRequest::class],
        ];
    }

    /** Placeholder requests: nothing should be able to use them until they are implemented. */
    #[DataProvider('disabledRequests')]
    public function test_unimplemented_requests_deny_everyone(string $class): void
    {
        $request = new $class;

        $this->assertFalse($request->authorize());
        $this->assertSame([], $request->rules());
    }

    public function test_login_rules(): void
    {
        $rules = (new LoginRequest)->rules();

        $this->assertTrue((new LoginRequest)->authorize());
        $this->assertTrue(Validator::make(['email' => 'a@example.test', 'password' => 'x'], $rules)->passes());
        $this->assertTrue(Validator::make(['email' => 'not-an-email', 'password' => 'x'], $rules)->fails());
        $this->assertTrue(Validator::make(['email' => 'a@example.test'], $rules)->fails());
    }

    public function test_login_throttle_key_is_lower_cased_transliterated_and_scoped_by_ip(): void
    {
        $request = LoginRequest::create('/login', 'POST', ['email' => 'ÁNH@Example.TEST']);
        $request->server->set('REMOTE_ADDR', '10.1.2.3');

        $this->assertSame('anh@example.test|10.1.2.3', $request->throttleKey());
    }

    public function test_login_is_locked_out_after_five_failed_attempts(): void
    {
        Event::fake([Lockout::class]);
        $request = LoginRequest::create('/login', 'POST', ['email' => 'lock@example.test']);
        $key = $request->throttleKey();
        RateLimiter::clear($key);

        for ($i = 0; $i < 4; $i++) {
            RateLimiter::hit($key);
        }
        $request->ensureIsNotRateLimited();
        Event::assertNotDispatched(Lockout::class);

        RateLimiter::hit($key);

        try {
            $request->ensureIsNotRateLimited();
            $this->fail('The fifth failure should lock the account out.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('email', $exception->errors());
            $this->assertStringContainsString('Too many login attempts', $exception->errors()['email'][0]);
        }

        Event::assertDispatched(Lockout::class);
        RateLimiter::clear($key);
    }

    public function test_profile_update_rules_require_name_and_a_unique_lowercase_email(): void
    {
        $user = new User;
        $user->id = 7;
        $request = new ProfileUpdateRequest;
        $request->setUserResolver(fn () => $user);

        $rules = $request->rules();

        $this->assertSame(['required', 'string', 'max:255'], $rules['name']);
        $this->assertContains('required', $rules['email']);
        $this->assertContains('lowercase', $rules['email']);
        $this->assertContains('email', $rules['email']);

        $unique = collect($rules['email'])->first(fn ($rule) => $rule instanceof Unique);
        $this->assertInstanceOf(Unique::class, $unique);
        $this->assertStringContainsString('"7"', (string) $unique, 'the current user is ignored by the unique rule');
    }
}
