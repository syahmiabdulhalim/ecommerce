<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { t } from '../i18n';

defineProps({ items: Array });
const errors = usePage().props.errors;
const toggle = (i) => (i.waived ? router.delete(i.waiveUrl, { preserveScroll: true }) : router.post(i.waiveUrl, {}, { preserveScroll: true }));
</script>

<template>
    <h1 class="mb-1 text-xl font-semibold">{{ t('checklist.title') }}</h1>
    <p class="mb-4 text-sm text-neutral-600">{{ t('checklist.intro') }}</p>
    <p v-if="errors.key" class="mb-3 text-red-700">{{ errors.key }}</p>
    <ul class="divide-y rounded bg-white text-sm shadow">
        <li v-for="i in items" :key="i.key" class="flex items-center justify-between gap-3 p-3">
            <span><span class="mr-2 inline-block w-24 rounded px-2 py-0.5 text-center text-xs" :class="i.done ? 'bg-green-100 text-green-900' : i.waived ? 'bg-neutral-200' : 'bg-amber-100 text-amber-900'">{{ i.done ? t('checklist.done') : i.waived ? t('checklist.waived') : t('checklist.todo') }}</span>{{ i.label }}</span>
            <button v-if="!i.done" class="underline" @click="toggle(i)">{{ i.waived ? t('checklist.unwaive') : t('checklist.waive') }}</button>
        </li>
    </ul>
</template>
