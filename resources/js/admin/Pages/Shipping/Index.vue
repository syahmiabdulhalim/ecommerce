<script setup>
import Icon from '../../../Icon.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import Dialog from '../../Components/Dialog.vue';
import RowActions from '../../Components/RowActions.vue';
import Field from '../../Components/Field.vue';
import { askDelete } from '../../confirm';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { t } from '../../i18n';

const props = defineProps({ zones: Array, storeUrl: String });
const blank = { name: '', type: 'delivery', fee: '0', eta_text: '', pickup_address: '', pickup_hours: '', sort: 0, is_active: true };
const editing = ref(null);
const form = useForm({ ...blank });
const open = ref(false);
const viewing = ref(false);
const edit = (z) => { viewing.value = false; editing.value = z; form.clearErrors(); Object.assign(form, { ...blank, ...z }); open.value = true; };
const view = (z) => { edit(z); viewing.value = true; };
const reset = () => { viewing.value = false; editing.value = null; form.clearErrors(); Object.assign(form, blank); };
const add = () => { reset(); open.value = true; };
const opts = { preserveScroll: true, onSuccess: () => { open.value = false; reset(); } };
// a full page load that carries this form's errors (no Inertia round trip) opens the dialog with them
const loaded = Object.fromEntries(Object.entries(usePage().props.errors ?? {}).filter(([k]) => k in blank));
if (Object.keys(loaded).length) { form.setError(loaded); open.value = true; }
const submit = () => (editing.value ? form.put(editing.value.saveUrl, opts) : form.post(props.storeUrl, opts));
const destroy = (z) => askDelete(() => router.delete(z.destroyUrl, { preserveScroll: true }));
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('shipping.title') }}</h1>
        <button type="button" class="btn" @click="add"><Icon name="plus" />{{ t('shipping.add') }}</button>
    </div>
    <EmptyState v-if="!zones.length" class="mb-10 max-w-3xl" icon="truck" :title="t('shipping.empty')" :hint="t('shipping.empty_hint')" />
    <ul v-else class="rows mb-12 max-w-3xl">
        <li v-for="z in zones" :key="z.id" class="adm-row">
            <span><span class="font-medium">{{ z.name }}</span> <span class="tabular-nums text-muted">· {{ t('shipping.' + z.type) }} · {{ z.fee }}<template v-if="z.eta_text"> · {{ z.eta_text }}</template></span>
                <span v-if="!z.is_active" class="tag-out ml-2 text-xs">{{ t('shipping.inactive') }}</span></span>
            <RowActions :name="z.name" :on-view="() => view(z)" :on-edit="() => edit(z)" :on-delete="() => destroy(z)" />
        </li>
    </ul>
    <Dialog :open="open" :title="editing ? `${t(viewing ? 'shipping.view' : 'shipping.edit')}: ${editing.name}` : t('shipping.add')" @close="open = false">
    <form class="grid gap-5" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
        <fieldset :disabled="viewing" class="contents">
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
        </fieldset>
        <div v-if="viewing" class="adm-actions">
            <button type="button" class="btn" @click="viewing = false">{{ t('common.edit') }}</button>
            <button type="button" class="link" @click="open = false">{{ t('common.close') }}</button>
        </div>
        <div v-else class="adm-actions">
            <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!!editing && !form.isDirty" />
            <button type="button" class="link" @click="open = false">{{ t('common.cancel') }}</button>
        </div>
    </form>
    </Dialog>
</template>
