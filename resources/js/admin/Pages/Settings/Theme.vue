<script setup>
import { useForm } from '@inertiajs/vue3';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';

const props = defineProps({ values: Object, tabs: Array, section: String, saveUrl: String });
const form = useForm({ ...props.values });
const submit = () => form.post(props.saveUrl, { preserveScroll: true });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="adm-panel max-w-xl gap-5" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
        <Field v-for="k in ['primary', 'accent', 'background']" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
            <span class="flex items-end gap-3"><input v-model="form[k]" type="color" class="h-12 w-14 shrink-0 cursor-pointer rounded-control bg-transparent" /><input v-model="form[k]" maxlength="7" class="input w-32 tabular-nums" /></span>
        </Field>
        <Field :label="t('settings.button_text')" :error="form.errors.button_text">
            <select v-model="form.button_text" class="input"><option value="white">{{ t('settings.white') }}</option><option value="black">{{ t('settings.black') }}</option></select>
        </Field>
        <p class="inline-flex min-h-13 items-center justify-self-start px-6 font-medium" :style="{ background: form.primary, color: form.button_text }">{{ t('settings.button_text') }}</p>
        <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!form.isDirty" />
    </form>
</template>
