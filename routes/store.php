<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('store.home'))->name('store.home');

// Placeholder until the Inertia admin (Task 13).
Route::get('/admin', fn () => view('store.admin-home'))->middleware(['auth', 'store.member'])->name('admin.home');
