<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pure unit test: models are built in memory, nothing is saved or queried.
 * (Tests\TestCase is only used for the asset() helper and the connection resolver.)
 */
class ProductTest extends TestCase
{
    public function test_boolean_attributes_are_cast(): void
    {
        $product = new Product(['is_active' => 1, 'is_featured' => 0]);

        $this->assertTrue($product->is_active);
        $this->assertFalse($product->is_featured);
    }

    public function test_relations_are_declared_with_expected_keys(): void
    {
        $this->assertInstanceOf(BelongsTo::class, (new Product)->category());
        $this->assertSame('category_id', (new Product)->category()->getForeignKeyName());

        $images = (new Product)->images();
        $this->assertInstanceOf(HasMany::class, $images);
        $this->assertSame('product_id', $images->getForeignKeyName());
        $this->assertSame('sort_order', $images->getQuery()->getQuery()->orders[0]['column']);
    }

    /** @return array<string, array{mixed, mixed, bool, float}> */
    public static function prices(): array
    {
        return [
            'lower sale price applies' => ['8000000', '10000000', true, 8000000.0],
            'no sale price' => [null, '10000000', false, 10000000.0],
            'zero sale price is ignored' => ['0', '10000000', false, 10000000.0],
            'sale equal to price is not a discount' => ['10000000', '10000000', false, 10000000.0],
            'sale above price is not a discount' => ['12000000', '10000000', false, 10000000.0],
            'numeric values work too' => [500, 1000, true, 500.0],
        ];
    }

    #[DataProvider('prices')]
    public function test_discount_flag_and_display_price(mixed $sale, mixed $price, bool $hasDiscount, float $display): void
    {
        $product = new Product(['price' => $price, 'sale_price' => $sale]);

        $this->assertSame($hasDiscount, $product->has_discount);
        $this->assertSame($display, $product->display_price);
    }

    /** @return array<string, array{bool, bool, int, int, bool}> */
    public static function fulfilment(): array
    {
        return [
            'in stock, everything active' => [true, true, 5, 5, true],
            'quantity below stock' => [true, true, 5, 1, true],
            'quantity above stock' => [true, true, 5, 6, false],
            'zero quantity' => [true, true, 5, 0, false],
            'negative quantity' => [true, true, 5, -1, false],
            'product inactive' => [false, true, 5, 1, false],
            'category inactive' => [true, false, 5, 1, false],
            'out of stock' => [true, true, 0, 1, false],
        ];
    }

    #[DataProvider('fulfilment')]
    public function test_can_fulfill(bool $productActive, bool $categoryActive, int $stock, int $quantity, bool $expected): void
    {
        $product = new Product(['is_active' => $productActive, 'stock' => $stock]);
        $product->setRelation('category', new Category(['is_active' => $categoryActive]));

        $this->assertSame($expected, $product->canFulfill($quantity));
    }

    public function test_can_fulfill_is_falsy_without_a_category(): void
    {
        $product = new Product(['is_active' => true, 'stock' => 5]);
        $product->setRelation('category', null);

        $this->assertFalse((bool) $product->canFulfill(1));
    }

    public function test_thumbnail_url_is_null_when_there_is_no_thumbnail(): void
    {
        $this->assertNull((new Product)->thumbnail_url);
        $this->assertNull((new Product(['thumbnail' => '']))->thumbnail_url);
    }

    public function test_thumbnail_url_keeps_absolute_urls(): void
    {
        $this->assertSame('https://cdn.test/a.jpg', (new Product(['thumbnail' => 'https://cdn.test/a.jpg']))->thumbnail_url);
        $this->assertSame('http://cdn.test/a.jpg', (new Product(['thumbnail' => 'http://cdn.test/a.jpg']))->thumbnail_url);
    }

    public function test_thumbnail_url_maps_relative_paths_to_storage(): void
    {
        $this->assertSame(asset('storage/products/ring.jpg'), (new Product(['thumbnail' => 'products/ring.jpg']))->thumbnail_url);
        $this->assertSame(asset('storage/products/ring.jpg'), (new Product(['thumbnail' => '/products/ring.jpg']))->thumbnail_url);
    }

    public function test_gallery_urls_lists_thumbnail_first_and_skips_duplicates_and_empty_images(): void
    {
        $product = new Product(['thumbnail' => 'products/main.jpg']);
        $product->setRelation('images', new Collection([
            new ProductImage(['path' => 'products/main.jpg']),
            new ProductImage(['path' => 'products/side.jpg']),
            new ProductImage(['path' => 'products/side.jpg']),
            new ProductImage(['path' => null]),
            new ProductImage(['path' => 'https://cdn.test/back.jpg']),
        ]));

        $this->assertSame([
            asset('storage/products/main.jpg'),
            asset('storage/products/side.jpg'),
            'https://cdn.test/back.jpg',
        ], $product->galleryUrls());
    }

    public function test_gallery_urls_is_empty_without_thumbnail_or_images(): void
    {
        $product = new Product;
        $product->setRelation('images', new Collection);

        $this->assertSame([], $product->galleryUrls());
    }

    public function test_only_fillable_columns_are_mass_assignable(): void
    {
        $product = new Product(['name' => 'Ring', 'id' => 99, 'created_at' => 'x']);

        $this->assertSame('Ring', $product->name);
        $this->assertNull($product->id);
        $this->assertNull($product->created_at);
    }
}
