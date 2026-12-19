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
    <h1 class="mb-8">{{ t('shipping.title') }}</h1>
    <p v-if="!zones.length" class="meta mb-10">{{ t('shipping.empty') }}</p>
    <ul v-else class="rows mb-12 max-w-3xl">
        <li v-for="z in zones" :key="z.id" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <span><span class="font-medium">{{ z.name }}</span> <span class="tabular-nums text-muted">· {{ t('shipping.' + z.type) }} · {{ z.fee }}<template v-if="z.eta_text"> · {{ z.eta_text }}</template></span>
                <span v-if="!z.is_active" class="tag-out ml-2 text-xs">{{ t('shipping.inactive') }}</span></span>
            <span class="flex gap-6"><button class="link" @click="edit(z)">{{ t('shipping.edit') }}</button><button class="link text-error" @click="destroy(z)">{{ t('common.delete') }}</button></span>
        </li>
    </ul>
    <form class="grid max-w-xl gap-5" @submit.prevent="submit">
        <h2>{{ editing ? t('shipping.edit') : t('shipping.add') }}</h2>
        <Field :label="t('common.name')" :error="form.errors.name"><input v-model="form.name" class="input" /></Field>
        <Field :label="t('shipping.type')" :error="form.errors.type">
            <select v-model="form.type" class="input"><option value="delivery">{{ t('shipping.delivery') }}</option><option value="pickup">{{ t('shipping.pickup') }}</option></select>
        </Field>
        <Field :label="t('shipping.fee')" :error="form.errors.fee"><input v-model="form.fee" inputmode="decimal" class="input" /></Field>
        <Field :label="t('shipping.eta_text')" :error="form.errors.eta_text"><input v-model="form.eta_text" class="input" /></Field>
        <template v-if="form.type === 'pickup'">
            <Field :label="t('shipping.pickup_address')" :error="form.errors.pickup_address"><input v-model="form.pickup_address" class="input" /></Field>
            <Field :label="t('shipping.pickup_hours')" :error="form.errors.pickup_hours"><input v-model="form.pickup_hours" class="input" /></Field>
        </template>
        <Field :label="t('common.sort')" :error="form.errors.sort"><input v-model="form.sort" type="number" class="input" /></Field>
        <label class="adm-check"><input class="check" v-model="form.is_active" type="checkbox" /> {{ t('shipping.active') }}</label>
        <div class="adm-actions">
            <button class="btn" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
            <button v-if="editing" type="button" class="link" @click="reset">{{ t('common.cancel') }}</button>
        </div>
    </form>
</template>
