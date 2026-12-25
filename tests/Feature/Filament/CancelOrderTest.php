<?php

namespace Tests\Feature\Filament;

use App\Enum\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class CancelOrderTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    private Product $product;

    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->product = $this->makeProduct(attributes: ['stock' => 8]);
        $this->order = $this->makeOrder($this->makeUser());
        $this->order->items()->create([
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'unit_price' => 50000,
            'quantity' => 2,
            'line_total' => 100000,
        ]);
        $this->actingAs($this->makeUser(UserRole::Staff));
    }

    public function test_status_action_returns_stock_only_when_cancelling(): void
    {
        Livewire::test(ListOrders::class)
            ->callTableAction('updateStatus', $this->order, ['status' => OrderStatus::Confirmed->value])
            ->assertHasNoTableActionErrors();
        $this->assertSame(8, $this->product->refresh()->stock);
        $this->assertNotNull($this->order->refresh()->confirmed_at);

        Livewire::test(ListOrders::class)
            ->callTableAction('updateStatus', $this->order, ['status' => OrderStatus::Cancelled->value])
            ->assertHasNoTableActionErrors();
        $this->assertSame(10, $this->product->refresh()->stock);
        $this->assertSame(OrderStatus::Cancelled->value, $this->order->refresh()->status);
    }

    public function test_edit_form_returns_stock_once_and_locks_the_cancelled_status(): void
    {
        Livewire::test(EditOrder::class, ['record' => $this->order->id])
            ->fillForm(['status' => OrderStatus::Cancelled->value, 'admin_note' => 'Hết hàng'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertFormFieldIsDisabled('status');
        $this->assertSame(10, $this->product->refresh()->stock);
        $this->assertSame('Hết hàng', $this->order->refresh()->admin_note);

        Livewire::test(EditOrder::class, ['record' => $this->order->id])
            ->fillForm(['status' => OrderStatus::Pending->value, 'admin_note' => 'Đã gọi khách'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(OrderStatus::Cancelled->value, $this->order->refresh()->status);
        $this->assertSame('Đã gọi khách', $this->order->admin_note);
        $this->assertSame(10, $this->product->refresh()->stock);
    }
}
