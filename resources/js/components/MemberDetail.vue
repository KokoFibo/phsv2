<script setup>
import Dialog from 'primevue/dialog';
import Drawer from 'primevue/drawer';
import Skeleton from 'primevue/skeleton';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useIsMobile } from '../composables/useIsMobile';
import { useMemberDetail } from '../composables/useMemberDetail';
import MemberProfile from './MemberProfile.vue';

/** Same profile everywhere: a centered dialog on desktop/tablet, a full-screen bottom sheet on phones. */
const props = defineProps({ id: Number, visible: Boolean, canEdit: Boolean });
const emit = defineEmits(['update:visible', 'delete']);
const { t } = useI18n();
const mobile = useIsMobile('(max-width: 767px)');
const { m, loading, failed, reload } = useMemberDetail(() => props.visible, () => props.id);
const close = () => emit('update:visible', false);

const shellProps = computed(() => (mobile.value
    ? {
        position: 'bottom',
        showCloseIcon: false,
        'aria-label': t('member.detail'),
        pt: {
            root: { class: 'member-detail-sheet' },
            header: { style: 'display:none' },
            content: { style: 'padding:0' },
        },
    }
    : {
        modal: true,
        dismissableMask: true,
        draggable: false,
        showHeader: false,
        'aria-label': t('member.detail'),
        pt: {
            root: { class: 'member-detail-dialog' },
            content: { style: 'padding:0' },
        },
    }));
</script>

<template>
    <component :is="mobile ? Drawer : Dialog" v-bind="shellProps" :visible="visible" @update:visible="emit('update:visible', $event)">
        <div v-if="loading" class="detail-state">
            <div class="detail-state-bar">
                <button type="button" class="state-icon-btn" :aria-label="$t('common.close')" @click="close">
                    <i class="pi" :class="mobile ? 'pi-arrow-left' : 'pi-times'" aria-hidden="true" />
                </button>
                <span class="state-title">{{ $t('member.detail') }}</span>
            </div>
            <div class="detail-state-body">
                <div class="flex items-center gap-4">
                    <Skeleton shape="circle" size="3.5rem" />
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <Skeleton height="1.4rem" width="55%" />
                        <Skeleton height="0.9rem" width="30%" />
                    </div>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <Skeleton v-for="n in 3" :key="n" height="5rem" />
                </div>
                <div class="grid gap-4 lg:grid-cols-[1.35fr_1fr]">
                    <Skeleton height="15rem" />
                    <Skeleton height="12rem" />
                </div>
            </div>
        </div>

        <div v-else-if="failed" class="detail-state">
            <div class="detail-state-bar">
                <button type="button" class="state-icon-btn" :aria-label="$t('common.close')" @click="close">
                    <i class="pi" :class="mobile ? 'pi-arrow-left' : 'pi-times'" aria-hidden="true" />
                </button>
                <span class="state-title">{{ $t('member.detail') }}</span>
            </div>
            <div class="detail-state-body flex flex-col items-center justify-center gap-3 py-16 text-center">
                <i class="pi pi-exclamation-circle text-2xl muted" aria-hidden="true" />
                <p class="muted m-0 max-w-xs text-sm">{{ $t('common.loadFailed') }}</p>
                <div class="mt-1 flex flex-wrap items-center justify-center gap-2">
                    <button type="button" class="state-btn primary" @click="reload">{{ $t('common.retry') }}</button>
                    <button type="button" class="state-btn" @click="close">{{ $t('common.close') }}</button>
                </div>
            </div>
        </div>

        <MemberProfile v-else-if="m" :m="m" :can-edit="canEdit" @close="close" @delete="emit('delete', $event)" />
    </component>
</template>

<style>
.member-detail-dialog {
    width: min(64rem, 94vw) !important;
    overflow: hidden;
    border-radius: 24px !important;
}
.member-detail-dialog .p-dialog-content {
    max-height: min(90dvh, 56rem);
    padding: 0;
    overflow-y: auto;
}
.member-detail-sheet {
    width: 100vw !important;
    max-width: 100vw !important;
    height: 100dvh !important;
    max-height: 100dvh !important;
    border-radius: 0 !important;
}
.member-detail-sheet .p-drawer-header { display: none; }
.member-detail-sheet .p-drawer-content { padding: 0 !important; overflow-y: auto; }

@media (max-width: 1023px) {
    .member-detail-dialog {
        width: min(44rem, calc(100vw - 2rem)) !important;
        border-radius: 20px !important;
    }
    .member-detail-dialog .p-dialog-content { max-height: 88dvh; }
}

.detail-state { min-height: 100%; background: var(--app-card); color: var(--app-ink); }
.detail-state-bar {
    position: sticky; top: 0; z-index: 30;
    display: flex; align-items: center; gap: 0.5rem;
    padding: 0.35rem 0.6rem;
    background: var(--app-card); border-bottom: 1px solid var(--app-line);
}
.state-title { font-size: 0.95rem; font-weight: 600; line-height: 1.3; }
.state-icon-btn {
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    width: 36px; height: 36px; padding: 0; border: 0; border-radius: 10px;
    background: transparent; color: var(--app-ink); font-size: 0.9rem; cursor: pointer;
}
.state-icon-btn:hover { background: var(--app-bg); }
.detail-state-body { display: flex; flex-direction: column; gap: 1rem; padding: 1rem; }
.detail-state-body .muted { color: var(--app-muted); }
.state-btn {
    display: inline-flex; align-items: center; justify-content: center;
    min-height: 36px; padding: 0 0.8rem; border: 1px solid transparent; border-radius: 8px;
    background: var(--p-primary-color); color: #fff; font-size: 0.82rem; font-weight: 600; cursor: pointer;
}
.state-btn:hover { background: var(--p-primary-hover-color, var(--p-primary-color)); }

@media (min-width: 768px) {
    .detail-state-body { padding: 1.25rem 1.5rem; }
}
@media (min-width: 1024px) {
    .detail-state-body { padding: 1.4rem 2rem; }
}
</style>
