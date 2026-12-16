<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_casts_attributes_properly(): void
    {
        // Arrange
        $category = Category::create([
            'name' => 'Nhẫn',
            'slug' => 'nhan',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Nhẫn Kim Cương',
            'slug' => 'nhan-kim-cuong',
            'price' => 15000000,
            'sale_price' => 12500000,
            'stock' => '5',
            'is_active' => 1,
            'is_featured' => 0,
        ]);

        // Act
        $product->refresh();

        // Assert
        $this->assertIsBool($product->is_active);
        $this->assertIsBool($product->is_featured);
        $this->assertIsInt($product->stock);
        $this->assertTrue($product->is_active);
        $this->assertFalse($product->is_featured);
        $this->assertSame(5, $product->stock);
    }

    public function test_product_relationships_work_as_expected(): void
    {
        // Arrange
        $category = Category::create([
            'name' => 'Nhẫn',
            'slug' => 'nhan',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Nhẫn Kim Cương',
            'slug' => 'nhan-kim-cuong',
            'price' => 15000000,
            'sale_price' => 12500000,
            'stock' => 5,
            'is_active' => true,
            'is_featured' => false,
        ]);

        ProductImage::create([
            'product_id' => $product->id,
            'path' => 'products/ring.jpg',
            'sort_order' => 1,
        ]);

        // Act
        $relatedCategory = $product->category;
        $images = $product->images;

        // Assert
        $this->assertTrue($relatedCategory->is($category));
        $this->assertCount(1, $images);
    }

    public function test_product_sale_price_and_regular_price_attributes(): void
    {
        // Arrange
        $category = Category::create([
            'name' => 'Nhẫn',
            'slug' => 'nhan-gia',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $discountedProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Nhẫn Vàng Giảm Giá',
            'slug' => 'nhan-vang-giam-gia',
            'price' => 10000000,
            'sale_price' => 8000000,
            'stock' => 5,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $regularProduct = Product::create([
            'category_id' => $category->id,
            'name' => 'Nhẫn Vàng Nguyên Giá',
            'slug' => 'nhan-vang-nguyen-gia',
            'price' => 10000000,
            'sale_price' => null,
            'stock' => 5,
            'is_active' => true,
            'is_featured' => false,
        ]);

        // Act
        $discountedEffectivePrice = $discountedProduct->sale_price ?? $discountedProduct->price;
        $regularEffectivePrice = $regularProduct->sale_price ?? $regularProduct->price;

        // Assert
        $this->assertEquals(8000000, $discountedEffectivePrice);
        $this->assertEquals(10000000, $regularEffectivePrice);
    }
}
