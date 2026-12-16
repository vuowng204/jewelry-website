<?php

namespace Tests\Unit\Enums;

use App\Enum\PaymentMethod;
use Filament\Support\Contracts\HasLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PaymentMethodTest extends TestCase
{
    /** @return array<string, array{PaymentMethod, string, string}> */
    public static function methods(): array
    {
        return [
            'cod' => [PaymentMethod::Cod, 'cod', 'Thanh toán khi nhận hàng (COD)'],
            'bank transfer' => [PaymentMethod::BankTransfer, 'bank_transfer', 'Chuyển khoản ngân hàng'],
            'vnpay' => [PaymentMethod::Vnpay, 'vnpay', 'VNPay'],
            'momo' => [PaymentMethod::Momo, 'momo', 'Ví MoMo'],
            'zalopay' => [PaymentMethod::Zalopay, 'zalopay', 'ZaloPay'],
            'credit card' => [PaymentMethod::CreditCard, 'credit_card', 'Thẻ tín dụng'],
        ];
    }

    #[DataProvider('methods')]
    public function test_each_method_has_value_and_label(PaymentMethod $method, string $value, string $label): void
    {
        $this->assertSame($value, $method->value);
        $this->assertSame($label, $method->getLabel());
        $this->assertSame($method, PaymentMethod::from($value));
    }

    public function test_it_implements_has_label(): void
    {
        $this->assertInstanceOf(HasLabel::class, PaymentMethod::Cod);
    }
}
