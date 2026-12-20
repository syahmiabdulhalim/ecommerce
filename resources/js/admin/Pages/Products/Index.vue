<script setup>
import Icon from '../../../Icon.vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { askDelete } from '../../confirm';
import RowActions from '../../Components/RowActions.vue';
import Pager from '../../Components/Pager.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { t } from '../../i18n';

const props = defineProps({ products: Object, filters: Object, urls: Object });
const page = usePage();
const filter = reactive({ q: props.filters.q ?? '', status: props.filters.status ?? '', low: props.filters.low });
const loading = ref(false);
const canEdit = page.props.can['manage-catalog'];
// A lone "Default" variant is the product itself: no name to show.
const single = (p) => p.variants.length === 1 && p.variants[0].name === 'Default';
const categoryLine = (c) => c.slice(0, 2).join(', ') + (c.length > 2 ? ' ' + t('products.more_categories', { n: c.length - 2 }) : '');
const destroy = (p) => askDelete(() => router.delete(p.destroyUrl, { preserveScroll: true }));

const clear = () => { Object.assign(filter, { q: '', status: '', low: false }); apply(); };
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
    <div class="adm-head">
        <h1>{{ t('products.title') }}</h1>
        <Link v-if="canEdit" :href="urls.create" class="btn"><Icon name="plus" />{{ t('products.add') }}</Link>
    </div>

    <form class="adm-filters" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('products.search_placeholder')" :aria-label="t('common.search')" class="input" />
        <select v-model="filter.status" class="input sm:w-44" :aria-label="t('common.status')" @change="apply">
            <option value="">{{ t('common.all') }}</option>
            <option v-for="s in ['active', 'draft', 'archived']" :key="s" :value="s">{{ t('products.status_' + s) }}</option>
        </select>
        <label class="adm-check"><input v-model="filter.low" type="checkbox" class="check" @change="apply" /> {{ t('products.low_stock_only') }}</label>
        <button class="btn btn-2 icon-btn" :aria-label="t('common.search')" :title="t('common.search')"><Icon name="search" /></button>
    </form>

    <EmptyState v-if="!products.data.length && (filters.q || filters.status || filters.low)" icon="search" :title="t('products.empty_filtered')" :hint="t('common.filtered_hint')" :label="t('common.clear_filters')" @action="clear" />
    <EmptyState v-else-if="!products.data.length" icon="package" :title="t('products.empty')" :hint="t('products.empty_hint')" :label="canEdit ? t('products.add') : ''" :href="urls.create" />
    <table v-else class="adm-table adm-products">
        <thead><tr><th>{{ t('common.name') }}</th><th class="w-28">{{ t('common.status') }}</th><th class="num w-36">{{ t('common.price') }}</th><th class="num w-32">{{ t('products.sold') }}</th><th class="w-60">{{ t('common.stock') }}</th><th class="num">{{ t('common.actions') }}</th></tr></thead>
        <tbody>
            <tr v-for="p in products.data" :key="p.id">
                <td>
                    <span class="flex items-center gap-3">
                        <img v-if="p.image" :src="p.image" alt="" class="h-12 w-12 shrink-0 rounded-control bg-paper-2 object-cover" /><span v-else class="h-12 w-12 shrink-0 rounded-control bg-paper-2"></span>
                        <span class="grid min-w-0 gap-0.5">
                            <Link :href="p.editUrl" class="font-medium underline-offset-4 hover:underline">{{ p.name }}</Link>
                            <span v-if="p.sku || p.categories.length" class="truncate text-xs text-muted">{{ [p.sku, categoryLine(p.categories)].filter(Boolean).join(' · ') }}</span>
                        </span>
                    </span>
                </td>
                <td :data-label="t('common.status')"><span v-if="p.status === 'active'" class="text-sm text-ink-2">{{ t('products.status_active') }}</span><span v-else class="adm-pill" :class="'is-' + p.status">{{ t('products.status_' + p.status) }}</span></td>
                <td :data-label="t('common.price')" class="num">
                    <span class="grid justify-items-end">
                        <span :class="{ 'font-medium': p.regularPrice }">{{ p.price }}</span>
                        <s v-if="p.regularPrice" class="text-xs text-muted"><span class="sr-only">{{ t('products.regular_price') }} </span>{{ p.regularPrice }}</s>
                    </span>
                </td>
                <td :data-label="t('products.sold')" class="num" :class="{ 'text-muted': !p.sold }">{{ p.sold }}</td>
                <td :data-label="t('common.stock')" class="max-sm:!grid max-sm:gap-1">
                    <div v-for="v in p.variants" :key="v.id" class="flex items-center gap-3 py-0.5">
                        <input v-if="canEdit" type="number" min="0" :value="v.stock" class="input min-h-10 w-20 py-1" :aria-label="single(p) ? p.name : v.name" @input="edited[v.id] = $event.target.value" />
                        <span v-else class="w-20 tabular-nums">{{ v.stock }}</span>
                        <span v-if="!single(p)" class="max-w-28 truncate text-left text-ink-2">{{ v.name }}</span>
                        <span v-if="v.out" class="adm-pill is-out">{{ t('products.out') }}</span>
                        <span v-else-if="v.low" class="adm-pill is-low">{{ t('products.low') }}</span>
                        <span v-if="rowError(v.id)" class="error mt-0 text-xs">{{ rowError(v.id) }}</span>
                    </div>
                    <p v-if="p.variants.length > 1" class="pt-0.5 text-left text-xs text-muted">{{ t('products.stock_total', { n: p.variants.reduce((n, v) => n + v.stock, 0) }) }}</p>
                </td>
                <td class="adm-actions-cell"><RowActions :name="p.name" :view="p.viewUrl" :edit="canEdit ? p.editUrl : null" :on-delete="canEdit ? () => destroy(p) : undefined" /></td>
            </tr>
        </tbody>
    </table>
    <div v-if="Object.keys(edited).length" class="adm-savebar">
        <span class="meta">{{ t('products.unsaved_stock', { n: Object.keys(edited).length }) }}</span>
        <p v-if="stock.errors.stock" class="error mt-0">{{ stock.errors.stock }}</p>
        <SubmitButton kind="btn ml-auto" :busy="stock.processing" icon="check" :label="t('products.save_stock')" @click="saveStock" />
    </div>

    <Pager :page="products" :label="t('common.pages')" />
</template>
