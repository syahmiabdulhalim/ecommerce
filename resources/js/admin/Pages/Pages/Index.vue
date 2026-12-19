<script setup>
import { Link } from '@inertiajs/vue3';
import { t } from '../../i18n';

defineProps({ pages: Array });
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ t('pages.title') }}</h1>
    <ul class="divide-y rounded bg-white text-sm shadow">
        <li v-for="p in pages" :key="p.key" class="flex items-center justify-between p-3">
            <Link :href="p.editUrl" class="underline">{{ t('pages.names.' + p.key) }}</Link>
            <span v-if="!p.filled" class="rounded bg-amber-100 px-2 py-0.5 text-xs text-amber-900">{{ t('pages.empty') }}</span>
        </li>
    </ul>
</template>
