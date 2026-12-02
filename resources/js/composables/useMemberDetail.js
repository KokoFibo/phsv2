import { ref, watch } from 'vue';
import { api } from '../lib';

/** Loads one member's full record (JSON) whenever the viewer opens. Shared by the drawer and the dialog. */
export function useMemberDetail(visible, id) {
    const m = ref(null);
    const loading = ref(false);
    const failed = ref(false);

    watch(
        () => [visible(), id()],
        async ([v, i]) => {
            if (!v || !i) return;
            loading.value = true;
            failed.value = false;
            m.value = null;
            try {
                m.value = await api('GET', `/members/${i}`);
            } catch {
                failed.value = true;
            } finally {
                loading.value = false;
            }
        },
        { immediate: true },
    );

    return { m, loading, failed };
}
