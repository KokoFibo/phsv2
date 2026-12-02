<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Select from 'primevue/select';
import { useConfirm } from 'primevue/useconfirm';
import { computed, reactive, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import EmptyState from './EmptyState.vue';
import Field from './Field.vue';
import PageHeader from './PageHeader.vue';

/**
 * Generic master-data screen: searchable, paginated table + create/edit dialog.
 * columns: [{ field, header, kind?: 'text'|'count', sub?: field }]
 * fields : [{ key, label, type: 'text'|'select', options?, optionLabel?, parent?, parentKey?, virtual? }]
 */
const props = defineProps({
    title: String, subtitle: String, url: String, entity: String,
    items: Object, filters: Object, columns: Array, fields: Array,
});
const { t } = useI18n();
const confirm = useConfirm();

const state = reactive({ ...props.filters });
const go = (extra = {}) => router.get(props.url, { ...state, ...extra }, { preserveState: true, preserveScroll: true, replace: true, only: ['items', 'filters'] });
let timer;
watch(() => state.search, () => { clearTimeout(timer); timer = setTimeout(() => go({ page: null }), 350); });

const meta = computed(() => props.items.meta);
const onPage = (e) => go({ page: e.page + 1, per_page: e.rows });

// ---- dialog ----
const dialog = reactive({ open: false, id: null });
const blank = () => Object.fromEntries(props.fields.map((f) => [f.key, null]));
const form = useForm(blank());
const optionsFor = (f) => (f.parent ? f.options.filter((o) => o[f.parentKey] === form[f.parent]) : f.options);

function openCreate() {
    form.reset();
    form.clearErrors();
    Object.assign(form, blank());
    // pre-fill from active filters when they match a select field (e.g. current city)
    props.fields.forEach((f) => { if (f.type === 'select' && state[f.key]) form[f.key] = Number(state[f.key]); });
    dialog.id = null;
    dialog.open = true;
}
function openEdit(row) {
    form.clearErrors();
    props.fields.forEach((f) => (form[f.key] = row[f.key] ?? null));
    dialog.id = row.id;
    dialog.open = true;
}
function submit() {
    form.transform((d) => Object.fromEntries(Object.entries(d).filter(([k]) => !props.fields.find((f) => f.key === k)?.virtual)));
    const opts = { preserveScroll: true, onSuccess: () => (dialog.open = false) };
    dialog.id ? form.put(`${props.url}/${dialog.id}`, opts) : form.post(props.url, opts);
}
function remove(row) {
    confirm.require({
        header: t('common.confirmDelete'),
        message: t('master.deleteMessage', { name: row.name }),
        icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: t('common.cancel'), severity: 'secondary', outlined: true },
        acceptProps: { label: t('common.delete'), severity: 'danger' },
        accept: () => router.delete(`${props.url}/${row.id}`, { preserveScroll: true }),
    });
}
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" :subtitle="subtitle">
        <template #actions><Button icon="pi pi-plus" :label="$t('common.add')" @click="openCreate" /></template>
    </PageHeader>

    <section class="surface mb-4 p-3 sm:p-4">
        <div class="flex flex-wrap items-end gap-3">
            <IconField class="min-w-0 flex-1 basis-56">
                <InputIcon class="pi pi-search" />
                <InputText v-model="state.search" :placeholder="$t('common.search')" fluid :aria-label="$t('common.search')" />
            </IconField>
            <slot name="filters" :state="state" :go="go" />
        </div>
    </section>

    <section class="surface overflow-hidden">
        <DataTable
            :value="items.data" lazy data-key="id" row-hover paginator :rows="meta.per_page" :first="(meta.current_page - 1) * meta.per_page"
            :total-records="meta.total" :rows-per-page-options="[5, 10, 25, 50]" @page="onPage"
            paginator-template="RowsPerPageDropdown PrevPageLink CurrentPageReport NextPageLink" :current-page-report-template="`{first}–{last} / {totalRecords}`"
            scrollable
        >
            <template #empty><EmptyState icon="pi-inbox" :title="$t('master.emptyTitle')" :text="$t('master.emptyText')"><Button :label="$t('common.add')" icon="pi pi-plus" @click="openCreate" /></EmptyState></template>
            <Column v-for="c in columns" :key="c.field" :header="c.header" :body-class="c.kind === 'count' ? 'text-right tabular-nums' : ''" :header-class="c.kind === 'count' ? 'text-right' : ''">
                <template #body="{ data }">
                    <template v-if="c.kind === 'count'">{{ data[c.field] }}</template>
                    <template v-else>
                        <span :class="c.strong ? 'font-medium' : ''">{{ data[c.field] }}</span>
                        <span v-if="c.sub && data[c.sub]" class="muted block text-xs">{{ data[c.sub] }}</span>
                    </template>
                </template>
            </Column>
            <Column body-class="text-right" style="width: 7rem">
                <template #body="{ data }">
                    <Button icon="pi pi-pencil" text rounded severity="secondary" :aria-label="$t('common.edit')" @click="openEdit(data)" />
                    <Button icon="pi pi-trash" text rounded severity="danger" :aria-label="$t('common.delete')" @click="remove(data)" />
                </template>
            </Column>
        </DataTable>
    </section>

    <Dialog v-model:visible="dialog.open" modal :header="dialog.id ? $t('common.editItem', { entity }) : $t('common.newItem', { entity })" :style="{ width: '28rem', maxWidth: '95vw' }">
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <Field v-for="f in fields" :key="f.key" :label="f.label" :error="form.errors[f.key]" :required="!f.virtual">
                <InputText v-if="f.type === 'text'" v-model="form[f.key]" :invalid="!!form.errors[f.key]" autofocus />
                <Select v-else v-model="form[f.key]" :options="optionsFor(f)" option-label="name" option-value="id" filter :invalid="!!form.errors[f.key]" :placeholder="$t('common.select')" :empty-message="f.parent && !form[f.parent] ? $t('master.pickParentFirst') : $t('common.noResults')" />
            </Field>
            <div class="mt-1 flex justify-end gap-2">
                <Button type="button" :label="$t('common.cancel')" severity="secondary" text @click="dialog.open = false" />
                <Button type="submit" :label="$t('common.save')" icon="pi pi-check" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
