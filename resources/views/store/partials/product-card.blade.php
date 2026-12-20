@php
    use App\Services\Pricing;
    use App\Support\Money;
    $v = $product->defaultVariant();
    $img = $product->images->first();
    $available = $v?->isAvailable() ?? false;
    $onSale = $v && Pricing::isOnSale($v);
    $multi = $product->variants->count() > 1;
    $compact ??= false; // rails (Popular, related): the same card without the WhatsApp link
@endphp
<article @class(['card', 'card--compact' => $compact])>
    <a href="{{ route('store.product', $product->slug) }}" class="card__media" tabindex="-1" aria-hidden="true">
        @if ($img)<img src="{{ $img->url('sm') }}" srcset="{{ $img->url('sm') }} 320w, {{ $img->url('md') }} 640w" sizes="(min-width: 75rem) 300px, (min-width: 48rem) 30vw, 45vw" alt="{{ $img->alt ?: $product->name }}" width="320" height="320" loading="lazy" decoding="async">@endif
        <span class="card__tags">
            @if ($onSale)<span class="tag-sale">{{ __('store.sale') }} -{{ Pricing::discountPercent($v) }}%</span>@endif
            @unless ($available)<span class="tag-out">{{ __('store.out_of_stock') }}</span>@endunless
        </span>
    </a>
    <a href="{{ route('store.product', $product->slug) }}" class="card__name">{{ $product->name }}</a>
    @if ($v)
        <p class="price card__price">
            {{ Money::format(Pricing::unitPrice($v), $settings) }}
            @if ($onSale)<s>{{ Money::format(Pricing::regularPrice($v), $settings) }}</s>@endif
        </p>
        @if ($t = Pricing::unitPriceText($v, $settings))<p class="meta">{{ $t }}</p>@endif
    @endif
    <div class="card__actions">
        @if ($multi)
            <a href="{{ route('store.product', $product->slug) }}" class="btn">{{ __('store.choose_options') }}</a>
        @elseif ($v)
            <button type="button" data-variant-id="{{ $v->id }}" data-price-minor="{{ Pricing::unitPrice($v) }}" @disabled(! $available) class="btn"><x-icon name="cart-plus" />{{ __('store.quick_add') }}</button>
        @endif
        @unless ($compact)
            @include('store.partials.whatsapp-button', [
                'text' => $v ? __('store.ask_text_plain', ['name' => $product->name, 'price' => Money::format(Pricing::unitPrice($v), $settings), 'url' => route('store.product', $product->slug)]) : $product->name,
                'label' => __('store.ask_whatsapp'),
            ])
        @endunless
    </div>
</article>
