<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Inertia\Inertia;

/** The real storefront in a frame, at phone, tablet or desktop width. Read-only: every role may look. */
class PreviewController extends Controller
{
    public const DEVICES = ['phone' => ['width' => 375, 'height' => 740], 'tablet' => ['width' => 768, 'height' => 1000], 'desktop' => ['width' => 1280, 'height' => 800]];

    public function __invoke(Request $request)
    {
        $category = Category::where('is_active', true)->orderBy('sort')->first();
        $product = Product::active()->orderBy('sort')->first();
        $pages = collect([
            'home' => [__('admin.preview.pages.home'), route('store.home')],
            'category' => $category ? [__('admin.preview.pages.category', ['name' => $category->name]), route('store.category', $category->slug)] : null,
            'product' => $product ? [__('admin.preview.pages.product', ['name' => $product->name]), route('store.product', $product->slug)] : null,
            'cart' => [__('admin.preview.pages.cart'), route('store.cart')],
        ])->filter();
        // Junk or missing params fall back to defaults; no device lets the page pick phone or desktop by screen size.
        $device = $request->query('device');
        $page = $request->query('page');

        return Inertia::render('Preview', [
            'devices' => self::DEVICES,
            'device' => is_string($device) && isset(self::DEVICES[$device]) ? $device : null,
            'page' => is_string($page) && $pages->has($page) ? $page : 'home',
            'pages' => $pages->map(fn ($p, $key) => ['key' => $key, 'label' => $p[0], 'src' => $p[1]])->values(),
        ]);
    }
}
