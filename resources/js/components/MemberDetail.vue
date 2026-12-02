<script setup>
import Dialog from 'primevue/dialog';
import Drawer from 'primevue/drawer';
import Skeleton from 'primevue/skeleton';
import { useMemberDetail } from '../composables/useMemberDetail';
import MemberProfile from './MemberProfile.vue';

/** Same profile everywhere: a centered dialog on desktop, a full-height side sheet on tablets and phones. */
const props = defineProps({ id: Number, visible: Boolean, canEdit: Boolean, compact: Boolean });
const emit = defineEmits(['update:visible', 'delete']);
const { m, loading, failed } = useMemberDetail(() => props.visible, () => props.id);
const close = () => emit('update:visible', false);
</script>

<template>
    <component
        :is="compact ? Drawer : Dialog"
        v-bind="compact
            ? { position: 'right', style: { width: 'min(46rem, 100vw)' }, showCloseIcon: false, pt: { header: { style: 'display:none' }, content: { style: 'padding:0' } } }
            : { modal: true, dismissableMask: true, draggable: false, showHeader: false, style: { width: 'min(66rem, 96vw)' }, pt: { root: { style: 'overflow:hidden;border-radius:26px' }, content: { style: 'padding:0;max-height:92vh;overflow-y:auto' } } }"
        :visible="visible"
        @update:visible="emit('update:visible', $event)"
    >
        <div v-if="loading" class="flex flex-col gap-4 p-6"><Skeleton height="5rem" /><Skeleton height="4.5rem" /><Skeleton height="14rem" /></div>
        <div v-else-if="failed" class="p-12 text-center">
            <p class="muted mb-4 text-sm">{{ $t('common.loadFailed') }}</p>
            <button type="button" class="text-sm font-medium" style="color: var(--p-primary-color)" @click="close">{{ $t('common.close') }}</button>
        </div>
        <MemberProfile v-else-if="m" :m="m" :can-edit="canEdit" @close="close" @delete="emit('delete', $event)" />
    </component>
</template>
