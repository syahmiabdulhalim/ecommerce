<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CatalogQuery;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('store.search', [
            'products' => CatalogQuery::paginate($request),
            'categories' => Category::where('is_active', true)->orderBy('sort')->get(),
        ]);
    }
}
