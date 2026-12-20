<script setup>
import { ref } from 'vue';
import Icon from '../../Icon.vue';
import { t } from '../i18n';

// A styled file input: the native control stays (keyboard, screen readers) but is hidden behind a btn-2 label;
// the picked file names show muted beside it.
defineProps({ label: String, accept: String, multiple: Boolean });
const emit = defineEmits(['pick']);
const names = ref('');
const pick = (e) => {
    const files = [...e.target.files];
    names.value = files.map((f) => f.name).join(', ');
    emit('pick', files);
};
</script>

<template>
    <span class="adm-file">
        <label class="btn btn-2"><Icon name="plus" />{{ label }}<input type="file" class="visually-hidden" :accept="accept" :multiple="multiple" @change="pick" /></label>
        <span class="meta truncate">{{ names || t('common.no_file') }}</span>
    </span>
</template>
