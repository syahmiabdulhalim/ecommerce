@extends('store.layouts.app')
@section('title', __('checkout.placed_title').' '.$order->number.' - '.$store->name)
@php
    $m = fn ($minor) => \App\Support\Money::format($minor, $settings);
    $class = 'rounded bg-green-700 px-4 py-3 text-center font-medium text-white';
@endphp
@section('content')
    <h1 class="text-2xl font-bold">{{ __('checkout.placed_title') }}</h1>
    <p class="mt-1">{{ __('checkout.placed_thanks', ['name' => $order->buyer_name]) }}</p>
    <p class="mt-3 text-lg">{{ __('checkout.placed_number') }}: <strong>{{ $order->number }}</strong></p>

    <section class="mt-4 rounded border border-neutral-200 bg-white p-3" aria-labelledby="items-h">
        <h2 id="items-h" class="font-bold">{{ __('checkout.items') }}</h2>
        <ul class="divide-y divide-neutral-200">
            @foreach ($order->items as $i)
                <li class="flex justify-between gap-3 py-2">
                    <span>{{ $i->product_name }}@if ($i->variant_name && $i->variant_name !== 'Default') ({{ $i->variant_name }})@endif
                        <span class="text-neutral-600">{{ __('checkout.qty_price', ['qty' => $i->qty, 'price' => $m($i->unit_price_minor)]) }}</span></span>
                    <span>{{ $m($i->line_total_minor) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="mt-2 space-y-1 border-t border-neutral-200 pt-2">
            <div class="flex justify-between"><dt>{{ __('checkout.subtotal') }}</dt><dd>{{ $m($order->subtotal_minor) }}</dd></div>
            <div class="flex justify-between"><dt>{{ __('checkout.delivery') }}</dt><dd>{{ $order->shipping_minor === 0 ? __('checkout.free') : $m($order->shipping_minor) }}</dd></div>
            <div class="flex justify-between text-lg font-bold"><dt>{{ __('checkout.total') }}</dt><dd>{{ $m($order->total_minor) }}</dd></div>
        </dl>
    </section>

    <section class="mt-4 rounded border border-amber-300 bg-amber-50 p-3" aria-labelledby="pay-h">
        <h2 id="pay-h" class="font-bold">{{ __('checkout.pay_title') }}</h2>
        <dl class="mt-2 space-y-1">
            <div><dt class="inline text-neutral-600">{{ __('checkout.pay_method') }}:</dt> <dd class="inline">{{ $method['label'] ?? $order->payment_method_key }}</dd></div>
            @if (filled($order->payment?->holder_name))<div><dt class="inline text-neutral-600">{{ __('checkout.pay_holder') }}:</dt> <dd class="inline font-medium">{{ $order->payment->holder_name }}</dd></div>@endif
            @if (filled($order->payment?->account_number))<div><dt class="inline text-neutral-600">{{ __('checkout.pay_number') }}:</dt> <dd class="inline font-medium">{{ $order->payment->account_number }}</dd></div>@endif
            <div><dt class="inline text-neutral-600">{{ __('checkout.pay_amount') }}:</dt> <dd class="inline font-bold">{{ $m($order->total_minor) }}</dd></div>
            <div><dt class="inline text-neutral-600">{{ __('checkout.pay_reference') }}:</dt> <dd class="inline font-bold">{{ $order->payment?->reference }}</dd></div>
        </dl>
        @if (filled($method['instructions'] ?? null))<p class="mt-2 text-sm">{{ $method['instructions'] }}</p>@endif
        <p class="mt-2 text-sm">{{ __('checkout.pay_reference_hint') }}</p>
        <p class="mt-2 font-medium">{{ __('checkout.pay_check_holder') }}</p>
        <p class="text-sm">{{ __('checkout.pay_never') }}</p>
    </section>

    <div class="mt-4 space-y-3">
        @if ($settings->whatsapp_number)
            <a href="{{ \App\Services\WhatsApp::link($settings->whatsapp_number, $whatsappText) }}" class="block {{ $class }}" rel="noopener">{{ __('checkout.send_whatsapp') }}</a>
        @elseif ($demoWhatsappUrl)
            <details class="rounded border border-green-700 p-2" @if ($errors->any()) open @endif>
                <summary class="cursor-pointer {{ $class }}">{{ __('checkout.send_whatsapp') }}</summary>
                <form method="post" action="{{ $demoWhatsappUrl }}" class="mt-3 space-y-2">
                    @csrf
                    <label for="wa-number" class="block font-medium">{{ __('checkout.demo_whatsapp_prompt') }}</label>
                    <input id="wa-number" name="whatsapp_number" type="tel" inputmode="tel" autocomplete="tel" required value="{{ old('whatsapp_number') }}" class="w-full rounded border border-neutral-300 px-3 py-2" aria-describedby="wa-err">
                    @error('whatsapp_number')<p id="wa-err" class="text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                    <button class="{{ $class }} w-full">{{ __('checkout.demo_whatsapp_submit') }}</button>
                </form>
            </details>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('store.track'))
            <a href="{{ route('store.track') }}" class="block text-center underline">{{ __('checkout.track_order') }}</a>
        @endif
    </div>
@endsection
