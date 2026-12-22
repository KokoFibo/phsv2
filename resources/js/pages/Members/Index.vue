<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import Badge from 'primevue/badge';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Menu from 'primevue/menu';
import Paginator from 'primevue/paginator';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import Slider from 'primevue/slider';
import Tag from 'primevue/tag';
import Textarea from 'primevue/textarea';
import { useConfirm } from 'primevue/useconfirm';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CascadePicker from '../../components/CascadePicker.vue';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import MemberDetail from '../../components/MemberDetail.vue';
import PageHeader from '../../components/PageHeader.vue';
import { useIsMobile } from '../../composables/useIsMobile';
import { buildQuery, fmtDate, waLink } from '../../lib';

const props = defineProps({ members: Object, filters: Object, tree: Array, panditas: Array, years: Array, statuses: Array, canEdit: Boolean, view: Number, serverPdf: Boolean });
const { t, locale } = useI18n();
const confirm = useConfirm();
const mobile = useIsMobile();

// ---------- filter state ----------
const num = (v) => (v === null || v === undefined || v === '' ? null : Number(v));
const f = reactive({
    search: props.filters.search ?? '',
    kota: num(props.filters.kota),
    group: num(props.filters.group),
    vihara: num(props.filters.vihara),
    pandita: num(props.filters.pandita),
    year: num(props.filters.year),
    gender: props.filters.gender ?? null,
    status: props.filters.status ?? null,
    vegetarian: props.filters.vegetarian ?? '',
    sd3h: props.filters.sd3h ?? '',
    age: [num(props.filters.age_min) ?? 0, num(props.filters.age_max) ?? 100],
    sort: props.filters.sort ?? 'id',
    dir: props.filters.dir ?? 'desc',
    per_page: props.filters.per_page ?? 10,
});
const showFilters = ref(false);
const query = (extra = {}) => ({
    search: f.search, kota: f.kota, group: f.group, vihara: f.vihara, pandita: f.pandita, year: f.year,
    gender: f.gender, status: f.status, vegetarian: f.vegetarian, sd3h: f.sd3h,
    age_min: f.age[0] > 0 ? f.age[0] : null, age_max: f.age[1] < 100 ? f.age[1] : null,
    sort: f.sort !== 'id' ? f.sort : null, dir: f.sort !== 'id' ? f.dir : null,
    per_page: f.per_page !== 10 ? f.per_page : null, ...extra,
});
function go(extra = {}) {
    router.get('/members', query(extra), { preserveState: true, preserveScroll: true, replace: true, only: ['members', 'filters'] });
}
let timer;
watch(() => f.search, () => { clearTimeout(timer); timer = setTimeout(() => go({ page: null }), 350); });
const apply = () => go({ page: null });
function reset() {
    Object.assign(f, { search: '', kota: null, group: null, vihara: null, pandita: null, year: null, gender: null, status: null, vegetarian: '', sd3h: '', age: [0, 100], sort: 'id', dir: 'desc' });
    go({ page: null });
}
const activeCount = computed(() => [f.kota, f.group, f.vihara, f.pandita, f.year, f.gender, f.status, f.vegetarian, f.sd3h, f.age[0] > 0 || f.age[1] < 100].filter((v) => v !== null && v !== '' && v !== false).length);
if (activeCount.value) showFilters.value = true;

const triOptions = computed(() => [{ label: t('filters.any'), value: '' }, { label: t('common.yes'), value: '1' }, { label: t('common.no'), value: '2' }]);
const genderOptions = computed(() => [{ label: t('gender.male'), value: 'male' }, { label: t('gender.female'), value: 'female' }]);
const statusOptions = computed(() => props.statuses.map((s) => ({ label: t(`status.${s}`), value: s })));
const sev = { active: 'success', inactive: 'secondary', moved: 'info', deceased: 'contrast' };

// ---------- table ----------
const rows = computed(() => props.members.data);
const meta = computed(() => props.members.meta);
const onPage = (e) => { f.per_page = e.rows; go({ page: e.page + 1 }); };
const onSort = (e) => { f.sort = e.sortField ?? 'id'; f.dir = e.sortOrder === 1 ? 'asc' : 'desc'; go({ page: null }); };
const date = (s) => fmtDate(s, locale.value);

// ---------- detail modal ----------
const drawer = reactive({ open: false, id: null });

