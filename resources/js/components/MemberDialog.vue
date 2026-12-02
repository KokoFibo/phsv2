<script setup>
import Dialog from 'primevue/dialog';
import Skeleton from 'primevue/skeleton';
import { useMemberDetail } from '../composables/useMemberDetail';
import MemberProfile from './MemberProfile.vue';

/** Desktop detail view: a wide, modern profile dialog. Phones and tablets use MemberDrawer instead. */
const props = defineProps({ id: Number, visible: Boolean, canEdit: Boolean });
const emit = defineEmits(['update:visible', 'delete']);
const { m, loading, failed } = useMemberDetail(() => props.visible, () => props.id);
const close = () => emit('update:visible', false);
</script>

<template>
    <Dialog
        :visible="visible" modal dismissable-mask :draggable="false" :show-header="false" :style="{ width: 'min(62rem, 96vw)' }"
        :pt="{ root: { style: 'overflow:hidden;border-radius:24px' }, content: { style: 'padding:0;max-height:88vh;overflow-y:auto;background:var(--app-bg)' } }"
        @update:visible="emit('update:visible', $event)"
    >
        <div v-if="loading" class="flex flex-col gap-4 p-8"><Skeleton height="5rem" /><Skeleton height="4.5rem" /><Skeleton height="16rem" /></div>
        <div v-else-if="failed" class="p-12 text-center">
            <p class="muted mb-4 text-sm">{{ $t('common.loadFailed') }}</p>
            <button type="button" class="text-sm font-medium" style="color: var(--p-primary-color)" @click="close">{{ $t('common.close') }}</button>
        </div>
        <MemberProfile v-else-if="m" :m="m" :can-edit="canEdit" @close="close" @delete="emit('delete', $event)" />
    </Dialog>
</template>
