<?php

namespace Tests\Feature\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class ProductServiceTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    private ProductService $products;

    protected function setUp(): void
    {
        parent::setUp();

        $this->products = new ProductService;
    }

    /** @param array<string, mixed> $filters */
    private function names(array $filters = [], ?Category $active = null, int $perPage = 50): array
    {
        $filters += ['category' => '', 'price' => [], 'material' => [], 'q' => '', 'sort' => 'default'];
        $categories = (new CategoryService)->listActive();

        return collect($this->products->list($filters, $active, $categories, $perPage)->items())->pluck('name')->all();
    }

    public function test_list_only_shows_active_products_in_active_categories(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Visible']);
        $this->makeProduct($category, ['name' => 'Hidden product', 'is_active' => false]);
        $this->makeProduct($this->makeCategory(['is_active' => false]), ['name' => 'Hidden category']);

        $this->assertSame(['Visible'], $this->names());
    }

    public function test_list_filters_by_category_and_an_unknown_category_matches_nothing(): void
    {
        $rings = $this->makeCategory(['slug' => 'nhan']);
        $chains = $this->makeCategory(['slug' => 'day-chuyen']);
        $this->makeProduct($rings, ['name' => 'Ring']);
        $this->makeProduct($chains, ['name' => 'Chain']);

        $this->assertSame(['Ring'], $this->names(['category' => 'nhan'], $rings));
        $this->assertSame([], $this->names(['category' => 'does-not-exist'], null));
        $this->assertEqualsCanonicalizing(['Ring', 'Chain'], $this->names());
    }

    public function test_list_filters_by_price_range_using_the_effective_sale_price(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Cheap', 'price' => 500000]);
        $this->makeProduct($category, ['name' => 'On sale', 'price' => 2500000, 'sale_price' => 900000]);
        $this->makeProduct($category, ['name' => 'Mid', 'price' => 2000000]);
        $this->makeProduct($category, ['name' => 'Upper', 'price' => 4000000]);
        $this->makeProduct($category, ['name' => 'Luxury', 'price' => 9000000]);

        $this->assertEqualsCanonicalizing(['Cheap', 'On sale'], $this->names(['price' => ['under-1m']]));
        $this->assertSame(['Mid'], $this->names(['price' => ['1m-3m']]));
        $this->assertSame(['Upper'], $this->names(['price' => ['3m-5m']]));
        $this->assertSame(['Luxury'], $this->names(['price' => ['over-5m']]));
        $this->assertEqualsCanonicalizing(['Cheap', 'On sale', 'Luxury'], $this->names(['price' => ['under-1m', 'over-5m']]));
    }

    public function test_list_filters_by_material(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Nhẫn', 'material' => 'Vàng']);
        $this->makeProduct($category, ['name' => 'Vòng', 'material' => 'Bạc']);
        $this->makeProduct($category, ['name' => 'Dây', 'material' => 'Bạc']);

        $this->assertEqualsCanonicalizing(['Vòng', 'Dây'], $this->names(['material' => ['Bạc']]));
        $this->assertEqualsCanonicalizing(['Nhẫn', 'Vòng', 'Dây'], $this->names(['material' => ['Bạc', 'Vàng']]));
        $this->assertSame([], $this->names(['material' => ['Platinum']]));
    }

    public function test_list_searches_name_description_and_material(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Nhẫn kim cương', 'material' => 'Vàng', 'description' => 'Sang trọng']);
        $this->makeProduct($category, ['name' => 'Vòng bạc', 'material' => 'Bạc', 'description' => 'Thanh lịch']);
        $this->makeProduct($category, ['name' => 'Dây chuyền', 'material' => 'Bạc', 'description' => 'Có kim cương nhỏ']);

        $this->assertEqualsCanonicalizing(['Nhẫn kim cương', 'Dây chuyền'], $this->names(['q' => 'kim cương']), 'name or description');
        $this->assertSame(['Nhẫn kim cương'], $this->names(['q' => 'Vàng']), 'material');
        $this->assertSame([], $this->names(['q' => 'không có gì']));
    }

    public function test_filters_combine_with_and(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Vòng bạc rẻ', 'material' => 'Bạc', 'price' => 500000]);
        $this->makeProduct($category, ['name' => 'Vòng bạc vừa', 'material' => 'Bạc', 'price' => 2000000]);
        $this->makeProduct($category, ['name' => 'Vòng vàng vừa', 'material' => 'Vàng', 'price' => 2000000]);

        $this->assertSame(
            ['Vòng bạc vừa'],
            $this->names(['q' => 'vòng', 'material' => ['Bạc'], 'price' => ['1m-3m']]),
        );
    }

    public function test_list_sorting(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'B', 'price' => 3000000, 'sale_price' => 1000000, 'created_at' => now()->subDays(2)]);
        $this->makeProduct($category, ['name' => 'A', 'price' => 2000000, 'created_at' => now()->subDay()]);
        $this->makeProduct($category, ['name' => 'C', 'price' => 500000, 'is_featured' => true, 'created_at' => now()->subDays(5)]);

        $this->assertSame(['C', 'B', 'A'], $this->names(['sort' => 'price_asc']));
        $this->assertSame(['A', 'B', 'C'], $this->names(['sort' => 'price_desc']));
        $this->assertSame(['C', 'A', 'B'], $this->names(['sort' => 'default']), 'featured first, then newest');
    }

    public function test_list_is_simple_paginated(): void
    {
        $category = $this->makeCategory();
        foreach (range(1, 3) as $i) {
            $this->makeProduct($category, ['name' => "P{$i}"]);
        }

        $page = $this->products->list(
            ['category' => '', 'price' => [], 'material' => [], 'q' => 'P', 'sort' => 'default'],
            null,
            (new CategoryService)->listActive(),
            2,
        );

        $this->assertCount(2, $page->items());
        $this->assertTrue($page->hasMorePages());
    }

    public function test_detail_loads_images_for_active_products(): void
    {
        $category = $this->makeCategory();
        $product = $this->makeProduct($category);
        ProductImage::query()->create(['product_id' => $product->id, 'path' => 'x.jpg', 'sort_order' => 1]);

        $detail = $this->products->detail($category, $product->fresh());

        $this->assertTrue($detail->relationLoaded('images'));
        $this->assertCount(1, $detail->images);
    }

    public function test_detail_is_a_404_for_inactive_products_or_categories(): void
    {
        $category = $this->makeCategory();
        $inactiveProduct = $this->makeProduct($category, ['is_active' => false]);
        $hiddenCategory = $this->makeCategory(['is_active' => false]);
        $product = $this->makeProduct($hiddenCategory);

        foreach ([[$category, $inactiveProduct], [$hiddenCategory, $product]] as [$cat, $prod]) {
            try {
                $this->products->detail($cat, $prod);
                $this->fail('Expected a 404.');
            } catch (HttpException $exception) {
                $this->assertSame(404, $exception->getStatusCode());
            }
        }
    }

    public function test_related_are_active_siblings_newest_first_and_limited(): void
    {
        $category = $this->makeCategory();
        $current = $this->makeProduct($category, ['name' => 'Current']);
        $this->makeProduct($category, ['name' => 'Old', 'created_at' => now()->subDays(3)]);
        $this->makeProduct($category, ['name' => 'New', 'created_at' => now()->subDay()]);
        $this->makeProduct($category, ['name' => 'Inactive', 'is_active' => false]);
        $this->makeProduct($this->makeCategory(), ['name' => 'Other category']);

        $related = $this->products->related($category, $current);

        $this->assertSame(['New', 'Old'], $related->pluck('name')->all());
        $this->assertCount(1, $this->products->related($category, $current, 1));
    }

    public function test_featured_requires_flag_active_product_and_active_category(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Star', 'is_featured' => true]);
        $this->makeProduct($category, ['name' => 'Plain']);
        $this->makeProduct($category, ['name' => 'Inactive star', 'is_featured' => true, 'is_active' => false]);
        $this->makeProduct($this->makeCategory(['is_active' => false]), ['name' => 'Hidden star', 'is_featured' => true]);

        $featured = $this->products->featured();

        $this->assertSame(['Star'], $featured->pluck('name')->all());
        $this->assertTrue($featured->first()->relationLoaded('category'));
    }

    public function test_featured_respects_the_limit(): void
    {
        $category = $this->makeCategory();
        foreach (range(1, 3) as $i) {
            $this->makeProduct($category, ['is_featured' => true]);
        }

        $this->assertCount(2, $this->products->featured(2));
    }

    public function test_materials_are_distinct_sorted_and_skip_blanks_and_hidden_products(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['material' => 'Vàng']);
        $this->makeProduct($category, ['material' => 'Vàng']);
        $this->makeProduct($category, ['material' => 'Bạc']);
        $this->makeProduct($category, ['material' => '']);
        $this->makeProduct($category, ['material' => null]);
        $this->makeProduct($category, ['material' => 'Ẩn', 'is_active' => false]);
        $this->makeProduct($this->makeCategory(['is_active' => false]), ['material' => 'Ẩn 2']);

        $materials = $this->products->materials((new CategoryService)->listActive());

        $this->assertSame(['Bạc', 'Vàng'], $materials->all());
    }

    public function test_category_service_lists_active_categories_sorted_with_few_columns(): void
    {
        $this->makeCategory(['name' => 'B', 'sort_order' => 2]);
        $this->makeCategory(['name' => 'A2', 'sort_order' => 1]);
        $this->makeCategory(['name' => 'A1', 'sort_order' => 1]);
        $this->makeCategory(['name' => 'Hidden', 'sort_order' => 0, 'is_active' => false]);

        $list = (new CategoryService)->listActive();

        $this->assertSame(['A1', 'A2', 'B'], $list->pluck('name')->all());
        $this->assertSame(['id', 'name', 'slug', 'sort_order'], array_keys($list->first()->getAttributes()));
    }
}
