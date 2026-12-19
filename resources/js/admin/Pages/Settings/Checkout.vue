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
        <Field v-for="k in ['min_order', 'free_delivery_threshold', 'tax_rate']" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
            <input v-model="form[k]" inputmode="decimal" class="mt-1 w-full rounded border px-3 py-2" />
        </Field>
        <label class="flex items-center gap-2 text-sm"><input v-model="form.prices_include_tax" type="checkbox" /> {{ t('settings.prices_include_tax') }}</label>
        <button class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
    </form>
</template>
