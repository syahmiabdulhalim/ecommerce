<script setup>
import { Link } from '@inertiajs/vue3';
import RowActions from '../../Components/RowActions.vue';
import { t } from '../../i18n';

defineProps({ pages: Array });
</script>

<template>
    <h1 class="mb-8">{{ t('pages.title') }}</h1>
    <ul class="rows max-w-3xl">
        <li v-for="p in pages" :key="p.key" class="adm-row">
            <span class="adm-row__main"><Link :href="p.editUrl" class="font-medium underline underline-offset-4">{{ t('pages.names.' + p.key) }}</Link>
            <span v-if="!p.filled" class="tag-out text-xs">{{ t('pages.empty') }}</span></span>
            <RowActions :name="t('pages.names.' + p.key)" :view="p.viewUrl" external :edit="p.editUrl" />
        </li>
    </ul>
</template>
