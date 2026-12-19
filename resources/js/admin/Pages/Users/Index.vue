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
    <h1 class="mb-8">{{ t('users.title') }}</h1>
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
    <form class="grid max-w-xl gap-5" @submit.prevent="submit">
        <h2>{{ t('users.add') }}</h2>
        <Field :label="t('common.name')" :error="form.errors.name"><input v-model="form.name" class="input" /></Field>
        <Field :label="t('email')" :error="form.errors.email"><input v-model="form.email" type="email" class="input" /></Field>
        <Field :label="t('users.role')" :error="form.errors.role">
            <select v-model="form.role" class="input"><option value="staff">{{ t('users.role_staff') }}</option><option value="viewer">{{ t('users.role_viewer') }}</option></select>
        </Field>
        <button class="btn" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('users.add') }}</button>
    </form>
</template>
