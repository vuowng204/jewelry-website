<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreOrderRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StoreOrderRequestTest extends TestCase
{
    /** @return array<string, mixed> */
    private function valid(array $override = []): array
    {
        return array_replace([
            'customer_name' => 'Nguyễn Văn A',
            'customer_phone' => '0901234567',
            'customer_address' => '123 Lê Lợi, Q1',
            'customer_note' => null,
            'payment_method' => 'cod',
            'checkout_token' => '3f2b1c84-8d0e-4e3a-9a52-0a5b6c0f1d11',
            'quote_signature' => str_repeat('a1', 32),
        ], $override);
    }

    private function validator(array $data): \Illuminate\Validation\Validator
    {
        $request = new StoreOrderRequest;

        return Validator::make($data, $request->rules(), $request->messages());
    }

    public function test_valid_payload_passes(): void
    {
        $this->assertTrue($this->validator($this->valid())->passes());
        $this->assertTrue($this->validator($this->valid(['payment_method' => 'bank_transfer', 'customer_note' => 'Giao giờ hành chính']))->passes());
    }

    /** @return array<string, array{string}> */
    public static function requiredFields(): array
    {
        return [
            ['customer_name'], ['customer_phone'], ['customer_address'],
            ['payment_method'], ['checkout_token'], ['quote_signature'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function test_required_fields(string $field): void
    {
        $validator = $this->validator(array_diff_key($this->valid(), [$field => true]));

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    /** @return array<string, array{string, bool}> */
    public static function phones(): array
    {
        return [
            'local number' => ['0901234567', true],
            'international' => ['+84 901 234 567', true],
            'with separators' => ['028 3822-1234', true],
            'area code in brackets after the first digit' => ['0(28) 38221234', true],
            'must not start with a bracket' => ['(028) 3822-1234', false],
            'too short' => ['12345', false],
            'letters' => ['abc12345678', false],
            'too long' => ['0123456789012345678901', false],
            'empty-ish' => ['   ', false],
        ];
    }

    #[DataProvider('phones')]
    public function test_phone_format(string $phone, bool $valid): void
    {
        $this->assertSame($valid, $this->validator($this->valid(['customer_phone' => $phone]))->passes(), $phone);
    }

    public function test_only_cod_and_bank_transfer_can_be_chosen(): void
    {
        foreach (['vnpay', 'momo', 'zalopay', 'credit_card', 'bitcoin'] as $method) {
            $this->assertTrue($this->validator($this->valid(['payment_method' => $method]))->fails(), $method);
        }
    }

    public function test_token_must_be_a_uuid_and_signature_a_sha256_hex_digest(): void
    {
        $this->assertTrue($this->validator($this->valid(['checkout_token' => 'not-a-uuid']))->fails());
        $this->assertTrue($this->validator($this->valid(['quote_signature' => 'short']))->fails());
        $this->assertTrue($this->validator($this->valid(['quote_signature' => str_repeat('A1', 32)]))->fails(), 'upper-case is not accepted');
        $this->assertTrue($this->validator($this->valid(['quote_signature' => str_repeat('g1', 32)]))->fails());
    }

    public function test_length_limits(): void
    {
        $this->assertTrue($this->validator($this->valid(['customer_name' => str_repeat('a', 256)]))->fails());
        $this->assertTrue($this->validator($this->valid(['customer_address' => str_repeat('a', 1001)]))->fails());
        $this->assertTrue($this->validator($this->valid(['customer_note' => str_repeat('a', 2001)]))->fails());
        $this->assertTrue($this->validator($this->valid(['customer_note' => str_repeat('a', 2000)]))->passes());
    }

    public function test_custom_vietnamese_messages(): void
    {
        $errors = $this->validator(['customer_phone' => 'x', 'payment_method' => 'vnpay'])->errors();

        $this->assertSame('Vui lòng nhập họ và tên.', $this->validator([])->errors()->first('customer_name'));
        $this->assertSame('Vui lòng nhập số điện thoại.', $this->validator([])->errors()->first('customer_phone'));
        $this->assertSame('Vui lòng nhập địa chỉ nhận hàng.', $this->validator([])->errors()->first('customer_address'));
        $this->assertSame('Vui lòng nhập số điện thoại hợp lệ.', $errors->first('customer_phone'));
        $this->assertSame('Vui lòng chọn phương thức thanh toán hợp lệ.', $errors->first('payment_method'));
    }
}
