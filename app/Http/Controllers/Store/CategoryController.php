<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CatalogQuery;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __invoke(Request $request, string $slug)
    {
        $category = Category::where('is_active', true)->where('slug', $slug)->first()
            ?? abort(response()->view('store.404', [], 404));

        return view('store.category', ['category' => $category, 'products' => CatalogQuery::paginate($request, $category)]);
    }
}
