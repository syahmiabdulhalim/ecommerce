<script setup>
defineProps({ label: String, error: String });
</script>

<template>
    <label class="adm-field">{{ label }}
        <slot />
        <span v-if="error" class="error">{{ error }}</span>
    </label>
</template>
