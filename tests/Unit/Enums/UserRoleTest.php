<?php

namespace Tests\Unit\Enums;

use App\Enums\UserRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

class UserRoleTest extends TestCase
{
    /** @return array<string, array{UserRole, string, string}> */
    public static function roles(): array
    {
        return [
            'admin' => [UserRole::Admin, 'admin', 'Admin'],
            'user' => [UserRole::User, 'user', 'User'],
            'staff' => [UserRole::Staff, 'staff', 'Staff'],
        ];
    }

    #[DataProvider('roles')]
    public function test_each_role_has_value_and_label(UserRole $role, string $value, string $label): void
    {
        $this->assertSame($value, $role->value);
        $this->assertSame($label, $role->label());
        $this->assertSame($role, UserRole::from($value));
    }

    public function test_there_are_exactly_three_roles(): void
    {
        $this->assertCount(3, UserRole::cases());
    }

    public function test_unknown_role_is_rejected(): void
    {
        $this->assertNull(UserRole::tryFrom('superadmin'));

        $this->expectException(ValueError::class);
        UserRole::from('superadmin');
    }
}
