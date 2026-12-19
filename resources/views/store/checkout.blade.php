@extends('store.layouts.app')
@section('title', __('checkout.title').' - '.$store->name)
@section('content')
    <div class="wrap page">
    <h1 class="page-head">{{ __('checkout.title') }}</h1>
    <div data-island="checkout"
        data-zones="{{ json_encode($zones->map(fn ($z) => ['id' => $z->id, 'name' => $z->name, 'type' => $z->type])->values()) }}"
        data-methods="{{ json_encode($methods) }}"
        data-place-url="{{ route('store.checkout.place') }}"
        data-i18n="{{ json_encode(__('checkout')) }}"
        data-cart-url="{{ route('store.cart') }}"
        data-home-url="{{ route('store.home') }}">
        <p>{{ __('checkout.loading') }}</p>
    </div>
    </div>
@endsection
