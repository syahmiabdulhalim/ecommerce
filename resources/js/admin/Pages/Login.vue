<script setup>
import { computed, ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import SubmitButton from '../Components/SubmitButton.vue';
import { t } from '../i18n';

defineProps({ demo: Object, demoAccounts: Array });
const form = useForm({ email: '', password: '' });
const page = usePage();
// Fills the form only; the visitor still presses Log in, so the normal POST, throttle and errors apply.
const formEl = ref(null);
function useAccount(a) {
    form.email = a.email;
    form.password = a.password;
    form.clearErrors();
    formEl.value.querySelector('.btn-wide').focus();
}
// The same wordmark as the sidebar (Layout.vue): first word, then the rest, beside the shop's square mark
const nameParts = computed(() => {
    const [first, ...rest] = page.props.store.name.trim().split(/\s+/);
    return [first, rest.join(' ')].filter(Boolean);
});
</script>

<template>
    <main class="adm-main">
        <form ref="formEl" class="adm-panel mx-auto mt-8 max-w-sm md:mt-16" @submit.prevent="form.post($page.url)">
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
            <p v-if="demo && !demoAccounts?.length" class="meta">
                {{ t('demo_login_hint', { email: demo.email }) }}
                <a :href="demo.startUrl" class="link">{{ t('demo_start_new') }}</a>
            </p>
            <SubmitButton kind="btn btn-wide" :busy="form.processing" :label="t('login')" :busy-label="t('common.loading')" />
        </form>
        <section v-if="demoAccounts?.length" class="adm-panel mx-auto mt-6 max-w-sm" aria-labelledby="demo-accounts">
            <div class="grid gap-1">
                <h2 id="demo-accounts" class="adm-panel__legend">{{ t('demo_accounts.title') }}</h2>
                <p class="meta">{{ t('demo_accounts.note') }}</p>
            </div>
            <ul class="rows">
                <li v-for="a in demoAccounts" :key="a.email" class="grid gap-1">
                    <p class="font-medium">{{ t('demo_accounts.' + a.role) }}</p>
                    <p class="meta">{{ t('demo_accounts.' + a.role + '_can') }}</p>
                    <p class="meta break-all">{{ a.email }}</p>
                    <button type="button" class="link justify-self-start" @click="useAccount(a)">{{ t('demo_accounts.use') }}</button>
                </li>
            </ul>
        </section>
    </main>
</template>
