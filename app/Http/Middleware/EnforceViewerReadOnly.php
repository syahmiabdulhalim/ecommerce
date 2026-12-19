<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnforceViewerReadOnly
{
    public function handle(Request $request, Closure $next)
    {
        // Central guard so no future admin write route can forget it; per-route gates still apply on top.
        abort_if($request->user()?->role === 'viewer' && ! $request->isMethodSafe(), 403);

        return $next($request);
    }
}
