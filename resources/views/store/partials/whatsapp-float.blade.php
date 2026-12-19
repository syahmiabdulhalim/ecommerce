@if ($settings->whatsapp_number || $store->is_demo)
    <div class="fixed bottom-4 right-4 z-10">
        @include('store.partials.whatsapp-button', ['text' => __('store.shop_question_text', ['shop' => $store->name]), 'label' => __('store.ask_whatsapp'), 'class' => 'rounded-full bg-green-700 px-4 py-3 font-medium text-white shadow-lg'])
    </div>
@endif
