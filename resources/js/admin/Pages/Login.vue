<script setup>
import { useForm } from '@inertiajs/vue3';
import { t } from '../i18n';

defineProps({ demo: Object });
const form = useForm({ email: '', password: '' });
</script>

<template>
    <form class="mx-auto mt-16 max-w-sm space-y-4 rounded bg-white p-6 shadow" @submit.prevent="form.post($page.url)">
        <h1 class="text-xl font-semibold">{{ t('login_title') }}</h1>
        <label class="block text-sm">{{ t('email') }}
            <input v-model="form.email" type="email" autocomplete="username" required class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <label class="block text-sm">{{ t('password') }}
            <input v-model="form.password" type="password" autocomplete="current-password" required class="mt-1 w-full rounded border px-3 py-2">
        </label>
        <p v-if="form.errors.email" class="text-sm text-red-700" role="alert">{{ form.errors.email }}</p>
        <p v-if="demo" class="text-sm text-neutral-600">
            {{ t('demo_login_hint', { email: demo.email }) }}
            <a :href="demo.startUrl" class="underline">{{ t('demo_start_new') }}</a>
        </p>
        <button :disabled="form.processing" class="w-full rounded bg-neutral-900 px-3 py-2 text-white disabled:opacity-50">{{ t('login') }}</button>
    </form>
</template>
