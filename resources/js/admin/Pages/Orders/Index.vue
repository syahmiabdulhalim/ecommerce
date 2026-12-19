<script setup>
import { Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import { t } from '../../i18n';

const props = defineProps({ orders: Object, filters: Object, statuses: Object, urls: Object });
const filter = reactive({ q: props.filters.q ?? '', status: props.filters.status ?? '' });
const apply = () => router.get(props.urls.index, { q: filter.q || undefined, status: filter.status || undefined }, { preserveState: true });
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ t('orders.title') }}</h1>
    <form class="mb-4 flex flex-wrap items-end gap-2 text-sm" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('orders.search_placeholder')" class="rounded border px-3 py-2" />
        <select v-model="filter.status" class="rounded border px-3 py-2" @change="apply">
            <option value="">{{ t('common.all') }}</option>
            <option v-for="(label, key) in statuses" :key="key" :value="key">{{ label }}</option>
        </select>
        <button class="rounded border px-3 py-2">{{ t('common.search') }}</button>
    </form>
    <p v-if="!orders.data.length" class="rounded bg-white p-4 text-neutral-500 shadow">{{ filters.q || filters.status ? t('orders.empty_filtered') : t('orders.empty') }}</p>
    <div v-else class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="border-b text-neutral-500"><tr><th class="p-2">#</th><th class="p-2">{{ t('orders.buyer') }}</th><th class="p-2">{{ t('common.status') }}</th><th class="p-2">{{ t('orders.total') }}</th><th class="p-2">{{ t('orders.placed') }}</th></tr></thead>
            <tbody class="divide-y">
                <tr v-for="o in orders.data" :key="o.id">
                    <td class="p-2"><Link :href="o.url" class="underline">{{ o.number }}</Link></td>
                    <td class="p-2">{{ o.buyer_name }}<br /><span class="text-neutral-500">{{ o.buyer_phone }}</span></td>
                    <td class="p-2">{{ statuses[o.status] }}</td>
                    <td class="p-2">{{ o.total }}</td>
                    <td class="p-2">{{ o.created_at }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <nav v-if="orders.last_page > 1" class="mt-4 flex flex-wrap gap-1 text-sm">
        <template v-for="(l, i) in orders.links" :key="i">
            <Link v-if="l.url" :href="l.url" class="rounded border px-3 py-1" :class="{ 'bg-neutral-900 text-white': l.active }" v-html="l.label" />
        </template>
    </nav>
</template>
