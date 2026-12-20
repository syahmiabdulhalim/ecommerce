<!DOCTYPE html>
<html lang="en">
<head>
    @include('demo._head')
    <title>{{ __('store.demo_landing_title') }} · GaMaWorks</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="description" content="{{ __('store.demo_landing_description') }}">
    <meta property="og:title" content="{{ __('store.demo_landing_title') }}">
    <meta property="og:description" content="{{ __('store.demo_landing_description') }}">
    <meta property="og:image" content="{{ url('/og-demo.png') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="GaMaWorks">
    <script src="{{ asset('hairline/kernel.js') }}" defer></script>
    <script src="{{ asset('hairline/landing.js') }}" defer></script>
    <script src="{{ asset('hairline/sendorder.js') }}" type="module"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/js/demo/landing.js'])
</head>
<body class="site platform">
    @include('demo._brand')
    <main id="main">
        <section class="hero hero--land">
            <div class="wrap hero__grid">
                <div class="hero__headbox">
                    <h1 class="hero__head">{{ __('store.demo_landing_title') }}</h1>
                    <p class="hero__over" aria-hidden="true"><span class="hero__head">{{ __('store.demo_landing_title') }}</span></p>
                </div>
                <div class="hero__text grid gap-6 justify-items-start">
                    <p class="lead hero__lead">{{ __('store.demo_landing_description') }}</p>
                    @isset($limitMinutes)<p role="alert" class="lead">{{ __('store.demo_limit_reached', ['minutes' => $limitMinutes]) }}</p>@endisset
                    @if ($ownUrl ?? null)
                        <div class="grid gap-3 justify-items-start">
                            <div class="flex flex-wrap gap-3">
                                <a href="{{ $ownUrl }}" class="btn btn-ink">{{ __('store.demo_continue') }}</a>
                                <form method="POST" action="{{ route('demo.start') }}">
                                    @csrf
                                    <input type="hidden" name="fresh" value="1">
                                    @if ($prospect)<input type="hidden" name="p" value="{{ $prospect }}">@endif
                                    <button type="submit" class="btn btn-2">{{ __('store.demo_start_fresh') }}</button>
                                </form>
                            </div>
                            <p class="meta">{{ __('store.demo_stays', ['hours' => config('store.demo.ttl_hours')]) }}</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('demo.start') }}">
                            @csrf
                            @if ($prospect)<input type="hidden" name="p" value="{{ $prospect }}">@endif
                            <button type="submit" class="btn btn-ink">{{ __('store.demo_start') }}</button>
                        </form>
                    @endif
                </div>
                <figure class="hero__field field" data-slot="hero" data-kind="product" data-alt="The demo shop's front page on a phone">
                    <img src="{{ asset('images/demo/shop-home.webp') }}" width="780" height="1688" alt="A demo shop's front page on a phone: the shop name, search, a headline and a price" class="shot-crop" fetchpriority="high">
                </figure>
            </div>
        </section>

        @php $photo = collect(json_decode(file_get_contents(database_path('seeders/images/CREDITS.json')), true))->firstWhere('file', 'public/images/demo/market.webp'); @endphp
        @if ($photo)
            <section class="wrap pt-12">
                <figure class="land-photo">
                    <div class="land-photo__frame"><img src="{{ asset('images/demo/market.webp') }}" width="1600" height="900" alt="A market stall: crates and sacks of fruit, beans, potatoes and tomatoes" decoding="async"></div>
                    <figcaption>Photo: <a href="{{ $photo['source'] }}" rel="noopener">{{ $photo['author'] }}</a>, @if ($photo['licence_url'])<a href="{{ $photo['licence_url'] }}" rel="license noopener">{{ $photo['licence'] }}</a>@else{{ $photo['licence'] }}@endif</figcaption>
                </figure>
            </section>
        @endif

        @if ($samples->isNotEmpty())
            {{-- Try an order: the steppers come alive with JS (resources/js/demo/landing.js); without it the example message stands. --}}
            <section class="sect" aria-labelledby="try-h">
                <div class="wrap try" data-try data-preview-url="{{ route('demo.preview') }}" data-empty="{{ __('store.demo_try_empty') }}" data-error="{{ __('store.demo_try_error') }}">
                    <div class="try__shop">
                        <h2 id="try-h" class="sect-head">{{ __('store.demo_try_title') }}</h2>
                        <p class="lead text-muted">{{ __('store.demo_try_intro') }}</p>
                        <ul class="try__list">
                            @foreach ($samples as $s)
                                <li class="try__item" data-id="{{ $s['id'] }}">
                                    <img src="{{ $s['image'] }}" alt="" width="320" height="320" class="try__img" loading="lazy" decoding="async">
                                    <span class="try__name">{{ $s['name'] }}<span class="meta block">{{ $s['price_text'] }}</span></span>
                                    <span class="stepper" data-stepper hidden>
                                        <button type="button" data-step="-1" aria-label="{{ __('store.demo_try_remove', ['name' => $s['name']]) }}" title="{{ __('store.demo_try_remove', ['name' => $s['name']]) }}"><x-icon name="minus" /></button>
                                        <span class="w-8 text-center font-medium tabular-nums" data-qty aria-live="polite">1</span>
                                        <button type="button" data-step="1" aria-label="{{ __('store.demo_try_add', ['name' => $s['name']]) }}" title="{{ __('store.demo_try_add', ['name' => $s['name']]) }}"><x-icon name="plus" /></button>
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="try__chat">
                        <p class="meta flex items-center gap-2"><x-icon name="chat" />{{ __('store.demo_try_chat') }}</p>
                        <div class="bubble" data-bubble aria-live="polite"><p class="bubble__text" data-text>{{ $example['message'] }}</p></div>
                        <p class="try__total">{{ __('store.demo_try_total') }} <strong class="price" data-total>{{ $example['total_text'] }}</strong></p>
                        <form method="POST" action="{{ route('demo.start') }}">
                            @csrf
                            @if ($prospect)<input type="hidden" name="p" value="{{ $prospect }}">@endif
                            <button type="submit" class="btn btn-ink">{{ __('store.demo_try_cta') }}</button>
                        </form>
                    </div>
                </div>
            </section>
        @endif

        {{-- Shop · Order · Manage: ARIA tabs with JS; with JS off the three panels stand stacked. --}}
        <section class="sect" aria-labelledby="tour-h">
            <div class="wrap tour" data-tabs>
                <h2 id="tour-h" class="sect-head">{{ __('store.demo_tour_title') }}</h2>
                <div class="tour__tabs" role="tablist" aria-label="{{ __('store.demo_tour_label') }}" hidden>
                    @foreach (['shop', 'order', 'manage'] as $i => $k)
                        <button type="button" role="tab" id="tab-{{ $k }}" aria-controls="panel-{{ $k }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" tabindex="{{ $i === 0 ? 0 : -1 }}">{{ __("store.demo_tour.$k.tab") }}</button>
                    @endforeach
                </div>
                <div class="tour__panels">
                    @foreach (['shop' => 'shop-category', 'order' => 'shop-product', 'manage' => 'shop-manage'] as $k => $file)
                        <figure class="tour__panel" role="tabpanel" id="panel-{{ $k }}" aria-labelledby="tab-{{ $k }}">
                            <img src="{{ asset("images/demo/$file.webp") }}" width="780" height="1688" alt="{{ __("store.demo_tour.$k.alt") }}" class="shot-crop" decoding="async">
                            <figcaption><span class="tour__tab-name">{{ __("store.demo_tour.$k.tab") }}</span> {{ __("store.demo_tour.$k.text") }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="sect" aria-labelledby="faq-h">
            <div class="wrap faq">
                <h2 id="faq-h" class="sect-head">{{ __('store.demo_faq_title') }}</h2>
                <div class="faq__list">
                    @foreach (__('store.demo_faq') as $f)
                        <details class="faq__item"><summary>{{ $f['q'] }}</summary><p>{{ str_replace(':hours', config('store.demo.ttl_hours'), $f['a']) }}</p></details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="sect pb-24" aria-labelledby="end-h">
            <div class="wrap">
                <div class="land-end">
                    {{-- Decorative: a phone whose shop sends the order as a chat bubble. The rest pose is inline for no-JS and reduced motion; public/hairline/ makes it answer the pointer. --}}
                    <div class="sendorder" data-sendorder aria-hidden="true"><svg viewBox="0 0 400 320" aria-hidden="true" focusable="false"><path d="M141.7 237.2L141.7 232.4L160.6 57.9L161.6 53.6L163.4 50.0L166.0 47.5L169.1 46.1L177.7 43.3L181.1 43.2L184.7 44.4L246.6 75.3L250.1 77.7L253.1 81.1L255.7 85.3L257.4 90.0L258.3 94.8L258.3 99.6L239.4 274.1L238.4 278.4L236.6 282.0L234.0 284.5L230.9 285.9L222.3 288.7L218.9 288.8L215.3 287.6L153.4 256.7L149.9 254.3L146.9 250.9L144.3 246.8L142.6 242.1Z" class="sil"></path><path d="M248 101.5L248.0 97.4L247.2 93.1L245.7 89.0L243.5 85.4L240.8 82.4L237.8 80.4L175.9 49.4L172.8 48.4L169.7 48.5L167.0 49.7L164.8 51.9L163.2 55.0L162.4 58.7L143.4 233.3L143.4 237.4L144.2 241.7L145.7 245.8L147.9 249.4L150.6 252.4L153.7 254.4L215.5 285.4L218.7 286.4L221.7 286.3L224.4 285.1L226.6 282.9L228.2 279.8L229.1 276.1Z" class="nf lo"></path><path d="M243.1 109.1L243.2 106.1L242.6 103L241.4 100.0L239.8 97.3L237.9 95.2L235.7 93.7L175.0 63.4L172.8 62.6L170.6 62.7L168.6 63.6L166.9 65.2L165.8 67.4L165.2 70.2L148.3 225.7L148.3 228.7L148.8 231.8L150.0 234.8L151.6 237.5L153.6 239.6L155.8 241.1L216.4 271.4L218.7 272.2L220.9 272.1L222.9 271.2L224.5 269.6L225.6 267.4L226.3 264.6Z" class="nf"></path><path d="M214.8 75.7L214.7 74.8L214.3 74.0L213.7 73.5L198.9 66.1L198.2 66L197.7 66.4L197.5 67.1L197.5 67.1L197.6 67.9L197.9 68.8L198.5 69.3L213.4 76.7L214.0 76.8L214.5 76.4L214.8 75.7Z" class="nf lo"></path><path class="lo" d="M168.0 232.1L168.0 234.2L168.6 236.0L169.6 237.3L171.3 238.2L201.2 249.7L202.8 250.0L204.0 249.5L204.6 248.2L204.8 246.1L203.6 209.2L203.4 207.6L202.9 206.4L202.1 205.5L201.0 204.9L174.8 194.8L173.7 194.6L172.9 194.9L172.3 195.7L172.0 197.0Z"></path><path class="sil" d="M165.6 232.9L165.6 235.0L166.1 236.8L167.2 238.1L168.8 239.1L198.7 250.5L200.4 250.8L201.5 250.3L202.2 249.0L202.3 246.9L201.2 210.0L201.0 208.4L200.5 207.2L199.7 206.3L198.6 205.7L172.4 195.6L171.3 195.4L170.4 195.7L169.8 196.5L169.5 197.8Z"></path><path class="nf lo" d="M168.4 204.1L201.8 216.9"></path><path class="nf" d="M177.4 197.5L177.8 194.3L178.7 191.4L180.1 189.2L181.9 187.8L183.9 187.2L186 187.6L188.1 188.8L190.0 190.9L191.6 193.6L192.8 196.8L193.4 200.3L193.6 203.8"></path><path class="lo" d="M172.6 137.7L172.5 138.4L172.3 139.2L172.1 139.8L171.8 140.4L166.5 150.1L166.3 150.5L166.3 150.8L166.5 150.9L166.9 151.0L180.7 149.8L181.9 149.8L183.1 149.9L184.3 150.3L185.6 150.8L215.3 165.7L218.0 166.5L220.1 166L221.5 164.1L222.3 160.8L224.7 138.6L224.7 134.9L223.8 131.9L222.0 129.4L219.4 127.6L182.3 109.0L179.5 108.2L177.4 108.7L176.0 110.6L175.2 113.9Z"></path><path class="sil" d="M170.2 138.5L170.1 139.2L169.9 140.0L169.6 140.6L169.3 141.3L164.0 150.9L163.9 151.3L163.9 151.6L164.1 151.8L164.5 151.8L178.2 150.6L179.4 150.6L180.6 150.8L181.9 151.1L183.1 151.6L212.8 166.5L215.6 167.3L217.7 166.8L219.1 164.9L219.8 161.6L222.3 139.4L222.2 135.8L221.3 132.7L219.6 130.2L216.9 128.4L179.8 109.8L177.0 109.0L174.9 109.5L173.5 111.4L172.8 114.7Z"></path><path class="nf lo" d="M179.7 123.1L211.8 139.2M178.5 134.3L198.3 144.2"></path><circle r="1.6" class="dot" cx="211.44" cy="154.92"></circle></svg></div>
                    <div class="land-end__copy">
                        <h2 id="end-h" class="sect-head">{{ __('store.demo_end_title') }}</h2>
                        <form method="POST" action="{{ route('demo.start') }}">
                            @csrf
                            @if ($prospect)<input type="hidden" name="p" value="{{ $prospect }}">@endif
                            <button type="submit" class="btn btn-ink">{{ __('store.demo_start') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
