@php $pageLinks = \App\Models\Page::orderBy('id')->get(['key', 'title']); @endphp
<footer class="mt-8 border-t border-neutral-200 bg-white py-6 text-sm text-neutral-700">
    <div class="mx-auto max-w-5xl space-y-1 px-4">
        <p class="font-semibold">{{ $store->name }}</p>
        @if ($settings->address)<p>{{ $settings->address }}</p>@endif
        @if ($settings->opening_hours)<p class="whitespace-pre-line">{{ $settings->opening_hours }}</p>@endif
        @if ($settings->phone)<p><a href="tel:{{ $settings->phone }}" class="underline">{{ $settings->phone }}</a></p>@endif
        <nav aria-label="{{ __('pages.footer_title') }}" class="flex flex-wrap gap-x-4 gap-y-1 pt-2">
            <a href="{{ route('store.track') }}" class="underline">{{ __('pages.track_link') }}</a>
            @foreach ($pageLinks as $p)
                <a href="{{ $p->key === 'contact' ? route('store.contact') : route('store.page', $p->key) }}" class="underline">{{ $p->title }}</a>
            @endforeach
        </nav>
    </div>
</footer>
