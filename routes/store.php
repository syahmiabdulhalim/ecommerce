<?php

use App\Http\Controllers\Admin\{AuthController, CategoryController as AdminCategoryController, DashboardController, ProductController as AdminProductController};
use App\Http\Controllers\Store\{CartController, CategoryController, CheckoutController, HomeController, PageController, ProductController, SearchController, SitemapController, TrackOrderController};
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('store.home');
Route::get('c/{slug}', CategoryController::class)->name('store.category');
Route::get('search', SearchController::class)->name('store.search');
Route::get('p/{slug}', ProductController::class)->name('store.product');
Route::get('cart', [CartController::class, 'show'])->name('store.cart');
Route::post('cart/quote', [CartController::class, 'quote'])->middleware('throttle:60,1')->name('store.cart.quote');
Route::get('checkout', [CheckoutController::class, 'show'])->name('store.checkout');
Route::post('checkout', [CheckoutController::class, 'store'])->middleware('throttle:20,1')->name('store.checkout.place');
// Signed so order numbers cannot be enumerated; the URL is only handed to the buyer who placed the order.
Route::get('orders/{number}', [CheckoutController::class, 'placed'])->middleware('signed')->name('store.order.placed');
if (config('store.mode') === 'demo') {
    Route::post('orders/{number}/whatsapp', [CheckoutController::class, 'demoWhatsapp'])->middleware(['signed', 'throttle:10,1'])->name('store.demo.whatsapp');
}
Route::get('track', [TrackOrderController::class, 'show'])->name('store.track');
Route::post('track', [TrackOrderController::class, 'check'])->middleware('throttle:10,1')->name('store.track.check');
Route::get('page/{key}', [PageController::class, 'show'])->whereIn('key', ['about', 'faq', 'shipping', 'returns', 'payment_safety', 'terms', 'privacy'])->name('store.page');
Route::get('contact', [PageController::class, 'contact'])->name('store.contact');
Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('store.sitemap');

// Login lives outside the admin group (guests must reach it) but still resolves the store; users only match their own store.
Route::middleware(\App\Http\Middleware\HandleInertiaRequests::class)->group(function () {
    Route::get('admin/login', [AuthController::class, 'show'])->name('store.login');
    Route::post('admin/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});
Route::post('admin/logout', [AuthController::class, 'logout'])->name('store.logout');

// Every admin route goes inside this group: it enforces login, store membership and viewer read-only.
Route::middleware(['auth', 'store.member', 'admin.readonly', \App\Http\Middleware\HandleInertiaRequests::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('home');

    Route::get('products', [AdminProductController::class, 'index'])->name('products.index');
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('products/create', [AdminProductController::class, 'create'])->name('products.create');
        Route::post('products', [AdminProductController::class, 'store'])->name('products.store');
        Route::patch('products/stock', [AdminProductController::class, 'stock'])->name('products.stock');
        Route::get('products/{id}/edit', [AdminProductController::class, 'edit'])->whereNumber('id')->name('products.edit');
        Route::put('products/{id}', [AdminProductController::class, 'update'])->whereNumber('id')->name('products.update');
        Route::delete('products/{id}', [AdminProductController::class, 'destroy'])->whereNumber('id')->name('products.destroy');
        Route::delete('products/{id}/images/{image}', [AdminProductController::class, 'destroyImage'])->whereNumber(['id', 'image'])->name('products.images.destroy');

        Route::get('categories/create', [AdminCategoryController::class, 'create'])->name('categories.create');
        Route::post('categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{id}/edit', [AdminCategoryController::class, 'edit'])->whereNumber('id')->name('categories.edit');
        Route::put('categories/{id}', [AdminCategoryController::class, 'update'])->whereNumber('id')->name('categories.update');
        Route::delete('categories/{id}', [AdminCategoryController::class, 'destroy'])->whereNumber('id')->name('categories.destroy');
    });
    Route::get('categories', [AdminCategoryController::class, 'index'])->name('categories.index');
});
