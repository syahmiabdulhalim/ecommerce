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
    <form class="grid max-w-xl gap-6" @submit.prevent="submit">
        <fieldset v-for="(m, i) in form.methods" :key="m.key" class="well grid gap-4">
            <legend class="sr-only">{{ m.label }}</legend>
            <label class="adm-check font-display text-lg font-bold"><input v-model="m.enabled" type="checkbox" class="check" /> {{ m.label }}</label>
            <template v-if="m.key !== 'cod'">
                <Field :label="t('settings.holder_name')" :error="form.errors[`methods.${i}.holder_name`]"><input v-model="m.holder_name" class="input" /></Field>
                <Field :label="t('settings.account_number')" :error="form.errors[`methods.${i}.account_number`]"><input v-model="m.account_number" class="input" /></Field>
            </template>
            <span v-if="form.errors[`methods.${i}.key`]" class="error">{{ form.errors[`methods.${i}.key`] }}</span>
        </fieldset>
        <span v-if="form.errors.methods" class="error">{{ form.errors.methods }}</span>
        <button class="btn" :disabled="form.processing">{{ form.processing ? t('common.saving') : t('common.save') }}</button>
    </form>
</template>
