<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { t } from '../../i18n';

const props = defineProps({ customers: Object, filters: Object, urls: Object });
const page = usePage();
const filter = reactive({ q: props.filters.q ?? '' });
const apply = () => router.get(props.urls.index, { q: filter.q || undefined }, { preserveState: true });
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('customers.title') }}</h1>
        <a v-if="page.props.can.export" :href="urls.export" class="link">{{ t('customers.export') }}</a>
    </div>
    <form class="adm-filters" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('customers.search_placeholder')" :aria-label="t('common.search')" class="input" />
        <button class="btn btn-2">{{ t('common.search') }}</button>
    </form>
    <p v-if="!customers.data.length" class="meta">{{ filters.q ? t('customers.empty_filtered') : t('customers.empty') }}</p>
    <table v-else class="adm-table">
        <thead><tr><th>{{ t('common.name') }}</th><th>{{ t('customers.phone') }}</th><th class="num">{{ t('customers.orders') }}</th><th class="num">{{ t('customers.total') }}</th></tr></thead>
        <tbody>
            <tr v-for="c in customers.data" :key="c.phone">
                <td class="font-medium">{{ c.name }}</td>
                <td :data-label="t('customers.phone')">{{ c.phone }}</td>
                <td :data-label="t('customers.orders')" class="num"><Link :href="c.ordersUrl" class="underline underline-offset-4">{{ c.orders }}</Link></td>
                <td :data-label="t('customers.total')" class="num">{{ c.total }}</td>
            </tr>
        </tbody>
    </table>
    <nav v-if="customers.last_page > 1" class="adm-pager">
        <template v-for="(l, i) in customers.links" :key="i">
            <Link v-if="l.url" :href="l.url" :class="{ 'is-active': l.active }" v-html="l.label" />
        </template>
    </nav>
</template>
