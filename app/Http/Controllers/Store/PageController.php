<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\CurrentStore;

class PageController extends Controller
{
    public function show(string $key)
    {
        return view('store.page', ['page' => Page::where('key', $key)->firstOrFail()]);
    }

    public function contact()
    {
        return view('store.contact', ['page' => Page::where('key', 'contact')->first(), 'settings' => app(CurrentStore::class)->get()->settings]);
    }

    /** Sample photo credits (CC BY / BY-SA need them shown where the photos are). */
    public function credits()
    {
        return view('store.credits', ['credits' => json_decode(file_get_contents(database_path('seeders/images/CREDITS.json')), true)]);
    }
}
