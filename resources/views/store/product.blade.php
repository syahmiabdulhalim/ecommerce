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
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            @if ($img)<img src="{{ $img->url('md') }}" alt="{{ $img->alt ?: $product->name }}" width="640" height="640" class="w-full rounded">@endif
            @if ($product->images->count() > 1)
                <div class="mt-2 flex gap-2">
                    @foreach ($product->images->skip(1) as $i)<a href="{{ $i->url('lg') }}"><img src="{{ $i->url('sm') }}" alt="{{ $i->alt ?: $product->name }}" width="80" height="80" loading="lazy" class="h-20 w-20 rounded object-cover"></a>@endforeach
                </div>
            @endif
        </div>
        <div class="space-y-3">
            <h1 class="text-2xl font-bold">{{ $product->name }}</h1>
            <p class="text-xl font-semibold text-brand">
                <span data-price>{{ $price }}</span>
                <s data-regular class="empty:hidden text-base font-normal text-neutral-500">{{ $onSale ? Money::format(Pricing::regularPrice($variant), $settings) : '' }}</s> <span data-badge class="rounded bg-accent px-2 py-0.5 text-xs text-on-brand empty:hidden">{{ $onSale ? __('store.sale').' -'.Pricing::discountPercent($variant).'%' : '' }}</span>
            </p>
            @if ($t = Pricing::unitPriceText($variant, $settings))<p class="text-sm text-neutral-600">{{ $t }}</p>@endif

            @if ($multi)
                <fieldset>
                    <legend class="font-medium">{{ __('store.variant') }}</legend>
                    @foreach ($product->variants as $v)
                        @php
                            $v->setRelation('product', $product);
                            $vPrice = Money::format(Pricing::unitPrice($v), $settings);
                            $vAsk = __('store.ask_text', ['name' => $product->name, 'variant' => $v->name, 'price' => $vPrice, 'url' => $url]);
                        @endphp
                        <label class="mt-1 flex items-center gap-2">
                            <input type="radio" name="variant" value="{{ $v->id }}" data-variant-id="{{ $v->id }}" data-price-minor="{{ Pricing::unitPrice($v) }}" data-price="{{ $vPrice }}" data-regular="{{ Pricing::isOnSale($v) ? Money::format(Pricing::regularPrice($v), $settings) : '' }}" data-badge="{{ Pricing::isOnSale($v) ? __('store.sale').' -'.Pricing::discountPercent($v).'%' : '' }}" data-ask-href="{{ $settings->whatsapp_number ? WhatsApp::link($settings->whatsapp_number, $vAsk) : '' }}" data-label="{{ $v->stock > 0 ? __('store.quick_add') : __('store.preorder') }}" @checked($v->id === $variant->id) @disabled(! $v->isAvailable())>
                            {{ $v->name }} - {{ Money::format(Pricing::unitPrice($v), $settings) }}
                            @unless ($v->isAvailable())<span class="text-sm text-neutral-500">({{ __('store.out_of_stock') }})</span>@endunless
                        </label>
                    @endforeach
                </fieldset>
            @endif

            <span data-island="variant-picker" hidden></span>
            <button type="button" data-add data-variant-id="{{ $variant->id }}" data-price-minor="{{ Pricing::unitPrice($variant) }}" @disabled(! $available) class="w-full rounded bg-brand px-4 py-3 text-lg font-medium text-on-brand disabled:bg-neutral-300">
                {{ $available ? ($variant->stock > 0 ? __('store.quick_add') : __('store.preorder')) : __('store.out_of_stock') }}
            </button>
            @if ($available && $variant->stock <= 0 && $product->preorder_note)<p class="text-sm">{{ $product->preorder_note }}</p>@endif

            <div class="flex flex-wrap gap-2">
                @include('store.partials.whatsapp-button', ['text' => $askText, 'label' => __('store.ask_whatsapp')])
                <a href="{{ WhatsApp::link('', __('store.share_text', ['name' => $product->name, 'url' => $url])) }}" class="rounded border border-neutral-400 px-3 py-2" rel="noopener">{{ __('store.share_whatsapp') }}</a>
            </div>

            <ul class="space-y-1 rounded border border-neutral-200 bg-white p-3 text-sm">
                @if ($deliveryFrom !== null)<li>{{ __('store.delivery_from', ['price' => Money::format($deliveryFrom, $settings)]) }}</li>@endif
                @if ($payments->isNotEmpty())<li>{{ __('store.pay_with') }}: {{ $payments->pluck('label')->implode(', ') }}</li>@endif
                @if ($returnsText)<li>{{ __('store.returns') }}: {{ $returnsText }}</li>@endif
            </ul>

            @if ($product->description)<div class="whitespace-pre-line">{{ $product->description }}</div>@endif
        </div>
    </div>

    @if ($related->isNotEmpty())
        <section class="mt-8">
            <h2 class="mb-2 text-lg font-bold">{{ __('store.related') }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($related as $product)@include('store.partials.product-card')@endforeach
            </div>
        </section>
    @endif
@endsection
