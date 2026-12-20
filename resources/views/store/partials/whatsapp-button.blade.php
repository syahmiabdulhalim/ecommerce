{{-- Needs $text and $label; optional $class. Without a shop number: demo shows an inline panel, client mode hides it. --}}
@php $class = $class ?? 'link'; @endphp
@if ($settings->whatsapp_number)
    <a data-ask href="{{ \App\Services\WhatsApp::link($settings->whatsapp_number, $text) }}" class="{{ $class }}" rel="noopener"><x-icon name="chat" />{{ $label }}</a>
@elseif ($store->is_demo)
    <details>
        <summary class="{{ $class }}"><x-icon name="chat" />{{ $label }}</summary>
        <p class="ask-panel">
            {{ __('store.whatsapp_set_number_demo') }}
            <a href="{{ route('admin.home') }}" class="link">{{ __('store.whatsapp_set_number_link') }}</a>
        </p>
    </details>
@endif
