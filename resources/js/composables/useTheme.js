import { ref } from 'vue';
import { api } from '../lib';

const KEY = 'phs-theme';
const dark = ref(typeof document !== 'undefined' && document.documentElement.classList.contains('app-dark'));

function apply(isDark) {
    dark.value = isDark;
    document.documentElement.classList.toggle('app-dark', isDark);
    try {
        localStorage.setItem(KEY, isDark ? 'dark' : 'light');
    } catch {}
}

export function useTheme() {
    function toggle(persist = true) {
        apply(!dark.value);
        if (persist) api('POST', '/appearance', { theme: dark.value ? 'dark' : 'light' }).catch(() => {});
    }
    /** adopt the theme stored on the signed-in user (server is source of truth after login) */
    function adopt(theme) {
        if (theme && (theme === 'dark') !== dark.value) apply(theme === 'dark');
    }
    return { dark, toggle, adopt };
}
