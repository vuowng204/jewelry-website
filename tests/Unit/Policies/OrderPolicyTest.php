<?php

namespace Tests\Unit\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use PHPUnit\Framework\TestCase;

class OrderPolicyTest extends TestCase
{
    private OrderPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new OrderPolicy;
    }

    public function test_before_grants_admin_and_defers_for_others(): void
    {
        $this->assertTrue($this->policy->before($this->user(UserRole::Admin), 'delete'));
        $this->assertNull($this->policy->before($this->user(UserRole::Staff), 'delete'));
        $this->assertNull($this->policy->before($this->user(UserRole::User), 'delete'));
    }

    public function test_only_staff_can_list_and_update_orders(): void
    {
        $order = new Order(['user_id' => 1]);

        $this->assertTrue($this->policy->viewAny($this->user(UserRole::Staff)));
        $this->assertTrue($this->policy->update($this->user(UserRole::Staff), $order));
        $this->assertFalse($this->policy->viewAny($this->user(UserRole::User)));
        $this->assertFalse($this->policy->update($this->user(UserRole::User), $order));
    }

    public function test_staff_can_view_any_order(): void
    {
        $this->assertTrue($this->policy->view($this->user(UserRole::Staff), new Order(['user_id' => 99])));
    }

    public function test_customer_can_view_only_their_own_order(): void
    {
        $customer = $this->user(UserRole::User, 10);

        $this->assertTrue($this->policy->view($customer, new Order(['user_id' => 10])));
        $this->assertFalse($this->policy->view($customer, new Order(['user_id' => 99])));
    }

    public function test_staff_and_customers_can_create_orders(): void
    {
        $this->assertTrue($this->policy->create($this->user(UserRole::Staff)));
        $this->assertTrue($this->policy->create($this->user(UserRole::User)));
    }

    public function test_nobody_but_admin_can_delete(): void
    {
        $order = new Order(['user_id' => 10]);

        foreach ([UserRole::Staff, UserRole::User] as $role) {
            $this->assertFalse($this->policy->delete($this->user($role, 10), $order));
            $this->assertFalse($this->policy->deleteAny($this->user($role, 10)));
        }
    }

    private function user(UserRole $role, ?int $id = null): User
    {
        $user = new User(['roles' => $role]);
        $user->id = $id;

        return $user;
    }
}
