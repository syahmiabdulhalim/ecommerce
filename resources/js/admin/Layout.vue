<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { t } from './i18n';

const page = usePage();
const open = ref(false);
const logout = () => router.post(page.props.logoutUrl);
</script>

<template>
    <div class="min-h-screen md:flex">
        <aside class="bg-white border-b md:border-b-0 md:border-r md:w-56 md:min-h-screen">
            <div class="flex items-center justify-between px-4 py-3">
                <span class="font-semibold truncate">{{ page.props.store.name }}</span>
                <button class="md:hidden text-sm underline" :aria-expanded="open" @click="open = !open">{{ t('toggle_menu') }}</button>
            </div>
            <nav :class="[open ? 'block' : 'hidden', 'md:block px-2 pb-3']" class="flex flex-col gap-1 text-sm">
                <Link :href="page.props.homeUrl" class="block rounded px-3 py-2 hover:bg-neutral-100" active-class="bg-neutral-100 font-medium">{{ t('nav.dashboard') }}</Link>
                <Link v-for="n in page.props.nav" :key="n.key" :href="n.url" class="block rounded px-3 py-2 hover:bg-neutral-100">{{ t('nav.' + n.key) }}</Link>
                <div class="mt-3 border-t px-3 pt-3 text-neutral-600">
                    <div>{{ page.props.auth.user.name }} ({{ page.props.auth.user.role }})</div>
                    <button class="underline" @click="logout">{{ t('logout') }}</button>
                </div>
            </nav>
        </aside>
        <main class="flex-1 p-4 md:p-6">
            <p v-if="page.props.flash.success" class="mb-4 rounded bg-green-50 p-3 text-green-800">{{ page.props.flash.success }}</p>
            <p v-if="page.props.flash.error" class="mb-4 rounded bg-red-50 p-3 text-red-800">{{ page.props.flash.error }}</p>
            <slot />
        </main>
    </div>
</template>
