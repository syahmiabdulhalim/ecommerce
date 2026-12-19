<?php

use App\Http\Controllers\Store\{CategoryController, HomeController, ProductController, SearchController, SitemapController};
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('store.home');
Route::get('c/{slug}', CategoryController::class)->name('store.category');
Route::get('search', SearchController::class)->name('store.search');
Route::get('p/{slug}', ProductController::class)->name('store.product');
Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('store.sitemap');

// Every admin route goes inside this group: it enforces login and that the user belongs to the resolved store.
Route::middleware(['auth', 'store.member'])->prefix('admin')->name('admin.')->group(function () {
    // Placeholder until the Inertia admin (Task 13).
    Route::get('/', fn () => view('store.admin-home'))->name('home');
});
