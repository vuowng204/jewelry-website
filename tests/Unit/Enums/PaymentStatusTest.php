<?php

namespace Tests\Unit\Enums;

use App\Enum\PaymentStatus;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PaymentStatusTest extends TestCase
{
    /** @return array<string, array{PaymentStatus, string, string, string}> */
    public static function statuses(): array
    {
        return [
            'unpaid' => [PaymentStatus::Unpaid, 'unpaid', 'Chưa thanh toán', 'warning'],
            'paid' => [PaymentStatus::Paid, 'paid', 'Đã thanh toán', 'success'],
            'refunded' => [PaymentStatus::Refunded, 'refunded', 'Đã hoàn tiền', 'info'],
            'failed' => [PaymentStatus::Failed, 'failed', 'Thất bại', 'danger'],
        ];
    }

    #[DataProvider('statuses')]
    public function test_each_status_has_value_label_and_color(
        PaymentStatus $status,
        string $value,
        string $label,
        string $color,
    ): void {
        $this->assertSame($value, $status->value);
        $this->assertSame($label, $status->getLabel());
        $this->assertSame($color, $status->getColor());
    }

    public function test_it_implements_the_filament_contracts(): void
    {
        $this->assertInstanceOf(HasLabel::class, PaymentStatus::Paid);
        $this->assertInstanceOf(HasColor::class, PaymentStatus::Paid);
    }
}
