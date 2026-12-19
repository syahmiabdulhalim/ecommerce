<?php

use App\Http\Middleware\ResolveStore;
use App\Http\Middleware\TouchDemoActivity;
use Illuminate\Support\Facades\Route;

// Mode is read when routes load (tests reload them via RefreshesStoreRoutes after changing config).
// With `route:cache` the mode is frozen at cache time, so cache routes per deployment only.
$demo = config('store.mode') === 'demo';
if ($demo) {
    require __DIR__.'/demo.php';
}

Route::get('robots.txt', [\App\Http\Controllers\Store\SitemapController::class, 'robots']);

Route::middleware([ResolveStore::class, TouchDemoActivity::class])
    ->prefix($demo ? 's/{ref}' : '')
    ->group(function () {
        require __DIR__.'/store.php';
        // Last: any other path/method under a store still passes through ResolveStore (410 for expired).
        Route::any('{path}', fn () => abort(404))->where('path', '.*');
    });
