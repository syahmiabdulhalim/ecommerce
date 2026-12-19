<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('store.home'))->name('store.home');

// Every admin route goes inside this group: it enforces login and that the user belongs to the resolved store.
Route::middleware(['auth', 'store.member'])->prefix('admin')->name('admin.')->group(function () {
    // Placeholder until the Inertia admin (Task 13).
    Route::get('/', fn () => view('store.admin-home'))->name('home');
});
