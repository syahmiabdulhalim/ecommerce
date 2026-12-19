<script setup>
import { useForm } from '@inertiajs/vue3';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import { t } from '../../i18n';

const props = defineProps({ values: Object, tabs: Array, section: String, saveUrl: String });
const form = useForm({ ...props.values });
const submit = () => form.post(props.saveUrl, { preserveScroll: true });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="max-w-xl space-y-4 rounded bg-white p-4 shadow" @submit.prevent="submit">
        <Field v-for="k in ['primary', 'accent', 'background']" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
            <span class="mt-1 flex items-center gap-2"><input v-model="form[k]" type="color" class="h-10 w-14" /><input v-model="form[k]" maxlength="7" class="rounded border px-3 py-2" /></span>
        </Field>
        <Field :label="t('settings.button_text')" :error="form.errors.button_text">
            <select v-model="form.button_text" class="mt-1 w-full rounded border px-3 py-2"><option value="white">{{ t('settings.white') }}</option><option value="black">{{ t('settings.black') }}</option></select>
        </Field>
        <p class="rounded px-3 py-2 text-sm" :style="{ background: form.primary, color: form.button_text }">{{ t('settings.button_text') }}</p>
        <button class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
    </form>
</template>
