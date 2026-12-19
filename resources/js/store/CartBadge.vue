<script setup>
import { count } from './cart.js';
</script>

<template>
    <span v-if="count > 0" class="ml-1 rounded-full bg-brand px-2 py-0.5 text-xs text-on-brand">{{ count }}</span>
</template>
