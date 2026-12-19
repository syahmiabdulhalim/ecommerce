<script setup>
import { useForm } from '@inertiajs/vue3';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import { t } from '../../i18n';

const props = defineProps({ values: Object, logo: String, tabs: Array, section: String, saveUrl: String });
const form = useForm({ ...props.values, logo: null, remove_logo: false });
const text = ['business_name', 'tagline', 'email', 'phone', 'whatsapp_number', 'address', 'plus_code', 'hero_text', 'currency_code', 'currency_symbol', 'currency_format'];
const submit = () => form.post(props.saveUrl, { forceFormData: true, preserveScroll: true });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="max-w-xl space-y-4 rounded bg-white p-4 shadow" @submit.prevent="submit">
        <Field v-for="k in text" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
            <input v-model="form[k]" class="mt-1 w-full rounded border px-3 py-2" />
        </Field>
        <Field :label="t('settings.opening_hours')" :error="form.errors.opening_hours">
            <textarea v-model="form.opening_hours" rows="3" class="mt-1 w-full rounded border px-3 py-2" />
        </Field>
        <Field :label="t('settings.currency_display_decimals')" :error="form.errors.currency_display_decimals">
            <select v-model="form.currency_display_decimals" class="mt-1 w-full rounded border px-3 py-2"><option :value="0">0</option><option :value="1">1</option><option :value="2">2</option></select>
        </Field>
        <Field :label="t('settings.logo')" :error="form.errors.logo">
            <img v-if="logo && !form.remove_logo" :src="logo" alt="" class="my-2 h-16" />
            <input type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block" @input="form.logo = $event.target.files[0]" />
        </Field>
        <label v-if="logo" class="flex items-center gap-2 text-sm"><input v-model="form.remove_logo" type="checkbox" /> {{ t('settings.remove_logo') }}</label>
        <button class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
    </form>
</template>
