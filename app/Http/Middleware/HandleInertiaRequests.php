<?php

namespace App\Http\Middleware;

use App\Demo\Http\PlatformController;
use App\Support\CurrentStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public const GATES = ['view-admin', 'manage-catalog', 'manage-orders', 'manage-settings', 'export', 'view-finance'];

    // Sidebar entries whose route `admin.<key>.index` exists; later tasks only need to register the route.
    public const NAV = ['preview', 'products', 'categories', 'orders', 'customers', 'settings', 'shipping', 'pages', 'checklist', 'users'];

    protected $rootView = 'admin.app';

    public function share(Request $request): array
    {
        $store = app(CurrentStore::class)->get();
        $user = $request->user();

        return array_merge(parent::share($request), [
            'store' => ['name' => $store->name, 'ref_code' => $store->ref_code, 'is_demo' => $store->is_demo],
            'auth' => ['user' => $user ? ['name' => $user->name, 'role' => $user->role] : null],
            'can' => $user ? collect(self::GATES)->mapWithKeys(fn ($g) => [$g => Gate::allows($g)])->all() : [],
            'nav' => collect(self::NAV)->filter(fn ($k) => Route::has("admin.$k.index"))
                ->map(fn ($k) => ['key' => $k, 'url' => route("admin.$k.index")])->values()->all(),
            'homeUrl' => route('admin.home'),
            'shopUrl' => route('store.home'),
            'logoutUrl' => route('store.logout'),
            // Set only when the platform user opened this store with Manage.
            'platformReturnUrl' => $request->session()->has(PlatformController::MANAGING) && Route::has('platform.return') ? route('platform.return') : null,
            't' => __('admin'),
            'flash' => ['success' => $request->session()->get('success'), 'error' => $request->session()->get('error')],
        ]);
    }
}
