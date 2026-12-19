<!DOCTYPE html>
<html lang="en">
<head>
    @include('demo._head')
    <title>{{ __('store.demo_landing_title') }}</title>
    <meta name="description" content="{{ __('store.demo_landing_description') }}">
    <meta property="og:title" content="{{ __('store.demo_landing_title') }}">
    <meta property="og:description" content="{{ __('store.demo_landing_description') }}">
    <meta property="og:image" content="{{ url('/og-demo.png') }}">
    <meta property="og:type" content="website">
</head>
<body class="site">
    <main id="main">
        <section class="hero hero--land">
            <div class="wrap hero__grid">
                <div class="hero__headbox">
                    <h1 class="hero__head">{{ __('store.demo_landing_title') }}</h1>
                    <p class="hero__over" aria-hidden="true"><span class="hero__head">{{ __('store.demo_landing_title') }}</span></p>
                </div>
                <div class="hero__text grid gap-6 justify-items-start">
                    <p class="lead hero__lead">{{ __('store.demo_landing_description') }}</p>
                    <form method="POST" action="{{ route('demo.start') }}">
                        @csrf
                        @if ($prospect)<input type="hidden" name="p" value="{{ $prospect }}">@endif
                        <button type="submit" class="btn btn-ink">{{ __('store.demo_start') }}</button>
                    </form>
                </div>
                <figure class="hero__field field" data-slot="hero" data-kind="product" data-alt="The demo shop's front page on a phone">
                    <img src="{{ asset('images/demo/shop-home.webp') }}" width="780" height="1688" alt="A demo shop's front page on a phone: the shop name, search, a headline and a price" class="shot-crop" fetchpriority="high">
                </figure>
            </div>
        </section>

        <section class="sect pb-24">
            <div class="wrap shots">
                <figure data-slot="demo-2" data-kind="product" data-alt="A product page of the demo shop on a phone">
                    <img src="{{ asset('images/demo/shop-product.webp') }}" width="780" height="1688" alt="A product page with its price and an Add to cart button" class="shot-crop" loading="lazy">
                </figure>
                <figure data-slot="demo-3" data-kind="product" data-alt="A category page of the demo shop on a phone">
                    <img src="{{ asset('images/demo/shop-category.webp') }}" width="780" height="1688" alt="A category page listing sample products with prices" class="shot-crop" loading="lazy">
                </figure>
                <form method="POST" action="{{ route('demo.start') }}" class="self-end">
                    @csrf
                    @if ($prospect)<input type="hidden" name="p" value="{{ $prospect }}">@endif
                    <button type="submit" class="btn btn-ink">{{ __('store.demo_start') }}</button>
                </form>
            </div>
        </section>
    </main>
</body>
</html>
