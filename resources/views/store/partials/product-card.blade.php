@php
    use App\Services\Pricing;
    use App\Support\Money;
    $v = $product->defaultVariant();
    $img = $product->images->first();
    $available = $v?->isAvailable() ?? false;
    $onSale = $v && Pricing::isOnSale($v);
    $multi = $product->variants->count() > 1;
@endphp
<article class="flex flex-col overflow-hidden rounded border border-neutral-200 bg-white">
    <a href="{{ route('store.product', $product->slug) }}" class="relative block">
        @if ($img)<img src="{{ $img->url('sm') }}" alt="{{ $img->alt ?: $product->name }}" width="320" height="320" loading="lazy" class="aspect-square w-full object-cover">@endif
        @if ($onSale)<span class="absolute left-1 top-1 rounded bg-accent px-2 py-0.5 text-xs font-semibold text-on-brand">{{ __('store.sale') }} -{{ Pricing::discountPercent($v) }}%</span>@endif
        @unless ($available)<span class="absolute right-1 top-1 rounded bg-neutral-800 px-2 py-0.5 text-xs text-white">{{ __('store.out_of_stock') }}</span>@endunless
    </a>
    <div class="flex flex-1 flex-col gap-1 p-2">
        <a href="{{ route('store.product', $product->slug) }}" class="font-medium leading-tight">{{ $product->name }}</a>
        @if ($v)
            <p class="font-semibold text-brand">
                {{ Money::format(Pricing::unitPrice($v), $settings) }}
                @if ($onSale)<s class="text-sm font-normal text-neutral-500">{{ Money::format(Pricing::regularPrice($v), $settings) }}</s>@endif
            </p>
            @if ($t = Pricing::unitPriceText($v, $settings))<p class="text-xs text-neutral-500">{{ $t }}</p>@endif
        @endif
        <div class="mt-auto flex flex-col gap-1 pt-1">
            @if ($multi)
                <a href="{{ route('store.product', $product->slug) }}" class="rounded bg-brand px-3 py-2 text-center font-medium text-on-brand">{{ __('store.choose_options') }}</a>
            @elseif ($v)
                <button type="button" data-variant-id="{{ $v->id }}" data-price-minor="{{ Pricing::unitPrice($v) }}" @disabled(! $available) class="rounded bg-brand px-3 py-2 font-medium text-on-brand disabled:bg-neutral-300">{{ __('store.quick_add') }}</button>
            @endif
            @include('store.partials.whatsapp-button', [
                'text' => $v ? __('store.ask_text_plain', ['name' => $product->name, 'price' => Money::format(Pricing::unitPrice($v), $settings), 'url' => route('store.product', $product->slug)]) : $product->name,
                'label' => __('store.ask_whatsapp'),
                'class' => 'w-full rounded border border-green-700 px-3 py-1 text-sm text-green-800',
            ])
        </div>
    </div>
</article>
