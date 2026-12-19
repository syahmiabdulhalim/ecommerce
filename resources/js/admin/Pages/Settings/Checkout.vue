<script setup>
import Icon from '../../../Icon.vue';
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
    <form class="adm-panel max-w-xl gap-5" @submit.prevent="submit">
        <Field v-for="k in ['min_order', 'free_delivery_threshold', 'tax_rate']" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
            <input v-model="form[k]" inputmode="decimal" class="input" />
        </Field>
        <label class="adm-check"><input class="check" v-model="form.prices_include_tax" type="checkbox" /> {{ t('settings.prices_include_tax') }}</label>
        <button class="btn" :disabled="form.processing"><Icon name="check" />{{ form.processing ? t('common.saving') : t('common.save') }}</button>
    </form>
</template>
