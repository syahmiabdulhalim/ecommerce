<script setup>
import Icon from '../../Icon.vue';
import { onBeforeUnmount, onMounted, ref, useId, watch } from 'vue';
import { t } from '../i18n';

// Native <dialog>: showModal traps focus and Esc closes it; we return focus to the opener and keep `open` in step.
const props = defineProps({ open: Boolean, title: String });
const emit = defineEmits(['close']);
const el = ref(null);
const id = useId();
let opener = null;

// focus the first control of the content (or its [autofocus]), not the Close button in the head
const show = () => {
    if (!el.value || el.value.open) return;
    opener = document.activeElement;
    el.value.showModal();
    const body = el.value.querySelector('.dlg__content');
    (body.querySelector('[autofocus]') ?? body.querySelector('input, select, textarea, button'))?.focus();
};
watch(() => props.open, (v) => (v ? show() : el.value?.open && el.value.close()), { flush: 'post' });
onMounted(() => props.open && show());
onBeforeUnmount(() => el.value?.open && el.value.close());
const closed = () => { opener?.focus?.(); opener = null; if (props.open) emit('close'); };
// a click on the dialog box itself (not its body) is a click on the backdrop
const backdrop = (e) => e.target === el.value && el.value.close();
</script>

<template>
    <dialog ref="el" class="dlg" :aria-labelledby="id" @close="closed" @click="backdrop">
        <div class="dlg__head">
            <h2 :id="id" class="dlg__title">{{ title }}</h2>
            <button type="button" class="link icon-btn dlg__close" :aria-label="t('common.close')" :title="t('common.close')" @click="el.close()"><Icon name="close" /></button>
        </div>
        <div class="dlg__content"><slot /></div>
    </dialog>
</template>
