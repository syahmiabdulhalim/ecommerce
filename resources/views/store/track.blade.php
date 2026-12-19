@extends('store.layouts.app')
@section('title', __('orders.track_title').' - '.$store->name)
@section('content')
    <h1 class="text-2xl font-bold">{{ __('orders.track_title') }}</h1>
    <p class="mt-1 text-neutral-600">{{ __('orders.track_intro') }}</p>
    <form method="post" action="{{ route('store.track.check') }}" class="mt-3 space-y-3">
        @csrf
        <div>
            <label for="t-number" class="block font-medium">{{ __('orders.track_number') }}</label>
            <input id="t-number" name="number" value="{{ old('number') }}" required maxlength="20" class="w-full rounded border border-neutral-300 px-3 py-2">
            @error('number')<p class="text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="t-phone" class="block font-medium">{{ __('orders.track_phone') }}</label>
            <input id="t-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('phone') }}" required maxlength="30" class="w-full rounded border border-neutral-300 px-3 py-2">
            @error('phone')<p class="text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
        </div>
        <button class="w-full rounded bg-brand px-4 py-2 font-medium text-on-brand">{{ __('orders.track_submit') }}</button>
    </form>

    @if ($searched && ! $order)
        <p class="mt-4 rounded border border-amber-300 bg-amber-50 p-3" role="alert">{{ __('orders.track_not_found') }}</p>
    @elseif ($order)
        <section class="mt-4 rounded border border-neutral-200 bg-white p-3" aria-live="polite">
            <p>{{ __('orders.track_status') }}: <strong>{{ __('orders.status.'.$order->status) }}</strong></p>
            @if (filled($order->shipping_snapshot['eta_text'] ?? null))<p>{{ __('orders.track_eta') }}: {{ $order->shipping_snapshot['eta_text'] }}</p>@endif
            @if ($order->tracking_number)<p>{{ __('orders.track_tracking') }}: {{ $order->tracking_company }} {{ $order->tracking_number }}</p>@endif
            <h2 class="mt-3 font-bold">{{ __('orders.track_items') }}</h2>
            <ul class="list-disc pl-5">
                @foreach ($order->items as $i)<li>{{ $i->product_name }}@if ($i->variant_name && $i->variant_name !== 'Default') ({{ $i->variant_name }})@endif x {{ $i->qty }}</li>@endforeach
            </ul>
        </section>
    @endif
@endsection
