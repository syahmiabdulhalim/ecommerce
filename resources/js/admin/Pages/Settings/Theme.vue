<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Icon from '../../../Icon.vue';
import SettingsTabs from '../../Components/SettingsTabs.vue';
import Field from '../../Components/Field.vue';
import SubmitButton from '../../Components/SubmitButton.vue';
import ErrorSummary from '../../Components/ErrorSummary.vue';
import { t } from '../../i18n';
import { TEXT, normHex, ratio, bestText, shown, fix } from '../../contrast';

const props = defineProps({ values: Object, presets: Object, ink: String, min: Object, shopName: String, previewUrl: String, prices: Array, tabs: Array, section: String, saveUrl: String });
const form = useForm({ ...props.values });
const submit = () => form.post(props.saveUrl, { preserveScroll: true });
const COLOURS = ['primary', 'accent', 'background'];

// Per colour: its normalised hex, the text it carries (auto unless overridden), and whether that pair passes.
const checks = computed(() =>
    Object.fromEntries(
        COLOURS.map((k) => {
            const hex = normHex(form[k]);
            if (!hex) return [k, { hex: null }];
            const text = k === 'background' ? null : form[k + '_text'] || bestText(hex);
            const against = text ? TEXT[text] : props.ink;
            const r = ratio(hex, against);
            return [k, { hex, text, against, r, ok: r >= props.min[k] }];
        }),
    ),
);
const shade = (k, fallback) => checks.value[k].hex ?? fallback;
const previewStyle = computed(() => ({
    '--color-paper': shade('background', '#FFFFFF'),
    '--color-field': shade('primary', '#2E7D32'),
    '--color-field-ink': TEXT[checks.value.primary.text ?? 'white'],
    '--color-mark': shade('accent', '#C66B1B'),
    '--color-mark-ink': TEXT[checks.value.accent.text ?? 'white'],
}));

// The real shop with the unsaved colours, in a new tab so this form keeps its changes; the server re-checks them.
const shopPreview = computed(() => props.previewUrl + '?' + new URLSearchParams(Object.fromEntries([...COLOURS, 'primary_text', 'accent_text'].map((k) => [k, form[k] ?? '']))));
const pick = (k, e) => (form[k] = e.target.value.toUpperCase());
const tidy = (k) => (form[k] = normHex(form[k]) ?? form[k]);
const fixIt = (k) => (form[k] = fix(checks.value[k].hex, checks.value[k].against, props.min[k]));
const usePreset = (p) => Object.assign(form, p, { primary_text: '', accent_text: '' });
</script>

<template>
    <SettingsTabs :tabs="tabs" :current="section" />
    <form class="adm-theme" @submit.prevent="submit">
        <div class="grid min-w-0 content-start gap-6">
            <section class="adm-panel">
                <h2>{{ t('settings.presets') }}</h2>
                <p class="meta">{{ t('settings.presets_hint') }}</p>
                <div class="adm-presets">
                    <button v-for="(p, key) in presets" :key="key" type="button" class="adm-preset" @click="usePreset(p)">
                        <span class="adm-preset__dots" aria-hidden="true"><i v-for="k in COLOURS" :key="k" :style="{ background: p[k] }"></i></span>
                        {{ t('settings.preset_names.' + key) }}
                    </button>
                </div>
            </section>
            <section class="adm-panel">
                <h2>{{ t('settings.colours') }}</h2>
                <ErrorSummary :errors="form.errors" />
                <Field v-for="k in COLOURS" :key="k" :label="t('settings.' + k)" :error="form.errors[k]">
                    <span class="flex items-end gap-3">
                        <input :value="checks[k].hex ?? '#000000'" type="color" class="adm-swatch" :aria-label="t('settings.' + k)" @input="pick(k, $event)" />
                        <input v-model="form[k]" maxlength="9" class="input w-32 tabular-nums" autocomplete="off" spellcheck="false" @blur="tidy(k)" />
                    </span>
                    <span class="adm-contrast" aria-live="polite">
                        <span v-if="!checks[k].hex" class="adm-chip is-bad"><Icon name="close" />{{ t('settings.not_a_colour') }}</span>
                        <span v-else-if="checks[k].ok" class="adm-chip is-ok"><Icon name="check" />{{ t('settings.readable', { ratio: shown(checks[k].r) }) }}</span>
                        <template v-else>
                            <span class="adm-chip is-bad"><Icon name="close" />{{ t('settings.unreadable', { ratio: shown(checks[k].r), min: min[k] }) }}</span>
                            <button type="button" class="btn btn-2" @click.prevent="fixIt(k)"><Icon name="refresh" />{{ t('settings.fix') }}</button>
                        </template>
                    </span>
                    <span class="hint">{{ t('settings.' + k + '_hint') }}</span>
                </Field>
                <details class="adm-advanced" :open="!!(values.primary_text || values.accent_text || form.errors.primary_text || form.errors.accent_text) || undefined">
                    <summary><Icon name="chevron-right" />{{ t('settings.advanced') }}</summary>
                    <div class="grid gap-5">
                        <p class="meta">{{ t('settings.advanced_hint') }}</p>
                        <Field v-for="k in ['primary', 'accent']" :key="k" :label="t('settings.' + k + '_text')" :error="form.errors[k + '_text']">
                            <select v-model="form[k + '_text']" class="input">
                                <option value="">{{ t('settings.auto', { text: t('settings.' + (checks[k].hex ? bestText(checks[k].hex) : 'white')).toLowerCase() }) }}</option>
                                <option value="white">{{ t('settings.white') }}</option>
                                <option value="black">{{ t('settings.black') }}</option>
                            </select>
                        </Field>
                    </div>
                </details>
                <div class="adm-actions">
                    <SubmitButton :busy="form.processing" icon="check" :label="t('common.save')" :unchanged="!form.isDirty" />
                </div>
            </section>
        </div>
        <aside class="adm-panel adm-theme__side" :aria-label="t('settings.preview')">
            <h2>{{ t('settings.preview') }}</h2>
            <p class="meta">{{ t('settings.preview_hint') }}</p>
            <div class="adm-preview" :style="previewStyle" aria-hidden="true">
                <div class="adm-preview__head"><span class="adm-preview__logo"></span>{{ shopName }}</div>
                <article class="card">
                    <div class="card__media"><span class="tag-sale">{{ t('settings.preview_sale') }}</span></div>
                    <span class="card__name">{{ t('settings.preview_product') }}</span>
                    <p class="price card__price">{{ prices[0] }} <s>{{ prices[1] }}</s></p>
                    <span class="btn btn-wide"><Icon name="cart-plus" />{{ t('settings.preview_add') }}</span>
                </article>
            </div>
            <a :href="shopPreview" target="_blank" rel="noopener" class="btn btn-2 btn-wide mt-4" :aria-label="t('settings.preview_in_shop_label')"><Icon name="external" />{{ t('settings.preview_in_shop') }}</a>
        </aside>
    </form>
</template>
