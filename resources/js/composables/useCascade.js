import { computed } from 'vue';

/**
 * Cascading Kota → Group → Vihara selection over a tree:
 *   [{ id, name, groups: [{ id, name, viharas: [{ id, name }] }] }]
 * `state` is a reactive object with kota / group / vihara ids.
 */
export function useCascade(tree, state) {
    const kotas = computed(() => tree.value ?? []);
    const groups = computed(() => {
        if (state.kota) return kotas.value.find((k) => k.id === state.kota)?.groups ?? [];
        return kotas.value.flatMap((k) => k.groups);
    });
    const viharas = computed(() => {
        if (state.group) return groups.value.find((g) => g.id === state.group)?.viharas ?? [];
        return groups.value.flatMap((g) => g.viharas);
    });

    /** locate the parents of a vihara id */
    function locate(viharaId) {
        for (const k of kotas.value)
            for (const g of k.groups) if (g.viharas.some((v) => v.id === viharaId)) return { kota: k.id, group: g.id };
        return { kota: null, group: null };
    }

    function onKota() {
        if (state.group && !groups.value.some((g) => g.id === state.group)) state.group = null;
        if (state.vihara && !viharas.value.some((v) => v.id === state.vihara)) state.vihara = null;
    }
    function onGroup() {
        if (state.group && !state.kota) state.kota = kotas.value.find((k) => k.groups.some((g) => g.id === state.group))?.id ?? null;
        if (state.vihara && !viharas.value.some((v) => v.id === state.vihara)) state.vihara = null;
    }
    function onVihara() {
        if (!state.vihara) return;
        const p = locate(state.vihara);
        state.kota = p.kota;
        state.group = p.group;
    }
    return { kotas, groups, viharas, locate, onKota, onGroup, onVihara };
}
