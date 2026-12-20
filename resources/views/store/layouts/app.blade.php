@php
    $hex = fn ($k, $d) => preg_match('/^#[0-9a-f]{3,8}$/i', (string) ($settings->theme[$k] ?? '')) ? $settings->theme[$k] : $d;
    $pageTitle = trim($__env->yieldContent('title')) ?: $store->name;
    $pageDesc = trim($__env->yieldContent('description')) ?: $settings->tagline;
    $bg = $hex('background', '#FFFFFF');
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
    {{-- The owner's colours. The page paper follows the owner's background only when they changed it from the default white. --}}
    <style>:root{--brand:{{ $hex('primary', '#2E7D32') }};--accent:{{ $hex('accent', '#C66B1B') }};--bg:{{ $bg }};--on-brand:{{ ($settings->theme['button_text'] ?? 'white') === 'black' ? '#000000' : '#FFFFFF' }}@if (strcasecmp($bg, '#FFFFFF') !== 0 && strcasecmp($bg, '#FFF') !== 0);--color-paper:var(--bg)@endif}</style>
    @include('store.partials.fonts')
    @vite(['resources/js/store/main.js'])
</head>
<body class="site"
    data-cart-key="cart:{{ config('store.mode') === 'demo' ? $store->ref_code : request()->getHost() }}"
    data-quote-url="{{ route('store.cart.quote') }}"
    data-cart-url="{{ route('store.cart') }}"
    data-i18n="{{ json_encode(__('cart')) }}">
    @if ($store->is_demo)@include('store.partials.demo-banner')@endif
    @include('store.partials.header')
    <main id="main">@yield('content')</main>
    @include('store.partials.footer')
    {{-- cart, checkout, product and order-placed carry their own WhatsApp action, so the float would only cover it --}}
    @unless (request()->routeIs('store.cart', 'store.checkout', 'store.product', 'store.order.placed'))@include('store.partials.whatsapp-float')@endunless
    <div data-island="quick-add"></div>
</body>
</html>
