{{-- The shop's empty state (admin twin: Components/EmptyState.vue). $title, $hint; optional $icon, $action_url/$action_label --}}
<div class="empty">
    <span class="empty__icon"><x-icon :name="$icon ?? 'search'" /></span>
    <p class="empty__title {{ $title_class ?? '' }}">{{ $title }}</p>
    <p class="lead text-muted">{{ $hint }}</p>
    <div class="empty__actions">
        @isset($action_url)<a href="{{ $action_url }}" class="btn">{{ $action_label }}</a>@endisset
        @include('store.partials.whatsapp-button', ['text' => __('store.shop_question_text', ['shop' => $store->name]), 'label' => __('store.ask_whatsapp')])
    </div>
</div>
