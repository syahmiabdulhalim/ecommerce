<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Services\Pricing;
use App\Services\ShippingQuoter;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __invoke(string $slug, ShippingQuoter $quoter)
    {
        $product = Product::active()->where('slug', $slug)->with(['variants', 'images', 'categories'])->first()
            ?? abort(response()->view('store.404', [], 404));
        $variant = $product->defaultVariant() ?? abort(response()->view('store.404', [], 404));
        $settings = view()->shared('settings');

        // Cheapest delivery fee for this product's price and weight.
        $fee = ShippingZone::active()->where('type', 'delivery')->get()
            ->map(fn ($z) => $quoter->quote($z, Pricing::unitPrice($variant), $product->weight_grams, $settings)->feeMinor)->min();

        $returns = Page::where('key', 'returns')->first();

        return view('store.product', [
            'product' => $product,
            'variant' => $variant,
            'deliveryFrom' => $fee,
            'payments' => collect($settings->payment_methods ?? [])->where('enabled', true),
            'returnsText' => $returns ? Str::limit(trim(str_replace(['*', '#'], '', strip_tags($returns->body))), 160) : null,
            'related' => Product::active()->inStock()->forCards()->where('id', '!=', $product->id)
                ->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $product->categories->pluck('id')))->limit(8)->get(),
        ]);
    }
}
