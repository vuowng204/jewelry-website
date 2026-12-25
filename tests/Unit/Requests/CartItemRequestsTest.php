<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\StoreCartItemRequest;
use App\Http\Requests\UpdateCartItemRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CartItemRequestsTest extends TestCase
{
    /** @return array<string, array{class-string}> */
    public static function requests(): array
    {
        return ['store' => [StoreCartItemRequest::class], 'update' => [UpdateCartItemRequest::class]];
    }

    /** @return array<string, array{mixed, bool}> */
    public static function quantities(): array
    {
        return [
            'one' => [1, true],
            'numeric string' => ['3', true],
            'max int' => [2147483647, true],
            'zero' => [0, false],
            'negative' => [-2, false],
            'decimal' => [1.5, false],
            'text' => ['abc', false],
            'too large' => [2147483648, false],
            'null' => [null, false],
        ];
    }

    #[DataProvider('requests')]
    public function test_quantity_is_required(string $class): void
    {
        $this->assertTrue(Validator::make([], (new $class)->rules())->fails());
    }

    #[DataProvider('quantities')]
    public function test_store_quantity_rules(mixed $quantity, bool $valid): void
    {
        $validator = Validator::make(['quantity' => $quantity], (new StoreCartItemRequest)->rules());

        $this->assertSame($valid, $validator->passes());
    }

    public function test_update_request_reuses_the_store_rules(): void
    {
        $this->assertSame((new StoreCartItemRequest)->rules(), (new UpdateCartItemRequest)->rules());
        $this->assertSame('số lượng', (new UpdateCartItemRequest)->attributes()['quantity']);
    }

    public function test_error_messages_use_the_vietnamese_attribute_name(): void
    {
        $request = new StoreCartItemRequest;
        $validator = Validator::make([], $request->rules(), [], $request->attributes());

        $this->assertStringContainsString('Số lượng không được để trống.', $validator->errors()->first('quantity'));
    }
}
