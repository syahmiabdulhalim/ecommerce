<script setup>
import Icon from '../../../Icon.vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import FilePick from '../../Components/FilePick.vue';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';
import { askDelete } from '../../confirm';

const props = defineProps({ product: Object, categories: Array, urls: Object, readonly: Boolean });
const page = usePage();
const p = props.product;
const blankVariant = () => ({ id: null, name: '', sku: '', price: '', stock: 0, stock_loaded: 0, low_stock_threshold: 5 });

const form = useForm({
    name: p?.name ?? '', short_description: p?.short_description ?? '', description: p?.description ?? '', sku: p?.sku ?? '',
    unit_label: p?.unit_label ?? '', weight_grams: p?.weight_grams ?? 0, price: p?.price ?? '', sale_price: p?.sale_price ?? '',
    sale_starts_at: p?.sale_starts_at ?? '', sale_ends_at: p?.sale_ends_at ?? '', status: p?.status ?? 'draft',
    is_featured: p?.is_featured ?? false, allow_preorder: p?.allow_preorder ?? false, preorder_note: p?.preorder_note ?? '',
    categories: p?.categories ?? [], variants: p?.variants?.length ? p.variants.map((v) => ({ ...v, stock_loaded: v.stock })) : [blankVariant()], images: [],
});

// Files need multipart; Inertia spoofs PUT for us.
const submit = () => (p ? form.put(props.urls.save, { forceFormData: true, preserveScroll: true }) : form.post(props.urls.save, { forceFormData: true }));
const destroy = () => askDelete(() => router.delete(props.urls.destroy));
const removeImage = (i) => askDelete(() => router.delete(i.deleteUrl, { preserveScroll: true }));
const err = (k) => form.errors[k];
// The picker follows the browser's locale; this line says the date the Gambian way (day month year, 24-hour)
const shownDate = (v) => { const d = new Date(v); return isNaN(d) ? v : d.toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }); };
const saleError = () => form.errors.sale_price || form.errors.sale_price_minor;
const canEdit = page.props.can['manage-catalog'];
</script>

