import './bootstrap';
import { createApp, h } from 'vue';
import { createInertiaApp, Head, Link } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';

// Préférence d'affichage (persistée localement)
if (localStorage.getItem('reduce_motion') === '1') {
    document.documentElement.classList.add('reduce-motion');
}

createInertiaApp({
    resolve: (name) => resolvePageComponent(
        `./Pages/${name}.vue`,
        import.meta.glob('./Pages/**/*.vue')
    ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });
        app.use(plugin);
        app.component('Head', Head);
        app.component('Link', Link);
        app.mount(el);
    },
    progress: {
        color: '#3B82F6',
        showSpinner: false,
    },
});
