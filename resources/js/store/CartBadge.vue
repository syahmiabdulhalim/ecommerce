<script setup>
import { count } from './cart.js';
</script>

<template>
    <span v-if="count > 0" class="badge">{{ count }}</span>
</template>
