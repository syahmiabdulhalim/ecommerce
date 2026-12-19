<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import { t } from '../../i18n';

const props = defineProps({ pageKey: String, page: Object, indexUrl: String, saveUrl: String });
const form = useForm({ title: props.page.title, body: props.page.body });
const submit = () => form.put(props.saveUrl, { preserveScroll: true });
</script>

<template>
    <h1 class="mb-8">{{ t('pages.names.' + pageKey) }}</h1>
    <form class="grid max-w-2xl gap-6" @submit.prevent="submit">
        <Field :label="t('pages.page_title')" :error="form.errors.title"><input v-model="form.title" class="input" /></Field>
        <Field :label="t('pages.body')" :error="form.errors.body"><textarea v-model="form.body" rows="14" class="input" /></Field>
        <div class="adm-actions">
            <button class="btn" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
            <Link :href="indexUrl" class="link">{{ t('common.cancel') }}</Link>
        </div>
    </form>
</template>
