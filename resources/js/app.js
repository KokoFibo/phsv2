import { createInertiaApp, router } from '@inertiajs/vue3';
import PrimeVue from 'primevue/config';
import ConfirmationService from 'primevue/confirmationservice';
import ToastService from 'primevue/toastservice';
import Tooltip from 'primevue/tooltip';
import { createApp, h } from 'vue';
import { createI18n } from 'vue-i18n';
import '../css/app.css';
import './composables/usePwa';
import { setupAnalytics } from './analytics';
import AppLayout from './layouts/AppLayout.vue';
import AuthLayout from './layouts/AuthLayout.vue';
import id from './locales/id';
import zh_TW from './locales/zh_TW';
import { applyPrimeLocale } from './primeLocale';
import preset from './theme';

const pages = import.meta.glob('./pages/**/*.vue');
const appName = document.title || 'PHS';

// Offline fallback + asset caching (production only; needs HTTPS or localhost)
if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    progress: { color: '#e0850b' },
    resolve: async (name) => {
        const mod = await pages[`./pages/${name}.vue`]();
        mod.default.layout ??= name.startsWith('Auth/') ? AuthLayout : AppLayout;
        return mod;
    },
    setup({ el, App, props, plugin }) {
        const i18n = createI18n({
            legacy: false,
            locale: props.initialPage.props.locale || 'id',
            fallbackLocale: 'id',
            messages: { id, zh_TW },
        });
        // keep UI language in sync with the server-side locale on every navigation
        router.on('navigate', (e) => {
            const l = e.detail.page.props.locale;
            if (l && i18n.global.locale.value !== l) i18n.global.locale.value = l;
        });

        const app = createApp({ render: () => h(App, props) });
        app
            .use(plugin)
            .use(i18n)
            .use(PrimeVue, {
                ripple: true,
                theme: { preset, options: { darkModeSelector: '.app-dark', cssLayer: false } },
            })
            .use(ToastService)
            .use(ConfirmationService)
            .directive('tooltip', Tooltip);
        const pv = app.config.globalProperties.$primevue;
        applyPrimeLocale(pv, i18n.global.locale.value);
        router.on('navigate', (e) => applyPrimeLocale(pv, e.detail.page.props.locale));
        app.mount(el);
        setupAnalytics(router);
    },
});
