<script setup>
import { Head, router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Paginator from 'primevue/paginator';
import { useConfirm } from 'primevue/useconfirm';
import { computed, reactive, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import EmptyState from '../../components/EmptyState.vue';
import PageHeader from '../../components/PageHeader.vue';
import { useIsMobile } from '../../composables/useIsMobile';
import { fmtDate } from '../../lib';

const props = defineProps({ items: Object, filters: Object, canPurge: Boolean });
const { t, locale } = useI18n();
const confirm = useConfirm();
const mobile = useIsMobile();

const state = reactive({ search: props.filters.search ?? '' });
const go = (extra = {}) => router.get('/members/archive', { ...state, ...extra }, { preserveState: true, preserveScroll: true, replace: true, only: ['items', 'filters'] });
let timer;
watch(() => state.search, () => { clearTimeout(timer); timer = setTimeout(() => go({ page: null }), 350); });
const meta = computed(() => props.items.meta);
const date = (s) => fmtDate(s, locale.value);

function ask(row, header, message, acceptLabel, danger, run) {
    confirm.require({
        header, message, icon: danger ? 'pi pi-exclamation-triangle' : 'pi pi-replay',
        rejectProps: { label: t('common.cancel'), severity: 'secondary', outlined: true },
        acceptProps: { label: acceptLabel, severity: danger ? 'danger' : undefined }, accept: run,
    });
}
const restore = (r) => ask(r, t('archive.restore'), t('archive.restoreMessage', { name: r.nama_umat }), t('archive.restore'), false, () => router.post(`/members/${r.id}/restore`, {}, { preserveScroll: true }));
const purge = (r) => ask(r, t('archive.purge'), t('archive.purgeMessage', { name: r.nama_umat }), t('archive.purge'), true, () => router.delete(`/members/${r.id}/purge`, { preserveScroll: true }));
</script>

<template>
    <Head :title="$t('archive.title')" />
    <PageHeader :title="$t('archive.title')" :subtitle="$t('archive.subtitle', { n: meta.total })" />

    <section class="surface mb-4 p-3 sm:p-4">
        <IconField>
            <InputIcon class="pi pi-search" />
            <InputText v-model="state.search" :placeholder="$t('filters.searchPlaceholder')" fluid :aria-label="$t('common.search')" />
        </IconField>
    </section>

    <section v-if="!mobile" class="surface overflow-hidden">
        <DataTable :value="items.data" lazy data-key="id" row-hover paginator :rows="meta.per_page" :first="(meta.current_page - 1) * meta.per_page" :total-records="meta.total"
            :rows-per-page-options="[5, 10, 25, 50]" scrollable @page="(e) => go({ page: e.page + 1, per_page: e.rows })"
            paginator-template="RowsPerPageDropdown PrevPageLink CurrentPageReport NextPageLink" :current-page-report-template="`{first}–{last} / {totalRecords}`">
            <template #empty><EmptyState icon="pi-folder-open" :title="$t('archive.emptyTitle')" :text="$t('archive.emptyText')" /></template>
            <Column :header="$t('fields.namaUmat')">
                <template #body="{ data }">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl opacity-70" style="background: var(--p-highlight-background); color: var(--p-primary-color)">{{ data.chienkhun || data.nama_umat.charAt(0) }}</span>
                        <div class="min-w-0"><div class="truncate font-medium">{{ data.nama_umat }}</div><div class="muted truncate text-xs">{{ data.mandarin || '—' }}</div></div>
                    </div>
                </template>
            </Column>
            <Column :header="$t('fields.vihara')"><template #body="{ data }"><span class="block truncate">{{ data.vihara || '—' }}</span><span class="muted block truncate text-xs">{{ data.kota || '—' }}</span></template></Column>
            <Column field="pandita" :header="$t('fields.pandita')" />
            <Column :header="$t('archive.deletedAt')"><template #body="{ data }"><span class="block">{{ date(data.deleted_at) }}</span><span class="muted block truncate text-xs">{{ data.deleted_by || '—' }}</span></template></Column>
            <Column body-class="text-right" style="width: 9rem">
                <template #body="{ data }">
                    <Button icon="pi pi-replay" :label="$t('archive.restore')" size="small" severity="secondary" outlined @click="restore(data)" />
                    <Button v-if="canPurge" icon="pi pi-times" text rounded severity="danger" class="ml-1" :aria-label="$t('archive.purge')" :title="$t('archive.purge')" @click="purge(data)" />
                </template>
            </Column>
        </DataTable>
    </section>

    <section v-else class="flex flex-col gap-2.5">
        <EmptyState v-if="!items.data.length" icon="pi-folder-open" :title="$t('archive.emptyTitle')" :text="$t('archive.emptyText')" />
        <article v-for="r in items.data" :key="r.id" class="surface p-3.5">
            <div class="flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg opacity-70" style="background: var(--p-highlight-background); color: var(--p-primary-color)">{{ r.chienkhun || r.nama_umat.charAt(0) }}</span>
                <div class="min-w-0 flex-1">
                    <h3 class="truncate font-semibold">{{ r.nama_umat }}</h3>
                    <p class="muted truncate text-xs">{{ r.mandarin || '—' }} · {{ r.vihara || '—' }}</p>
                    <p class="muted text-xs">{{ $t('archive.deletedAt') }}: {{ date(r.deleted_at) }}<template v-if="r.deleted_by"> · {{ r.deleted_by }}</template></p>
                </div>
            </div>
            <div class="mt-3 flex gap-2">
                <Button icon="pi pi-replay" :label="$t('archive.restore')" size="small" severity="secondary" outlined class="flex-1" @click="restore(r)" />
                <Button v-if="canPurge" icon="pi pi-times" size="small" severity="danger" outlined :aria-label="$t('archive.purge')" @click="purge(r)" />
            </div>
        </article>
        <Paginator :rows="meta.per_page" :first="(meta.current_page - 1) * meta.per_page" :total-records="meta.total" template="PrevPageLink CurrentPageReport NextPageLink" current-page-report-template="{currentPage} / {totalPages}" @page="(e) => go({ page: e.page + 1, per_page: e.rows })" />
    </section>
</template>
