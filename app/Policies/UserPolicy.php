<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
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

    public function view(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Staff) || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Staff);
    }

    public function update(User $user, User $model): bool
    {
        return $user->hasRole(UserRole::Staff);
    }

    public function delete(User $user, User $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
