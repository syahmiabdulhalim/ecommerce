<script setup>
// One delegated listener for every add-to-cart button on the page; the toast is the mini cart.
import { ref, onMounted } from 'vue';
import { add, t } from './cart.js';

const cartUrl = document.body.dataset.cartUrl;
const shown = ref(false);
let timer;

onMounted(() => {
    document.addEventListener('click', (e) => {
        const b = e.target.closest('button[data-variant-id]');
        if (!b || b.disabled) return;
        add(Number(b.dataset.variantId), b.dataset.priceMinor ? Number(b.dataset.priceMinor) : null);
        shown.value = true;
        clearTimeout(timer);
        timer = setTimeout(() => (shown.value = false), 4000);
    });
});
</script>

<template>
    <div v-if="shown" role="status" class="fixed inset-x-4 bottom-4 z-50 flex items-center justify-between rounded bg-neutral-900 px-4 py-3 text-white shadow-lg sm:left-auto sm:w-80">
        <span>{{ t('added') }}</span>
        <a :href="cartUrl" class="font-semibold underline">{{ t('view_cart') }}</a>
    </div>
</template>
