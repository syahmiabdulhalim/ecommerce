<script setup>
import { router, usePage } from '@inertiajs/vue3';
import Icon from '../../Icon.vue';
import { t } from '../i18n';

defineProps({ items: Array });
const errors = usePage().props.errors;
const toggle = (i) => (i.waived ? router.delete(i.waiveUrl, { preserveScroll: true }) : router.post(i.waiveUrl, {}, { preserveScroll: true }));
</script>

<template>
    <h1 class="mb-2">{{ t('checklist.title') }}</h1>
    <p class="meta mb-8">{{ t('checklist.intro') }}</p>
    <p v-if="errors.key" class="error mb-4">{{ errors.key }}</p>
    <ul class="rows adm-checklist max-w-3xl">
        <li v-for="i in items" :key="i.key" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <span class="flex items-center gap-3">
                <Icon v-if="i.done" name="check" class="adm-tick-done" aria-hidden="true" />
                <span v-else class="adm-tick" :class="{ 'is-waived': i.waived }" aria-hidden="true"></span>
                <span :class="{ 'text-muted': i.done || i.waived }">{{ i.label }}</span>
            </span>
            <span class="flex items-center gap-4 pl-6 text-sm">
                <span :class="i.done || i.waived ? 'text-muted' : 'font-medium'">{{ i.done ? t('checklist.done') : i.waived ? t('checklist.waived') : t('checklist.todo') }}</span>
                <button v-if="!i.done" class="link" @click="toggle(i)">{{ i.waived ? t('checklist.unwaive') : t('checklist.waive') }}</button>
            </span>
        </li>
    </ul>
</template>
