{{-- Every error page, shop and admin: the code, one line on what happened, one way back. Stands alone (no shop needed). --}}
@php $e = \App\Support\ErrorPage::props($status, request()); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('demo._head')
    <meta name="robots" content="noindex">
    <title>{{ $e['title'] }}</title>
</head>
<body class="site">
    <main id="main" class="wrap page">
        <div class="empty empty--sheet mx-auto max-w-xl">
            <span class="empty__icon"><x-icon :name="$status === 403 ? 'lock' : 'alert'" /></span>
            <p class="meta tabular-nums">{{ $status }}</p>
            <h1 class="empty__title">{{ $e['title'] }}</h1>
            <p class="empty__hint">{{ $e['hint'] }}</p>
            <div class="empty__actions"><a href="{{ $e['backUrl'] }}" class="btn btn-ink"><x-icon name="chevron-left" />{{ $e['backLabel'] }}</a></div>
        </div>
    </main>
</body>
</html>
