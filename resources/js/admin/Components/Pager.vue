<script setup>
import { Link } from '@inertiajs/vue3';
import { t } from '../i18n';

// A Laravel length-aware paginator as Inertia serialises it; hidden when everything fits on one page.
defineProps({ page: Object, label: String });
</script>

<template>
    <nav v-if="page.last_page > 1" class="adm-pager" :aria-label="label">
        <p class="meta tabular-nums">{{ t('common.range', { from: page.from, to: page.to, total: page.total }) }}</p>
        <template v-for="(l, i) in page.links" :key="i">
            <Link v-if="l.url" :href="l.url" :class="{ 'is-active': l.active }" :aria-current="l.active ? 'page' : undefined"><span v-html="l.label" /></Link>
            <span v-else class="is-off" aria-hidden="true" v-html="l.label" />
        </template>
    </nav>
</template>
