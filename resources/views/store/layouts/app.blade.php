<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @if ($store->is_demo)<meta name="robots" content="noindex">@endif
    <title>{{ $store->name }}</title>
</head>
<body>
    @if ($store->is_demo)@include('store.partials.demo-banner')@endif
    @yield('content')
</body>
</html>
