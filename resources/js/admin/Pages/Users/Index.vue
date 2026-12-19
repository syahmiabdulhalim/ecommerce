<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import Dialog from '../../Components/Dialog.vue';
import Field from '../../Components/Field.vue';
import { askDelete } from '../../confirm';
import { t } from '../../i18n';

const props = defineProps({ users: Array, me: Number, storeUrl: String, created: Object });
const form = useForm({ name: '', email: '', role: 'staff' });
const open = ref(false);
const submit = () => form.post(props.storeUrl, { preserveScroll: true, onSuccess: () => { form.reset(); open.value = false; } });
const destroy = (u) => askDelete(() => router.delete(u.destroyUrl, { preserveScroll: true }));
// a full page load that carries this form's errors opens the dialog with them
const loaded = Object.fromEntries(Object.entries(usePage().props.errors ?? {}).filter(([k]) => k in form.data()));
if (Object.keys(loaded).length) { form.setError(loaded); open.value = true; }
</script>

<template>
    <div class="adm-head">
        <h1>{{ t('users.title') }}</h1>
        <button type="button" class="btn" @click="form.clearErrors(); open = true">{{ t('users.add') }}</button>
    </div>
    <div v-if="created" class="notice mb-8 max-w-3xl" role="status">
        <p>{{ t('users.created_notice') }}</p>
        <p class="mt-1 font-normal tabular-nums select-all">{{ created.email }} / {{ created.password }}</p>
    </div>
    <ul class="rows mb-12 max-w-3xl">
        <li v-for="u in users" :key="u.id" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <span><span class="font-medium">{{ u.name }}</span> <span class="text-muted">· {{ u.email }} · {{ t('users.role_' + u.role) }}</span></span>
            <button v-if="u.id !== me && u.role !== 'owner'" class="link text-error" @click="destroy(u)">{{ t('common.delete') }}</button>
        </li>
    </ul>
    <Dialog :open="open" :title="t('users.add')" @close="open = false">
    <form class="grid gap-5" @submit.prevent="submit">
        <Field :label="t('common.name')" :error="form.errors.name"><input v-model="form.name" class="input" /></Field>
        <Field :label="t('email')" :error="form.errors.email"><input v-model="form.email" type="email" class="input" /></Field>
        <Field :label="t('users.role')" :error="form.errors.role">
            <select v-model="form.role" class="input"><option value="staff">{{ t('users.role_staff') }}</option><option value="viewer">{{ t('users.role_viewer') }}</option></select>
        </Field>
        <div class="adm-actions">
            <button class="btn" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('users.add') }}</button>
            <button type="button" class="link" @click="open = false">{{ t('common.cancel') }}</button>
        </div>
    </form>
    </Dialog>
</template>
