<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;

class SitemapController extends Controller
{
    public function sitemap()
    {
        $urls = collect([route('store.home')])
            ->merge(Category::where('is_active', true)->pluck('slug')->map(fn ($s) => route('store.category', $s)))
            ->merge(Product::active()->pluck('slug')->map(fn ($s) => route('store.product', $s)));

        return response()->view('store.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }

    /** Outside the store group: in demo mode there is no store at /robots.txt. */
    public function robots()
    {
        $body = config('store.mode') === 'demo'
            ? "User-agent: *\nDisallow: /\n"
            : "User-agent: *\nDisallow:\nSitemap: ".url('/sitemap.xml')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
