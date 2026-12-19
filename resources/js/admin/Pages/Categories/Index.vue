<script setup>
import Icon from '../../../Icon.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import RowActions from '../../Components/RowActions.vue';
import { askDelete } from '../../confirm';
import EmptyState from '../../Components/EmptyState.vue';
import { t } from '../../i18n';

defineProps({ categories: Array, urls: Object });
const page = usePage();
const canEdit = page.props.can['manage-catalog'];
const destroy = (c) => askDelete(() => router.delete(c.destroyUrl, { preserveScroll: true }));
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('categories.title') }}</h1>
        <Link v-if="page.props.can['manage-catalog']" :href="urls.create" class="btn"><Icon name="plus" />{{ t('categories.add') }}</Link>
    </div>
    <EmptyState v-if="!categories.length" class="max-w-3xl" icon="tag" :title="t('categories.empty')" :hint="t('categories.empty_hint')" :label="canEdit ? t('categories.add') : ''" :href="urls.create" />
    <ul v-else class="rows max-w-3xl">
        <li v-for="c in categories" :key="c.id" class="adm-row">
            <span class="adm-row__main"><span><Link :href="c.editUrl" class="font-medium underline underline-offset-4">{{ c.name }}</Link><span v-if="c.parent" class="text-muted"> · {{ c.parent }}</span></span>
            <span class="text-sm tabular-nums text-muted">{{ t('categories.products', { count: c.products }) }} · #{{ c.sort }}</span></span>
            <RowActions :name="c.name" :view="c.viewUrl" :edit="canEdit ? c.editUrl : null" :on-delete="canEdit ? () => destroy(c) : undefined" />
        </li>
    </ul>
</template>
