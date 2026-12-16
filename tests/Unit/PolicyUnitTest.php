<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\UserPolicy;
use Tests\TestCase;

class PolicyUnitTest extends TestCase
{
    public function test_category_and_product_policies_for_staff_and_user(): void
    {
        // Arrange
        $staff = new User(['roles' => UserRole::Staff]);
        $user = new User(['roles' => UserRole::User]);
        $category = new Category;
        $product = new Product;
        $categoryPolicy = new CategoryPolicy;
        $productPolicy = new ProductPolicy;

        // Act
        $staffCanViewAny = $categoryPolicy->viewAny($staff);
        $staffCanCreate = $categoryPolicy->create($staff);
        $staffCanUpdate = $categoryPolicy->update($staff, $category);
        $staffCanDelete = $categoryPolicy->delete($staff, $category);
        $staffCanDeleteAny = $categoryPolicy->deleteAny($staff);
        $userCanViewAny = $categoryPolicy->viewAny($user);
        $userCanCreateProduct = $productPolicy->create($user);
        $staffCanDeleteProduct = $productPolicy->delete($staff, $product);

        // Assert
        $this->assertTrue($staffCanViewAny);
        $this->assertTrue($staffCanCreate);
        $this->assertTrue($staffCanUpdate);
        $this->assertFalse($staffCanDelete);
        $this->assertFalse($staffCanDeleteAny);
        $this->assertFalse($userCanViewAny);
        $this->assertFalse($userCanCreateProduct);
        $this->assertFalse($staffCanDeleteProduct);
    }

    public function test_order_and_user_policies(): void
    {
        // Arrange
        $admin = new User(['roles' => UserRole::Admin]);
        $staff = new User(['roles' => UserRole::Staff]);
        $user = new User(['roles' => UserRole::User]);
        $user->id = 10;
        $ownOrder = new Order(['user_id' => 10]);
        $otherOrder = new Order(['user_id' => 99]);
        $orderPolicy = new OrderPolicy;
        $userPolicy = new UserPolicy;

        // Act
        $adminBefore = $orderPolicy->before($admin, 'delete');
        $userCanViewOwnOrder = $orderPolicy->view($user, $ownOrder);
        $userCanViewOtherOrder = $orderPolicy->view($user, $otherOrder);
        $staffCanUpdateOrder = $orderPolicy->update($staff, $otherOrder);
        $staffCanDeleteOrder = $orderPolicy->delete($staff, $otherOrder);
        $userCanViewSelf = $userPolicy->view($user, $user);
        $staffCanDeleteUser = $userPolicy->delete($staff, $user);

        // Assert
        $this->assertTrue($adminBefore);
        $this->assertTrue($userCanViewOwnOrder);
        $this->assertFalse($userCanViewOtherOrder);
        $this->assertTrue($staffCanUpdateOrder);
        $this->assertFalse($staffCanDeleteOrder);
        $this->assertTrue($userCanViewSelf);
        $this->assertFalse($staffCanDeleteUser);
    }
}
