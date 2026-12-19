<script setup>
import { ref, watch } from 'vue';
import { count } from './cart.js';

// a small bump when the count changes (CSS keeps it still under reduced motion)
const badge = ref(null);
watch(count, (n, old) => {
    if (!badge.value || n <= old) return;
    badge.value.classList.remove('is-bump');
    void badge.value.offsetWidth;
    badge.value.classList.add('is-bump');
});
</script>

<template>
    <span v-if="count > 0" ref="badge" class="badge">{{ count }}</span>
</template>
