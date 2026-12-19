<script setup>
// Renders nothing: swaps server-rendered per-variant strings into the product page when a radio changes.
import { onMounted } from 'vue';

onMounted(() => {
    const $ = (s) => document.querySelector(s);
    const text = (sel, v) => { const el = $(sel); if (el) el.textContent = v; };
    document.querySelectorAll('input[name=variant]').forEach((r) => r.addEventListener('change', () => {
        const d = r.dataset;
        const btn = $('button[data-add]');
        btn.dataset.variantId = d.variantId;
        btn.dataset.priceMinor = d.priceMinor;
        btn.querySelector('[data-label]').textContent = d.label;
        text('[data-price]', d.price);
        text('[data-regular]', d.regular);
        text('[data-badge]', d.badge);
        const ask = $('a[data-ask]');
        if (ask && d.askHref) ask.href = d.askHref;
    }));
});
</script>

<template><span hidden></span></template>
