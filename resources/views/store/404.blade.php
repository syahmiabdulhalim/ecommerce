@extends('store.layouts.app')
@section('title', __('store.product_not_found').' - '.$store->name)
@section('content')
    <div class="py-6">
        <h1 class="text-xl font-bold">{{ __('store.product_not_found') }}</h1>
        <p class="mt-1 text-neutral-600">{{ __('store.product_not_found_hint') }}</p>
        <form action="{{ route('store.search') }}" method="get" class="mt-4 flex gap-2">
            <input type="search" name="q" placeholder="{{ __('store.search_placeholder') }}" aria-label="{{ __('store.search') }}" class="min-w-0 flex-1 rounded border border-neutral-300 px-3 py-2">
            <button class="rounded bg-brand px-4 py-2 font-medium text-on-brand">{{ __('store.search') }}</button>
        </form>
        <p class="mt-4"><a href="{{ route('store.home') }}" class="underline">{{ __('store.back_home') }}</a></p>
    </div>
@endsection
