<script setup>
// Every admin save: a spinner and "Saving..." while busy; disabled with a visible reason when offline or unchanged.
import Icon from '../../Icon.vue';
import { computed, useId } from 'vue';
import { online } from '../../online';
import { t } from '../i18n';

defineOptions({ inheritAttrs: false });
const props = defineProps({ busy: Boolean, label: String, busyLabel: String, icon: String, unchanged: Boolean, kind: { type: String, default: 'btn' } });
const id = useId();
const reason = computed(() => (!online.value ? t('common.offline_reason') : props.unchanged ? t('common.no_changes') : ''));
</script>

<template>
    <button v-bind="$attrs" :class="kind" :disabled="busy || !!reason" :aria-busy="busy || undefined" :aria-describedby="reason ? id : undefined">
        <span v-if="busy" class="spinner" aria-hidden="true"></span><Icon v-else-if="icon" :name="icon" />{{ busy ? busyLabel || t('common.saving') : label }}
    </button>
    <span v-if="reason && !busy" :id="id" class="meta">{{ reason }}</span>
</template>
