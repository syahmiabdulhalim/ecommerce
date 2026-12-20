@php
    $theme = \App\Support\Theme::resolve($store->settings?->theme);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('admin.title', ['store' => $store->name]) }}</title>
    {{-- The owner's colours, as in the storefront, so the admin's one accent is the shop's own. The paper stays Grid's. --}}
    <style>:root{--brand:{{ $theme['primary'] }};--accent:{{ $theme['accent'] }};--on-brand:{{ \App\Support\Theme::textHex($theme['primary_text']) }};--on-accent:{{ \App\Support\Theme::textHex($theme['accent_text']) }}}</style>
    @include('store.partials.fonts')
    @vite(['resources/js/admin/app.js'])
    @inertiaHead
</head>
<body class="adm">
    @if ($store->is_demo)@include('store.partials.demo-banner')@endif
    @inertia
</body>
</html>
