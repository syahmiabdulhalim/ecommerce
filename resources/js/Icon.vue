<script setup>
// The shared line icons (resources/icons.json, also <x-icon> in Blade): 24-unit, drawn 18px, 1.5 stroke, currentColor.
import icons from '../icons.json';

defineProps({ name: { type: String, required: true } });
</script>

<template>
    <svg viewBox="0 0 24 24" class="icon" aria-hidden="true" focusable="false"><path :d="icons[name]" /></svg>
</template>
