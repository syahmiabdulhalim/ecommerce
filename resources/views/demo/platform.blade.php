<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('platform.title') }}</title>
</head>
<body>
    <h1>{{ __('platform.title') }}</h1>
    <form method="POST" action="{{ route('platform.logout') }}">@csrf<button type="submit">{{ __('platform.sign_out') }}</button></form>

    <h2>{{ __('platform.tags_heading') }}</h2>
    <p>
        @foreach ($tags as $t)
            <span>{{ $t->prospect_tag ?? __('platform.no_tag') }}: {{ $t->total }}</span>@unless ($loop->last) | @endunless
        @endforeach
    </p>

    <table border="1" cellpadding="4">
        <thead>
            <tr>
                <th>{{ __('platform.tag') }}</th><th>{{ __('platform.ref') }}</th><th>{{ __('platform.created') }}</th>
                <th>{{ __('platform.last_activity') }}</th><th>{{ __('platform.expires_in') }}</th>
                <th>{{ __('platform.products') }}</th><th>{{ __('platform.orders') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stores as $s)
                @php $expiry = $s->last_activity_at?->copy()->addHours($ttl); @endphp
                <tr>
                    <td>{{ $s->prospect_tag ?? '-' }}</td>
                    <td><a href="{{ route('store.home', ['ref' => $s->ref_code]) }}">{{ $s->ref_code }}</a></td>
                    <td>{{ $s->created_at?->toDateTimeString() }}</td>
                    <td>{{ $s->last_activity_at?->diffForHumans() ?? '-' }}</td>
                    <td>{{ $expiry === null ? '-' : ($expiry->isPast() ? __('platform.expired') : $expiry->diffForHumans(null, true)) }}</td>
                    <td>{{ $s->products_count }}</td>
                    <td>{{ $s->orders_count }}</td>
                </tr>
            @empty
                <tr><td colspan="7">{{ __('platform.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $stores->links() }}
</body>
</html>
