<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

// A figure that counts up to its value. The exact value is always in the DOM for screen readers and tests;
// the counting copy beside it is decorative and ends on the same text.
const props = defineProps({ value: [String, Number] });
const shown = ref(String(props.value));
let frame;

const run = () => {
    cancelAnimationFrame(frame);
    const text = String(props.value);
    const m = text.match(/\d[\d,]*(\.\d+)?/);
    if (!m || !matchMedia('(prefers-reduced-motion: no-preference)').matches) return (shown.value = text);
    const target = Number(m[0].replace(/,/g, ''));
    const decimals = m[1] ? m[1].length - 1 : 0;
    const fmt = (n) => n.toLocaleString('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals, useGrouping: m[0].includes(',') });
    const start = performance.now();
    const step = (now) => {
        const p = Math.min(1, (now - start) / 600);
        shown.value = p < 1 ? text.replace(m[0], fmt(target * (1 - (1 - p) ** 3))) : text;
        if (p < 1) frame = requestAnimationFrame(step);
    };
    frame = requestAnimationFrame(step);
};
onMounted(run);
watch(() => props.value, run);
onBeforeUnmount(() => cancelAnimationFrame(frame));
</script>

<template>
    <span class="visually-hidden">{{ value }}</span><span aria-hidden="true" class="tabular-nums">{{ shown }}</span>
</template>
