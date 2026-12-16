<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\ProductPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** CategoryPolicy and ProductPolicy share the same rules, so one suite covers both. */
class StaffManagedPoliciesTest extends TestCase
{
    /** @return array<string, array{object, object}> */
    public static function policies(): array
    {
        return [
            'category' => [new CategoryPolicy, new Category],
            'product' => [new ProductPolicy, new Product],
        ];
    }

    #[DataProvider('policies')]
    public function test_admin_short_circuits_every_ability(object $policy, object $model): void
    {
        $this->assertTrue($policy->before($this->user(UserRole::Admin), 'delete'));
    }

    #[DataProvider('policies')]
    public function test_before_defers_for_non_admins(object $policy, object $model): void
    {
        $this->assertNull($policy->before($this->user(UserRole::Staff), 'view'));
        $this->assertNull($policy->before($this->user(UserRole::User), 'view'));
    }

    #[DataProvider('policies')]
    public function test_staff_can_read_create_and_update(object $policy, object $model): void
    {
        $staff = $this->user(UserRole::Staff);

        $this->assertTrue($policy->viewAny($staff));
        $this->assertTrue($policy->view($staff, $model));
        $this->assertTrue($policy->create($staff));
        $this->assertTrue($policy->update($staff, $model));
    }

    #[DataProvider('policies')]
    public function test_staff_can_never_delete(object $policy, object $model): void
    {
        $staff = $this->user(UserRole::Staff);

        $this->assertFalse($policy->delete($staff, $model));
        $this->assertFalse($policy->deleteAny($staff));
    }

    #[DataProvider('policies')]
    public function test_customers_have_no_access(object $policy, object $model): void
    {
        $customer = $this->user(UserRole::User);

        $this->assertFalse($policy->viewAny($customer));
        $this->assertFalse($policy->view($customer, $model));
        $this->assertFalse($policy->create($customer));
        $this->assertFalse($policy->update($customer, $model));
        $this->assertFalse($policy->delete($customer, $model));
        $this->assertFalse($policy->deleteAny($customer));
    }

    private function user(UserRole $role): User
    {
        return new User(['roles' => $role]);
    }
}
