<script setup>
import Icon from '../../../Icon.vue';
import { Link, useForm } from '@inertiajs/vue3';
import Field from '../../Components/Field.vue';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';

const props = defineProps({ pageKey: String, page: Object, indexUrl: String, saveUrl: String, editUrl: String, shopUrl: String, readonly: Boolean });
const form = useForm({ title: props.page.title, body: props.page.body });
const submit = () => form.put(props.saveUrl, { preserveScroll: true });
</script>

<template>
    <div class="adm-head max-w-2xl">
        <h1>{{ readonly ? t('pages.view', { name: t('pages.names.' + pageKey) }) : t('pages.names.' + pageKey) }}</h1>
        <div class="adm-actions">
            <a :href="shopUrl" target="_blank" rel="noopener" class="link"><Icon name="external" />{{ t('common.view_store') }}</a>
            <template v-if="readonly">
                <Link :href="indexUrl" class="link icon-btn" :title="t('common.back')"><Icon name="chevron-left" /><span class="max-md:sr-only">{{ t('common.back') }}</span></Link>
                <Link :href="editUrl" class="btn">{{ t('common.edit') }}</Link>
            </template>
        </div>
    </div>
    <form class="adm-panel max-w-2xl" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
        <fieldset :disabled="readonly" class="contents">
            <Field :label="t('pages.page_title')" :error="form.errors.title"><input v-model="form.title" class="input" /></Field>
            <Field :label="t('pages.body')" :error="form.errors.body"><textarea v-model="form.body" rows="14" class="input" /></Field>
        </fieldset>
        <div v-if="!readonly" class="adm-actions">
            <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!form.isDirty" />
            <Link :href="indexUrl" class="link">{{ t('common.cancel') }}</Link>
        </div>
    </form>
</template>
