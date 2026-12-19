@extends('store.layouts.app')
@section('title', __('checkout.placed_title').' '.$order->number.' - '.$store->name)
@php
    $m = fn ($minor) => \App\Support\Money::format($minor, $settings);
    $class = 'btn btn-wide';
@endphp
@section('content')
    <div class="wrap page">
    <div class="page-head">
        <h1>{{ __('checkout.placed_title') }}</h1>
        <p class="lead">{{ __('checkout.placed_thanks', ['name' => $order->buyer_name]) }}</p>
        <p><span class="label">{{ __('checkout.placed_number') }}:</span> <strong class="order-number block">{{ $order->number }}</strong></p>
    </div>
    <div class="two-col">
    <div class="grid gap-10">

    <section aria-labelledby="items-h">
        <h2 id="items-h" class="text-2xl">{{ __('checkout.items') }}</h2>
        <ul class="line-items mt-4">
            @foreach ($order->items as $i)
                <li class="justify-between">
                    <span>{{ $i->product_name }}@if ($i->variant_name && $i->variant_name !== 'Default') ({{ $i->variant_name }})@endif
                        <span class="meta block">{{ __('checkout.qty_price', ['qty' => $i->qty, 'price' => $m($i->unit_price_minor)]) }}</span></span>
                    <span>{{ $m($i->line_total_minor) }}</span>
                </li>
            @endforeach
        </ul>
        <dl class="sum mt-2">
            <div><dt>{{ __('checkout.subtotal') }}</dt><dd>{{ $m($order->subtotal_minor) }}</dd></div>
            <div><dt>{{ __('checkout.delivery') }}</dt><dd>{{ $order->shipping_minor === 0 ? __('checkout.free') : $m($order->shipping_minor) }}</dd></div>
            <div class="sum__total"><dt>{{ __('checkout.total') }}</dt><dd>{{ $m($order->total_minor) }}</dd></div>
        </dl>
    </section>

    <div class="grid gap-4">
        @if ($settings->whatsapp_number)
            <a href="{{ \App\Services\WhatsApp::link($settings->whatsapp_number, $whatsappText) }}" class="block {{ $class }}" rel="noopener"><x-icon name="chat" />{{ __('checkout.send_whatsapp') }}</a>
        @elseif ($demoWhatsappUrl)
            <details @if ($errors->any()) open @endif>
                <summary class="{{ $class }}"><x-icon name="chat" />{{ __('checkout.send_whatsapp') }}</summary>
                <form method="post" action="{{ $demoWhatsappUrl }}" class="mt-4 grid gap-3">
                    @csrf
                    <label for="wa-number" class="field-label">{{ __('checkout.demo_whatsapp_prompt') }}</label>
                    <input id="wa-number" name="whatsapp_number" type="tel" inputmode="tel" autocomplete="tel" required value="{{ old('whatsapp_number') }}" class="input" aria-describedby="wa-err">
                    @error('whatsapp_number')<p id="wa-err" class="error" role="alert">{{ $message }}</p>@enderror
                    <button class="{{ $class }}">{{ __('checkout.demo_whatsapp_submit') }}</button>
                </form>
            </details>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('store.track'))
            <a href="{{ route('store.track') }}" class="link">{{ __('checkout.track_order') }}</a>
        @endif
    </div>
    </div>
    <section class="well grid gap-3" aria-labelledby="pay-h">
        <h2 id="pay-h" class="text-2xl">{{ __('checkout.pay_title') }}</h2>
        <dl class="grid gap-1">
            <div><dt class="inline label">{{ __('checkout.pay_method') }}:</dt> <dd class="inline">{{ $method['label'] ?? $order->payment_method_key }}</dd></div>
            @if (filled($order->payment?->holder_name))<div><dt class="inline label">{{ __('checkout.pay_holder') }}:</dt> <dd class="inline font-medium">{{ $order->payment->holder_name }}</dd></div>@endif
            @if (filled($order->payment?->account_number))<div><dt class="inline label">{{ __('checkout.pay_number') }}:</dt> <dd class="inline font-medium">{{ $order->payment->account_number }}</dd></div>@endif
            <div><dt class="inline label">{{ __('checkout.pay_amount') }}:</dt> <dd class="inline font-bold">{{ $m($order->total_minor) }}</dd></div>
            <div><dt class="inline label">{{ __('checkout.pay_reference') }}:</dt> <dd class="inline font-bold">{{ $order->payment?->reference }}</dd></div>
        </dl>
        @if (filled($method['instructions'] ?? null))<p class="meta">{{ $method['instructions'] }}</p>@endif
        <p class="meta">{{ __('checkout.pay_reference_hint') }}</p>
        <p class="font-medium">{{ __('checkout.pay_check_holder') }}</p>
        <p class="meta">{{ __('checkout.pay_never') }}</p>
    </section>
    </div>

    </div>
@endsection
