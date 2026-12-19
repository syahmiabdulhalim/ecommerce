import '../../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import Layout from './Layout.vue';

createInertiaApp({
    resolve: async (name) => {
        const page = (await import.meta.glob('./Pages/**/*.vue')[`./Pages/${name}.vue`]());
        if (!['Login', 'Error'].includes(name)) page.default.layout ??= Layout;
        return page;
    },
    // the thin top bar on every visit, in the shop's own colour
    progress: { color: 'var(--color-field)', showSpinner: false, delay: 150 },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
});
