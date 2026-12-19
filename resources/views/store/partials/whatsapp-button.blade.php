{{-- Needs $text and $label; optional $class. Without a shop number: demo shows an inline panel, client mode hides it. --}}
@php $class = $class ?? 'rounded border border-green-700 px-3 py-2 text-green-800'; @endphp
@if ($settings->whatsapp_number)
    <a data-ask href="{{ \App\Services\WhatsApp::link($settings->whatsapp_number, $text) }}" class="inline-block text-center {{ $class }}" rel="noopener">{{ $label }}</a>
@elseif ($store->is_demo)
    <details class="inline-block">
        <summary class="cursor-pointer text-center {{ $class }}">{{ $label }}</summary>
        <p class="mt-2 max-w-xs rounded bg-amber-50 p-3 text-sm text-neutral-800">
            {{ __('store.whatsapp_set_number_demo') }}
            <a href="{{ route('admin.home') }}" class="font-medium underline">{{ __('store.whatsapp_set_number_link') }}</a>
        </p>
    </details>
@endif