function viewUrl(id = null) {
    const params = new URLSearchParams(window.location.search);
    if (id) params.set('view', String(id));
    else params.delete('view');
    const qs = params.toString();
    return qs ? `/members?${qs}` : '/members';
}
function syncView(id, options = {}) {
    router.get(viewUrl(id), {}, {
        preserveState: true,
        preserveScroll: true,
        replace: options.replace ?? false,
        only: ['view'],
        onSuccess: options.onSuccess,
        onError: options.onError,
    });
}
function showDetail(id) {
    drawer.id = id;
    drawer.open = true;
}
function openDetail(id) {
    showDetail(id);
    if (props.view !== id) syncView(id);
}
function closeDetail() {
    drawer.open = false;
    syncView(null, { replace: true });
}
function onDetailVisible(visible) {
    if (!visible) closeDetail();
}
watch(() => props.view, (id) => {
    if (id) showDetail(id);
    else drawer.open = false;
});
onMounted(() => {
    if (props.view) showDetail(props.view);
});

function remove(row) {
    confirm.require({
        header: t('common.confirmDelete'),
        message: t('member.deleteMessage', { name: row.nama_umat }),
        icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: t('common.cancel'), severity: 'secondary', outlined: true },
        acceptProps: { label: t('common.delete'), severity: 'danger' },
        accept: () => {
            const hadView = drawer.open || new URLSearchParams(window.location.search).has('view');
            drawer.open = false;
            const del = () => router.delete(`/members/${row.id}`, { preserveScroll: true });
            // Remove ?view= first so the delete redirect returns to the list, not the deleted member.
            if (hadView) syncView(null, { replace: true, onSuccess: del, onError: del });
            else del();
        },
    });
}

// ---------- export ----------
const exportMenu = ref();
const email = reactive({ open: false, to: '', excel: true, pdf: false, message: '', busy: false, error: '' });
const exportQuery = () => buildQuery(query({ page: null, per_page: null }));
const exportItems = computed(() => [
    { label: t('export.excel'), icon: 'pi pi-file-excel', command: () => (window.location.href = `/members/export/excel?${exportQuery()}`) },
    // with puppeteer installed the server builds the PDF; otherwise open the print view (browser "Save as PDF")
    { label: t('export.pdf'), icon: 'pi pi-file-pdf', command: () => (props.serverPdf ? (window.location.href = `/members/export/pdf?${exportQuery()}`) : window.open(`/members/export/print?${exportQuery()}`, '_blank')) },
    { separator: true },
    { label: t('export.email'), icon: 'pi pi-envelope', command: () => { email.open = true; email.error = ''; } },
]);
function sendEmail() {
    email.busy = true;
    router.post('/members/export/email', { ...query({ page: null, per_page: null }), to: email.to, excel: email.excel, pdf: email.pdf, message: email.message }, {
        preserveScroll: true,
        onSuccess: () => (email.open = false),
        onError: (e) => (email.error = Object.values(e)[0]),
        onFinish: () => (email.busy = false),
    });
}
</script>

