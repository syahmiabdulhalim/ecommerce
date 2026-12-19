<?php

namespace App\Providers;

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
        $this->app->scoped(\App\Support\CurrentStore::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($p = config('store.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at($p === '*' ? '*' : array_map('trim', explode(',', $p)));
        }

        // Roles: owner > staff > viewer; platform users have no admin access to any store.
        $roles = fn (string ...$r) => fn (User $u) => in_array($u->role, $r, true);
        Gate::define('view-admin', $roles('owner', 'staff', 'viewer'));
        Gate::define('manage-catalog', $roles('owner', 'staff'));
        Gate::define('manage-orders', $roles('owner', 'staff'));
        foreach (['manage-settings', 'export', 'view-finance'] as $ability) {
            Gate::define($ability, $roles('owner'));
        }
    }
}
