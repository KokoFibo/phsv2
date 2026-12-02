<script setup>
import { Link } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Drawer from 'primevue/drawer';
import Skeleton from 'primevue/skeleton';
import Tag from 'primevue/tag';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useMemberDetail } from '../composables/useMemberDetail';
import { fmtDate } from '../lib';

const props = defineProps({ id: Number, visible: Boolean, canEdit: Boolean });
const emit = defineEmits(['update:visible', 'delete']);
const { t, locale } = useI18n();
const { m, loading, failed } = useMemberDetail(() => props.visible, () => props.id);

const sev = { active: 'success', inactive: 'secondary', moved: 'info', deceased: 'contrast' };
const d = (s) => (s ? fmtDate(s, locale.value, { day: 'numeric', month: 'long', year: 'numeric' }) : '—');
const sections = computed(() => {
    const x = m.value;
    if (!x) return [];
    return [
        {
            title: t('member.affiliation'),
            rows: [
                [t('fields.kota'), x.kota], [t('fields.group'), x.group], [t('fields.vihara'), x.vihara],
                [t('fields.viharaAsal'), x.vihara_asal], [t('fields.pandita'), x.pandita],
            ],
        },
        {
            title: t('member.personal'),
            rows: [
                [t('fields.gender'), x.gender ? t(`gender.${x.gender}`) : '—'], [t('fields.tglLahir'), `${d(x.tgl_lahir)}${x.umur !== null ? ` (${t('member.years', { n: x.umur })})` : ''}`],
                [t('fields.alamat'), x.alamat],
            ],
        },
        { title: t('member.contact'), rows: [[t('fields.telp'), x.telp], [t('fields.hp'), x.hp], [t('fields.email'), x.email]] },
        {
            title: t('member.spiritual'),
            rows: [
                [t('fields.pengajak'), x.pengajak], [t('fields.penjamin'), x.penjamin],
                [t('fields.tglMohonTao'), d(x.tgl_mohonTao)], [t('member.lunar'), x.lunar_tao],
                [t('fields.tglSd3h'), d(x.tgl_sd3h)], [t('fields.tglVtotal'), d(x.tgl_vtotal)],
            ],
        },
        { title: t('member.notes'), rows: [[t('fields.keterangan'), x.keterangan]] },
    ];
});
</script>

<template>
    <Drawer :visible="visible" position="right" style="width: min(34rem, 100vw)" @update:visible="emit('update:visible', $event)">
        <template #header>
            <span class="font-semibold">{{ $t('member.detail') }}</span>
        </template>

        <div v-if="loading" class="flex flex-col gap-3">
            <Skeleton height="4rem" /><Skeleton height="10rem" /><Skeleton height="10rem" />
        </div>
        <p v-else-if="failed" class="muted p-4 text-sm">{{ $t('common.loadFailed') }}</p>

        <div v-else-if="m" class="flex flex-col gap-6 pb-6">
            <header class="flex items-start gap-4">
                <span
                    class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl text-2xl font-medium"
                    style="background: var(--p-highlight-background); color: var(--p-primary-color)"
                    :title="$t('member.chienkhun')"
                >{{ m.chienkhun || m.nama_umat.charAt(0) }}</span>
                <div class="min-w-0">
                    <h2 class="truncate text-xl font-semibold tracking-tight">{{ m.nama_umat }}</h2>
                    <p v-if="m.mandarin || m.nama_alias" class="muted truncate text-sm">{{ [m.mandarin, m.nama_alias].filter(Boolean).join(' · ') }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <Tag :value="$t(`status.${m.status}`)" :severity="sev[m.status] ?? 'secondary'" />
                        <Tag v-if="m.tgl_vtotal" icon="pi pi-leaf" :value="$t('member.vegetarian')" severity="success" />
                        <Tag v-if="m.tgl_sd3h" :value="$t('member.sd3h')" severity="info" />
                    </div>
                </div>
            </header>

            <section v-for="s in sections" :key="s.title">
                <h3 class="muted mb-2 text-xs font-semibold">{{ s.title }}</h3>
                <dl class="surface divide-y hairline text-sm">
                    <div v-for="[k, v] in s.rows" :key="k" class="grid grid-cols-[8.5rem_1fr] gap-3 px-3.5 py-2.5">
                        <dt class="muted">{{ k }}</dt>
                        <dd class="min-w-0 break-words whitespace-pre-line">{{ v || '—' }}</dd>
                    </div>
                </dl>
            </section>

            <p class="muted text-xs">
                {{ $t('member.createdBy', { name: m.created_by || '—', date: d(m.created_at) }) }}
                <template v-if="m.updated_by"> · {{ $t('member.updatedBy', { name: m.updated_by, date: d(m.updated_at) }) }}</template>
            </p>
        </div>

        <template v-if="m && canEdit" #footer>
            <div class="flex w-full gap-2">
                <Link :href="`/members/${m.id}/edit`" class="flex-1"><Button :label="$t('common.edit')" icon="pi pi-pencil" fluid /></Link>
                <Button :label="$t('common.delete')" icon="pi pi-trash" severity="danger" outlined @click="emit('delete', m)" />
            </div>
        </template>
    </Drawer>
</template>
