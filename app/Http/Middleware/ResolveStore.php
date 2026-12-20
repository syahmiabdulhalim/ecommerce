<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Support\CurrentStore;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;

class ResolveStore
{
    public function handle(Request $request, Closure $next)
    {
        $demo = config('store.mode') === 'demo';
        $query = Store::where('is_template', false);
        $store = $demo
            ? $query->where('is_demo', true)->where('ref_code', $request->route('ref'))->first()
            : $query->where('domain', $request->getHost())->first();
        abort_if($store === null, 404);

        if ($demo) {
            URL::defaults(['ref' => $store->ref_code]);
            $request->route()->forgetParameter('ref'); // controllers do not take it
        }

        if ($store->isExpired()) {
            return response()->view('demo.expired', [], 410);
        }

        app(CurrentStore::class)->set($store);
        View::share(['store' => $store, 'settings' => $store->settings]);

        $response = $next($request);
        // The admin's Preview frames the shop; only the shop's own origin may frame it (clickjacking).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'");
        if ($request->query->has('draft')) {
            $response->headers->set('Cache-Control', 'no-store, private'); // a theme preview is one admin's, never cached
        }

        return $response;
    }
}
