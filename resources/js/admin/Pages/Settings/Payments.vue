<script setup>
import { useForm } from '@inertiajs/vue3';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';

const props = defineProps({ values: Array, tabs: Array, section: String, saveUrl: String });
const form = useForm({ methods: props.values.map((m) => ({ ...m })) });
const submit = () => form.post(props.saveUrl, { preserveScroll: true });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="adm-panel max-w-xl" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
        <fieldset v-for="(m, i) in form.methods" :key="m.key" class="grid gap-4 border-t border-rule pt-5 first-of-type:border-0 first-of-type:pt-0">
            <legend class="sr-only">{{ m.label }}</legend>
            <label class="adm-check font-display text-lg font-bold"><input v-model="m.enabled" type="checkbox" class="check" /> {{ m.label }}</label>
            <template v-if="m.key !== 'cod'">
                <Field :label="t('settings.holder_name')" :error="form.errors[`methods.${i}.holder_name`]"><input v-model="m.holder_name" class="input" /></Field>
                <Field :label="t('settings.account_number')" :error="form.errors[`methods.${i}.account_number`]"><input v-model="m.account_number" class="input" /></Field>
            </template>
            <span v-if="form.errors[`methods.${i}.key`]" class="error">{{ form.errors[`methods.${i}.key`] }}</span>
        </fieldset>
        <span v-if="form.errors.methods" class="error">{{ form.errors.methods }}</span>
        <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!form.isDirty" />
    </form>
</template>
