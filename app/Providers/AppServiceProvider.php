<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->hasRole(UserRole::Admin, UserRole::Staff));
        Gate::define('shop', fn (User $user): bool => $user->isUser());
        Gate::define('modify-records', fn (User $user): bool => $user->hasRole(UserRole::Admin, UserRole::Staff));
        Gate::define('delete-records', fn (User $user): bool => $user->isAdmin());
    }
}
