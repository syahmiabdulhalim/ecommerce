<?php

use App\Http\Controllers\Admin\{AuthController, DashboardController};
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
});
