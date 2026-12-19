<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class CatalogQuery
{
    public const SORTS = ['price_asc', 'price_desc', 'newest', 'popular'];

    /** Filters: q, category (slug), min/max (major units), in_stock, sort. $category pins a category page. */
    public static function paginate(Request $r, ?Category $category = null): LengthAwarePaginator
    {
        // Drop non-scalar params (?q[]=x) from the request so neither this query nor the views choke on them.
        foreach (['q', 'category', 'sort', 'min', 'max', 'in_stock'] as $k) {
            if (is_array($r->query($k))) {
                $r->query->remove($k);
            }
        }
        $q = Product::active()->forCards();
        $slug = $r->string('category')->toString();
        $category ??= $slug !== '' ? Category::where('is_active', true)->where('slug', $slug)->first() : null;
        if ($category) {
            $ids = Category::where('parent_id', $category->id)->pluck('id')->push($category->id);
            $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids));
        }

        $term = trim($r->string('q')->toString());
        if ($term !== '') {
            $like = '%'.addcslashes($term, '\\%_').'%';
            // Name match weighs 2, short description 1 (description may be NULL).
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('short_description', 'like', $like))
                ->selectRaw('products.*, (name LIKE ?) * 2 + COALESCE(short_description LIKE ?, 0) AS relevance', [$like, $like]);
        }
        if ($r->boolean('in_stock')) {
            $q->inStock();
        }

        match ($sort = $r->query('sort')) {
            'newest' => $q->orderByDesc('id'),
            'popular' => $q->orderByDesc('is_featured'), // shortcut: "popular" = featured until order data exists (Task 10)
            default => $term !== '' ? $q->orderByDesc('relevance') : null,
        };
        $products = $q->orderBy('sort')->orderBy('id')->get();

        // shortcut: in-PHP price filter/sort, fine for a few thousand products; upgrade to a stored effective-price column when a catalog is larger
        $price = fn (Product $p) => ($v = $p->defaultVariant()) ? Pricing::unitPrice($v) : $p->price_minor;
        foreach (['min' => fn ($x, $m) => $x >= $m, 'max' => fn ($x, $m) => $x <= $m] as $key => $ok) {
            if (is_numeric($r->query($key))) {
                $bound = (int) round((float) $r->query($key) * 100);
                $products = $products->filter(fn ($p) => $ok($price($p), $bound));
            }
        }
        if ($sort === 'price_asc') {
            $products = $products->sortBy($price);
        } elseif ($sort === 'price_desc') {
            $products = $products->sortByDesc($price);
        }

        $page = LengthAwarePaginator::resolveCurrentPage();

        return (new LengthAwarePaginator($products->forPage($page, 24)->values(), $products->count(), 24, $page, ['path' => $r->url()]))->withQueryString();
    }
}
