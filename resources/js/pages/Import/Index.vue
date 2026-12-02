<script setup>
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import FileUpload from 'primevue/fileupload';
import Message from 'primevue/message';
import ProgressBar from 'primevue/progressbar';
import SelectButton from 'primevue/selectbutton';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import Field from '../../components/Field.vue';
import PageHeader from '../../components/PageHeader.vue';
import { uploadChunked } from '../../lib';

const props = defineProps({ limit: { type: Number, default: 0 } });
const { t } = useI18n();
const confirm = useConfirm();
const page = usePage();
const result = computed(() => page.props.flash?.import ?? null);
const tab = ref('sheet');

const MAX_SHEET = 10 * 1024 ** 2;
const MAX_SQL = 100 * 1024 ** 2;
const mb = (b) => `${(b / 1024 ** 2).toFixed(b < 10 * 1024 ** 2 ? 1 : 0)} MB`;

// shared upload state (chunked: works with PHP's default 2 MB limit)
const up = reactive({ busy: false, pct: 0, kind: null });

async function upload(form, file, kind) {
    up.busy = true;
    up.pct = 0;
    up.kind = kind;
    form.clearErrors();
    try {
        return await uploadChunked(file, kind, props.limit, (p) => (up.pct = p));
    } catch (e) {
        form.setError('file', t('import.uploadFailed', { reason: e.message }));
        return null;
    } finally {
        up.busy = false;
    }
}

function choose(form, e, max, nameRef, fileRef) {
    const file = e.files[0];
    form.clearErrors();
    if (file && file.size > max) {
        fileRef.value = null;
        nameRef.value = '';
        form.setError('file', t('import.tooLarge', { size: mb(file.size), limit: mb(max) }));
        return;
    }
    fileRef.value = file ?? null;
    nameRef.value = file?.name ?? '';
}

// ---------- spreadsheet ----------
const sheet = useForm({ create_missing: true, skip_duplicates: true, token: null, mode: 'preview' });
const sheetFile = ref(null);
const picked = ref('');
const pickSheet = (e) => choose(sheet, e, MAX_SHEET, picked, sheetFile);

async function previewSheet() {
    const token = await upload(sheet, sheetFile.value, 'sheet');
    if (!token) return;
    sheet.token = token;
    sheet.mode = 'preview';
    sheet.post('/import/spreadsheet', { preserveScroll: true });
}
function commitSheet() {
    sheet.mode = 'commit';
    sheet.token = result.value.token;
    sheet.post('/import/spreadsheet', { preserveScroll: true, onSuccess: () => { sheetFile.value = null; picked.value = ''; } });
}

// ---------- legacy SQL ----------
const legacy = useForm({ mode: 'merge', users: false, token: null });
const legacyFile = ref(null);
const pickedSql = ref('');
const pickLegacy = (e) => choose(legacy, e, MAX_SQL, pickedSql, legacyFile);
const legacyModes = computed(() => [{ label: t('import.modeMerge'), value: 'merge' }, { label: t('import.modeReplace'), value: 'replace' }]);

async function runLegacy() {
    const go = async () => {
        const token = await upload(legacy, legacyFile.value, 'legacy');
        if (!token) return;
        legacy.token = token;
        legacy.post('/import/legacy', { preserveScroll: true, onSuccess: () => { legacyFile.value = null; pickedSql.value = ''; } });
    };
    if (legacy.mode !== 'replace') return go();
    confirm.require({
        header: t('import.replaceWarnTitle'), message: t('import.replaceWarn'), icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: t('common.cancel'), severity: 'secondary', outlined: true },
        acceptProps: { label: t('import.replaceConfirm'), severity: 'danger' }, accept: go,
    });
}
</script>

