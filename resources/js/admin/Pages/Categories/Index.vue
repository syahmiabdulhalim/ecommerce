<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { t } from '../../i18n';

defineProps({ categories: Array, urls: Object });
const page = usePage();
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('categories.title') }}</h1>
        <Link v-if="page.props.can['manage-catalog']" :href="urls.create" class="btn">{{ t('categories.add') }}</Link>
    </div>
    <p v-if="!categories.length" class="meta">{{ t('categories.empty') }}</p>
    <ul v-else class="rows max-w-3xl">
        <li v-for="c in categories" :key="c.id" class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <span><Link :href="c.editUrl" class="font-medium underline underline-offset-4">{{ c.name }}</Link><span v-if="c.parent" class="text-muted"> · {{ c.parent }}</span></span>
            <span class="text-sm tabular-nums text-muted">{{ t('categories.products', { count: c.products }) }} · #{{ c.sort }}</span>
        </li>
    </ul>
</template>