<template>
    <Link :href="urls.index" class="adm-back"><Icon name="chevron-left" />{{ t('common.back') }}</Link>
    <div class="adm-head">
        <h1>{{ readonly ? t('products.view') : p ? t('products.edit') : t('products.new') }}</h1>
        <div class="adm-actions">
            <a v-if="urls.shop" :href="urls.shop" target="_blank" rel="noopener" class="link"><Icon name="external" />{{ t('common.view_store') }}</a>
            <template v-if="readonly">
                <Link v-if="canEdit" :href="urls.edit" class="btn">{{ t('common.edit') }}</Link>
            </template>
        </div>
    </div>
    <!-- From 1200px: details and variants on the left, a sticky side column on the right; below, one stack -->
    <form class="adm-edit" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
    <!-- View mode: the same form, every control disabled through this fieldset -->
    <fieldset :disabled="readonly" class="contents">
        <section class="adm-panel">
            <h2>{{ t('products.details') }}</h2>
            <label class="adm-field">{{ t('common.name') }}
                <input v-model="form.name" required class="input" />
                <span v-if="err('name')" class="error">{{ err('name') }}</span>
            </label>
            <label class="adm-field">{{ t('products.short_description') }}
                <input v-model="form.short_description" class="input" />
                <span v-if="err('short_description')" class="error">{{ err('short_description') }}</span>
            </label>
            <label class="adm-field">{{ t('common.description') }}
                <textarea v-model="form.description" rows="4" class="input" />
                <span v-if="err('description')" class="error">{{ err('description') }}</span>
            </label>

            <div class="grid gap-6 md:grid-cols-2">
                <label class="adm-field">{{ t('common.price') }}
                    <input v-model="form.price" required inputmode="decimal" class="input" />
                    <span class="hint mt-0 font-normal">{{ t('products.price_hint') }}</span>
                    <span v-if="err('price') || err('price_minor')" class="error">{{ err('price') || err('price_minor') }}</span>
                </label>
                <label class="adm-field">{{ t('products.sale_price') }}
                    <input v-model="form.sale_price" inputmode="decimal" class="input" />
                    <span v-if="saleError()" class="error">{{ saleError() }}</span>
                </label>
                <label class="adm-field">{{ t('products.sale_starts_at') }}
                    <input v-model="form.sale_starts_at" type="datetime-local" lang="en-GB" class="input" :aria-invalid="!!err('sale_starts_at') || undefined" />
                    <span v-if="!readonly" class="hint mt-0 font-normal">{{ form.sale_starts_at ? t('products.date_shows_as', { date: shownDate(form.sale_starts_at) }) : t('products.date_hint') }}</span>
                    <span v-if="err('sale_starts_at')" class="error">{{ err('sale_starts_at') }}</span>
                </label>
                <label class="adm-field">{{ t('products.sale_ends_at') }}
                    <input v-model="form.sale_ends_at" type="datetime-local" lang="en-GB" class="input" :aria-invalid="!!err('sale_ends_at') || undefined" />
                    <span v-if="!readonly" class="hint mt-0 font-normal">{{ form.sale_ends_at ? t('products.date_shows_as', { date: shownDate(form.sale_ends_at) }) : t('products.date_hint') }}</span>
                    <span v-if="err('sale_ends_at')" class="error">{{ err('sale_ends_at') }}</span>
                </label>
            </div>
            <div class="grid gap-6 md:grid-cols-3">
                <label class="adm-field">{{ t('products.sku') }}
                    <input v-model="form.sku" class="input" />
                    <span v-if="err('sku')" class="error">{{ err('sku') }}</span>
                </label>
                <label class="adm-field">{{ t('products.unit_label') }}
                    <input v-model="form.unit_label" class="input" />
                    <span v-if="err('unit_label')" class="error">{{ err('unit_label') }}</span>
                </label>
                <label class="adm-field">{{ t('products.weight_grams') }}
                    <input v-model="form.weight_grams" type="number" min="0" class="input" />
                    <span v-if="err('weight_grams')" class="error">{{ err('weight_grams') }}</span>
                </label>
            </div>
        </section>

        <div class="adm-edit__side">
            <section class="adm-panel">
                <h2>{{ t('common.status') }}</h2>
                <label class="adm-field"><span class="sr-only">{{ t('common.status') }}</span>
                    <select v-model="form.status" class="input">
                        <option v-for="s in ['active', 'draft', 'archived']" :key="s" :value="s">{{ t('products.status_' + s) }}</option>
                    </select>
                    <span v-if="err('status')" class="error">{{ err('status') }}</span>
                </label>
                <div class="grid">
                    <label class="adm-check"><input v-model="form.is_featured" type="checkbox" class="check" /> {{ t('products.featured') }}</label>
                    <label class="adm-check"><input v-model="form.allow_preorder" type="checkbox" class="check" /> {{ t('products.preorder') }}</label>
                </div>
                <label v-if="form.allow_preorder" class="adm-field">{{ t('products.preorder_note') }}
                    <input v-model="form.preorder_note" class="input" />
                    <span v-if="err('preorder_note')" class="error">{{ err('preorder_note') }}</span>
                </label>
            </section>

            <fieldset v-if="categories.length" class="adm-panel">
                <legend class="adm-panel__legend">{{ t('products.categories') }}</legend>
                <div class="adm-cats">
                    <label v-for="c in categories" :key="c.id" class="adm-check"><input v-model="form.categories" type="checkbox" class="check" :value="c.id" /> {{ c.name }}</label>
                </div>
                <span v-if="err('categories.0')" class="error">{{ err('categories.0') }}</span>
            </fieldset>

            <fieldset class="adm-panel">
                <legend class="adm-panel__legend">{{ t('products.images') }}</legend>
                <div v-if="p?.images?.length" class="flex flex-wrap gap-4">
                    <figure v-for="i in p.images" :key="i.id" class="grid w-28 content-start gap-1 text-sm">
                        <img :src="i.url" alt="" class="h-28 w-28 rounded-control bg-paper-2 object-cover" />
                        <figcaption v-if="i.is_primary" class="text-muted">{{ t('products.primary') }}</figcaption>
                        <button v-if="!readonly" type="button" class="link min-h-0 justify-self-start text-error" @click="removeImage(i)">{{ t('products.remove_image') }}</button>
                    </figure>
                </div>
                <p v-else-if="readonly" class="meta">—</p>
                <FilePick v-if="!readonly" :label="t('products.add_images')" multiple accept="image/jpeg,image/png,image/webp" @pick="form.images = $event" />
                <span v-if="err('images.0') || err('image')" class="error">{{ err('images.0') || err('image') }}</span>
            </fieldset>
        </div>

        <fieldset class="adm-panel">
            <legend class="adm-panel__legend">{{ t('products.variants') }}</legend>
            <span v-if="err('variants')" class="error">{{ err('variants') }}</span>
            <!-- Sized by the panel, not the screen: the panel is narrow beside the side column -->
            <div class="@container grid gap-5">
            <div v-for="(v, n) in form.variants" :key="v.id ?? 'new' + n" class="grid items-end gap-4 rounded-control bg-paper-2 p-4 @sm:grid-cols-2 @2xl:grid-cols-[repeat(4,minmax(0,1fr))_auto]">
                <label class="adm-field">{{ t('products.variant_name') }}<input v-model="v.name" required class="input" /><span v-if="err(`variants.${n}.name`)" class="error">{{ err(`variants.${n}.name`) }}</span></label>
                <label class="adm-field">{{ t('products.variant_price') }}<input v-model="v.price" inputmode="decimal" class="input" /><span v-if="err(`variants.${n}.price`)" class="error">{{ err(`variants.${n}.price`) }}</span></label>
                <label class="adm-field">{{ t('common.stock') }}<input v-model="v.stock" type="number" min="0" required class="input" /><span v-if="err(`variants.${n}.stock`)" class="error">{{ err(`variants.${n}.stock`) }}</span></label>
                <label class="adm-field">{{ t('products.low_threshold') }}<input v-model="v.low_stock_threshold" type="number" min="0" required class="input" /><span v-if="err(`variants.${n}.low_stock_threshold`)" class="error">{{ err(`variants.${n}.low_stock_threshold`) }}</span><span v-if="err(`variants.${n}.sku`) || err(`variants.${n}.id`) || err(`variants.${n}.stock_loaded`)" class="error">{{ err(`variants.${n}.sku`) || err(`variants.${n}.id`) || err(`variants.${n}.stock_loaded`) }}</span></label>
                <button v-if="!readonly && form.variants.length > 1" type="button" class="link self-end" @click="form.variants.splice(n, 1)">{{ t('products.remove_variant') }}</button>
            </div>
            </div>
            <button v-if="!readonly" type="button" class="link justify-self-start" @click="form.variants.push(blankVariant())"><Icon name="plus" />{{ t('products.add_variant') }}</button>

            <div v-if="!readonly" class="adm-actions">
                <SubmitButton v-if="canEdit" :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!!p && !form.isDirty" />
                <Link :href="urls.index" class="link">{{ t('common.cancel') }}</Link>
                <button v-if="p && canEdit" type="button" class="link ml-auto text-error" @click="destroy">{{ t('common.delete') }}</button>
            </div>
        </fieldset>
    </fieldset>
    </form>
</template>
