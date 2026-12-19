<!DOCTYPE html>
<html lang="en">
<head>
    @include('demo._head')
    <meta name="robots" content="noindex">
    <title>{{ __('store.demo_expired_title') }}</title>
</head>
<body class="site">
    <main id="main" class="wrap page">
        <div class="empty">
            <h1>{{ __('store.demo_expired_title') }}</h1>
            <p class="lead text-muted">{{ __('store.demo_expired_text') }}</p>
            <a href="{{ url('/') }}" class="btn btn-ink">{{ __('store.demo_expired_cta') }}</a>
        </div>
    </main>
</body>
</html>
