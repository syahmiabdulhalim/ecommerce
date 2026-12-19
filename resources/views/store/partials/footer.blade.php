@php $pageLinks = \App\Models\Page::orderBy('id')->get(['key', 'title']); @endphp
<footer class="site-foot field bg-brand text-on-brand">
    <div class="wrap">
        <p class="site-foot__statement">{{ $settings->tagline ?: $store->name }}</p>
        <div class="site-foot__cols">
            <div>
                <p class="font-medium">{{ $store->name }}</p>
                @if ($settings->address)<p>{{ $settings->address }}</p>@endif
                @if ($settings->opening_hours)<p class="whitespace-pre-line">{{ $settings->opening_hours }}</p>@endif
                @if ($settings->phone)<p><a href="tel:{{ $settings->phone }}" class="link">{{ $settings->phone }}</a></p>@endif
            </div>
            <nav aria-label="{{ __('pages.footer_title') }}" class="site-foot__links">
                <a href="{{ route('store.track') }}" class="link">{{ __('pages.track_link') }}</a>
                @foreach ($pageLinks as $p)
                    <a href="{{ $p->key === 'contact' ? route('store.contact') : route('store.page', $p->key) }}" class="link">{{ $p->title }}</a>
                @endforeach
                @if ($store->is_demo || $store->is_template)<a href="{{ route('store.credits') }}" class="link">{{ __('pages.credits_link') }}</a>@endif
            </nav>
        </div>
    </div>
</footer>
