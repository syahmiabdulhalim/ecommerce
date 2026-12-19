<?php

use App\Demo\Http\DemoLandingController;
use App\Demo\Http\DemoStartController;
use Illuminate\Support\Facades\Route;

Route::get('/', DemoLandingController::class)->name('demo.landing');
Route::post('/demo/start', DemoStartController::class)->name('demo.start');
