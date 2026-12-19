@php
    use App\Services\Pricing;
    use App\Services\WhatsApp;
    use App\Support\Money;
    $img = $product->images->first();
    $price = Money::format(Pricing::unitPrice($variant), $settings);
    $onSale = Pricing::isOnSale($variant);
    $multi = $product->variants->count() > 1;
    $available = $variant->isAvailable();
    $url = route('store.product', $product->slug);
    $desc = $product->short_description ?: \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 160);
    $askText = $multi
        ? __('store.ask_text', ['name' => $product->name, 'variant' => $variant->name, 'price' => $price, 'url' => $url])
        : __('store.ask_text_plain', ['name' => $product->name, 'price' => $price, 'url' => $url]);
@endphp
@extends('store.layouts.app')
@section('title', $product->name.' - '.$store->name)
@section('description', $desc)
@push('head')
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $product->name }}">
    <meta property="og:description" content="{{ $desc }}">
    @if ($img)<meta property="og:image" content="{{ $img->url('lg') }}">@endif
    <meta property="og:url" content="{{ $url }}">
    <script type="application/ld+json">{!! json_encode(array_filter([
        '@context' => 'https://schema.org', '@type' => 'Product', 'name' => $product->name, 'description' => $desc,
        'image' => $img?->url('lg'),
        'offers' => [
            '@type' => 'Offer', 'url' => $url, 'priceCurrency' => $settings->currency_code,
            'price' => number_format(Pricing::unitPrice($variant) / 100, 2, '.', ''),
            'availability' => 'https://schema.org/'.($available ? 'InStock' : 'OutOfStock'),
        ],
    ]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
    <div class="wrap page">
        <div class="product">
            <div class="product__media">
                @if ($img)<img src="{{ $img->url('md') }}" srcset="{{ $img->url('sm') }} 320w, {{ $img->url('md') }} 640w, {{ $img->url('lg') }} 1200w" sizes="(min-width: 60rem) 50vw, 100vw" alt="{{ $img->alt ?: $product->name }}" width="640" height="640" fetchpriority="high" decoding="async">@endif
                @if ($product->images->count() > 1)
                    <div class="product__thumbs">
                        @foreach ($product->images->skip(1) as $i)<a href="{{ $i->url('lg') }}"><img src="{{ $i->url('sm') }}" alt="{{ $i->alt ?: $product->name }}" width="80" height="80" loading="lazy" decoding="async"></a>@endforeach
                    </div>
                @endif
            </div>
            <div class="product__info">
                <h1 class="product__name">{{ $product->name }}</h1>
                <div>
                    <p class="price product__price">
                        <span data-price>{{ $price }}</span>
                        <s data-regular class="empty:hidden">{{ $onSale ? Money::format(Pricing::regularPrice($variant), $settings) : '' }}</s> <span data-badge class="tag-sale empty:hidden">{{ $onSale ? __('store.sale').' -'.Pricing::discountPercent($variant).'%' : '' }}</span>
                    </p>
                    @if ($t = Pricing::unitPriceText($variant, $settings))<p class="meta mt-3">{{ $t }}</p>@endif
                </div>

                @if ($multi)
                    <fieldset class="choices">
                        <legend class="field-label">{{ __('store.variant') }}</legend>
                        @foreach ($product->variants as $v)
                            @php
                                $v->setRelation('product', $product);
                                $vPrice = Money::format(Pricing::unitPrice($v), $settings);
                                $vAsk = __('store.ask_text', ['name' => $product->name, 'variant' => $v->name, 'price' => $vPrice, 'url' => $url]);
                            @endphp
                            <label class="choice">
                                <input type="radio" name="variant" value="{{ $v->id }}" data-variant-id="{{ $v->id }}" data-price-minor="{{ Pricing::unitPrice($v) }}" data-price="{{ $vPrice }}" data-regular="{{ Pricing::isOnSale($v) ? Money::format(Pricing::regularPrice($v), $settings) : '' }}" data-badge="{{ Pricing::isOnSale($v) ? __('store.sale').' -'.Pricing::discountPercent($v).'%' : '' }}" data-ask-href="{{ $settings->whatsapp_number ? WhatsApp::link($settings->whatsapp_number, $vAsk) : '' }}" data-label="{{ $v->stock > 0 ? __('store.quick_add') : __('store.preorder') }}" @checked($v->id === $variant->id) @disabled(! $v->isAvailable())>
                                <span>{{ $v->name }}@unless ($v->isAvailable()) <span class="meta">({{ __('store.out_of_stock') }})</span>@endunless</span>
                                <span class="price">{{ Money::format(Pricing::unitPrice($v), $settings) }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                @endif

                <span data-island="variant-picker" hidden></span>
                <div>
                    <button type="button" data-add data-variant-id="{{ $variant->id }}" data-price-minor="{{ Pricing::unitPrice($variant) }}" @disabled(! $available) class="btn btn-wide">
                        <x-icon name="cart-plus" /><span data-label>{{ $available ? ($variant->stock > 0 ? __('store.quick_add') : __('store.preorder')) : __('store.out_of_stock') }}</span>
                    </button>
                    @if ($available && $variant->stock <= 0 && $product->preorder_note)<p class="meta mt-3">{{ $product->preorder_note }}</p>@endif
                    <div class="asks mt-2">
                        @include('store.partials.whatsapp-button', ['text' => $askText, 'label' => __('store.ask_whatsapp')])
                        <a href="{{ WhatsApp::link('', __('store.share_text', ['name' => $product->name, 'url' => $url])) }}" class="link" rel="noopener">{{ __('store.share_whatsapp') }}</a>
                    </div>
                </div>

                <ul class="rows">
                    @if ($deliveryFrom !== null)<li>{{ __('store.delivery_from', ['price' => Money::format($deliveryFrom, $settings)]) }}</li>@endif
                    @if ($payments->isNotEmpty())<li><span class="label">{{ __('store.pay_with') }}</span><br>{{ $payments->pluck('label')->implode(', ') }}</li>@endif
                    @if ($returnsText)<li><span class="label">{{ __('store.returns') }}</span><br>{{ $returnsText }}</li>@endif
                </ul>

                @if ($product->description)<div class="whitespace-pre-line">{{ $product->description }}</div>@endif
            </div>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <section class="sect">
            <div class="wrap">
                <h2 class="sect-head">{{ __('store.related') }}</h2>
                <div class="shelf" style="--n: {{ min(4, $related->count()) }}" tabindex="0" aria-label="{{ __('store.related') }}">
                    @foreach ($related as $product)@include('store.partials.product-card')@endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
