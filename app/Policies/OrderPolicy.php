<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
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

    public function view(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Staff) || ($user->isUser() && $order->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Staff, UserRole::User);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->hasRole(UserRole::Staff);
    }

    public function delete(User $user, Order $order): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
