<script setup>
import Icon from '../../../Icon.vue';
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import RowActions from '../../Components/RowActions.vue';
import Pager from '../../Components/Pager.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { t } from '../../i18n';

const props = defineProps({ orders: Object, filters: Object, statuses: Object, urls: Object });
const filter = reactive({ q: props.filters.q ?? '', status: props.filters.status ?? '' });
const clear = () => { Object.assign(filter, { q: '', status: '' }); apply(); };
const apply = () => router.get(props.urls.index, { q: filter.q || undefined, status: filter.status || undefined }, { preserveState: true });
</script>

<template>
    <h1 class="mb-8">{{ t('orders.title') }}</h1>
    <form class="adm-filters" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('orders.search_placeholder')" :aria-label="t('common.search')" class="input" />
        <select v-model="filter.status" class="input sm:w-52" :aria-label="t('common.status')" @change="apply">
            <option value="">{{ t('common.all') }}</option>
            <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
        </select>
        <button class="btn btn-2 icon-btn" :aria-label="t('common.search')" :title="t('common.search')"><Icon name="search" /></button>
    </form>
    <EmptyState v-if="!orders.data.length && (filters.q || filters.status)" icon="search" :title="t('orders.empty_filtered')" :hint="t('common.filtered_hint')" :label="t('common.clear_filters')" @action="clear" />
    <EmptyState v-else-if="!orders.data.length" icon="receipt" :title="t('orders.empty')" :hint="t('orders.empty_hint')" />
    <table v-else class="adm-table">
        <thead><tr><th>#</th><th>{{ t('orders.buyer') }}</th><th>{{ t('common.status') }}</th><th class="num">{{ t('orders.total') }}</th><th>{{ t('orders.placed') }}</th><th class="num">{{ t('common.actions') }}</th></tr></thead>
        <tbody>
            <tr v-for="o in orders.data" :key="o.id">
                <td><Link :href="o.url" class="font-medium underline underline-offset-4">{{ o.number }}</Link></td>
                <td :data-label="t('orders.buyer')"><span>{{ o.buyer_name }}<br /><span class="text-muted">{{ o.buyer_phone }}</span></span></td>
                <td :data-label="t('common.status')" :class="{ 'font-medium': o.status === 'pending_payment' }">{{ statuses[o.status] }}</td>
                <td :data-label="t('orders.total')" class="num">{{ o.total }}</td>
                <td :data-label="t('orders.placed')" class="whitespace-nowrap text-muted">{{ o.created_at }}</td>
                <td class="adm-actions-cell"><RowActions :name="o.number" :view="o.url" /></td>
            </tr>
        </tbody>
    </table>
    <Pager :page="orders" :label="t('common.pages')" />
</template>
