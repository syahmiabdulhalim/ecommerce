<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import { t } from '../../i18n';

const props = defineProps({ pageKey: String, page: Object, indexUrl: String, saveUrl: String });
const form = useForm({ title: props.page.title, body: props.page.body });
const submit = () => form.put(props.saveUrl, { preserveScroll: true });
</script>

<template>
    <h1 class="mb-4 text-xl font-semibold">{{ t('pages.names.' + pageKey) }}</h1>
    <form class="max-w-2xl space-y-4 rounded bg-white p-4 shadow" @submit.prevent="submit">
        <Field :label="t('pages.page_title')" :error="form.errors.title"><input v-model="form.title" class="mt-1 w-full rounded border px-3 py-2" /></Field>
        <Field :label="t('pages.body')" :error="form.errors.body"><textarea v-model="form.body" rows="14" class="mt-1 w-full rounded border px-3 py-2 font-mono" /></Field>
        <div class="flex items-center gap-3">
            <button class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
            <Link :href="indexUrl" class="text-sm underline">{{ t('common.cancel') }}</Link>
        </div>
    </form>
</template>
