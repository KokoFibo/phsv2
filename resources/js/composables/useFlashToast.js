import { usePage } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import { watch } from 'vue';

/** Shows server flash messages (session 'toast') through PrimeVue Toast. */
export function useFlashToast() {
    const toast = useToast();
    const page = usePage();
    watch(
        () => page.props.flash?.toast,
        (t) => {
            if (t?.detail) toast.add({ severity: t.severity ?? 'success', summary: t.summary, detail: t.detail, life: 4500 });
        },
        { immediate: true },
    );
}
