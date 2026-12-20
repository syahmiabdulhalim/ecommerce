<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import Icon from '../../Icon.vue';
import { t } from '../i18n';

const props = defineProps({ devices: Object, device: String, pages: Array, page: String, draft: Boolean, draftInvalid: Boolean, minutes: Number });

// Phones start on Phone, larger screens on Desktop, unless the URL asked for a size.
const device = ref(props.device ?? (matchMedia('(max-width: 40rem)').matches ? 'phone' : 'desktop'));
const pageKey = ref(props.page);
const current = computed(() => props.pages.find((p) => p.key === pageKey.value) ?? props.pages[0]);
const size = computed(() => props.devices[device.value]);

// The frame keeps its true viewport width and is scaled down to fit when the screen is narrower.
const stage = ref(null);
const room = ref(0);
let watcher;
onMounted(() => {
    watcher = new ResizeObserver(([e]) => (room.value = e.contentRect.width));
    watcher.observe(stage.value);
});
onUnmounted(() => watcher?.disconnect());
const scale = computed(() => (room.value && size.value.width > room.value ? room.value / size.value.width : 1));

const loading = ref(true);
watch(() => current.value.src, () => (loading.value = true));
</script>

<template>
    <div class="adm-head">
        <div>
            <h1>{{ t('preview.title') }}</h1>
            <p class="meta">{{ t('preview.intro') }}</p>
        </div>
        <a :href="current.src" target="_blank" rel="noopener" class="link" :aria-label="t('preview.open_label')"><Icon name="external" />{{ t('preview.open') }}</a>
    </div>
    <p v-if="draftInvalid" class="notice adm-note mb-6" role="alert"><Icon name="alert" />{{ t('preview.draft_invalid') }}</p>
    <p v-else-if="draft" class="notice adm-note mb-6" role="status"><Icon name="view" />{{ t('preview.draft_on', { minutes }) }}</p>
    <section class="adm-panel adm-preview-bar">
        <div class="adm-field">
            <span id="preview-device">{{ t('preview.device') }}</span>
            <div class="adm-tabs adm-seg" role="group" aria-labelledby="preview-device">
                <button v-for="(d, key) in devices" :key="key" type="button" :aria-pressed="device === key" @click="device = key">
                    {{ t('preview.devices.' + key) }}<span class="adm-seg__px">{{ d.width }}</span>
                </button>
            </div>
        </div>
        <label class="adm-field">
            {{ t('preview.page') }}
            <select v-model="pageKey" class="input">
                <option v-for="p in pages" :key="p.key" :value="p.key">{{ p.label }}</option>
            </select>
        </label>
    </section>
    <div ref="stage" class="adm-stage" :style="{ height: size.height * scale + 'px' }">
        <div class="adm-frame" :style="{ width: size.width + 'px', height: size.height + 'px', transform: scale < 1 ? `scale(${scale})` : undefined }" :aria-busy="loading">
            <div v-if="loading" class="skeleton adm-frame__wait" role="status"><span class="sr-only">{{ t('preview.loading') }}</span></div>
            <iframe :src="current.src" :class="{ 'is-loading': loading }" :title="t('preview.frame', { page: current.label, width: size.width })" @load="loading = false"></iframe>
        </div>
    </div>
</template>
