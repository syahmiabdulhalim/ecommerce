<script setup>
import { Link } from '@inertiajs/vue3';
import { t } from '../i18n';

// One row's icon actions. A url prop shows a link; an on* handler shows a button. Callers leave out what the user cannot do.
defineProps({
    view: String, onView: Function, viewLabel: String,
    edit: String, onEdit: Function, onDelete: Function, name: String,
});
// 24-unit line icons, drawn at 18px with a 1.5 stroke in currentColor
const icons = {
    view: 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
    edit: 'M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4Z M13.5 6.5l4 4',
    delete: 'M4 7h16 M10 11v6 M14 11v6 M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12 M9 7V4h6v3',
};
const label = (text, name) => (name ? `${text}: ${name}` : text);
</script>

<template>
    <span class="adm-row-actions">
        <Link v-if="view" :href="view" :aria-label="label(viewLabel ?? t('common.view'), name)" :title="viewLabel ?? t('common.view')">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.view" /></svg>
        </Link>
        <button v-else-if="onView" type="button" :aria-label="label(t('common.view'), name)" :title="t('common.view')" @click="onView">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.view" /></svg>
        </button>
        <Link v-if="edit" :href="edit" :aria-label="label(t('common.edit'), name)" :title="t('common.edit')">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.edit" /></svg>
        </Link>
        <button v-else-if="onEdit" type="button" :aria-label="label(t('common.edit'), name)" :title="t('common.edit')" @click="onEdit">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.edit" /></svg>
        </button>
        <button v-if="onDelete" type="button" class="is-danger" :aria-label="label(t('common.delete'), name)" :title="t('common.delete')" @click="onDelete">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons.delete" /></svg>
        </button>
    </span>
</template>
