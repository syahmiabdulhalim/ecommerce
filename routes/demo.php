<?php

use App\Demo\Http\DemoLandingController;
use App\Demo\Http\DemoStartController;
use App\Demo\Http\EnsurePlatformUser;
use App\Demo\Http\PlatformController;
use Illuminate\Support\Facades\Route;

Route::get('/', DemoLandingController::class)->name('demo.landing');
Route::post('/demo/start', DemoStartController::class)->name('demo.start');
Route::post('/demo/preview', [DemoLandingController::class, 'preview'])->middleware('throttle:60,1')->name('demo.preview');

// Agency owner's private page; guests go to the platform login, not the store login.
Route::prefix('platform')->group(function () {
    Route::get('login', [PlatformController::class, 'showLogin'])->name('platform.login');
    Route::post('login', [PlatformController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware(EnsurePlatformUser::class)->group(function () {
        Route::get('/', [PlatformController::class, 'index'])->name('platform.index');
        Route::post('logout', [PlatformController::class, 'logout'])->name('platform.logout');
        Route::get('stores/create', [PlatformController::class, 'create'])->name('platform.stores.create');
        Route::post('stores', [PlatformController::class, 'store'])->name('platform.stores.store');
        Route::get('stores/{ref}/edit', [PlatformController::class, 'edit'])->name('platform.stores.edit');
        Route::put('stores/{ref}', [PlatformController::class, 'update'])->name('platform.stores.update');
        Route::delete('stores/{ref}', [PlatformController::class, 'destroy'])->name('platform.stores.destroy');
        Route::post('stores/{ref}/manage', [PlatformController::class, 'manage'])->name('platform.stores.manage');
    });
    // Outside the platform guard: at this point the browser is signed in as the store's owner.
    Route::post('return', [PlatformController::class, 'return'])->name('platform.return');
});
