import '../css/app.css';
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { ZiggyVue } from 'ziggy-js';
import PlantillaApp from '@/Layouts/PlantillaApp.vue';
import { MotionPlugin } from '@/Composables/movimiento';

createInertiaApp({
    title: (title) => (title ? `${title} · Acicalao's Barber` : "Acicalao's Barber"),
    resolve: async (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        const page = await pages[`./Pages/${name}.vue`]();
        // Layout persistente: el menú no se vuelve a montar al navegar.
        page.default.layout = page.default.layout === undefined ? PlantillaApp : page.default.layout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .use(MotionPlugin)
            .mount(el);
    },
    progress: { color: '#22E36B', delay: 150, showSpinner: false },
});
