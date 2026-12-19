<script setup>
import { Link } from '@inertiajs/vue3';
import { t } from '../i18n';

defineProps({ tabs: Array, current: String });
</script>

<template>
    <h1 class="mb-6">{{ t('settings.title') }}</h1>
    <nav class="adm-tabs">
        <Link v-for="tab in tabs" :key="tab.key" :href="tab.url" :aria-current="tab.key === current ? 'page' : undefined">{{ t('settings.tabs.' + tab.key) }}</Link>
    </nav>
</template>
