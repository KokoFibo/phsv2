import { computed, ref } from 'vue';

// Captured at module load: the browser fires `beforeinstallprompt` early, before any component mounts.
const deferred = ref(null);
const installed = ref(false);

if (typeof window !== 'undefined') {
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferred.value = e;
    });
    window.addEventListener('appinstalled', () => {
        deferred.value = null;
        installed.value = true;
    });
}

export function usePwa() {
    const canInstall = computed(() => !!deferred.value && !installed.value);

    async function install() {
        if (!deferred.value) return;
        deferred.value.prompt();
        try {
            await deferred.value.userChoice;
        } finally {
            deferred.value = null;
        }
    }

    return { canInstall, install };
}
