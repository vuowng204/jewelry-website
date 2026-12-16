<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(UserRole $role, string $email): User
    {
        return User::create([
            'name' => $role->label().' User',
            'email' => $email,
            'password' => bcrypt('password'),
            'roles' => $role,
        ]);
    }

    private function makeCategory(string $slug = 'test-cat'): Category
    {
        return Category::create([
            'name' => 'Test Category',
            'slug' => $slug,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function makeProduct(int $categoryId, string $slug = 'test-prod'): Product
    {
        return Product::create([
            'category_id' => $categoryId,
            'name' => 'Test Product',
            'slug' => $slug,
            'price' => 1000000,
            'stock' => 10,
            'is_active' => true,
            'is_featured' => false,
        ]);
    }

    public function test_admin_has_full_permissions_and_can_access_admin_panel(): void
    {
        $admin = $this->makeUser(UserRole::Admin, 'admin@example.com');
        $category = $this->makeCategory();
        $product = $this->makeProduct($category->id);

        $this->assertTrue($admin->isAdmin());
        $this->assertTrue(Gate::forUser($admin)->allows('access-admin'));
        $this->assertTrue(Gate::forUser($admin)->allows('modify-records'));
        $this->assertTrue(Gate::forUser($admin)->allows('delete-records'));
        $this->assertFalse(Gate::forUser($admin)->allows('shop'));

        $this->assertTrue($admin->can('viewAny', Category::class));
        $this->assertTrue($admin->can('create', Category::class));
        $this->assertTrue($admin->can('update', $category));
        $this->assertTrue($admin->can('delete', $category));

        $this->assertTrue($admin->can('delete', $product));
    }

    public function test_staff_can_create_and_update_but_cannot_delete(): void
    {
        $staff = $this->makeUser(UserRole::Staff, 'staff@example.com');
        $category = $this->makeCategory('staff-cat');
        $product = $this->makeProduct($category->id, 'staff-prod');

        $this->assertTrue($staff->isStaff());
        $this->assertTrue(Gate::forUser($staff)->allows('access-admin'));
        $this->assertTrue(Gate::forUser($staff)->allows('modify-records'));
        $this->assertFalse(Gate::forUser($staff)->allows('delete-records'));

        $this->assertTrue($staff->can('viewAny', Category::class));
        $this->assertTrue($staff->can('create', Category::class));
        $this->assertTrue($staff->can('update', $category));
        $this->assertFalse($staff->can('delete', $category));

        $this->assertTrue($staff->can('create', Product::class));
        $this->assertTrue($staff->can('update', $product));
        $this->assertFalse($staff->can('delete', $product));
    }

    public function test_user_can_shop_and_cannot_access_admin_or_modify_admin_records(): void
    {
        $user = $this->makeUser(UserRole::User, 'user@example.com');
        $category = $this->makeCategory('user-cat');

        $this->assertTrue($user->isUser());
        $this->assertTrue(Gate::forUser($user)->allows('shop'));
        $this->assertFalse(Gate::forUser($user)->allows('access-admin'));
        $this->assertFalse(Gate::forUser($user)->allows('modify-records'));
        $this->assertFalse(Gate::forUser($user)->allows('delete-records'));

        $this->assertFalse($user->can('viewAny', Category::class));
        $this->assertFalse($user->can('create', Category::class));
        $this->assertFalse($user->can('update', $category));
        $this->assertFalse($user->can('delete', $category));
    }

    public function test_role_middleware_allows_matching_roles_and_blocks_others(): void
    {
        Route::middleware(['web', 'role:admin,staff'])->get('/_test-admin-area', fn () => 'ok');

        $admin = $this->makeUser(UserRole::Admin, 'admin2@example.com');
        $staff = $this->makeUser(UserRole::Staff, 'staff2@example.com');
        $user = $this->makeUser(UserRole::User, 'user2@example.com');

        $this->actingAs($admin)->get('/_test-admin-area')->assertOk();
        $this->actingAs($staff)->get('/_test-admin-area')->assertOk();
        $this->actingAs($user)->get('/_test-admin-area')->assertForbidden();
    }
}