<template>
    <Head :title="$t('nav.import')" />
    <PageHeader :title="$t('nav.import')" :subtitle="$t('import.subtitle')" />

    <Tabs v-model:value="tab" class="surface overflow-hidden">
        <TabList>
            <Tab value="sheet"><i class="pi pi-file-excel mr-2" />{{ $t('import.sheetTab') }}</Tab>
            <Tab value="legacy"><i class="pi pi-database mr-2" />{{ $t('import.legacyTab') }}</Tab>
        </TabList>
        <TabPanels>
            <!-- Spreadsheet -->
            <TabPanel value="sheet">
                <div class="grid gap-6 py-2 lg:grid-cols-[1fr_1.2fr]">
                    <div class="flex flex-col gap-4">
                        <p class="muted text-sm">{{ $t('import.sheetHint') }}</p>
                        <a href="/import/template" class="inline-flex w-fit items-center gap-2 text-sm font-medium" style="color: var(--p-primary-color)"><i class="pi pi-download" />{{ $t('import.template') }}</a>
                        <Field :label="$t('import.file')" :error="sheet.errors.file" :hint="$t('import.maxSize', { size: mb(MAX_SHEET) })">
                            <div class="flex flex-wrap items-center gap-3">
                                <FileUpload mode="basic" accept=".xlsx,.xls,.csv" custom-upload auto :disabled="up.busy" :choose-label="$t('import.choose')" choose-icon="pi pi-upload" @select="pickSheet" @uploader="() => {}" />
                                <span class="muted truncate text-sm">{{ picked || $t('import.noFile') }}</span>
                            </div>
                        </Field>
                        <label class="flex items-start justify-between gap-4 text-sm"><span><b class="font-medium">{{ $t('import.createMissing') }}</b><br /><span class="muted text-xs">{{ $t('import.createMissingHint') }}</span></span><ToggleSwitch v-model="sheet.create_missing" /></label>
                        <label class="flex items-start justify-between gap-4 text-sm"><span><b class="font-medium">{{ $t('import.skipDuplicates') }}</b><br /><span class="muted text-xs">{{ $t('import.skipDuplicatesHint') }}</span></span><ToggleSwitch v-model="sheet.skip_duplicates" /></label>
                        <div v-if="up.busy && up.kind === 'sheet'" class="flex flex-col gap-1.5">
                            <ProgressBar :value="up.pct" :show-value="false" style="height: 8px" />
                            <span class="muted text-xs">{{ $t('import.uploading', { pct: up.pct }) }}</span>
                        </div>
                        <div><Button :label="$t('import.preview')" icon="pi pi-eye" :disabled="!sheetFile || up.busy" :loading="(up.busy && up.kind === 'sheet') || (sheet.processing && sheet.mode === 'preview')" @click="previewSheet" /></div>
                    </div>

                    <div v-if="result?.type === 'sheet-preview'" class="flex flex-col gap-3">
                        <div class="grid grid-cols-3 gap-2 text-center">
                            <div class="surface p-3"><div class="text-2xl font-semibold tabular-nums">{{ result.total }}</div><div class="muted text-xs">{{ $t('import.rows') }}</div></div>
                            <div class="surface p-3"><div class="text-2xl font-semibold tabular-nums text-emerald-600">{{ result.valid }}</div><div class="muted text-xs">{{ $t('import.valid') }}</div></div>
                            <div class="surface p-3"><div class="text-2xl font-semibold tabular-nums text-red-500">{{ result.invalid }}</div><div class="muted text-xs">{{ $t('import.invalid') }}</div></div>
                        </div>
                        <Message v-if="result.duplicates" severity="warn" :closable="false">{{ $t('import.duplicatesFound', { n: result.duplicates }) }}</Message>
                        <DataTable v-if="result.errors.length" :value="result.errors" size="small" scrollable scroll-height="14rem">
                            <Column field="row" :header="$t('import.row')" style="width: 5rem" />
                            <Column field="message" :header="$t('import.problem')" />
                        </DataTable>
                        <Button v-if="result.valid" :label="$t('import.commit', { n: result.valid })" icon="pi pi-check" severity="success" :loading="sheet.processing && sheet.mode === 'commit'" @click="commitSheet" />
                    </div>
                    <Message v-else-if="result?.type === 'sheet-done'" severity="success" :closable="false">
                        <p class="font-medium">{{ $t('import.done') }}</p>
                        <p class="text-sm">{{ $t('import.doneSheet', { created: result.created, skipped: result.skipped, failed: result.failed }) }}</p>
                    </Message>
                </div>
            </TabPanel>

            <!-- Legacy database -->
            <TabPanel value="legacy">
                <div class="grid gap-6 py-2 lg:grid-cols-[1fr_1.2fr]">
                    <div class="flex flex-col gap-4">
                        <p class="muted text-sm">{{ $t('import.legacyHint') }}</p>
                        <code class="surface block overflow-x-auto p-3 text-xs">mysqldump -u USER -p phs &gt; phs-backup.sql</code>
                        <Field :label="$t('import.sqlFile')" :error="legacy.errors.file" :hint="$t('import.maxSize', { size: mb(MAX_SQL) })">
                            <div class="flex flex-wrap items-center gap-3">
                                <FileUpload mode="basic" accept=".sql,.txt" custom-upload auto :disabled="up.busy" :choose-label="$t('import.choose')" choose-icon="pi pi-upload" @select="pickLegacy" @uploader="() => {}" />
                                <span class="muted truncate text-sm">{{ pickedSql || $t('import.noFile') }}</span>
                            </div>
                        </Field>
                        <Field :label="$t('import.mode')"><SelectButton v-model="legacy.mode" :options="legacyModes" option-label="label" option-value="value" :allow-empty="false" /></Field>
                        <label class="flex items-start justify-between gap-4 text-sm"><span><b class="font-medium">{{ $t('import.withUsers') }}</b><br /><span class="muted text-xs">{{ $t('import.withUsersHint') }}</span></span><ToggleSwitch v-model="legacy.users" /></label>
                        <div v-if="up.busy && up.kind === 'legacy'" class="flex flex-col gap-1.5">
                            <ProgressBar :value="up.pct" :show-value="false" style="height: 8px" />
                            <span class="muted text-xs">{{ $t('import.uploading', { pct: up.pct }) }}</span>
                        </div>
                        <p v-else-if="legacy.processing" class="muted text-xs">{{ $t('import.processing') }}</p>
                        <div><Button :label="$t('import.run')" icon="pi pi-database" :disabled="!legacyFile || up.busy" :loading="(up.busy && up.kind === 'legacy') || legacy.processing" @click="runLegacy" /></div>
                    </div>
                    <div v-if="result?.type === 'legacy'" class="flex flex-col gap-3">
                        <Message severity="success" :closable="false">{{ $t('import.legacyDone') }}</Message>
                        <DataTable :value="result.tables" size="small">
                            <Column field="table" :header="$t('import.table')" />
                            <Column field="imported" :header="$t('import.imported')" body-class="text-right tabular-nums" header-class="text-right" />
                            <Column field="skipped" :header="$t('import.skipped')" body-class="text-right tabular-nums" header-class="text-right" />
                        </DataTable>
                        <Message v-for="w in result.warnings" :key="w" severity="warn" :closable="false">{{ w }}</Message>
                    </div>
                </div>
            </TabPanel>
        </TabPanels>
    </Tabs>
</template>
