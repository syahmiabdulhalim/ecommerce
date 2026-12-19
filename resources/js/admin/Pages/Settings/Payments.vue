<script setup>
import { useForm } from '@inertiajs/vue3';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import { t } from '../../i18n';

const props = defineProps({ values: Array, tabs: Array, section: String, saveUrl: String });
const form = useForm({ methods: props.values.map((m) => ({ ...m })) });
const submit = () => form.post(props.saveUrl, { preserveScroll: true });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="max-w-xl space-y-4" @submit.prevent="submit">
        <fieldset v-for="(m, i) in form.methods" :key="m.key" class="space-y-3 rounded bg-white p-4 shadow">
            <legend class="sr-only">{{ m.label }}</legend>
            <label class="flex items-center gap-2 font-medium"><input v-model="m.enabled" type="checkbox" /> {{ m.label }}</label>
            <template v-if="m.key !== 'cod'">
                <Field :label="t('settings.holder_name')" :error="form.errors[`methods.${i}.holder_name`]"><input v-model="m.holder_name" class="mt-1 w-full rounded border px-3 py-2" /></Field>
                <Field :label="t('settings.account_number')" :error="form.errors[`methods.${i}.account_number`]"><input v-model="m.account_number" class="mt-1 w-full rounded border px-3 py-2" /></Field>
            </template>
            <span v-if="form.errors[`methods.${i}.key`]" class="text-red-700">{{ form.errors[`methods.${i}.key`] }}</span>
        </fieldset>
        <span v-if="form.errors.methods" class="text-red-700">{{ form.errors.methods }}</span>
        <button class="rounded bg-neutral-900 px-4 py-2 text-sm text-white disabled:opacity-50" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
    </form>
</template>
