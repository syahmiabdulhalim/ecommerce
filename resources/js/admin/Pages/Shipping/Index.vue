<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Field from '../../Components/Field.vue';
import { t } from '../../i18n';

const props = defineProps({ zones: Array, storeUrl: String });
const blank = { name: '', type: 'delivery', fee: '0', eta_text: '', pickup_address: '', pickup_hours: '', sort: 0, is_active: true };
const editing = ref(null);
const form = useForm({ ...blank });
const edit = (z) => { editing.value = z; form.clearErrors(); Object.assign(form, { ...blank, ...z }); };
const reset = () => { editing.value = null; form.clearErrors(); Object.assign(form, blank); };
const opts = { preserveScroll: true, onSuccess: reset };
const submit = () => (editing.value ? form.put(editing.value.saveUrl, opts) : form.post(props.storeUrl, opts));
const destroy = (z) => confirm(t('common.confirm_delete')) && router.delete(z.destroyUrl, { preserveScroll: true });
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ t('shipping.title') }}</h1>
    <p v-if="!zones.length" class="mb-4 rounded bg-white p-4 text-neutral-500 shadow">{{ t('shipping.empty') }}</p>
    <ul v-else class="mb-6 divide-y rounded bg-white text-sm shadow">
        <li v-for="z in zones" :key="z.id" class="flex flex-wrap items-center justify-between gap-2 p-3">
            <span>{{ z.name }} <span class="text-neutral-500">· {{ t('shipping.' + z.type) }} · {{ z.fee }}<template v-if="z.eta_text"> · {{ z.eta_text }}</template></span>
                <span v-if="!z.is_active" class="ml-2 rounded bg-neutral-200 px-2 py-0.5 text-xs">{{ t('shipping.inactive') }}</span></span>
            <span class="flex gap-3"><button class="underline" @click="edit(z)">{{ t('shipping.edit') }}</button><button class="text-red-700 underline" @click="destroy(z)">{{ t('common.delete') }}</button></span>
        </li>
    </ul>
    <form class="max-w-xl space-y-4 rounded bg-white p-4 shadow" @submit.prevent="submit">
        <h2 class="font-medium">{{ editing ? t('shipping.edit') : t('shipping.add') }}</h2>
        <Field :label="t('common.name')" :error="form.errors.name"><input v-model="form.name" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        <Field :label="t('shipping.type')" :error="form.errors.type">
            <select v-model="form.type" class="mt-1 w-full rounded border px-3 py-2"><option value="delivery">{{ t('shipping.delivery') }}</option><option value="pickup">{{ t('shipping.pickup') }}</option></select>
        </Field>
        <Field :label="t('shipping.fee')" :error="form.errors.fee"><input v-model="form.fee" inputmode="decimal" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        <Field :label="t('shipping.eta_text')" :error="form.errors.eta_text"><input v-model="form.eta_text" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        <template v-if="form.type === 'pickup'">
            <Field :label="t('shipping.pickup_address')" :error="form.errors.pickup_address"><input v-model="form.pickup_address" class="mt-1 w-full rounded border px-3 py-2" /></Field>
            <Field :label="t('shipping.pickup_hours')" :error="form.errors.pickup_hours"><input v-model="form.pickup_hours" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        </template>
        <Field :label="t('common.sort')" :error="form.errors.sort"><input v-model="form.sort" type="number" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.is_active" type="checkbox" /> {{ t('shipping.active') }}</label>
        <div class="flex gap-3">
            <button class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
            <button v-if="editing" type="button" class="text-sm underline" @click="reset">{{ t('common.cancel') }}</button>
        </div>
    </form>
</template>
