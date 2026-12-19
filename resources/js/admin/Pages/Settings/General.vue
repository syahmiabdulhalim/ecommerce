<script setup>
import { useForm } from '@inertiajs/vue3';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';

const props = defineProps({ values: Object, logo: String, tabs: Array, section: String, saveUrl: String });
const form = useForm({ ...props.values, logo: null, remove_logo: false });
const text = ['business_name', 'tagline', 'email', 'phone', 'whatsapp_number', 'address', 'plus_code', 'hero_text', 'currency_code', 'currency_symbol', 'currency_format'];
const submit = () => form.post(props.saveUrl, { forceFormData: true, preserveScroll: true });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="adm-panel max-w-xl gap-5" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
        <Field v-for="k in text" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
            <input v-model="form[k]" class="input" />
        </Field>
        <Field :label="t('settings.opening_hours')" :error="form.errors.opening_hours">
            <textarea v-model="form.opening_hours" rows="3" class="input" />
        </Field>
        <Field :label="t('settings.currency_display_decimals')" :error="form.errors.currency_display_decimals">
            <select v-model="form.currency_display_decimals" class="input"><option :value="0">0</option><option :value="1">1</option><option :value="2">2</option></select>
        </Field>
        <Field :label="t('settings.logo')" :error="form.errors.logo">
            <img v-if="logo && !form.remove_logo" :src="logo" alt="" class="h-16 w-auto justify-self-start" />
            <input type="file" accept="image/jpeg,image/png,image/webp" class="text-sm font-normal" @input="form.logo = $event.target.files[0]" />
        </Field>
        <label v-if="logo" class="adm-check"><input v-model="form.remove_logo" type="checkbox" class="check" /> {{ t('settings.remove_logo') }}</label>
        <span v-if="form.errors.remove_logo" class="error">{{ form.errors.remove_logo }}</span>
        <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!form.isDirty" />
    </form>
</template>
