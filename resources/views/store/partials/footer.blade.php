@php $pageLinks = \App\Models\Page::orderBy('id')->get(['key', 'title']); @endphp
{{-- Compact: the shop's details on the left, its links in two short columns on the right, a fine line at the foot. --}}
<footer class="site-foot field bg-brand text-on-brand">
    <div class="wrap site-foot__row">
        <div class="site-foot__shop">
            <p class="font-medium">{{ $store->name }}</p>
            @if ($settings->tagline)<p class="site-foot__statement">{{ $settings->tagline }}</p>@endif
            @if ($settings->address)<p>{{ $settings->address }}</p>@endif
            @if ($settings->opening_hours)<p class="whitespace-pre-line">{{ $settings->opening_hours }}</p>@endif
            @if ($settings->phone)<p><a href="tel:{{ $settings->phone }}" class="link">{{ $settings->phone }}</a></p>@endif
        </div>
        <nav aria-label="{{ __('pages.footer_title') }}" class="site-foot__links">
            <a href="{{ route('store.track') }}" class="link">{{ __('pages.track_link') }}</a>
            @foreach ($pageLinks as $p)
                <a href="{{ $p->key === 'contact' ? route('store.contact') : route('store.page', $p->key) }}" class="link">{{ $p->title }}</a>
            @endforeach
        </nav>
    </div>
    <p class="wrap site-foot__fine">
        <span>&copy; {{ date('Y') }} {{ $store->name }}</span>
        @if ($store->is_demo || $store->is_template)<a href="{{ route('store.credits') }}" class="link">{{ __('pages.credits_link') }}</a>@endif
    </p>
</footer>
