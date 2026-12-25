<?php

namespace Tests\Feature;

use App\Enum\OrderStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_one_demo_account_per_role(): void
    {
        $this->seed();

        foreach (['admin' => UserRole::Admin, 'staff' => UserRole::Staff, 'user' => UserRole::User] as $name => $role) {
            $user = User::query()->where('email', "{$name}@example.com")->firstOrFail();

            $this->assertSame($role, $user->roles);
            $this->assertNotNull($user->email_verified_at);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_order_totals_match_their_items(): void
    {
        $this->seed();

        foreach (Order::query()->with('items')->get() as $order) {
            $this->assertNotEmpty($order->items);
            $this->assertSame($order->subtotal, (int) $order->total_amount);
        }
    }

    public function test_seeding_again_resets_demo_data_without_duplicates_or_emails(): void
    {
        Notification::fake();
        $this->seed();
        $counts = $this->counts();

        Order::query()->where('order_code', 'LJ-DEMO0001')->firstOrFail()->delete();
        Order::query()->where('order_code', 'LJ-DEMO0002')->firstOrFail()
            ->update(['status' => OrderStatus::Shipping->value]);

        $this->seed();

        $this->assertSame([3, 6, 30, 5, 7], $counts);
        $this->assertSame($counts, $this->counts());
        $this->assertSame('confirmed', Order::query()->where('order_code', 'LJ-DEMO0002')->value('status'));
        Notification::assertNothingSent();
    }

    /**
     * @return list<int>
     */
    private function counts(): array
    {
        return [User::count(), Category::count(), Product::count(), Order::count(), OrderItem::count()];
    }
}
