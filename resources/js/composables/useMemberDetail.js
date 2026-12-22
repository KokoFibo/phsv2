import { ref, watch } from 'vue';
import { api } from '../lib';

/** Loads one member's full record (JSON) whenever the viewer opens. Shared by every screen size. */
export function useMemberDetail(visible, id) {
    const m = ref(null);
    const loading = ref(false);
    const failed = ref(false);
    let request = 0;

    async function load() {
        const i = id();
        if (!i) return;
        const ticket = ++request;
        loading.value = true;
        failed.value = false;
        m.value = null;
        try {
            const data = await api('GET', `/members/${i}`);
            if (ticket === request) m.value = data;
        } catch {
            if (ticket === request) failed.value = true;
        } finally {
            if (ticket === request) loading.value = false;
        }
    }

    watch(
        () => [visible(), id()],
        ([v, i]) => {
            if (!v || !i) {
                request++; // discard a response that arrives after the viewer was closed or switched
                return;
            }
            load();
        },
        { immediate: true },
    );

    return { m, loading, failed, reload: load };
}
