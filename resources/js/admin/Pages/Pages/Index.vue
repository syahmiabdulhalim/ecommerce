<script setup>
import { Link } from '@inertiajs/vue3';
import { t } from '../../i18n';

defineProps({ pages: Array });
</script>

<template>
    <h1 class="mb-8">{{ t('pages.title') }}</h1>
    <ul class="rows max-w-3xl">
        <li v-for="p in pages" :key="p.key" class="flex items-center justify-between gap-4">
            <Link :href="p.editUrl" class="font-medium underline underline-offset-4">{{ t('pages.names.' + p.key) }}</Link>
            <span v-if="!p.filled" class="tag-out text-xs">{{ t('pages.empty') }}</span>
        </li>
    </ul>
</template>
