<script setup>
defineProps({ label: String, error: String });
</script>

<template>
    <label class="block text-sm">{{ label }}
        <slot />
        <span v-if="error" class="block text-red-700">{{ error }}</span>
    </label>
</template>
