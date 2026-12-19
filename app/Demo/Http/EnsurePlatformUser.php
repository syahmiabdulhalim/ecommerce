<?php

namespace App\Demo\Http;

use Closure;
use Illuminate\Http\Request;

class EnsurePlatformUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('platform.login');
        }
        abort_unless($user->role === 'platform' && $user->store_id === null, 403);

        return $next($request);
    }
}
