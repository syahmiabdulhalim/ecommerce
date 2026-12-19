@if ($settings->whatsapp_number || $store->is_demo)
    <div class="float-ask">
        @include('store.partials.whatsapp-button', ['text' => __('store.shop_question_text', ['shop' => $store->name]), 'label' => __('store.ask_whatsapp'), 'class' => 'link-float'])
    </div>
@endif
