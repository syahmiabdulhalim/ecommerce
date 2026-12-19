import '../../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import Layout from './Layout.vue';

createInertiaApp({
    resolve: async (name) => {
        const page = (await import.meta.glob('./Pages/**/*.vue')[`./Pages/${name}.vue`]());
        if (name !== 'Login') page.default.layout ??= Layout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
    },
});
