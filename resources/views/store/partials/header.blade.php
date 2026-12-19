<header class="border-b border-neutral-200 bg-white">
    <div class="mx-auto flex max-w-5xl flex-wrap items-center gap-3 px-4 py-3">
        <a href="{{ route('store.home') }}" class="text-lg font-bold text-brand">@if ($settings->logo_path)<img src="{{ Storage::disk('public')->url($settings->logo_path) }}" alt="{{ $store->name }}" class="h-10 w-auto max-w-40 object-contain">@else{{ $store->name }}@endif</a>
        <form action="{{ route('store.search') }}" method="get" class="flex min-w-0 flex-1 gap-2" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('store.search_placeholder') }}" aria-label="{{ __('store.search') }}" class="min-w-0 flex-1 rounded border border-neutral-300 px-3 py-2">
            <button class="rounded bg-brand px-4 py-2 font-medium text-on-brand">{{ __('store.search') }}</button>
        </form>
        <a href="{{ route('store.cart') }}" class="rounded border border-neutral-300 px-3 py-2 font-medium">{{ __('cart.link') }} <span data-island="cart-badge"></span></a>
    </div>
</header>
