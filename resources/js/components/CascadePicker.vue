<script setup>
import Select from 'primevue/select';
import { reactive, watch } from 'vue';
import { useCascade } from '../composables/useCascade';
import Field from './Field.vue';

/** Kota → Group → Vihara. v-model is the selected vihara id. */
const props = defineProps({
    tree: { type: Array, default: () => [] },
    modelValue: [Number, null],
    error: String,
    requiredVihara: Boolean,
    /** only choose down to a given level: 'kota' | 'group' | 'vihara' */
    upTo: { type: String, default: 'vihara' },
    kota: [Number, null],
    group: [Number, null],
});
const emit = defineEmits(['update:modelValue', 'update:kota', 'update:group']);

const state = reactive({ kota: props.kota ?? null, group: props.group ?? null, vihara: props.modelValue ?? null });
const c = useCascade({ get value() { return props.tree; } }, state);

function hydrate() {
    if (props.modelValue) {
        const p = c.locate(props.modelValue);
        state.kota = p.kota;
        state.group = p.group;
        state.vihara = props.modelValue;
    } else if (props.modelValue === null && props.upTo === 'vihara') {
        state.vihara = null;
    }
}
hydrate();
watch(() => props.modelValue, (v) => v !== state.vihara && hydrate());
watch(() => props.tree, hydrate);
watch(() => [props.kota, props.group], ([k, g]) => {
    if (props.upTo !== 'vihara') { state.kota = k ?? null; state.group = g ?? null; }
});

const push = () => {
    emit('update:kota', state.kota);
    emit('update:group', state.group);
    emit('update:modelValue', state.vihara);
};
const pickKota = () => { c.onKota(); push(); };
const pickGroup = () => { c.onGroup(); push(); };
const pickVihara = () => { c.onVihara(); push(); };
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-3">
        <Field :label="$t('fields.kota')">
            <Select v-model="state.kota" :options="c.kotas.value" option-label="name" option-value="id" filter show-clear
                :placeholder="$t('common.select')" :empty-message="$t('common.noResults')" @change="pickKota" />
        </Field>
        <Field v-if="upTo !== 'kota'" :label="$t('fields.group')">
            <Select v-model="state.group" :options="c.groups.value" option-label="name" option-value="id" filter show-clear
                :placeholder="state.kota ? $t('common.select') : $t('filters.allGroups')" :empty-message="$t('common.noResults')" @change="pickGroup" />
        </Field>
        <Field v-if="upTo === 'vihara'" :label="$t('fields.vihara')" :required="requiredVihara" :error="error">
            <Select v-model="state.vihara" :options="c.viharas.value" option-label="name" option-value="id" filter show-clear
                :invalid="!!error" :placeholder="$t('common.select')" :empty-message="$t('common.noResults')" @change="pickVihara" />
        </Field>
    </div>
</template>
