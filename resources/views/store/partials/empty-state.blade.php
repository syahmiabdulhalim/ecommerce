{{-- $title, $hint; optional $actions slot content via $action_url/$action_label --}}
<div class="rounded border border-dashed border-neutral-300 bg-white p-6 text-center">
    <p class="text-lg font-semibold">{{ $title }}</p>
    <p class="mt-1 text-neutral-600">{{ $hint }}</p>
    <div class="mt-4 flex flex-wrap items-center justify-center gap-3">
        @isset($action_url)<a href="{{ $action_url }}" class="rounded bg-brand px-4 py-2 font-medium text-on-brand">{{ $action_label }}</a>@endisset
        @include('store.partials.whatsapp-button', ['text' => __('store.shop_question_text', ['shop' => $store->name]), 'label' => __('store.ask_whatsapp')])
    </div>
</div>
