<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    /** @return array<string, string> */
    private function valid(array $override = []): array
    {
        return array_replace([
            'name' => 'Khách Mới',
            'email' => 'new@example.test',
            'password' => 'a-long-password-123',
            'password_confirmation' => 'a-long-password-123',
        ], $override);
    }

    public function test_new_user_is_created_as_a_customer_and_logged_in(): void
    {
        Event::fake([Registered::class]);

        $this->post('/register', $this->valid())->assertRedirect(route('home.index', absolute: false));

        $user = User::query()->where('email', 'new@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isUser(), 'public sign-up must never produce staff/admin');
        $this->assertTrue(Hash::check('a-long-password-123', $user->password));
        Event::assertDispatched(Registered::class);
    }

    public function test_role_cannot_be_chosen_through_the_form(): void
    {
        $this->post('/register', $this->valid(['roles' => 'admin', 'role' => 'admin']));

        $this->assertTrue(User::query()->sole()->isUser());
    }

    public function test_validation_errors(): void
    {
        $this->makeUser(email: 'taken@example.test');

        $this->post('/register', [])->assertSessionHasErrors(['name', 'email', 'password']);
        $this->post('/register', $this->valid(['email' => 'taken@example.test']))->assertSessionHasErrors('email');
        $this->post('/register', $this->valid(['email' => 'Upper@Example.test']))->assertSessionHasErrors('email');
        $this->post('/register', $this->valid(['email' => 'not-an-email']))->assertSessionHasErrors('email');
        $this->post('/register', $this->valid(['password_confirmation' => 'different']))->assertSessionHasErrors('password');
        $this->post('/register', $this->valid(['password' => 'short', 'password_confirmation' => 'short']))->assertSessionHasErrors('password');
        $this->post('/register', $this->valid(['name' => str_repeat('a', 256)]))->assertSessionHasErrors('name');

        $this->assertSame(1, User::query()->count());
        $this->assertGuest();
    }
}
