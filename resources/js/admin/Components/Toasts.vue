<script setup>
import Icon from '../../Icon.vue';
import { dismiss, toasts } from '../toast';
import { t } from '../i18n';
</script>

<template>
    <div class="toasts" :aria-label="t('common.notifications')" role="region">
        <TransitionGroup name="toast">
            <div v-for="x in toasts" :key="x.id" class="toast" :class="'is-' + x.type" :role="x.type === 'error' ? 'alert' : 'status'">
                <Icon :name="x.type === 'error' ? 'alert' : 'check'" />
                <span class="toast__text">{{ x.text }}</span>
                <button v-if="x.action" type="button" class="link" @click="dismiss(x.id); x.action()"><Icon name="refresh" />{{ x.actionLabel }}</button>
                <button type="button" class="link icon-btn" :aria-label="t('common.dismiss')" :title="t('common.dismiss')" @click="dismiss(x.id)"><Icon name="close" /></button>
            </div>
        </TransitionGroup>
    </div>
</template>
