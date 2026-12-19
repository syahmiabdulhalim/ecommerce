<script setup>
// The one empty state (the shop's Blade twin: store/partials/empty-state): icon, title, hint, at most one action.
// `href` makes the action a link (Add product); without it the action emits `action` (Clear filters).
import Icon from '../../Icon.vue';
import { Link } from '@inertiajs/vue3';

defineProps({ icon: { type: String, default: 'package' }, title: String, hint: String, label: String, href: String, compact: Boolean });
defineEmits(['action']);
</script>

<template>
    <div class="empty" :class="compact ? 'empty--compact' : 'empty--sheet'">
        <span class="empty__icon"><Icon :name="icon" /></span>
        <p class="empty__title">{{ title }}</p>
        <p v-if="hint" class="empty__hint">{{ hint }}</p>
        <div v-if="label" class="empty__actions">
            <Link v-if="href" :href="href" class="btn"><Icon name="plus" />{{ label }}</Link>
            <button v-else type="button" class="btn btn-2" @click="$emit('action')"><Icon name="close" />{{ label }}</button>
        </div>
    </div>
</template>
