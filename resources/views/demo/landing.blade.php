<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('store.demo_landing_title') }}</title>
    <meta property="og:title" content="{{ __('store.demo_landing_title') }}">
    <meta property="og:description" content="{{ __('store.demo_landing_description') }}">
    <meta property="og:image" content="{{ url('/og-demo.png') }}">
    <meta property="og:type" content="website">
</head>
<body>
    <h1>{{ __('store.demo_landing_title') }}</h1>
    <p>{{ __('store.demo_landing_description') }}</p>
    <form method="POST" action="{{ route('demo.start') }}">
        @csrf
        @if ($prospect)<input type="hidden" name="p" value="{{ $prospect }}">@endif
        <button type="submit">{{ __('store.demo_start') }}</button>
    </form>
</body>
</html>
