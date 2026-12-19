<script setup>
import Icon from '../Icon.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref } from 'vue';
import { t } from './i18n';
import Dialog from './Components/Dialog.vue';
import { asking } from './confirm';

const page = usePage();
const open = ref(false);
const logout = () => router.post(page.props.logoutUrl);
// a short fade when navigation lands on another screen (filters and tabs on the same screen stay put)
const main = ref(null);
let shown = page.component;
onUnmounted(router.on('navigate', (e) => {
    open.value = false;
    if (e.detail.page.component === shown || !main.value) return;
    shown = e.detail.page.component;
    main.value.classList.remove('adm-enter');
    void main.value.offsetWidth;
    main.value.classList.add('adm-enter');
}));
// The storefront's wordmark: first word, then the rest, beside the shop's square mark.
const nameParts = computed(() => {
    const [first, ...rest] = page.props.store.name.trim().split(/\s+/);
    return [first, rest.join(' ')].filter(Boolean);
});
const here = computed(() => page.url.split('?')[0]);
const path = (url) => new URL(url, location.origin).pathname;
const current = (url, exact = false) => (exact ? here.value === path(url) : here.value.startsWith(path(url))) ? 'page' : undefined;
</script>

<template>
    <div class="adm-shell">
        <aside class="adm-side">
            <div class="adm-side__inner">
                <div class="adm-side__top">
                    <span class="wordmark"><span v-for="(w, i) in nameParts" :key="i">{{ w }}</span></span>
                    <button class="link icon-btn md:hidden" :aria-expanded="open" :aria-label="t('toggle_menu')" :title="t('toggle_menu')" @click="open = !open"><Icon :name="open ? 'close' : 'menu'" /></button>
                </div>
                <nav :class="[open ? 'block' : 'hidden', 'md:block']">
                    <div class="adm-nav">
                        <Link :href="page.props.homeUrl" :aria-current="current(page.props.homeUrl, true)">{{ t('nav.dashboard') }}</Link>
                        <Link v-for="n in page.props.nav" :key="n.key" :href="n.url" :aria-current="current(n.url)">{{ t('nav.' + n.key) }}</Link>
                        <div class="adm-user">
                            <div>{{ page.props.auth.user.name }} ({{ page.props.auth.user.role }})</div>
                            <button class="link justify-self-start" @click="logout"><Icon name="logout" />{{ t('logout') }}</button>
                        </div>
                    </div>
                </nav>
            </div>
        </aside>
        <main ref="main" class="adm-main">
            <p v-if="page.props.flash.success" :key="page.props.flash.success" class="notice adm-flash mb-6" role="status">{{ page.props.flash.success }}</p>
            <p v-if="page.props.flash.error" :key="page.props.flash.error" class="notice notice-error adm-flash mb-6" role="alert">{{ page.props.flash.error }}</p>
            <slot />
        </main>
        <Dialog :open="asking.open" :title="asking.title" @close="asking.open = false">
            <p>{{ asking.message }}</p>
            <div class="adm-actions">
                <button type="button" class="btn btn-danger" @click="asking.open = false; asking.run()">{{ asking.yes }}</button>
                <button type="button" class="btn btn-2" autofocus @click="asking.open = false">{{ asking.no || t('common.cancel') }}</button>
            </div>
        </Dialog>
    </div>
</template>
