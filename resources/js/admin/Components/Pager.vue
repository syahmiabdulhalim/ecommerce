<script setup>
import Icon from '../../Icon.vue';
import { Link } from '@inertiajs/vue3';
import { t } from '../i18n';

// A Laravel length-aware paginator as Inertia serialises it; hidden when everything fits on one page.
const props = defineProps({ page: Object, label: String });
// the first and last links are previous / next: chevrons, named for screen readers
const edge = (i) => (i === 0 ? 'common.previous' : i === props.page.links.length - 1 ? 'common.next' : null);
</script>

<template>
    <nav v-if="page.last_page > 1" class="adm-pager" :aria-label="label">
        <p class="meta tabular-nums">{{ t('common.range', { from: page.from, to: page.to, total: page.total }) }}</p>
        <template v-for="(l, i) in page.links" :key="i">
            <Link v-if="l.url" :href="l.url" :class="{ 'is-active': l.active }" :aria-current="l.active ? 'page' : undefined" :aria-label="edge(i) ? t(edge(i)) : undefined" :title="edge(i) ? t(edge(i)) : undefined"><Icon v-if="edge(i)" :name="i ? 'chevron-right' : 'chevron-left'" /><span v-else v-html="l.label" /></Link>
            <span v-else class="is-off" aria-hidden="true"><Icon v-if="edge(i)" :name="i ? 'chevron-right' : 'chevron-left'" /><span v-else v-html="l.label" /></span>
        </template>
    </nav>
</template>
