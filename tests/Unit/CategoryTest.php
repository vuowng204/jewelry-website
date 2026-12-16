<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_casts_attributes_properly(): void
    {
        // Arrange
        $category = Category::create([
            'name' => 'Trang sức',
            'slug' => 'trang-suc',
            'is_active' => 1,
            'sort_order' => '1',
        ]);

        // Act
        $category->refresh();

        // Assert
        $this->assertIsBool($category->is_active);
        $this->assertIsInt($category->sort_order);
        $this->assertTrue($category->is_active);
        $this->assertSame(1, $category->sort_order);
    }

    public function test_category_hierarchy_and_products_relationship(): void
    {
        // Arrange
        $parent = Category::create([
            'name' => 'Trang sức',
            'slug' => 'trang-suc',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $child = Category::create([
            'parent_id' => $parent->id,
            'name' => 'Dây chuyền',
            'slug' => 'day-chuyen',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        $product = Product::create([
            'category_id' => $child->id,
            'name' => 'Dây chuyền vàng 18K',
            'slug' => 'day-chuyen-vang-18k',
            'price' => 8000000,
            'stock' => 10,
            'is_active' => true,
            'is_featured' => false,
        ]);

        // Act
        $parentCategory = $child->parent;
        $children = $parent->children;
        $products = $child->products;

        // Assert
        $this->assertTrue($parentCategory->is($parent));
        $this->assertCount(1, $children);
        $this->assertTrue($products->contains($product));
    }
}
