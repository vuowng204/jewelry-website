<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Policies\UserPolicy;
use PHPUnit\Framework\TestCase;

class UserPolicyTest extends TestCase
{
    private UserPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new UserPolicy;
    }

    public function test_before_grants_admin_and_defers_for_others(): void
    {
        $this->assertTrue($this->policy->before($this->user(UserRole::Admin), 'delete'));
        $this->assertNull($this->policy->before($this->user(UserRole::Staff), 'delete'));
        $this->assertNull($this->policy->before($this->user(UserRole::User), 'delete'));
    }

    public function test_staff_can_manage_users_but_not_delete(): void
    {
        $staff = $this->user(UserRole::Staff, 1);
        $other = $this->user(UserRole::User, 2);

        $this->assertTrue($this->policy->viewAny($staff));
        $this->assertTrue($this->policy->view($staff, $other));
        $this->assertTrue($this->policy->create($staff));
        $this->assertTrue($this->policy->update($staff, $other));
        $this->assertFalse($this->policy->delete($staff, $other));
        $this->assertFalse($this->policy->deleteAny($staff));
    }

    public function test_customer_can_only_view_themselves(): void
    {
        $customer = $this->user(UserRole::User, 5);

        $this->assertTrue($this->policy->view($customer, $customer));
        $this->assertTrue($this->policy->view($customer, $this->user(UserRole::User, 5)));
        $this->assertFalse($this->policy->view($customer, $this->user(UserRole::User, 6)));
        $this->assertFalse($this->policy->viewAny($customer));
        $this->assertFalse($this->policy->create($customer));
        $this->assertFalse($this->policy->update($customer, $customer));
        $this->assertFalse($this->policy->delete($customer, $customer));
        $this->assertFalse($this->policy->deleteAny($customer));
    }

    private function user(UserRole $role, ?int $id = null): User
    {
        $user = new User(['roles' => $role]);
        $user->id = $id;

        return $user;
    }
}
