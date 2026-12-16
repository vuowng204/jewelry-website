<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Panel;
use Tests\TestCase;

class UserRoleTest extends TestCase
{
    public function test_user_role_enum_values_and_labels(): void
    {
        // Arrange
        $adminRole = UserRole::Admin;
        $userRole = UserRole::User;
        $staffRole = UserRole::Staff;

        // Act
        $values = [$adminRole->value, $userRole->value, $staffRole->value];
        $labels = [$adminRole->label(), $userRole->label(), $staffRole->label()];

        // Assert
        $this->assertSame(['admin', 'user', 'staff'], $values);
        $this->assertSame(['Admin', 'User', 'Staff'], $labels);
    }

    public function test_user_role_helper_methods(): void
    {
        // Arrange
        $admin = new User(['roles' => UserRole::Admin]);
        $staff = new User(['roles' => UserRole::Staff]);
        $user = new User(['roles' => UserRole::User]);

        // Act
        $adminHasAdminOrStaff = $admin->hasRole(UserRole::Admin, UserRole::Staff);
        $staffHasAdminOrStaff = $staff->hasRole('admin', 'staff');
        $userHasAdminOrStaff = $user->hasRole(UserRole::Admin, UserRole::Staff);

        // Assert
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isStaff());
        $this->assertFalse($admin->isUser());
        $this->assertTrue($staff->isStaff());
        $this->assertFalse($staff->isAdmin());
        $this->assertTrue($user->isUser());
        $this->assertFalse($user->isAdmin());
        $this->assertTrue($adminHasAdminOrStaff);
        $this->assertTrue($staffHasAdminOrStaff);
        $this->assertFalse($userHasAdminOrStaff);
    }

    public function test_can_access_panel_allows_admin_and_staff_only(): void
    {
        // Arrange
        $panel = $this->createMock(Panel::class);
        $admin = new User(['roles' => UserRole::Admin]);
        $staff = new User(['roles' => UserRole::Staff]);
        $user = new User(['roles' => UserRole::User]);

        // Act
        $adminCanAccess = $admin->canAccessPanel($panel);
        $staffCanAccess = $staff->canAccessPanel($panel);
        $userCanAccess = $user->canAccessPanel($panel);

        // Assert
        $this->assertTrue($adminCanAccess);
        $this->assertTrue($staffCanAccess);
        $this->assertFalse($userCanAccess);
    }
}
