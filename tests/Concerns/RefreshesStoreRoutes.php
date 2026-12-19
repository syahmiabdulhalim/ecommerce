<?php

namespace Tests\Concerns;

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

trait RefreshesStoreRoutes
{
    /** Routes depend on config('store.mode') at load time, so tests re-register them after changing it. */
    protected function reloadRoutes(): void
    {
        $router = app('router');
        $router->setRoutes(new RouteCollection);
        Route::middleware('web')->group(base_path('routes/web.php'));
        $router->getRoutes()->refreshNameLookups();
        $router->getRoutes()->refreshActionLookups();
    }
}
