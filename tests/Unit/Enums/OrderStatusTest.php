<?php

namespace Tests\Unit\Enums;

use App\Enum\OrderStatus;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

class OrderStatusTest extends TestCase
{
    /** @return array<string, array{OrderStatus, string, string, string, string}> */
    public static function statuses(): array
    {
        return [
            'pending' => [OrderStatus::Pending, 'pending', 'Chờ xử lý', 'warning', 'heroicon-o-clock'],
            'confirmed' => [OrderStatus::Confirmed, 'confirmed', 'Đã xác nhận', 'info', 'heroicon-o-check-circle'],
            'processing' => [OrderStatus::Processing, 'processing', 'Đang xử lý', 'primary', 'heroicon-o-cog'],
            'shipping' => [OrderStatus::Shipping, 'shipping', 'Đang giao', 'info', 'heroicon-o-truck'],
            'completed' => [OrderStatus::Completed, 'completed', 'Hoàn thành', 'success', 'heroicon-o-check-badge'],
            'cancelled' => [OrderStatus::Cancelled, 'cancelled', 'Đã huỷ', 'danger', 'heroicon-o-x-circle'],
            'returned' => [OrderStatus::Returned, 'returned', 'Trả hàng', 'gray', 'heroicon-o-arrow-uturn-left'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_each_status_exposes_value_label_color_and_icon(
        OrderStatus $status,
        string $value,
        string $label,
        string $color,
        string $icon,
    ): void {
        $this->assertSame($value, $status->value);
        $this->assertSame($label, $status->getLabel());
        $this->assertSame($color, $status->getColor());
        $this->assertSame($icon, $status->getIcon());
    }

    public function test_it_implements_the_filament_contracts(): void
    {
        $this->assertInstanceOf(HasLabel::class, OrderStatus::Pending);
        $this->assertInstanceOf(HasColor::class, OrderStatus::Pending);
        $this->assertInstanceOf(HasIcon::class, OrderStatus::Pending);
    }

    /** @return array<string, array{OrderStatus, list<OrderStatus>}> */
    public static function transitions(): array
    {
        return [
            'pending' => [OrderStatus::Pending, [OrderStatus::Confirmed, OrderStatus::Cancelled]],
            'confirmed' => [OrderStatus::Confirmed, [OrderStatus::Processing, OrderStatus::Cancelled]],
            'processing' => [OrderStatus::Processing, [OrderStatus::Shipping, OrderStatus::Cancelled]],
            'shipping' => [OrderStatus::Shipping, [OrderStatus::Completed, OrderStatus::Returned]],
            'completed' => [OrderStatus::Completed, [OrderStatus::Returned]],
            'cancelled is final' => [OrderStatus::Cancelled, []],
            'returned is final' => [OrderStatus::Returned, []],
        ];
    }

    /** @param list<OrderStatus> $expected */
    #[DataProvider('transitions')]
    public function test_allowed_transitions_from_enum_case(OrderStatus $from, array $expected): void
    {
        $this->assertSame($expected, OrderStatus::allowedTransitions($from));
    }

    /** @param list<OrderStatus> $expected */
    #[DataProvider('transitions')]
    public function test_allowed_transitions_accepts_raw_string_value(OrderStatus $from, array $expected): void
    {
        $this->assertSame($expected, OrderStatus::allowedTransitions($from->value));
    }

    public function test_allowed_transitions_rejects_unknown_string(): void
    {
        $this->expectException(ValueError::class);

        OrderStatus::allowedTransitions('lost-in-transit');
    }

    public function test_cancelled_and_returned_orders_can_never_be_reopened(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertNotContains(OrderStatus::Pending, OrderStatus::allowedTransitions($status));
        }
    }
}
