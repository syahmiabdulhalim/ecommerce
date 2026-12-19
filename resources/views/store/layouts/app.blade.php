@php
    $hex = fn ($k, $d) => preg_match('/^#[0-9a-f]{3,8}$/i', (string) ($settings->theme[$k] ?? '')) ? $settings->theme[$k] : $d;
    $pageTitle = trim($__env->yieldContent('title')) ?: $store->name;
    $pageDesc = trim($__env->yieldContent('description')) ?: $settings->tagline;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($store->is_demo)<meta name="robots" content="noindex">@endif
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDesc }}">
    <link rel="canonical" href="{{ url()->current() }}">
    @stack('head')
    <style>:root{--brand:{{ $hex('primary', '#2E7D32') }};--accent:{{ $hex('accent', '#C66B1B') }};--bg:{{ $hex('background', '#FFFFFF') }};--on-brand:{{ ($settings->theme['button_text'] ?? 'white') === 'black' ? '#000000' : '#FFFFFF' }}}</style>
    @vite(['resources/js/store/main.js'])
</head>
<body class="bg-[var(--bg)] text-neutral-900 antialiased"
    data-cart-key="cart:{{ config('store.mode') === 'demo' ? $store->ref_code : request()->getHost() }}"
    data-quote-url="{{ route('store.cart.quote') }}"
    data-cart-url="{{ route('store.cart') }}"
    data-i18n="{{ json_encode(__('cart')) }}">
    @if ($store->is_demo)@include('store.partials.demo-banner')@endif
    @include('store.partials.header')
    <main class="mx-auto max-w-5xl px-4 py-4">@yield('content')</main>
    @include('store.partials.footer')
    @include('store.partials.whatsapp-float')
    <div data-island="quick-add"></div>
</body>
</html>
