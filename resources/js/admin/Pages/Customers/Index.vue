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
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold">{{ t('customers.title') }}</h1>
        <a v-if="page.props.can.export" :href="urls.export" class="rounded border px-3 py-2 text-sm">{{ t('customers.export') }}</a>
    </div>
    <form class="mb-4 flex gap-2 text-sm" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('customers.search_placeholder')" class="rounded border px-3 py-2" />
        <button class="rounded border px-3 py-2">{{ t('common.search') }}</button>
    </form>
    <p v-if="!customers.data.length" class="rounded bg-white p-4 text-neutral-500 shadow">{{ filters.q ? t('customers.empty_filtered') : t('customers.empty') }}</p>
    <div v-else class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="border-b text-neutral-500"><tr><th class="p-2">{{ t('common.name') }}</th><th class="p-2">{{ t('customers.phone') }}</th><th class="p-2">{{ t('customers.orders') }}</th><th class="p-2">{{ t('customers.total') }}</th></tr></thead>
            <tbody class="divide-y">
                <tr v-for="c in customers.data" :key="c.phone">
                    <td class="p-2">{{ c.name }}</td>
                    <td class="p-2">{{ c.phone }}</td>
                    <td class="p-2"><Link :href="c.ordersUrl" class="underline">{{ c.orders }}</Link></td>
                    <td class="p-2">{{ c.total }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <nav v-if="customers.last_page > 1" class="mt-4 flex flex-wrap gap-1 text-sm">
        <template v-for="(l, i) in customers.links" :key="i">
            <Link v-if="l.url" :href="l.url" class="rounded border px-3 py-1" :class="{ 'bg-neutral-900 text-white': l.active }" v-html="l.label" />
        </template>
    </nav>
</template>
