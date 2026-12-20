<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ChecklistController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PageAdminController;
use App\Http\Controllers\Admin\PreviewController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\ShippingZoneController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Store\CategoryController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\SearchController;
use App\Http\Controllers\Store\SitemapController;
use App\Http\Controllers\Store\TrackOrderController;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Page;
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
Route::get('credits', [PageController::class, 'credits'])->name('store.credits');
Route::get('sitemap.xml', [SitemapController::class, 'sitemap'])->name('store.sitemap');

// Login lives outside the admin group (guests must reach it) but still resolves the store; users only match their own store.
Route::middleware(HandleInertiaRequests::class)->group(function () {
    Route::get('admin/login', [AuthController::class, 'show'])->name('store.login');
    Route::post('admin/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});
Route::post('admin/logout', [AuthController::class, 'logout'])->name('store.logout');

// Every admin route goes inside this group: it enforces login, store membership and viewer read-only.
Route::middleware(['auth', 'store.member', 'admin.readonly', HandleInertiaRequests::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('home');
    Route::get('preview', PreviewController::class)->name('preview.index');

    Route::get('products', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('products/{id}', [AdminProductController::class, 'show'])->whereNumber('id')->name('products.show');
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
    Route::get('categories/{id}', [AdminCategoryController::class, 'show'])->whereNumber('id')->name('categories.show');

    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{id}', [AdminOrderController::class, 'show'])->whereNumber('id')->name('orders.show');
    Route::middleware('can:manage-orders')->where(['id' => '[0-9]+'])->group(function () {
        Route::post('orders/{id}/confirm', [AdminOrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('orders/{id}/payment-received', [AdminOrderController::class, 'paymentReceived'])->name('orders.payment');
        Route::patch('orders/{id}/status', [AdminOrderController::class, 'status'])->name('orders.status');
        Route::put('orders/{id}/tracking', [AdminOrderController::class, 'tracking'])->name('orders.tracking');
        Route::post('orders/{id}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
        Route::put('orders/{id}/notes', [AdminOrderController::class, 'notes'])->name('orders.notes');
    });
    Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers.index');
    Route::get('customers/export', [AdminCustomerController::class, 'export'])->middleware('can:export')->name('customers.export');

    Route::middleware('can:manage-settings')->group(function () {
        $sections = implode('|', SettingsController::SECTIONS);
        Route::get('settings', [SettingsController::class, 'show'])->name('settings.index');
        Route::get('settings/{section}', [SettingsController::class, 'show'])->where('section', $sections)->name('settings.show');
        Route::post('settings/{section}', [SettingsController::class, 'update'])->where('section', $sections)->name('settings.update');

        Route::get('shipping', [ShippingZoneController::class, 'index'])->name('shipping.index');
        Route::post('shipping', [ShippingZoneController::class, 'store'])->name('shipping.store');
        Route::put('shipping/{id}', [ShippingZoneController::class, 'update'])->whereNumber('id')->name('shipping.update');
        Route::delete('shipping/{id}', [ShippingZoneController::class, 'destroy'])->whereNumber('id')->name('shipping.destroy');

        $keys = implode('|', Page::KEYS);
        Route::get('pages', [PageAdminController::class, 'index'])->name('pages.index');
        Route::get('pages/{key}/view', [PageAdminController::class, 'show'])->where('key', $keys)->name('pages.show');
        Route::get('pages/{key}', [PageAdminController::class, 'edit'])->where('key', $keys)->name('pages.edit');
        Route::put('pages/{key}', [PageAdminController::class, 'update'])->where('key', $keys)->name('pages.update');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::delete('users/{id}', [UserController::class, 'destroy'])->whereNumber('id')->name('users.destroy');

        Route::get('checklist', [ChecklistController::class, 'index'])->name('checklist.index');
        Route::post('checklist/{key}/waive', [ChecklistController::class, 'waive'])->name('checklist.waive');
        Route::delete('checklist/{key}/waive', [ChecklistController::class, 'unwaive'])->name('checklist.unwaive');
    });
});
