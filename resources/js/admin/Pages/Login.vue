<script setup>
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import SubmitButton from '../Components/SubmitButton.vue';
import { t } from '../i18n';

defineProps({ demo: Object });
const form = useForm({ email: '', password: '' });
// The same wordmark as the sidebar (Layout.vue): first word, then the rest, beside the shop's square mark
const page = usePage();
const nameParts = computed(() => {
    const [first, ...rest] = page.props.store.name.trim().split(/\s+/);
    return [first, rest.join(' ')].filter(Boolean);
});
</script>

<template>
    <main class="adm-main">
        <form class="adm-panel mx-auto mt-8 max-w-sm md:mt-16" @submit.prevent="form.post($page.url)">
            <div class="grid justify-items-start gap-4">
                <p class="wordmark"><span v-for="(w, i) in nameParts" :key="i">{{ w }}</span></p>
                <h1>{{ t('login_title') }}</h1>
            </div>
            <label class="adm-field">{{ t('email') }}
                <input v-model="form.email" type="email" autocomplete="username" required class="input">
            </label>
            <label class="adm-field">{{ t('password') }}
                <input v-model="form.password" type="password" autocomplete="current-password" required class="input">
            </label>
            <p v-if="form.errors.email" class="error" role="alert">{{ form.errors.email }}</p>
            <p v-if="form.errors.password" class="error" role="alert">{{ form.errors.password }}</p>
            <p v-if="demo" class="meta">
                {{ t('demo_login_hint', { email: demo.email }) }}
                <a :href="demo.startUrl" class="link">{{ t('demo_start_new') }}</a>
            </p>
            <SubmitButton kind="btn btn-wide" :busy="form.processing" :label="t('login')" :busy-label="t('common.loading')" />
        </form>
    </main>
</template>
