<script setup>
import { Link } from '@inertiajs/vue3';
import { t } from '../i18n';

defineProps({ tabs: Array, current: String });
</script>

<template>
    <h1 class="mb-3 text-xl font-semibold">{{ t('settings.title') }}</h1>
    <nav class="mb-4 flex gap-2 text-sm">
        <Link v-for="tab in tabs" :key="tab.key" :href="tab.url" :class="['rounded px-3 py-2', tab.key === current ? 'bg-neutral-900 text-white' : 'bg-white shadow']">{{ t('settings.tabs.' + tab.key) }}</Link>
    </nav>
</template>
