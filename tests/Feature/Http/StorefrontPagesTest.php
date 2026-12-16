<?php

namespace Tests\Feature\Http;

use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class StorefrontPagesTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    // ---- home -------------------------------------------------------------------

    public function test_home_page_shows_only_visible_featured_products(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Nhẫn Nổi Bật', 'is_featured' => true]);
        $this->makeProduct($category, ['name' => 'Nhẫn Thường']);
        $this->makeProduct($this->makeCategory(['is_active' => false]), ['name' => 'Nhẫn Ẩn', 'is_featured' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Nhẫn Nổi Bật')->assertDontSee('Nhẫn Thường')->assertDontSee('Nhẫn Ẩn');
    }

    public function test_home_page_works_with_an_empty_catalogue(): void
    {
        $this->get('/')->assertOk()->assertViewHas('featuredProducts', fn ($products) => $products->isEmpty());
    }

    public function test_home_alias_redirects_to_root(): void
    {
        $this->get('/home')->assertRedirect('/');
    }

    public function test_health_endpoint_is_up(): void
    {
        $this->get('/up')->assertOk();
    }

    // ---- listing ----------------------------------------------------------------

    public function test_catalogue_lists_active_products_with_filter_data(): void
    {
        $rings = $this->makeCategory(['name' => 'Nhẫn', 'slug' => 'nhan']);
        $this->makeProduct($rings, ['name' => 'Nhẫn Vàng', 'material' => 'Vàng']);
        $this->makeProduct($rings, ['name' => 'Nhẫn Ẩn', 'is_active' => false]);

        $response = $this->get('/san-pham')->assertOk()->assertSee('Nhẫn Vàng')->assertDontSee('Nhẫn Ẩn');

        $response->assertViewHas('categories', fn ($categories) => $categories->pluck('slug')->all() === ['nhan']);
        $response->assertViewHas('materials', fn ($materials) => $materials->all() === ['Vàng']);
        $response->assertViewHas('hasActiveFilters', false);
        $response->assertViewHas('sort', 'default');
    }

    public function test_catalogue_filters_by_category_slug(): void
    {
        $rings = $this->makeCategory(['slug' => 'nhan']);
        $chains = $this->makeCategory(['slug' => 'day-chuyen']);
        $this->makeProduct($rings, ['name' => 'Nhẫn Vàng']);
        $this->makeProduct($chains, ['name' => 'Dây Bạc']);

        $response = $this->get('/san-pham?category=nhan')->assertOk()
            ->assertSee('Nhẫn Vàng')->assertDontSee('Dây Bạc');

        $response->assertViewHas('activeCategory', fn ($category) => $category->slug === 'nhan');
        $response->assertViewHas('hasActiveFilters', true);
    }

    public function test_catalogue_with_an_unknown_category_is_empty_not_an_error(): void
    {
        $this->makeProduct();

        $this->get('/san-pham?category=nope')->assertOk()
            ->assertViewHas('products', fn ($products) => count($products->items()) === 0);
    }

    public function test_catalogue_search_price_material_and_sort(): void
    {
        $category = $this->makeCategory();
        $this->makeProduct($category, ['name' => 'Vòng Bạc Rẻ', 'material' => 'Bạc', 'price' => 400000]);
        $this->makeProduct($category, ['name' => 'Vòng Bạc Đắt', 'material' => 'Bạc', 'price' => 6000000]);
        $this->makeProduct($category, ['name' => 'Vòng Vàng', 'material' => 'Vàng', 'price' => 400000]);

        $this->get('/san-pham?q=vòng&material[]=Bạc&price[]=under-1m')->assertOk()
            ->assertSee('Vòng Bạc Rẻ')->assertDontSee('Vòng Bạc Đắt')->assertDontSee('Vòng Vàng');

        $this->get('/san-pham?sort=price_desc')->assertOk()
            ->assertSeeInOrder(['Vòng Bạc Đắt', 'Vòng Bạc Rẻ']);
    }

    public function test_catalogue_rejects_malformed_filters(): void
    {
        $this->from('/san-pham')->get('/san-pham?q='.str_repeat('a', 300))
            ->assertRedirect('/san-pham')->assertSessionHasErrors('q');
        $this->from('/san-pham')->get('/san-pham?price=under-1m')->assertSessionHasErrors('price');
    }

    public function test_catalogue_paginates(): void
    {
        $category = $this->makeCategory();
        foreach (range(1, 9) as $i) {
            $this->makeProduct($category, ['name' => "Sản phẩm {$i}"]);
        }

        $this->get('/san-pham')->assertOk()
            ->assertViewHas('products', fn ($products) => count($products->items()) === 8 && $products->hasMorePages());
        $this->get('/san-pham?page=2')->assertOk()
            ->assertViewHas('products', fn ($products) => count($products->items()) === 1);
    }

    // ---- detail -----------------------------------------------------------------

    public function test_product_page_shows_the_product_gallery_and_related_items(): void
    {
        $category = $this->makeCategory(['slug' => 'nhan']);
        $product = $this->makeProduct($category, ['name' => 'Nhẫn Chính', 'slug' => 'nhan-chinh', 'thumbnail' => 'main.jpg']);
        $this->makeProduct($category, ['name' => 'Nhẫn Liên Quan']);
        $this->makeProduct($this->makeCategory(), ['name' => 'Sản Phẩm Khác']);
        ProductImage::query()->create(['product_id' => $product->id, 'path' => 'extra.jpg', 'sort_order' => 1]);

        $response = $this->get('/nhan/nhan-chinh')->assertOk()
            ->assertSee('Nhẫn Chính')->assertSee('Nhẫn Liên Quan')->assertDontSee('Sản Phẩm Khác');

        $response->assertViewHas('images', [asset('storage/main.jpg'), asset('storage/extra.jpg')]);
        $response->assertViewHas('relatedProducts', fn ($related) => $related->count() === 1);
    }

    public function test_product_page_is_404_for_inactive_products_and_categories(): void
    {
        $inactiveProduct = $this->makeProduct($category = $this->makeCategory(['slug' => 'nhan']), ['slug' => 'an', 'is_active' => false]);
        $hidden = $this->makeCategory(['slug' => 'an-danh-muc', 'is_active' => false]);
        $this->makeProduct($hidden, ['slug' => 'sp']);

        $this->get('/nhan/an')->assertNotFound();
        $this->get('/an-danh-muc/sp')->assertNotFound();
    }

    public function test_product_url_must_match_its_own_category(): void
    {
        $rings = $this->makeCategory(['slug' => 'nhan']);
        $this->makeCategory(['slug' => 'day-chuyen']);
        $this->makeProduct($rings, ['slug' => 'nhan-vang']);

        $this->get('/nhan/nhan-vang')->assertOk();
        $this->get('/day-chuyen/nhan-vang')->assertNotFound();
        $this->get('/nhan/khong-co')->assertNotFound();
    }
}
