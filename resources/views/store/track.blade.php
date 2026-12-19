@extends('store.layouts.app')
@section('title', __('orders.track_title').' - '.$store->name)
@section('content')
    <div class="wrap page">
    <div class="product">
    <div class="product__media">
    <h1>{{ __('orders.track_title') }}</h1>
    <p class="lead text-muted mt-6">{{ __('orders.track_intro') }}</p>
    </div>
    <div class="product__info">
    <form method="post" action="{{ route('store.track.check') }}" class="grid gap-5">
        @csrf
        @include('store.partials.error-summary', ['fields' => ['number' => 't-number', 'phone' => 't-phone']])
        <div>
            <label for="t-number" class="field-label">{{ __('orders.track_number') }}</label>
            <input id="t-number" name="number" @error('number') aria-invalid="true" @enderror value="{{ old('number') }}" required maxlength="20" class="input">
            @error('number')<p class="error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="t-phone" class="field-label">{{ __('orders.track_phone') }}</label>
            <input id="t-phone" name="phone" @error('phone') aria-invalid="true" @enderror type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" required maxlength="30" class="input">
            @error('phone')<p class="error" role="alert">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-wide" data-busy-label="{{ __('orders.track_checking') }}">{{ __('orders.track_submit') }}</button>
    </form>

    @if ($searched && ! $order)
        <p class="notice flex items-center gap-2" role="alert"><x-icon name="search" />{{ __('orders.track_not_found') }}</p>
    @elseif ($order)
        <section class="well grid gap-2" aria-live="polite">
            <p>{{ __('orders.track_status') }}: <strong>{{ __('orders.status.'.$order->status) }}</strong></p>
            @if (filled($order->shipping_snapshot['eta_text'] ?? null))<p>{{ __('orders.track_eta') }}: {{ $order->shipping_snapshot['eta_text'] }}</p>@endif
            @if ($order->tracking_number)<p>{{ __('orders.track_tracking') }}: {{ $order->tracking_company }} {{ $order->tracking_number }}</p>@endif
            <h2 class="mt-4 text-2xl">{{ __('orders.track_items') }}</h2>
            <ul class="rows">
                @foreach ($order->items as $i)<li>{{ $i->product_name }}@if ($i->variant_name && $i->variant_name !== 'Default') ({{ $i->variant_name }})@endif x {{ $i->qty }}</li>@endforeach
            </ul>
        </section>
    @endif
    </div>
    </div>
    </div>
@endsection
