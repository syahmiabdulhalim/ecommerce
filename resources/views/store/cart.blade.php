@extends('store.layouts.app')
@section('title', __('cart.title').' - '.$store->name)
@section('content')
    <div class="wrap page">
    <h1 class="page-head">{{ __('cart.title') }}</h1>
    <div data-island="cart-page"
        data-zones="{{ json_encode($zones->map(fn ($z) => ['id' => $z->id, 'name' => $z->name])->values()) }}"
        data-home-url="{{ route('store.home') }}"
        data-checkout-url="{{ \Illuminate\Support\Facades\Route::has('store.checkout') ? route('store.checkout') : '' }}">
        <p>{{ __('cart.loading') }}</p>
    </div>
    </div>
@endsection
