@php $nameParts = preg_split('/\s+/', trim($store->name), 2); @endphp
<header>
    <div class="wrap site-head__row">
        <a href="{{ route('store.home') }}" class="site-head__mark" aria-label="{{ $store->name }}">@if ($settings->logo_path)<img src="{{ Storage::disk('public')->url($settings->logo_path) }}" alt="{{ $store->name }}">@else<span class="wordmark">@foreach ($nameParts as $part)<span>{{ $part }}</span>@endforeach</span>@endif</a>
        <form action="{{ route('store.search') }}" method="get" class="site-head__search" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('store.search_placeholder') }}" aria-label="{{ __('store.search') }}" class="input">
            <button class="btn btn-2 icon-btn" aria-label="{{ __('store.search') }}" title="{{ __('store.search') }}"><x-icon name="search" /></button>
        </form>
        <a href="{{ route('store.cart') }}" class="site-head__cart link icon-btn" title="{{ __('cart.link') }}"><x-icon name="cart" /><span class="visually-hidden">{{ __('cart.link') }}</span><span data-island="cart-badge"></span></a>
    </div>
</header>
