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
    });
});
