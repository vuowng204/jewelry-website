<?php

namespace Tests\Unit\Models;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    public function test_is_active_is_cast_to_boolean(): void
    {
        $this->assertTrue((new Category(['is_active' => 1]))->is_active);
        $this->assertFalse((new Category(['is_active' => '0']))->is_active);
    }

    public function test_parent_and_children_use_the_same_table_through_parent_id(): void
    {
        $category = new Category;

        $this->assertInstanceOf(BelongsTo::class, $category->parent());
        $this->assertSame('parent_id', $category->parent()->getForeignKeyName());
        $this->assertInstanceOf(Category::class, $category->parent()->getRelated());

        $this->assertInstanceOf(HasMany::class, $category->children());
        $this->assertSame('parent_id', $category->children()->getForeignKeyName());
    }

    public function test_products_relation_points_to_category_id(): void
    {
        $products = (new Category)->products();

        $this->assertInstanceOf(HasMany::class, $products);
        $this->assertSame('category_id', $products->getForeignKeyName());
        $this->assertInstanceOf(Product::class, $products->getRelated());
    }

    public function test_active_scope_filters_on_is_active(): void
    {
        $query = Category::query()->active()->getQuery();

        $this->assertCount(1, $query->wheres);
        $this->assertSame('is_active', $query->wheres[0]['column']);
        $this->assertTrue($query->wheres[0]['value']);
    }

    public function test_fillable_columns(): void
    {
        $this->assertSame(
            ['parent_id', 'name', 'slug', 'description', 'image', 'is_active', 'sort_order'],
            (new Category)->getFillable(),
        );
    }
}
