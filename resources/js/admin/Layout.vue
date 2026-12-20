<script setup>
import Icon from '../Icon.vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onUnmounted, ref, watch } from 'vue';
import { t } from './i18n';
import Dialog from './Components/Dialog.vue';
import Toasts from './Components/Toasts.vue';
import { asking } from './confirm';
import { toast } from './toast';
import { online } from '../online';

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
// Flash messages become toasts (success leaves by itself, an error stays until dismissed).
watch(() => page.props.flash, (f) => {
    if (f?.success) toast(f.success);
    if (f?.error) toast(f.error, { type: 'error' });
}, { immediate: true });
// Offline: a sticky banner (submit buttons disable themselves), and a toast once the connection is back.
watch(online, (v) => v && toast(t('common.back_online')));
// A visit that cannot reach the server, or a server failure, becomes an error toast that can send the same visit again.
let last = null;
const retry = (v) => () => router.visit(v.url, { method: v.method, data: v.data, preserveScroll: true, preserveState: true });
onUnmounted(router.on('before', (e) => { if (!e.detail.visit.prefetch) last = e.detail.visit; }));
onUnmounted(router.on('networkError', (e) => {
    e.preventDefault();
    toast(t('common.network_error'), { type: 'error', action: last && retry(last), actionLabel: t('common.retry') });
}));
onUnmounted(router.on('httpException', (e) => {
    if (e.detail.response.status < 500) return;
    e.preventDefault();
    toast(t('common.server_error'), { type: 'error', action: last && retry(last), actionLabel: t('common.retry') });
}));
// Filters, paging and the dashboard period reload the same screen: its tables and chart show skeletons meanwhile.
const busy = ref(false);
onUnmounted(router.on('start', (e) => {
    const v = e.detail.visit;
    busy.value = v.method === 'get' && !v.prefetch && new URL(v.url, location.origin).pathname === new URL(page.url, location.origin).pathname;
}));
onUnmounted(router.on('finish', () => (busy.value = false)));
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
                        <a :href="page.props.shopUrl" target="_blank" rel="noopener" class="adm-nav__shop" :aria-label="t('view_shop_label')"><Icon name="external" />{{ t('view_shop') }}</a>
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
        <main ref="main" class="adm-main" :class="{ 'is-busy': busy }" :aria-busy="busy || undefined">
            <p v-if="page.props.platformReturnUrl" class="notice adm-note mb-6">
                {{ t('platform_bar') }}
                <button type="button" class="link" @click="router.post(page.props.platformReturnUrl)">{{ t('platform_return') }}</button>
            </p>
            <p v-if="!online" class="offline-bar" role="status"><Icon name="wifi-off" />{{ t('common.offline') }}</p>
            <p v-if="page.props.auth.user.role === 'viewer'" class="notice adm-note mb-6"><Icon name="lock" />{{ t('common.viewer_note') }}</p>
            <slot />
        </main>
        <Toasts />
        <Dialog :open="asking.open" :title="asking.title" @close="asking.open = false">
            <p>{{ asking.message }}</p>
            <div class="adm-actions">
                <button type="button" class="btn btn-danger" @click="asking.open = false; asking.run()">{{ asking.yes }}</button>
                <button type="button" class="btn btn-2" autofocus @click="asking.open = false">{{ asking.no || t('common.cancel') }}</button>
            </div>
        </Dialog>
    </div>
</template>
