<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Staff);
    }

    public function view(User $user, Category $category): bool
    {
        return $user->hasRole(UserRole::Staff);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Staff);
    }

    public function update(User $user, Category $category): bool
    {
        return $user->hasRole(UserRole::Staff);
    }

    public function delete(User $user, Category $category): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
