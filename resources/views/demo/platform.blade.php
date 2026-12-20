<!DOCTYPE html>
<html lang="en">
<head>
    @include('demo._head')
    <meta name="robots" content="noindex">
    <title>{{ __('platform.title') }} · GaMaWorks</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
</head>
<body class="site platform">
@include('demo._brand')
<main id="main" class="wrap page grid gap-8">
    <h1>{{ __('platform.title') }}</h1>
    <div class="flex gap-3 flex-wrap">
        <a href="{{ route('platform.stores.create') }}" class="btn btn-ink">{{ __('platform.new_store') }}</a>
        <form method="POST" action="{{ route('platform.logout') }}">@csrf<button type="submit" class="btn btn-2">{{ __('platform.sign_out') }}</button></form>
    </div>
    @if (session('success'))<p class="notice" role="status">{{ session('success') }}</p>@endif

    <h2>{{ __('platform.tags_heading') }}</h2>
    <p>
        @foreach ($tags as $t)
            <span>{{ $t->prospect_tag ?? __('platform.no_tag') }}: {{ $t->total }}</span>@unless ($loop->last) | @endunless
        @endforeach
    </p>

    <div class="sheet overflow-x-auto"><table class="plain-table">
        <thead>
            <tr>
                <th>{{ __('platform.tag') }}</th><th>{{ __('platform.ref') }}</th><th>{{ __('platform.name_col') }}</th><th>{{ __('platform.created') }}</th>
                <th>{{ __('platform.last_activity') }}</th><th>{{ __('platform.expires_in') }}</th>
                <th>{{ __('platform.products') }}</th><th>{{ __('platform.orders') }}</th><th>{{ __('platform.actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($stores as $s)
                @php $expiry = $s->expiresAt(); $shopUrl = route('store.home', ['ref' => $s->ref_code]); @endphp
                <tr>
                    <td>{{ $s->prospect_tag ?? '-' }}</td>
                    <td><a href="{{ $shopUrl }}">{{ $s->ref_code }}</a></td>
                    <td>{{ $s->name }}</td>
                    <td>{{ $s->created_at?->toDateTimeString() }}</td>
                    <td>{{ $s->last_activity_at?->diffForHumans() ?? '-' }}</td>
                    <td>{{ $expiry === null ? '-' : ($expiry->isPast() ? __('platform.expired') : $expiry->diffForHumans(null, true)) }}</td>
                    <td>{{ $s->products_count }}</td>
                    <td>{{ $s->orders_count }}</td>
                    <td><div class="flex gap-4 items-center">
                        <form method="POST" action="{{ route('platform.stores.manage', ['ref' => $s->ref_code]) }}">@csrf<button type="submit" class="btn btn-ink">{{ __('platform.manage') }}</button></form>
                        <button type="button" class="link" data-copy="{{ $shopUrl }}">{{ __('platform.copy_link') }}</button>
                        <a href="{{ route('platform.stores.edit', ['ref' => $s->ref_code]) }}" class="link">{{ __('platform.edit') }}</a>
                        <form method="POST" action="{{ route('platform.stores.destroy', ['ref' => $s->ref_code]) }}" data-confirm="{{ __('platform.delete_confirm', ['ref' => $s->ref_code]) }}">@csrf @method('DELETE')<button type="submit" class="link text-error">{{ __('platform.delete') }}</button></form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="9">{{ __('platform.empty') }}</td></tr>
            @endforelse
        </tbody>
    </table></div>
    {{ $stores->links() }}
</main>
<script>
document.querySelectorAll('[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (! confirm(f.dataset.confirm)) e.preventDefault(); }));
document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    await navigator.clipboard.writeText(b.dataset.copy);
    const label = b.textContent; b.textContent = @json(__('platform.copied')); setTimeout(() => b.textContent = label, 1500);
}));
</script>
</body>
</html>
