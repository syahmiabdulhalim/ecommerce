<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\CurrentStore;
use App\Support\Theme;
use App\Support\ThemePreview;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** The real storefront in a frame, at phone, tablet or desktop width. Read-only: every role may look. */
class PreviewController extends Controller
{
    public const DEVICES = ['phone' => ['width' => 375, 'height' => 740], 'tablet' => ['width' => 768, 'height' => 1000], 'desktop' => ['width' => 1280, 'height' => 800]];

    public const DRAFT_KEYS = ['primary', 'accent', 'background', 'primary_text', 'accent_text'];

    public function __invoke(Request $request)
    {
        $category = Category::where('is_active', true)->orderBy('sort')->first();
        $product = Product::active()->orderBy('sort')->first();
        $pages = collect([
            'home' => [__('admin.preview.pages.home'), 'store.home', []],
            'category' => $category ? [__('admin.preview.pages.category', ['name' => $category->name]), 'store.category', ['slug' => $category->slug]] : null,
            'product' => $product ? [__('admin.preview.pages.product', ['name' => $product->name]), 'store.product', ['slug' => $product->slug]] : null,
            'cart' => [__('admin.preview.pages.cart'), 'store.cart', []],
        ])->filter();
        // Junk or missing params fall back to defaults; no device lets the page pick phone or desktop by screen size.
        $device = $request->query('device');
        $page = $request->query('page');

        // Unsaved colours from Settings › Theme go through the same rules as a save; invalid ones are dropped with a notice.
        $draft = null;
        $draftInvalid = false;
        if ($request->hasAny(self::DRAFT_KEYS)) {
            try {
                $draft = Theme::validate($request->only(self::DRAFT_KEYS));
            } catch (ValidationException) {
                $draftInvalid = true;
            }
        }
        $store = app(CurrentStore::class)->get();
        $src = fn ($p) => $draft ? ThemePreview::url($p[1], $p[2], $draft, $request->user(), $store) : route($p[1], $p[2]);

        return Inertia::render('Preview', [
            'devices' => self::DEVICES,
            'device' => is_string($device) && isset(self::DEVICES[$device]) ? $device : null,
            'page' => is_string($page) && $pages->has($page) ? $page : 'home',
            'pages' => $pages->map(fn ($p, $key) => ['key' => $key, 'label' => $p[0], 'src' => $src($p)])->values(),
            'draft' => $draft !== null,
            'draftInvalid' => $draftInvalid,
            'minutes' => ThemePreview::MINUTES,
        ]);
    }
}
