<script setup>
import Icon from '../../Icon.vue';

// Rendered by bootstrap/app.php for an admin visit that fails (403, 404, 429, 5xx); the shell may be unavailable, so it stands alone.
defineProps({ status: Number, title: String, hint: String, backUrl: String, backLabel: String });
</script>

<template>
    <main class="adm-main">
        <div class="empty empty--sheet mx-auto mt-8 max-w-lg md:mt-16">
            <span class="empty__icon"><Icon :name="status === 403 ? 'lock' : 'alert'" /></span>
            <p class="meta tabular-nums">{{ status }}</p>
            <h1 class="empty__title">{{ title }}</h1>
            <p class="empty__hint">{{ hint }}</p>
            <div class="empty__actions"><a :href="backUrl" class="btn"><Icon name="chevron-left" />{{ backLabel }}</a></div>
        </div>
    </main>
</template>
