<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class CatalogQuery
{
    public const SORTS = ['price_asc', 'price_desc', 'newest', 'popular'];

    /** Filters: q, category (slug), min/max (major units), in_stock, sort. $category pins a category page. */
    public static function paginate(Request $r, ?Category $category = null): LengthAwarePaginator
    {
        $q = Product::active()->forCards();
        $category ??= $r->query('category') ? Category::where('is_active', true)->where('slug', (string) $r->query('category'))->first() : null;
        if ($category) {
            $ids = Category::where('parent_id', $category->id)->pluck('id')->push($category->id);
            $q->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids));
        }

        $term = trim((string) $r->query('q'));
        if ($term !== '') {
            $like = '%'.addcslashes($term, '\\%_').'%';
            // Name match weighs 2, short description 1.
            $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('short_description', 'like', $like))
                ->selectRaw('products.*, (name LIKE ?) * 2 + (short_description LIKE ?) AS relevance', [$like, $like]);
        }

        foreach (['min' => '>=', 'max' => '<='] as $key => $op) {
            if (is_numeric($r->query($key))) {
                $q->where('price_minor', $op, (int) round((float) $r->query($key) * 100));
            }
        }
        if ($r->boolean('in_stock')) {
            $q->inStock();
        }

        // shortcut: price filter/sort use the product base price, not variant or sale prices; "popular" = featured until order data exists (Task 10).
        match ($sort = $r->query('sort')) {
            'price_asc' => $q->orderBy('price_minor'),
            'price_desc' => $q->orderByDesc('price_minor'),
            'newest' => $q->orderByDesc('id'),
            'popular' => $q->orderByDesc('is_featured'),
            default => $term !== '' ? $q->orderByDesc('relevance') : null,
        };

        return $q->orderBy('sort')->orderBy('id')->paginate(24)->withQueryString();
    }
}
