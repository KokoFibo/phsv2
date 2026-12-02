import { router } from '@inertiajs/vue3';
import { usePrimeVue } from 'primevue/config';
import { useI18n } from 'vue-i18n';
import { api } from '../lib';
import { applyPrimeLocale } from '../primeLocale';

export const LOCALES = [
    { code: 'id', label: 'Bahasa Indonesia', short: 'ID', html: 'id' },
    { code: 'zh_TW', label: '繁體中文', short: '繁中', html: 'zh-TW' },
];

/**
 * Switches the UI language instantly on the client (vue-i18n + PrimeVue widgets + <html lang>),
 * then saves it on the server in the background and refreshes page props so server-made text
 * (toasts, role names…) follows too. No page reload is needed.
 */
export function useLocale() {
    const { locale } = useI18n();
    const pv = usePrimeVue();

    async function set(code) {
        const target = LOCALES.find((l) => l.code === code);
        if (!target || code === locale.value) return;

        locale.value = code;
        applyPrimeLocale(pv, code);
        document.documentElement.lang = target.html;

        try {
            await api('POST', '/appearance', { locale: code });
            router.reload({ preserveScroll: true, preserveState: true });
        } catch {
            /* the UI already switched; it will be saved on the next successful request */
        }
    }

    const toggle = () => set(locale.value === 'id' ? 'zh_TW' : 'id');

    return { locale, set, toggle, LOCALES };
}
