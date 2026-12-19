<script setup>
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { t } from '../../i18n';

const props = defineProps({ product: Object, categories: Array, urls: Object });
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
const destroy = () => confirm(t('common.confirm_delete')) && router.delete(props.urls.destroy);
const removeImage = (i) => confirm(t('common.confirm_delete')) && router.delete(i.deleteUrl, { preserveScroll: true });
const err = (k) => form.errors[k];
const saleError = () => form.errors.sale_price || form.errors.sale_price_minor;
const canEdit = page.props.can['manage-catalog'];
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ p ? t('products.edit') : t('products.new') }}</h1>
    <form class="max-w-3xl space-y-4 rounded bg-white p-4 shadow" @submit.prevent="submit">
        <label class="block text-sm">{{ t('common.name') }}
            <input v-model="form.name" required class="mt-1 w-full rounded border px-3 py-2" />
            <span v-if="err('name')" class="text-red-700">{{ err('name') }}</span>
        </label>
        <label class="block text-sm">{{ t('products.short_description') }}
            <input v-model="form.short_description" class="mt-1 w-full rounded border px-3 py-2" />
            <span v-if="err('short_description')" class="text-red-700">{{ err('short_description') }}</span>
        </label>
        <label class="block text-sm">{{ t('common.description') }}
            <textarea v-model="form.description" rows="4" class="mt-1 w-full rounded border px-3 py-2" />
            <span v-if="err('description')" class="text-red-700">{{ err('description') }}</span>
        </label>

        <div class="grid gap-4 md:grid-cols-3">
            <label class="block text-sm">{{ t('common.price') }}
                <input v-model="form.price" required inputmode="decimal" class="mt-1 w-full rounded border px-3 py-2" />
                <span class="text-neutral-500">{{ t('products.price_hint') }}</span>
                <span v-if="err('price') || err('price_minor')" class="block text-red-700">{{ err('price') || err('price_minor') }}</span>
            </label>
            <label class="block text-sm">{{ t('products.sale_price') }}
                <input v-model="form.sale_price" inputmode="decimal" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="saleError()" class="block text-red-700">{{ saleError() }}</span>
            </label>
            <label class="block text-sm">{{ t('common.status') }}
                <select v-model="form.status" class="mt-1 w-full rounded border px-3 py-2">
                    <option v-for="s in ['active', 'draft', 'archived']" :key="s" :value="s">{{ t('products.status_' + s) }}</option>
                </select>
                <span v-if="err('status')" class="text-red-700">{{ err('status') }}</span>
            </label>
            <label class="block text-sm">{{ t('products.sale_starts_at') }}
                <input v-model="form.sale_starts_at" type="datetime-local" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="err('sale_starts_at')" class="text-red-700">{{ err('sale_starts_at') }}</span>
            </label>
            <label class="block text-sm">{{ t('products.sale_ends_at') }}
                <input v-model="form.sale_ends_at" type="datetime-local" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="err('sale_ends_at')" class="text-red-700">{{ err('sale_ends_at') }}</span>
            </label>
            <label class="block text-sm">{{ t('products.weight_grams') }}
                <input v-model="form.weight_grams" type="number" min="0" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="err('weight_grams')" class="text-red-700">{{ err('weight_grams') }}</span>
            </label>
            <label class="block text-sm">{{ t('products.sku') }}
                <input v-model="form.sku" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="err('sku')" class="text-red-700">{{ err('sku') }}</span>
            </label>
            <label class="block text-sm">{{ t('products.unit_label') }}
                <input v-model="form.unit_label" class="mt-1 w-full rounded border px-3 py-2" />
                <span v-if="err('unit_label')" class="text-red-700">{{ err('unit_label') }}</span>
            </label>
        </div>

        <div class="flex flex-wrap gap-4 text-sm">
            <label class="flex items-center gap-2"><input v-model="form.is_featured" type="checkbox" /> {{ t('products.featured') }}</label>
            <label class="flex items-center gap-2"><input v-model="form.allow_preorder" type="checkbox" /> {{ t('products.preorder') }}</label>
        </div>
        <label v-if="form.allow_preorder" class="block text-sm">{{ t('products.preorder_note') }}
            <input v-model="form.preorder_note" class="mt-1 w-full rounded border px-3 py-2" />
            <span v-if="err('preorder_note')" class="text-red-700">{{ err('preorder_note') }}</span>
        </label>

        <fieldset v-if="categories.length" class="text-sm">
            <legend class="font-medium">{{ t('products.categories') }}</legend>
            <label v-for="c in categories" :key="c.id" class="mr-4 inline-flex items-center gap-1"><input v-model="form.categories" type="checkbox" :value="c.id" /> {{ c.name }}</label>
            <span v-if="err('categories.0')" class="block text-red-700">{{ err('categories.0') }}</span>
        </fieldset>

        <fieldset class="space-y-2 text-sm">
            <legend class="font-medium">{{ t('products.variants') }}</legend>
            <span v-if="err('variants')" class="block text-red-700">{{ err('variants') }}</span>
            <div v-for="(v, n) in form.variants" :key="v.id ?? 'new' + n" class="grid gap-2 rounded border p-2 md:grid-cols-5">
                <label>{{ t('products.variant_name') }}<input v-model="v.name" required class="mt-1 w-full rounded border px-2 py-1" /><span v-if="err(`variants.${n}.name`)" class="text-red-700">{{ err(`variants.${n}.name`) }}</span></label>
                <label>{{ t('products.variant_price') }}<input v-model="v.price" inputmode="decimal" class="mt-1 w-full rounded border px-2 py-1" /><span v-if="err(`variants.${n}.price`)" class="text-red-700">{{ err(`variants.${n}.price`) }}</span></label>
                <label>{{ t('common.stock') }}<input v-model="v.stock" type="number" min="0" required class="mt-1 w-full rounded border px-2 py-1" /><span v-if="err(`variants.${n}.stock`)" class="text-red-700">{{ err(`variants.${n}.stock`) }}</span></label>
                <label>{{ t('products.low_threshold') }}<input v-model="v.low_stock_threshold" type="number" min="0" required class="mt-1 w-full rounded border px-2 py-1" /><span v-if="err(`variants.${n}.low_stock_threshold`)" class="text-red-700">{{ err(`variants.${n}.low_stock_threshold`) }}</span><span v-if="err(`variants.${n}.sku`) || err(`variants.${n}.id`) || err(`variants.${n}.stock_loaded`)" class="text-red-700">{{ err(`variants.${n}.sku`) || err(`variants.${n}.id`) || err(`variants.${n}.stock_loaded`) }}</span></label>
                <button v-if="form.variants.length > 1" type="button" class="self-end underline" @click="form.variants.splice(n, 1)">{{ t('products.remove_variant') }}</button>
            </div>
            <button type="button" class="underline" @click="form.variants.push(blankVariant())">{{ t('products.add_variant') }}</button>
        </fieldset>

        <fieldset class="text-sm">
            <legend class="font-medium">{{ t('products.images') }}</legend>
            <div v-if="p?.images?.length" class="my-2 flex flex-wrap gap-3">
                <figure v-for="i in p.images" :key="i.id" class="w-24 text-center">
                    <img :src="i.url" alt="" class="h-24 w-24 rounded object-cover" />
                    <figcaption v-if="i.is_primary" class="text-xs text-neutral-500">{{ t('products.primary') }}</figcaption>
                    <button type="button" class="text-xs underline" @click="removeImage(i)">{{ t('products.remove_image') }}</button>
                </figure>
            </div>
            <input type="file" multiple accept="image/jpeg,image/png,image/webp" :aria-label="t('products.add_images')" @change="form.images = [...$event.target.files]" />
            <span v-if="err('images.0') || err('image')" class="block text-red-700">{{ err('images.0') || err('image') }}</span>
        </fieldset>

        <div class="flex items-center gap-3">
            <button v-if="canEdit" class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
            <Link :href="urls.index" class="text-sm underline">{{ t('common.cancel') }}</Link>
            <button v-if="p && canEdit" type="button" class="ml-auto text-sm text-red-700 underline" @click="destroy">{{ t('common.delete') }}</button>
        </div>
    </form>
</template>
