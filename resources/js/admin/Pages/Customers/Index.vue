<script setup>
import Icon from '../../../Icon.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import RowActions from '../../Components/RowActions.vue';
import Pager from '../../Components/Pager.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { t } from '../../i18n';

const props = defineProps({ customers: Object, filters: Object, urls: Object });
const page = usePage();
const filter = reactive({ q: props.filters.q ?? '' });
const apply = () => router.get(props.urls.index, { q: filter.q || undefined }, { preserveState: true });
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('customers.title') }}</h1>
        <a v-if="page.props.can.export" :href="urls.export" class="link"><Icon name="download" />{{ t('customers.export') }}</a>
    </div>
    <form class="adm-filters" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('customers.search_placeholder')" :aria-label="t('common.search')" class="input" />
        <button class="btn btn-2 icon-btn" :aria-label="t('common.search')" :title="t('common.search')"><Icon name="search" /></button>
    </form>
    <EmptyState v-if="!customers.data.length && filters.q" icon="search" :title="t('customers.empty_filtered')" :hint="t('common.filtered_hint')" :label="t('common.clear_filters')" @action="filter.q = ''; apply()" />
    <EmptyState v-else-if="!customers.data.length" icon="users" :title="t('customers.empty')" :hint="t('customers.empty_hint')" />
    <table v-else class="adm-table">
        <thead><tr><th>{{ t('common.name') }}</th><th>{{ t('customers.phone') }}</th><th class="num">{{ t('customers.orders') }}</th><th class="num">{{ t('customers.total') }}</th><th class="num">{{ t('common.actions') }}</th></tr></thead>
        <tbody>
            <tr v-for="c in customers.data" :key="c.phone">
                <td class="font-medium">{{ c.name }}</td>
                <td :data-label="t('customers.phone')">{{ c.phone }}</td>
                <td :data-label="t('customers.orders')" class="num"><Link :href="c.ordersUrl" class="underline underline-offset-4">{{ c.orders }}</Link></td>
                <td :data-label="t('customers.total')" class="num">{{ c.total }}</td>
                <td class="adm-actions-cell"><RowActions :name="c.name" :view="c.ordersUrl" :view-label="t('common.view_orders')" /></td>
            </tr>
        </tbody>
    </table>
    <Pager :page="customers" :label="t('common.pages')" />
</template>
