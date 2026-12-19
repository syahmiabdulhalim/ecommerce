@extends('store.layouts.app')
@push('head')
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $store->name, 'url' => route('store.home'),
        'description' => $settings->tagline, 'telephone' => $settings->phone,
        'address' => $settings->address ? ['@type' => 'PostalAddress', 'streetAddress' => $settings->address] : null,
    ]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
    @if ($creds = session('demo_credentials'))
        <div class="mb-4 rounded border border-amber-300 bg-amber-50 p-3">
            <h2 class="font-semibold">{{ __('store.demo_welcome_title') }}</h2>
            <p>{{ __('store.demo_welcome_login', $creds) }}</p>
            <p>{{ __('store.demo_welcome_cart') }}</p>
            <p><a href="{{ route('admin.home') }}" class="underline">{{ __('store.demo_welcome_admin') }}</a></p>
        </div>
    @endif
    <section class="rounded bg-brand p-6 text-on-brand">
        <h1 class="text-2xl font-bold">{{ $settings->hero_text ?: $store->name }}</h1>
        @if ($settings->tagline)<p class="mt-1">{{ $settings->tagline }}</p>@endif
    </section>

    <section class="mt-6">
        <h2 class="mb-2 text-lg font-bold">{{ __('store.categories') }}</h2>
        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach ($categories as $c)
                <li class="rounded border border-neutral-200 bg-white p-3">
                    <a href="{{ route('store.category', $c->slug) }}" class="font-medium">{{ $c->name }}</a>
                    <p class="text-sm text-neutral-600">{{ $c->products_count > 0 ? trans_choice('store.category_products_count', $c->products_count, ['count' => $c->products_count]) : __('store.category_empty_ask_whatsapp') }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="mt-6">
        <h2 class="mb-2 text-lg font-bold">{{ __('store.featured') }}</h2>
        @if ($featured->isEmpty())
            @include('store.partials.empty-state', ['title' => __('store.featured_empty'), 'hint' => __('store.no_results_suggestion'), 'action_url' => route('store.search'), 'action_label' => __('store.search')])
        @else
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                @foreach ($featured as $product)@include('store.partials.product-card')@endforeach
            </div>
        @endif
    </section>

    <section class="mt-6 rounded border border-neutral-200 bg-white p-4">
        <h2 class="mb-2 text-lg font-bold">{{ __('store.how_to_order_title') }}</h2>
        <ol class="list-decimal space-y-1 pl-5">
            @foreach ([1, 2, 3] as $n)<li>{{ __("store.how_to_order_$n") }}</li>@endforeach
        </ol>
    </section>

    <section class="mt-6 rounded border border-neutral-200 bg-white p-4">
        <h2 class="mb-2 text-lg font-bold">{{ __('store.trust_title') }}</h2>
        <ul class="list-disc space-y-1 pl-5">
            @foreach ([1, 2, 3] as $n)<li>{{ __("store.trust_$n") }}</li>@endforeach
        </ul>
    </section>
@endsection
