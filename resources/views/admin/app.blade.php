@php
    $theme = $store->settings?->theme ?? [];
    $hex = fn ($k, $d) => preg_match('/^#[0-9a-f]{3,8}$/i', (string) ($theme[$k] ?? '')) ? $theme[$k] : $d;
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
    <style>:root{--brand:{{ $hex('primary', '#2E7D32') }};--accent:{{ $hex('accent', '#C66B1B') }};--on-brand:{{ ($theme['button_text'] ?? 'white') === 'black' ? '#000000' : '#FFFFFF' }}}</style>
    @include('store.partials.fonts')
    @vite(['resources/js/admin/app.js'])
    @inertiaHead
</head>
<body class="adm">
    @if ($store->is_demo)@include('store.partials.demo-banner')@endif
    @inertia
</body>
</html>
