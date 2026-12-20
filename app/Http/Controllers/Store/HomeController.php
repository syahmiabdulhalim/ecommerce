<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function __invoke()
    {
        return view('store.home', [
            'featured' => Product::active()->inStock()->where('is_featured', true)->forCards()->orderBy('sort')->limit(12)->get(),
            'categories' => Category::where('is_active', true)
                ->withCount(['products' => fn ($q) => $q->where('status', 'active')])->orderBy('sort')->get(),
        ]);
    }
}
