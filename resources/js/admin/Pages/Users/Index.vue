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
import { t } from '../../i18n';

const props = defineProps({ users: Array, me: Number, storeUrl: String, created: Object });
const form = useForm({ name: '', email: '', role: 'staff' });
const open = ref(false);
const viewing = ref(false);
const add = () => { form.reset(); form.clearErrors(); viewing.value = false; open.value = true; };
const view = (u) => { form.clearErrors(); Object.assign(form, { name: u.name, email: u.email, role: u.role }); viewing.value = true; open.value = true; };
const submit = () => form.post(props.storeUrl, { preserveScroll: true, onSuccess: () => { form.reset(); open.value = false; } });
const destroy = (u) => askDelete(() => router.delete(u.destroyUrl, { preserveScroll: true }));
// a full page load that carries this form's errors opens the dialog with them
const loaded = Object.fromEntries(Object.entries(usePage().props.errors ?? {}).filter(([k]) => k in form.data()));
if (Object.keys(loaded).length) { form.setError(loaded); open.value = true; }
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('users.title') }}</h1>
        <button type="button" class="btn" @click="add"><Icon name="plus" />{{ t('users.add') }}</button>
    </div>
    <div v-if="created" class="notice mb-8 max-w-3xl" role="status">
        <p>{{ t('users.created_notice') }}</p>
        <p class="mt-1 font-normal tabular-nums select-all">{{ created.email }} / {{ created.password }}</p>
    </div>
    <ul class="rows mb-12 max-w-3xl">
        <li v-for="u in users" :key="u.id" class="adm-row">
            <span><span class="font-medium">{{ u.name }}</span> <span class="text-muted">· {{ u.email }} · {{ t('users.role_' + u.role) }}</span></span>
            <RowActions :name="u.name" :on-view="() => view(u)" :on-delete="u.id !== me && u.role !== 'owner' ? () => destroy(u) : undefined" />
        </li>
    </ul>
    <Dialog :open="open" :title="viewing ? `${t('users.view')}: ${form.name}` : t('users.add')" @close="open = false">
    <form class="grid gap-5" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
        <fieldset :disabled="viewing" class="contents">
        <Field :label="t('common.name')" :error="form.errors.name"><input v-model="form.name" class="input" /></Field>
        <Field :label="t('email')" :error="form.errors.email"><input v-model="form.email" type="email" class="input" /></Field>
        <Field :label="t('users.role')" :error="form.errors.role">
            <select v-model="form.role" class="input"><option v-if="form.role === 'owner'" value="owner">{{ t('users.role_owner') }}</option><option value="staff">{{ t('users.role_staff') }}</option><option value="viewer">{{ t('users.role_viewer') }}</option></select>
        </Field>
        </fieldset>
        <div v-if="viewing" class="adm-actions">
            <button type="button" class="link" @click="open = false">{{ t('common.close') }}</button>
        </div>
        <div v-else class="adm-actions">
            <SubmitButton :busy="form.processing" icon="plus" :label="t('users.add')" :busy-label="t('common.adding')" />
            <button type="button" class="link" @click="open = false">{{ t('common.cancel') }}</button>
        </div>
    </form>
    </Dialog>
</template>
