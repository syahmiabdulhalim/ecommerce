<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { t } from '../../i18n';

defineProps({ categories: Array, urls: Object });
const page = usePage();
</script>

<template>
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold">{{ t('categories.title') }}</h1>
        <Link v-if="page.props.can['manage-catalog']" :href="urls.create" class="rounded bg-neutral-900 px-3 py-2 text-sm text-white">{{ t('categories.add') }}</Link>
    </div>
    <p v-if="!categories.length" class="rounded bg-white p-4 text-neutral-500 shadow">{{ t('categories.empty') }}</p>
    <ul v-else class="divide-y rounded bg-white text-sm shadow">
        <li v-for="c in categories" :key="c.id" class="flex items-center justify-between gap-2 p-3">
            <span><Link :href="c.editUrl" class="underline">{{ c.name }}</Link><span v-if="c.parent" class="text-neutral-500"> · {{ c.parent }}</span></span>
            <span class="text-neutral-500">{{ t('categories.products', { count: c.products }) }} · #{{ c.sort }}</span>
        </li>
    </ul>
</template>
