<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, reactive, ref } from 'vue';
import { askDelete } from '../../confirm';
import RowActions from '../../Components/RowActions.vue';
import Pager from '../../Components/Pager.vue';
import { t } from '../../i18n';

const props = defineProps({ products: Object, filters: Object, urls: Object });
const page = usePage();
const filter = reactive({ q: props.filters.q ?? '', status: props.filters.status ?? '', low: props.filters.low });
const loading = ref(false);
const canEdit = page.props.can['manage-catalog'];
const destroy = (p) => askDelete(() => router.delete(p.destroyUrl, { preserveScroll: true }));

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
        <Link v-if="page.props.can['manage-catalog']" :href="urls.create" class="btn">{{ t('products.add') }}</Link>
    </div>

    <form class="adm-filters" @submit.prevent="apply">
        <input v-model="filter.q" type="search" :placeholder="t('products.search_placeholder')" :aria-label="t('common.search')" class="input" />
        <select v-model="filter.status" class="input sm:w-44" :aria-label="t('common.status')" @change="apply">
            <option value="">{{ t('common.all') }}</option>
            <option v-for="s in ['active', 'draft', 'archived']" :key="s" :value="s">{{ t('products.status_' + s) }}</option>
        </select>
        <label class="adm-check"><input v-model="filter.low" type="checkbox" class="check" @change="apply" /> {{ t('products.low_stock_only') }}</label>
        <button class="btn btn-2">{{ t('common.search') }}</button>
    </form>

    <p v-if="loading" class="meta">{{ t('common.loading') }}</p>
    <p v-else-if="!products.data.length" class="meta">{{ filters.q || filters.status || filters.low ? t('products.empty_filtered') : t('products.empty') }}</p>
    <table v-else class="adm-table">
        <thead><tr><th>{{ t('common.name') }}</th><th>{{ t('common.status') }}</th><th class="num">{{ t('common.price') }}</th><th>{{ t('common.stock') }}</th><th class="num">{{ t('common.actions') }}</th></tr></thead>
        <tbody>
            <tr v-for="p in products.data" :key="p.id">
                <td><span class="flex items-center gap-3"><img v-if="p.image" :src="p.image" alt="" class="h-12 w-12 shrink-0 rounded-control bg-paper-2 object-cover" /><span v-else class="h-12 w-12 shrink-0 rounded-control bg-paper-2"></span><Link :href="p.editUrl" class="font-medium underline-offset-4 hover:underline">{{ p.name }}</Link></span></td>
                <td :data-label="t('common.status')" :class="{ 'text-muted': p.status !== 'active' }">{{ t('products.status_' + p.status) }}</td>
                <td :data-label="t('common.price')" class="num">{{ p.price }}</td>
                <td :data-label="t('common.stock')" class="max-sm:!grid max-sm:gap-1">
                    <div v-for="v in p.variants" :key="v.id" class="flex items-center gap-3 py-0.5">
                        <span class="w-28 truncate text-left">{{ v.name }}</span>
                        <input v-if="page.props.can['manage-catalog']" type="number" min="0" :value="v.stock" class="input min-h-10 w-20 py-1" :aria-label="v.name" @input="edited[v.id] = $event.target.value" />
                        <span v-else>{{ v.stock }}</span>
                        <span v-if="rowError(v.id)" class="error mt-0 text-xs">{{ rowError(v.id) }}</span>
                        <span v-if="v.low" class="tag-out text-xs">{{ t('products.low') }}</span>
                    </div>
                </td>
                <td class="adm-actions-cell"><RowActions :name="p.name" :view="p.viewUrl" external :edit="canEdit ? p.editUrl : null" :on-delete="canEdit ? () => destroy(p) : undefined" /></td>
            </tr>
        </tbody>
    </table>
    <p v-if="stock.errors.stock" class="error mt-2">{{ stock.errors.stock }}</p>
    <button v-if="Object.keys(edited).length" class="btn mt-4" :disabled="stock.processing" @click="saveStock">{{ stock.processing ? t('common.saving') : t('products.save_stock') }}</button>

    <Pager :page="products" :label="t('common.pages')" />
</template>
