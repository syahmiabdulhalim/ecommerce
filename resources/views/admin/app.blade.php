<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('admin.title', ['store' => $store->name]) }}</title>
    @vite(['resources/js/admin/app.js'])
    @inertiaHead
</head>
<body class="bg-neutral-50 text-neutral-900 antialiased">
    @if ($store->is_demo)@include('store.partials.demo-banner')@endif
    @inertia
</body>
</html>
