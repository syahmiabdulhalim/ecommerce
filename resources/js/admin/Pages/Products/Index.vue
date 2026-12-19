<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { t } from '../../i18n';

const props = defineProps({ products: Object, filters: Object, urls: Object });
const page = usePage();
const filter = reactive({ q: props.filters.q ?? '', status: props.filters.status ?? '', low: props.filters.low });
const loading = ref(false);

const apply = () => router.get(props.urls.index, { ...filter, low: filter.low ? 1 : undefined }, {
    preserveState: true,
    onStart: () => (loading.value = true),
    onSuccess: () => Object.keys(edited).forEach((k) => delete edited[k]),
    onFinish: () => (loading.value = false),
});

// Edited stock per variant id; only changed rows are sent.
const stock = useForm({ stock: [] });
const edited = reactive({});
// stock_loaded always mirrors the stock currently displayed; edits for rows no longer shown are dropped.
const loaded = computed(() => Object.fromEntries(props.products.data.flatMap((p) => p.variants.map((v) => [v.id, v.stock]))));
// Edits are cleared on a successful save or filter navigation only, so a 422 keeps them (and the Save button).
const sent = ref([]);
const rowError = (id) => {
    const i = sent.value.indexOf(Number(id));
    return i < 0 ? null : stock.errors[`stock.${i}.stock`] || stock.errors[`stock.${i}.variant_id`] || stock.errors[`stock.${i}.stock_loaded`];
};
const saveStock = () => {
    stock.stock = Object.entries(edited).filter(([id]) => id in loaded.value)
        .map(([variant_id, s]) => ({ variant_id: Number(variant_id), stock: Number(s), stock_loaded: loaded.value[variant_id] }));
    sent.value = stock.stock.map((r) => r.variant_id);
    stock.patch(props.urls.stock, { preserveScroll: true, onSuccess: () => Object.keys(edited).forEach((k) => delete edited[k]) });
};
</script>

<template>
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold">{{ t('products.title') }}</h1>
        <Link v-if="page.props.can['manage-catalog']" :href="urls.create" class="rounded bg-neutral-900 px-3 py-2 text-sm text-white">{{ t('products.add') }}</Link>
    </div>

    <form class="mb-4 flex flex-wrap items-end gap-2 text-sm" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('products.search_placeholder')" class="rounded border px-3 py-2" />
        <select v-model="filter.status" class="rounded border px-3 py-2" @change="apply">
            <option value="">{{ t('common.all') }}</option>
            <option v-for="s in ['active', 'draft', 'archived']" :key="s" :value="s">{{ t('products.status_' + s) }}</option>
        </select>
        <label class="flex items-center gap-1"><input v-model="filter.low" type="checkbox" @change="apply" /> {{ t('products.low_stock_only') }}</label>
        <button class="rounded border px-3 py-2">{{ t('common.search') }}</button>
    </form>

    <p v-if="loading" class="text-neutral-500">{{ t('common.loading') }}</p>
    <p v-else-if="!products.data.length" class="rounded bg-white p-4 text-neutral-500 shadow">{{ filters.q || filters.status || filters.low ? t('products.empty_filtered') : t('products.empty') }}</p>
    <div v-else class="overflow-x-auto rounded bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="border-b text-neutral-500"><tr><th class="p-2"></th><th class="p-2">{{ t('common.name') }}</th><th class="p-2">{{ t('common.status') }}</th><th class="p-2">{{ t('common.price') }}</th><th class="p-2">{{ t('common.stock') }}</th></tr></thead>
            <tbody class="divide-y">
                <tr v-for="p in products.data" :key="p.id">
                    <td class="p-2"><img v-if="p.image" :src="p.image" alt="" class="h-10 w-10 rounded object-cover" /></td>
                    <td class="p-2"><Link :href="p.editUrl" class="underline">{{ p.name }}</Link></td>
                    <td class="p-2">{{ t('products.status_' + p.status) }}</td>
                    <td class="p-2">{{ p.price }}</td>
                    <td class="p-2">
                        <div v-for="v in p.variants" :key="v.id" class="flex items-center gap-2 py-0.5">
                            <span class="w-28 truncate">{{ v.name }}</span>
                            <input v-if="page.props.can['manage-catalog']" type="number" min="0" :value="v.stock" class="w-20 rounded border px-2 py-1" :aria-label="v.name" @input="edited[v.id] = $event.target.value" />
                            <span v-else>{{ v.stock }}</span>
                            <span v-if="rowError(v.id)" class="text-xs text-red-700">{{ rowError(v.id) }}</span>
                            <span v-if="v.low" class="rounded bg-amber-100 px-1 text-xs text-amber-800">{{ t('products.low') }}</span>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <p v-if="stock.errors.stock" class="mt-2 text-sm text-red-700">{{ stock.errors.stock }}</p>
    <button v-if="Object.keys(edited).length" class="mt-3 rounded bg-neutral-900 px-3 py-2 text-sm text-white disabled:opacity-50" :disabled="stock.processing" @click="saveStock">{{ stock.processing ? t('common.saving') : t('products.save_stock') }}</button>

    <nav v-if="products.last_page > 1" class="mt-4 flex gap-1 text-sm">
        <Link v-for="l in products.links" :key="l.label" :href="l.url ?? ''" :class="['rounded border px-2 py-1', l.active && 'bg-neutral-900 text-white', !l.url && 'pointer-events-none opacity-40']"><span v-html="l.label" /></Link>
    </nav>
</template>
