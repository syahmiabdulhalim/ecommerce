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
        <Field v-for="k in ['min_order', 'free_delivery_threshold', 'tax_rate']" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
            <input v-model="form[k]" inputmode="decimal" class="input" />
        </Field>
        <label class="adm-check"><input class="check" v-model="form.prices_include_tax" type="checkbox" /> {{ t('settings.prices_include_tax') }}</label>
        <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!form.isDirty" />
    </form>
</template>
