<script setup>
import { Link } from '@inertiajs/vue3';
import { t } from '../i18n';
import Icon from '../../Icon.vue';

// One row's icon actions. A url prop shows a link; an on* handler shows a button. Callers leave out what the user cannot do.
defineProps({
    view: String, onView: Function, viewLabel: String,
    edit: String, onEdit: Function, onDelete: Function, name: String,
});
const label = (text, name) => (name ? `${text}: ${name}` : text);
</script>

<template>
    <span class="adm-row-actions">
        <Link v-if="view" :href="view" :aria-label="label(viewLabel ?? t('common.view'), name)" :title="viewLabel ?? t('common.view')">
            <Icon name="view" />
        </Link>
        <button v-else-if="onView" type="button" :aria-label="label(t('common.view'), name)" :title="t('common.view')" @click="onView">
            <Icon name="view" />
        </button>
        <Link v-if="edit" :href="edit" :aria-label="label(t('common.edit'), name)" :title="t('common.edit')">
            <Icon name="edit" />
        </Link>
        <button v-else-if="onEdit" type="button" :aria-label="label(t('common.edit'), name)" :title="t('common.edit')" @click="onEdit">
            <Icon name="edit" />
        </button>
        <button v-if="onDelete" type="button" class="is-danger" :aria-label="label(t('common.delete'), name)" :title="t('common.delete')" @click="onDelete">
            <Icon name="delete" />
        </button>
    </span>
</template>
