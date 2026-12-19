<script setup>
import { router, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import { t } from '../../i18n';

const props = defineProps({ users: Array, me: Number, storeUrl: String, created: Object });
const form = useForm({ name: '', email: '', role: 'staff' });
const submit = () => form.post(props.storeUrl, { preserveScroll: true, onSuccess: () => form.reset() });
const destroy = (u) => confirm(t('common.confirm_delete')) && router.delete(u.destroyUrl, { preserveScroll: true });
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ t('users.title') }}</h1>
    <div v-if="created" class="mb-4 rounded border border-amber-400 bg-amber-50 p-3 text-sm" role="status">
        <p>{{ t('users.created_notice') }}</p>
        <p class="mt-1 font-mono">{{ created.email }} / {{ created.password }}</p>
    </div>
    <ul class="mb-6 divide-y rounded bg-white text-sm shadow">
        <li v-for="u in users" :key="u.id" class="flex flex-wrap items-center justify-between gap-2 p-3">
            <span>{{ u.name }} <span class="text-neutral-500">· {{ u.email }} · {{ t('users.role_' + u.role) }}</span></span>
            <button v-if="u.id !== me && u.role !== 'owner'" class="text-red-700 underline" @click="destroy(u)">{{ t('common.delete') }}</button>
        </li>
    </ul>
    <form class="max-w-xl space-y-4 rounded bg-white p-4 shadow" @submit.prevent="submit">
        <h2 class="font-medium">{{ t('users.add') }}</h2>
        <Field :label="t('common.name')" :error="form.errors.name"><input v-model="form.name" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        <Field :label="t('email')" :error="form.errors.email"><input v-model="form.email" type="email" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        <Field :label="t('users.role')" :error="form.errors.role">
            <select v-model="form.role" class="mt-1 w-full rounded border px-3 py-2"><option value="staff">{{ t('users.role_staff') }}</option><option value="viewer">{{ t('users.role_viewer') }}</option></select>
        </Field>
        <button class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('users.add') }}</button>
    </form>
</template>