<template>
    <Head :title="$t('nav.memberList')" />
    <PageHeader :title="$t('nav.memberList')" :subtitle="$t('member.subtitle', { n: meta.total })">
        <template #actions>
            <Button icon="pi pi-download" :label="$t('export.title')" severity="secondary" outlined aria-haspopup="true" @click="exportMenu.toggle($event)" />
            <Menu ref="exportMenu" :model="exportItems" popup />
            <Link v-if="canEdit" href="/members/create"><Button icon="pi pi-user-plus" :label="$t('nav.memberAdd')" /></Link>
        </template>
    </PageHeader>

    <!-- Filter bar -->
    <section class="surface mb-4 p-3 sm:p-4">
        <div class="flex flex-wrap items-center gap-2">
            <IconField class="min-w-0 flex-1 basis-60">
                <InputIcon class="pi pi-search" />
                <InputText v-model="f.search" :placeholder="$t('filters.searchPlaceholder')" fluid :aria-label="$t('common.search')" />
            </IconField>
            <Button :label="$t('filters.title')" icon="pi pi-sliders-h" severity="secondary" outlined :aria-expanded="showFilters" @click="showFilters = !showFilters">
                <template #default>
                    <i class="pi pi-sliders-h" /><span>{{ $t('filters.title') }}</span><Badge v-if="activeCount" :value="activeCount" severity="warn" />
                </template>
            </Button>
            <Button v-if="activeCount || f.search" icon="pi pi-filter-slash" :label="$t('filters.reset')" text severity="secondary" @click="reset" />
        </div>

        <div v-show="showFilters" class="mt-4 flex flex-col gap-4 border-t pt-4 hairline">
            <!-- Cascading: Kota → Group → Vihara -->
            <CascadePicker v-model="f.vihara" v-model:kota="f.kota" v-model:group="f.group" :tree="tree" @update:model-value="apply" />
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Field :label="$t('fields.pandita')">
                    <Select v-model="f.pandita" :options="panditas" option-label="name" option-value="id" filter show-clear :placeholder="$t('filters.anyPandita')" @change="apply" />
                </Field>
                <Field :label="$t('filters.year')">
                    <Select v-model="f.year" :options="years" show-clear :placeholder="$t('filters.anyYear')" @change="apply" />
                </Field>
                <Field :label="$t('fields.gender')">
                    <Select v-model="f.gender" :options="genderOptions" option-label="label" option-value="value" show-clear :placeholder="$t('filters.any')" @change="apply" />
                </Field>
                <Field :label="$t('fields.status')">
                    <Select v-model="f.status" :options="statusOptions" option-label="label" option-value="value" show-clear :placeholder="$t('filters.any')" @change="apply" />
                </Field>
                <Field :label="$t('member.vegetarian')">
                    <SelectButton v-model="f.vegetarian" :options="triOptions" option-label="label" option-value="value" :allow-empty="false" @change="apply" />
                </Field>
                <Field :label="$t('member.sd3h')">
                    <SelectButton v-model="f.sd3h" :options="triOptions" option-label="label" option-value="value" :allow-empty="false" @change="apply" />
                </Field>
                <Field :label="$t('filters.age', { a: f.age[0], b: f.age[1] })" class="sm:col-span-2">
                    <Slider v-model="f.age" range :min="0" :max="100" class="mx-2 mt-3" @slideend="apply" />
                </Field>
            </div>
        </div>
    </section>

    <!-- Desktop / tablet table -->
    <section v-if="!mobile" class="surface overflow-hidden">
        <DataTable
            :value="rows" lazy data-key="id" row-hover paginator :rows="meta.per_page" :first="(meta.current_page - 1) * meta.per_page"
            :total-records="meta.total" :rows-per-page-options="[5, 10, 25, 50, 100]" :sort-field="f.sort" :sort-order="f.dir === 'asc' ? 1 : -1"
            @page="onPage" @sort="onSort"
            paginator-template="RowsPerPageDropdown FirstPageLink PrevPageLink CurrentPageReport NextPageLink LastPageLink"
            :current-page-report-template="`{first}–{last} / {totalRecords}`"
        >
            <template #empty><EmptyState icon="pi-search" :title="$t('member.emptyTitle')" :text="$t('member.emptyText')"><Button v-if="activeCount || f.search" :label="$t('filters.reset')" severity="secondary" outlined @click="reset" /></EmptyState></template>
            <Column field="nama_umat" :header="$t('fields.namaUmat')" sortable>
                <template #body="{ data }">
                    <button class="flex items-center gap-3 text-left" @click="openDetail(data.id)">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-base" style="background: var(--p-highlight-background); color: var(--p-primary-color)">{{ data.chienkhun || data.nama_umat.charAt(0) }}</span>
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ data.nama_umat }}</span>
                            <span class="muted block truncate text-xs">{{ [data.mandarin, data.nama_alias].filter(Boolean).join(' · ') || '—' }}</span>
                        </span>
                    </button>
                </template>
            </Column>
            <Column :header="$t('fields.tglLahir')">
                <template #body="{ data }"><span class="tabular-nums">{{ date(data.tgl_lahir) }}</span><span class="muted block text-xs">{{ data.umur !== null ? $t('member.years', { n: data.umur }) : '' }}</span></template>
            </Column>
            <Column :header="$t('fields.vihara')">
                <template #body="{ data }"><span class="block">{{ data.vihara }}</span><span class="muted block text-xs">{{ data.kota }} · {{ data.group }}</span></template>
            </Column>
            <Column field="pandita" :header="$t('fields.pandita')" />
            <Column field="tgl_mohonTao" :header="$t('fields.tglMohonTao')" sortable>
                <template #body="{ data }"><span class="tabular-nums">{{ date(data.tgl_mohonTao) || '—' }}</span></template>
            </Column>
            <Column :header="$t('fields.status')">
                <template #body="{ data }">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <Tag :value="$t(`status.${data.status}`)" :severity="sev[data.status] ?? 'secondary'" />
                        <i v-if="data.vegetarian" v-tooltip.top="$t('member.vegetarian')" class="pi pi-leaf text-emerald-600" />
                    </div>
                </template>
            </Column>
            <Column header-class="w-36" body-class="text-right">
                <template #body="{ data }">
                    <div class="flex items-center justify-end gap-1">
                        <a
                            v-if="waLink(data.hp)" :href="waLink(data.hp)" target="_blank" rel="noopener"
                            class="wa-btn wa-btn--icon" :title="$t('member.whatsapp')" :aria-label="$t('member.whatsapp')" @click.stop
                        >
                            <i class="pi pi-whatsapp" aria-hidden="true" />
                        </a>
                        <Button icon="pi pi-eye" text rounded severity="secondary" size="small" :aria-label="$t('common.view')" @click="openDetail(data.id)" />
                        <template v-if="canEdit">
                            <Link :href="`/members/${data.id}/edit`"><Button icon="pi pi-pencil" text rounded severity="secondary" size="small" :aria-label="$t('common.edit')" /></Link>
                            <Button icon="pi pi-trash" text rounded severity="danger" size="small" :aria-label="$t('common.delete')" @click="remove(data)" />
                        </template>
                    </div>
                </template>
            </Column>
        </DataTable>
    </section>

    <!-- Mobile cards -->
    <section v-else class="flex flex-col gap-2.5">
        <EmptyState v-if="!rows.length" icon="pi-search" :title="$t('member.emptyTitle')" :text="$t('member.emptyText')" />
        <article v-for="r in rows" :key="r.id" class="surface p-3.5" @click="openDetail(r.id)">
            <div class="flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-lg" style="background: var(--p-highlight-background); color: var(--p-primary-color)">{{ r.chienkhun || r.nama_umat.charAt(0) }}</span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="truncate font-semibold">{{ r.nama_umat }}</h3>
                        <Tag :value="$t(`status.${r.status}`)" :severity="sev[r.status] ?? 'secondary'" />
                    </div>
                    <p class="muted truncate text-xs">{{ [r.mandarin, r.nama_alias].filter(Boolean).join(' · ') || '—' }}</p>
                    <p class="mt-1.5 text-sm">{{ r.vihara }}</p>
                    <p class="muted text-xs">{{ r.kota }} · {{ r.group }} · {{ r.umur !== null ? $t('member.years', { n: r.umur }) : '' }}</p>
                </div>
            </div>
            <div v-if="waLink(r.hp)" class="mt-3 flex justify-end border-t pt-2.5 hairline">
                <a
                    :href="waLink(r.hp)" target="_blank" rel="noopener"
                    class="wa-btn wa-btn--pill" :aria-label="`${$t('member.whatsapp')}: ${r.nama_umat}`" @click.stop
                >
                    <i class="pi pi-whatsapp" aria-hidden="true" /><span>{{ $t('member.whatsapp') }}</span>
                </a>
            </div>
        </article>
        <Paginator :rows="meta.per_page" :first="(meta.current_page - 1) * meta.per_page" :total-records="meta.total" template="PrevPageLink CurrentPageReport NextPageLink" current-page-report-template="{currentPage} / {totalPages}" @page="onPage" />
    </section>

    <MemberDetail :visible="drawer.open" :id="drawer.id" :can-edit="canEdit" @update:visible="onDetailVisible" @delete="remove" />

    <!-- Email export -->
    <Dialog v-model:visible="email.open" modal :header="$t('export.emailTitle')" :style="{ width: '30rem', maxWidth: '95vw' }">
        <form class="flex flex-col gap-4" @submit.prevent="sendEmail">
            <p class="muted text-sm">{{ $t('export.emailHint', { n: meta.total }) }}</p>
            <Field :label="$t('export.recipients')" :hint="$t('export.recipientsHint')" :error="email.error" required>
                <InputText v-model="email.to" type="text" placeholder="name@example.com, other@example.com" fluid />
            </Field>
            <div class="flex flex-wrap gap-5 text-sm">
                <label class="flex items-center gap-2"><Checkbox v-model="email.excel" binary />{{ $t('export.excel') }}</label>
                <label v-if="serverPdf" class="flex items-center gap-2"><Checkbox v-model="email.pdf" binary />{{ $t('export.pdf') }}</label>
            </div>
            <Field :label="$t('export.message')"><Textarea v-model="email.message" rows="3" auto-resize fluid /></Field>
            <div class="flex justify-end gap-2">
                <Button type="button" :label="$t('common.cancel')" severity="secondary" text @click="email.open = false" />
                <Button type="submit" :label="$t('export.send')" icon="pi pi-send" :loading="email.busy" :disabled="!email.to || (!email.excel && !email.pdf)" />
            </div>
        </form>
    </Dialog>
</template>

<style scoped>
.wa-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem;
    border: 1px solid transparent; border-radius: 8px; background: #25d366; color: #fff;
    font-size: 0.78rem; font-weight: 600; line-height: 1.2; text-decoration: none; white-space: nowrap;
    transition: background 0.15s;
}
.wa-btn:hover { background: #20bd5a; color: #fff; }
.wa-btn:focus-visible { outline: 2px solid #25d366; outline-offset: 2px; }
.wa-btn i { font-size: 0.86rem; }
.wa-btn--icon { width: 30px; height: 30px; }
.wa-btn--pill { height: 34px; padding: 0 0.65rem; }
</style>
