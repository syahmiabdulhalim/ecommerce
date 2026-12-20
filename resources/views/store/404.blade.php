@extends('store.layouts.app')
@section('title', __('store.product_not_found').' - '.$store->name)
@section('content')
    <div class="wrap page">
        <div class="empty">
            <h1>{{ __('store.product_not_found') }}</h1>
            <p class="lead text-muted">{{ __('store.product_not_found_hint') }}</p>
            <form action="{{ route('store.search') }}" method="get" class="site-head__search empty__search">
                <input type="search" name="q" placeholder="{{ __('store.search_placeholder') }}" aria-label="{{ __('store.search') }}" class="input">
                <button class="btn">{{ __('store.search') }}</button>
            </form>
            <p><a href="{{ route('store.home') }}" class="link"><x-icon name="chevron-left" />{{ __('store.back_home') }}</a></p>
        </div>
    </div>
@endsection
