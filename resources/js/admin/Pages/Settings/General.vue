<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import FilePick from '../../Components/FilePick.vue';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';

const props = defineProps({ values: Object, logo: String, tabs: Array, section: String, saveUrl: String });
const form = useForm({ ...props.values, logo: null, remove_logo: false });
// Long form as stacked panels (design.md): the shop, how to reach it, its money
const panels = {
    shop: ['business_name', 'tagline', 'hero_text'],
    contact: ['email', 'phone', 'whatsapp_number', 'address', 'plus_code'],
    money: ['currency_code', 'currency_symbol'],
};
// The same swap as App\Support\Money::format, on 1,250
const example = computed(() => String(form.currency_format ?? '').replace('{code}', form.currency_code ?? '').replace('{symbol}', form.currency_symbol ?? '')
    .replace('{amount}', (1250).toLocaleString('en-US', { minimumFractionDigits: Number(form.currency_display_decimals) || 0, maximumFractionDigits: Number(form.currency_display_decimals) || 0 })));
const submit = () => form.post(props.saveUrl, { forceFormData: true, preserveScroll: true });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="grid max-w-xl gap-6" @submit.prevent="submit">
        <ErrorSummary :errors="form.errors" />
        <section class="adm-panel">
            <h2>{{ t('settings.panel_shop') }}</h2>
            <Field v-for="k in panels.shop" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
                <input v-model="form[k]" class="input" :aria-invalid="!!form.errors[k] || undefined" />
            </Field>
            <div class="adm-field">
                <span>{{ t('settings.logo') }}</span>
                <img v-if="logo && !form.remove_logo" :src="logo" alt="" class="h-16 w-auto justify-self-start" />
                <FilePick :label="t('settings.choose_logo')" accept="image/jpeg,image/png,image/webp" @pick="form.logo = $event[0] ?? null" />
                <span v-if="form.errors.logo" class="error">{{ form.errors.logo }}</span>
            </div>
            <label v-if="logo" class="adm-check"><input v-model="form.remove_logo" type="checkbox" class="check" /> {{ t('settings.remove_logo') }}</label>
            <span v-if="form.errors.remove_logo" class="error">{{ form.errors.remove_logo }}</span>
        </section>
        <section class="adm-panel">
            <h2>{{ t('settings.panel_contact') }}</h2>
            <Field v-for="k in panels.contact" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
                <input v-model="form[k]" class="input" :aria-invalid="!!form.errors[k] || undefined" />
            </Field>
            <Field :label="t('settings.opening_hours')" :error="form.errors.opening_hours">
                <textarea v-model="form.opening_hours" rows="3" class="input" :aria-invalid="!!form.errors.opening_hours || undefined" />
            </Field>
        </section>
        <section class="adm-panel">
            <h2>{{ t('settings.panel_money') }}</h2>
            <Field v-for="k in panels.money" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
                <input v-model="form[k]" class="input" :aria-invalid="!!form.errors[k] || undefined" />
            </Field>
            <Field :label="t('settings.currency_format')" :error="form.errors.currency_format">
                <input v-model="form.currency_format" class="input" aria-describedby="fmt-hint fmt-example" :aria-invalid="!!form.errors.currency_format || undefined" />
                <span id="fmt-hint" class="hint mt-0 font-normal">{{ t('settings.currency_format_hint') }}</span>
                <span id="fmt-example" class="hint mt-0 font-normal" aria-live="polite">{{ t('settings.currency_format_example', { example: example }) }}</span>
            </Field>
            <Field :label="t('settings.currency_display_decimals')" :error="form.errors.currency_display_decimals">
                <select v-model="form.currency_display_decimals" class="input"><option :value="0">0</option><option :value="1">1</option><option :value="2">2</option></select>
            </Field>
            <div class="adm-actions">
                <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!form.isDirty" />
            </div>
        </section>
    </form>
</template>
