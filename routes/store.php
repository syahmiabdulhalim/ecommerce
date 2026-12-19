<?php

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

// Every admin route goes inside this group: it enforces login and that the user belongs to the resolved store.
Route::middleware(['auth', 'store.member'])->prefix('admin')->name('admin.')->group(function () {
    // Placeholder until the Inertia admin (Task 13).
    Route::get('/', fn () => view('store.admin-home'))->name('home');
});
