<?php

namespace Tests\Unit\Services;

use App\Models\Product;
use App\Services\OrderService;
use App\Services\ProductService;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;

/** The parts of the services that need no database. The query logic is covered in tests/Feature/Services. */
class ServiceHelpersTest extends TestCase
{
    private OrderService $orders;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orders = new OrderService;
    }

    public function test_quote_signature_is_a_sha256_hex_digest(): void
    {
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $this->orders->quoteSignature($this->lines([[1, 2, 50000]])));
    }

    public function test_quote_signature_is_deterministic(): void
    {
        $this->assertSame(
            $this->orders->quoteSignature($this->lines([[1, 2, 50000], [2, 1, 90000]])),
            $this->orders->quoteSignature($this->lines([[1, 2, 50000], [2, 1, 90000]])),
        );
    }

    public function test_quote_signature_matches_the_documented_payload(): void
    {
        $expected = hash('sha256', '[[1,2,50000],[2,1,90000]]');

        $this->assertSame($expected, $this->orders->quoteSignature($this->lines([[1, 2, 50000], [2, 1, 90000]])));
    }

    public function test_quote_signature_changes_when_price_quantity_or_product_changes(): void
    {
        $base = $this->orders->quoteSignature($this->lines([[1, 2, 50000]]));

        $this->assertNotSame($base, $this->orders->quoteSignature($this->lines([[1, 2, 45000]])), 'price');
        $this->assertNotSame($base, $this->orders->quoteSignature($this->lines([[1, 3, 50000]])), 'quantity');
        $this->assertNotSame($base, $this->orders->quoteSignature($this->lines([[2, 2, 50000]])), 'product');
        $this->assertNotSame($base, $this->orders->quoteSignature($this->lines([[1, 2, 50000], [2, 1, 1]])), 'extra line');
    }

    public function test_quote_signature_ignores_collection_keys_but_not_order(): void
    {
        $keyed = collect([5 => $this->line(1, 1, 10), 9 => $this->line(2, 1, 20)]);
        $plain = $this->lines([[1, 1, 10], [2, 1, 20]]);
        $swapped = $this->lines([[2, 1, 20], [1, 1, 10]]);

        $this->assertSame($this->orders->quoteSignature($plain), $this->orders->quoteSignature($keyed));
        $this->assertNotSame($this->orders->quoteSignature($plain), $this->orders->quoteSignature($swapped));
    }

    public function test_price_ranges_are_well_formed_and_contiguous(): void
    {
        $ranges = array_values(ProductService::PRICE_RANGES);

        foreach ($ranges as $range) {
            $this->assertNotSame('', $range['label']);
            $this->assertArrayHasKey('min', $range);
            $this->assertArrayHasKey('max', $range);
        }

        $this->assertNull($ranges[0]['min'], 'the first range is open at the bottom');
        $this->assertNull(end($ranges)['max'], 'the last range is open at the top');

        for ($i = 1; $i < count($ranges); $i++) {
            $this->assertSame($ranges[$i - 1]['max'], $ranges[$i]['min'], 'no gap between ranges');
        }
    }

    public function test_sort_options_include_a_default(): void
    {
        $this->assertSame(['default', 'price_asc', 'price_desc'], array_keys(ProductService::SORT_OPTIONS));
    }

    /** @param list<array{int, int, int}> $rows */
    private function lines(array $rows): Collection
    {
        return collect($rows)->map(fn (array $row): array => $this->line(...$row));
    }

    private function line(int $productId, int $quantity, int $unitPrice): array
    {
        $product = new Product;
        $product->id = $productId;

        return ['product' => $product, 'quantity' => $quantity, 'unit_price' => $unitPrice, 'line_total' => $quantity * $unitPrice];
    }
}
