<script setup>
// A form's errors at its top (role=alert); each one moves focus to its field.
import Icon from '../../Icon.vue';
import { computed, ref } from 'vue';
import { t } from '../i18n';

const props = defineProps({ errors: Object });
const list = computed(() => [...new Set(Object.values(props.errors ?? {}))]);
const el = ref(null);
// shortcut: finds the field by the error text printed under it, not by name; a message shown nowhere else focuses nothing.
const go = (msg) => {
    const scope = el.value.closest('form, .dlg, .adm-main') ?? document;
    const err = [...scope.querySelectorAll('.error')].find((e) => e.textContent.trim() === msg);
    err?.closest('label, .adm-field, td, div')?.querySelector('input, select, textarea')?.focus();
};
</script>

<template>
    <div v-if="list.length" ref="el" class="err-summary" role="alert">
        <p class="err-summary__title"><Icon name="alert" />{{ t('common.errors_title', { n: list.length }) }}</p>
        <ul><li v-for="m in list" :key="m"><a href="#" class="link" @click.prevent="go(m)">{{ m }}</a></li></ul>
    </div>
</template>
