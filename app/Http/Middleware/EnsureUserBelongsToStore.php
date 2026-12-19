<?php

namespace App\Http\Middleware;

use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;

class EnsureUserBelongsToStore
{
    public function handle(Request $request, Closure $next)
    {
        // Demo stores share one host and session cookie, so being logged in is not enough. Platform users (null store_id) are refused too.
        abort_unless($request->user() && (int) $request->user()->store_id === app(CurrentStore::class)->id(), 403);

        return $next($request);
    }
}
