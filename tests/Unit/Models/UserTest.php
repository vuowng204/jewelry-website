<?php

namespace Tests\Unit\Models;

use App\Enums\UserRole;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserTest extends TestCase
{
    public function test_role_is_cast_to_the_enum(): void
    {
        $this->assertSame(UserRole::Staff, (new User(['roles' => 'staff']))->roles);
        $this->assertSame(UserRole::Admin, (new User(['roles' => UserRole::Admin]))->roles);
    }

    public function test_password_is_hashed_when_assigned_and_hidden_when_serialised(): void
    {
        $user = new User(['name' => 'A', 'email' => 'a@example.test', 'password' => 'secret-pass', 'roles' => UserRole::User]);

        $this->assertNotSame('secret-pass', $user->password);
        $this->assertTrue(Hash::check('secret-pass', $user->password));
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
    }

    public function test_relations(): void
    {
        $user = new User;

        $this->assertInstanceOf(HasOne::class, $user->cart());
        $this->assertInstanceOf(Cart::class, $user->cart()->getRelated());
        $this->assertInstanceOf(HasMany::class, $user->orders());
        $this->assertInstanceOf(Order::class, $user->orders()->getRelated());
    }

    /** @return array<string, array{UserRole, bool, bool, bool}> */
    public static function roleFlags(): array
    {
        return [
            'admin' => [UserRole::Admin, true, false, false],
            'staff' => [UserRole::Staff, false, true, false],
            'user' => [UserRole::User, false, false, true],
        ];
    }

    #[DataProvider('roleFlags')]
    public function test_role_helpers(UserRole $role, bool $admin, bool $staff, bool $user): void
    {
        $model = new User(['roles' => $role]);

        $this->assertSame($admin, $model->isAdmin());
        $this->assertSame($staff, $model->isStaff());
        $this->assertSame($user, $model->isUser());
    }

    public function test_has_role_accepts_enums_and_strings_and_any_match(): void
    {
        $staff = new User(['roles' => UserRole::Staff]);

        $this->assertTrue($staff->hasRole(UserRole::Staff));
        $this->assertTrue($staff->hasRole('staff'));
        $this->assertTrue($staff->hasRole(UserRole::Admin, 'staff'));
        $this->assertFalse($staff->hasRole(UserRole::Admin, UserRole::User));
        $this->assertFalse($staff->hasRole());
    }

    public function test_user_without_a_role_has_no_role(): void
    {
        $user = new User;

        $this->assertFalse($user->hasRole(UserRole::User));
        $this->assertFalse($user->isAdmin());
        $this->assertFalse($user->isStaff());
        $this->assertFalse($user->isUser());
    }

    #[DataProvider('panelAccess')]
    public function test_only_admin_and_staff_can_access_the_panel(UserRole $role, bool $allowed): void
    {
        $panel = $this->createStub(Panel::class);

        $this->assertSame($allowed, (new User(['roles' => $role]))->canAccessPanel($panel));
    }

    /** @return array<string, array{UserRole, bool}> */
    public static function panelAccess(): array
    {
        return ['admin' => [UserRole::Admin, true], 'staff' => [UserRole::Staff, true], 'user' => [UserRole::User, false]];
    }
}
