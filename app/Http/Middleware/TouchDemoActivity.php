<?php

namespace App\Http\Middleware;

use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;

class TouchDemoActivity
{
    public function handle(Request $request, Closure $next)
    {
        $store = app(CurrentStore::class)->get();
        if ($store->is_demo && $store->last_activity_at?->lt(now()->subMinutes(5))) {
            $store->forceFill(['last_activity_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
