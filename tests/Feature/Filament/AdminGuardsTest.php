<?php

namespace Tests\Feature\Filament;

use App\Enums\UserRole;
use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BuildsStoreData;
use Tests\TestCase;

class AdminGuardsTest extends TestCase
{
    use BuildsStoreData;
    use RefreshDatabase;

    private const PAGES = ['/admin', '/admin/categories', '/admin/products', '/admin/orders'];

    public function test_guests_are_sent_to_the_admin_login(): void
    {
        foreach (self::PAGES as $page) {
            $this->get($page)->assertRedirect('/admin/login');
        }
    }

    public function test_customers_are_blocked_from_every_admin_page(): void
    {
        $this->actingAs($this->makeUser(UserRole::User));

        foreach (self::PAGES as $page) {
            $this->get($page)->assertForbidden();
        }
    }

    public function test_staff_can_open_every_admin_page(): void
    {
        $this->actingAs($this->makeUser(UserRole::Staff));

        foreach (self::PAGES as $page) {
            $this->get($page)->assertOk();
        }
    }

    /** @return array<string, array{string, class-string, class-string}> */
    public static function resources(): array
    {
        return [
            'category' => ['category', ListCategories::class, EditCategory::class],
            'product' => ['product', ListProducts::class, EditProduct::class],
            'order' => ['order', ListOrders::class, EditOrder::class],
        ];
    }

    #[DataProvider('resources')]
    public function test_staff_cannot_delete(string $type, string $listPage, string $editPage): void
    {
        $record = $this->makeRecord($type);
        $this->actingAs($this->makeUser(UserRole::Staff));

        Livewire::test($listPage)
            ->assertCanSeeTableRecords([$record])
            ->assertTableActionHidden('delete', $record)
            ->assertTableBulkActionHidden('delete');
        Livewire::test($editPage, ['record' => $record->getKey()])->assertActionHidden('delete');
    }

    #[DataProvider('resources')]
    public function test_admin_can_delete(string $type, string $listPage, string $editPage): void
    {
        $record = $this->makeRecord($type);
        $this->actingAs($this->makeUser(UserRole::Admin));

        Livewire::test($editPage, ['record' => $record->getKey()])->assertActionVisible('delete');
        Livewire::test($listPage)->callTableAction('delete', $record);

        $this->assertNull($record->newQuery()->find($record->getKey()));
    }

    public function test_orders_cannot_be_created_from_the_admin_panel(): void
    {
        $this->actingAs($this->makeUser(UserRole::Admin));

        Livewire::test(ListOrders::class)->assertActionHidden('create');
    }

    public function test_category_form_rejects_blank_fields_and_a_duplicate_slug(): void
    {
        $this->makeCategory(['slug' => 'nhan']);
        $this->actingAs($this->makeUser(UserRole::Staff));

        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => '', 'slug' => ''])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required', 'slug' => 'required']);
        Livewire::test(CreateCategory::class)
            ->fillForm(['name' => 'Nhẫn', 'slug' => 'nhan'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_product_form_rejects_blank_non_numeric_and_duplicate_values(): void
    {
        $this->makeProduct(attributes: ['slug' => 'nhan-bac']);
        $this->actingAs($this->makeUser(UserRole::Staff));

        Livewire::test(CreateProduct::class)
            ->call('create')
            ->assertHasFormErrors([
                'category_id' => 'required', 'name' => 'required', 'slug' => 'required',
                'price' => 'required', 'stock' => 'required', 'thumbnail' => 'required',
            ]);
        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Nhẫn bạc', 'slug' => 'nhan-bac', 'price' => 'abc', 'stock' => 'abc'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique', 'price' => 'numeric', 'stock' => 'numeric']);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_product_form_rejects_negative_prices_and_stock_but_accepts_zero(): void
    {
        $this->actingAs($this->makeUser(UserRole::Staff));

        Livewire::test(CreateProduct::class)
            ->fillForm(['price' => -1, 'sale_price' => -1, 'stock' => -1])
            ->call('create')
            ->assertHasFormErrors(['price' => 'min', 'sale_price' => 'min', 'stock' => 'min']);
        Livewire::test(CreateProduct::class)
            ->fillForm(['price' => 0, 'sale_price' => 0, 'stock' => 0])
            ->call('create')
            ->assertHasNoFormErrors(['price', 'sale_price', 'stock']);
    }

    private function makeRecord(string $type): Model
    {
        return match ($type) {
            'category' => $this->makeCategory(),
            'product' => $this->makeProduct(),
            'order' => $this->makeOrder($this->makeUser()),
        };
    }
}
