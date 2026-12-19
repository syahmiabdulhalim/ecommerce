@extends('store.layouts.app')
@push('head')
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org', '@type' => 'LocalBusiness', 'name' => $store->name, 'url' => route('store.home'),
        'description' => $settings->tagline, 'telephone' => $settings->phone,
        'address' => $settings->address ? ['@type' => 'PostalAddress', 'streetAddress' => $settings->address] : null,
    ]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@php
    use App\Services\Pricing;
    use App\Support\Money;
    $lead = $featured->first();
    $leadVariant = $lead?->defaultVariant();
    $heroHead = $settings->hero_text ?: $store->name;
@endphp
@section('content')
    @if ($creds = session('demo_credentials'))
        <div class="wrap pt-6">
            <div class="notice">
                <h2 class="text-xl">{{ __('store.demo_welcome_title') }}</h2>
                <p>{{ __('store.demo_welcome_login', $creds) }}</p>
                <p>{{ __('store.demo_welcome_cart') }}</p>
                <p><a href="{{ route('admin.home') }}" class="link">{{ __('store.demo_welcome_admin') }}</a></p>
            </div>
        </div>
    @endif
    <section class="hero">
        <div class="wrap hero__grid">
            <div class="hero__headbox">
                <h1 class="hero__head">{{ $heroHead }}</h1>
                <p class="hero__over" aria-hidden="true"><span class="hero__head">{{ $heroHead }}</span></p>
            </div>
            <div class="hero__text">
                @if ($settings->tagline)<p class="lead hero__lead">{{ $settings->tagline }}</p>@endif
                <p class="mt-6"><a href="#categories" class="btn btn-2">{{ __('store.hero_browse') }}</a></p>
            </div>
            @if ($lead && $leadVariant)
                <a href="{{ route('store.product', $lead->slug) }}" class="hero__field field bg-brand text-on-brand">
                    @if ($leadImg = $lead->images->first())<img src="{{ $leadImg->url('md') }}" srcset="{{ $leadImg->url('sm') }} 320w, {{ $leadImg->url('md') }} 640w" sizes="(min-width: 60rem) 30vw, 90vw" alt="" width="640" height="640" class="hero__photo" fetchpriority="high" decoding="async">@endif
                    <span class="hero__field-name">{{ $lead->name }}</span>
                    <span class="price">{{ Money::format(Pricing::unitPrice($leadVariant), $settings) }}</span>
                </a>
            @else
                <div class="hero__field field bg-brand text-on-brand" aria-hidden="true"></div>
            @endif
        </div>
    </section>

    <section class="sect" id="categories">
        <div class="wrap">
            <h2 class="sect-head">{{ __('store.categories') }}</h2>
            <ul class="cat-index">
                @foreach ($categories as $c)
                    <li>
                        <a href="{{ route('store.category', $c->slug) }}">
                            @if ($c->image_path)<img src="{{ $c->imageUrl('sm') }}" alt="" width="320" height="320" class="cat-index__img" loading="lazy" decoding="async">@endif
                            <span class="cat-index__name">{{ $c->name }}</span>
                            <span class="meta">{{ $c->products_count > 0 ? trans_choice('store.category_products_count', $c->products_count, ['count' => $c->products_count]) : __('store.category_empty_ask_whatsapp') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    <section class="sect">
        <div class="wrap">
            @if ($featured->isEmpty())
                <h2 class="sect-head">{{ __('store.featured') }}</h2>
                @include('store.partials.empty-state', ['icon' => 'package', 'title' => __('store.featured_empty'), 'hint' => __('store.no_results_suggestion'), 'action_url' => route('store.search'), 'action_label' => __('store.search')])
            @else
                @include('store.partials.rail', ['title' => __('store.featured'), 'products' => $featured, 'autoplay' => true])
            @endif
        </div>
    </section>

    <section class="band">
        <div class="wrap">
            <h2 class="sect-head">{{ __('store.how_to_order_title') }}</h2>
            <ol class="steps">
                @foreach ([1, 2, 3] as $n)<li>{{ __("store.how_to_order_$n") }}</li>@endforeach
            </ol>
        </div>
    </section>

    <section class="sect">
        <div class="wrap facts-split">
            <h2>{{ __('store.trust_title') }}</h2>
            <ul class="facts">
                @foreach ([1, 2, 3] as $n)<li>{{ __("store.trust_$n") }}</li>@endforeach
            </ul>
        </div>
    </section>
@endsection
