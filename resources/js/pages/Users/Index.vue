<script setup>
import { Head, router, useForm } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import Column from 'primevue/column';
import DataTable from 'primevue/datatable';
import Dialog from 'primevue/dialog';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import ToggleSwitch from 'primevue/toggleswitch';
import { useConfirm } from 'primevue/useconfirm';
import { computed, reactive, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CascadePicker from '../../components/CascadePicker.vue';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import PageHeader from '../../components/PageHeader.vue';
import { fmtDate } from '../../lib';

const props = defineProps({ users: Object, filters: Object, roles: Array, tree: Array, panditas: Array });
const { t, locale } = useI18n();
const confirm = useConfirm();

const state = reactive({ search: props.filters.search ?? '', role: props.filters.role ?? null });
const go = (extra = {}) => router.get('/users', { ...state, ...extra }, { preserveState: true, preserveScroll: true, replace: true, only: ['users', 'filters'] });
let timer;
watch(() => state.search, () => { clearTimeout(timer); timer = setTimeout(() => go({ page: null }), 350); });
const meta = computed(() => props.users.meta);
const sev = { 0: 'secondary', 1: 'info', 2: 'warn', 3: 'danger' };

const dialog = reactive({ open: false, id: null });
const form = useForm({ name: '', email: '', role: 1, vihara_id: null, pandita_id: null, invite: true, password: '' });
function openCreate() {
    form.clearErrors();
    Object.assign(form, { name: '', email: '', role: 1, vihara_id: null, pandita_id: null, invite: true, password: '' });
    dialog.id = null; dialog.open = true;
}
function openEdit(u) {
    form.clearErrors();
    Object.assign(form, { name: u.name, email: u.email, role: u.role, vihara_id: u.vihara_id, pandita_id: u.pandita_id, invite: false, password: '' });
    dialog.id = u.id; dialog.open = true;
}
function submit() {
    const opts = { preserveScroll: true, onSuccess: () => (dialog.open = false) };
    dialog.id ? form.put(`/users/${dialog.id}`, opts) : form.post('/users', opts);
}
function ask(header, message, danger, run) {
    confirm.require({ header, message, icon: 'pi pi-exclamation-triangle',
        rejectProps: { label: t('common.cancel'), severity: 'secondary', outlined: true },
        acceptProps: { label: t('common.confirm'), severity: danger ? 'danger' : undefined }, accept: run });
}
const remove = (u) => ask(t('common.confirmDelete'), t('users.deleteMessage', { name: u.name }), true, () => router.delete(`/users/${u.id}`, { preserveScroll: true }));
const sendReset = (u) => ask(t('users.sendReset'), t('users.sendResetMessage', { email: u.email }), false, () => router.post(`/users/${u.id}/send-reset`, {}, { preserveScroll: true }));
</script>

<template>
    <Head :title="$t('nav.users')" />
    <PageHeader :title="$t('nav.users')" :subtitle="$t('users.subtitle')">
        <template #actions><Button icon="pi pi-user-plus" :label="$t('users.add')" @click="openCreate" /></template>
    </PageHeader>

    <section class="surface mb-4 p-3 sm:p-4">
        <div class="flex flex-wrap items-center gap-3">
            <IconField class="min-w-0 flex-1 basis-56">
                <InputIcon class="pi pi-search" />
                <InputText v-model="state.search" :placeholder="$t('users.searchPlaceholder')" fluid />
            </IconField>
            <Select v-model="state.role" :options="roles" option-label="label" option-value="value" show-clear :placeholder="$t('users.allRoles')" class="!w-full sm:!w-56" @change="go({ page: null })" />
        </div>
    </section>

    <section class="surface overflow-hidden">
        <DataTable :value="users.data" lazy data-key="id" row-hover paginator :rows="meta.per_page" :first="(meta.current_page - 1) * meta.per_page" :total-records="meta.total"
            :rows-per-page-options="[5, 10, 25, 50]" scrollable @page="(e) => go({ page: e.page + 1, per_page: e.rows })"
            paginator-template="RowsPerPageDropdown PrevPageLink CurrentPageReport NextPageLink" :current-page-report-template="`{first}–{last} / {totalRecords}`">
            <template #empty><EmptyState icon="pi-users" :title="$t('master.emptyTitle')" /></template>
            <Column :header="$t('fields.name')">
                <template #body="{ data }">
                    <div class="flex items-center gap-3">
                        <Avatar :label="data.initials" shape="circle" class="shrink-0" />
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 whitespace-nowrap"><span class="truncate font-medium">{{ data.name }}</span><Tag v-if="data.is_self" :value="$t('users.you')" severity="secondary" class="shrink-0" /></div>
                            <div class="muted truncate text-xs">{{ data.email }}</div>
                        </div>
                    </div>
                </template>
            </Column>
            <Column :header="$t('fields.role')"><template #body="{ data }"><Tag :value="data.role_label" :severity="sev[data.role]" /></template></Column>
            <Column :header="$t('settings.defaultVihara')"><template #body="{ data }"><span class="block truncate">{{ data.vihara || '—' }}</span><span class="muted block truncate text-xs">{{ data.pandita || '—' }}</span></template></Column>
            <Column :header="$t('users.lastLogin')"><template #body="{ data }"><span class="muted text-sm">{{ data.last_login_at ? fmtDate(data.last_login_at, locale) : $t('users.never') }}</span></template></Column>
            <Column body-class="text-right" style="width: 10rem">
                <template #body="{ data }">
                    <Button icon="pi pi-pencil" text rounded severity="secondary" :aria-label="$t('common.edit')" @click="openEdit(data)" />
                    <Button icon="pi pi-key" text rounded severity="secondary" v-tooltip.top="$t('users.sendReset')" :aria-label="$t('users.sendReset')" @click="sendReset(data)" />
                    <Button v-if="!data.is_self" icon="pi pi-trash" text rounded severity="danger" :aria-label="$t('common.delete')" @click="remove(data)" />
                </template>
            </Column>
        </DataTable>
    </section>

    <Dialog v-model:visible="dialog.open" modal :header="dialog.id ? $t('users.edit') : $t('users.add')" :style="{ width: '38rem', maxWidth: '95vw' }">
        <form class="flex flex-col gap-4" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <Field :label="$t('fields.name')" required :error="form.errors.name"><InputText v-model="form.name" :invalid="!!form.errors.name" autofocus /></Field>
                <Field :label="$t('fields.email')" required :error="form.errors.email"><InputText v-model="form.email" type="email" :invalid="!!form.errors.email" /></Field>
            </div>
            <Field :label="$t('fields.role')" required :error="form.errors.role" :hint="$t('users.roleHint')">
                <Select v-model="form.role" :options="roles" option-label="label" option-value="value" />
            </Field>
            <div>
                <p class="mb-2 text-sm font-medium">{{ $t('settings.defaultVihara') }}</p>
                <div class="flex flex-col gap-4">
                    <CascadePicker v-model="form.vihara_id" :tree="tree" />
                    <Field :label="$t('fields.pandita')"><Select v-model="form.pandita_id" :options="panditas" option-label="name" option-value="id" filter show-clear :placeholder="$t('common.select')" /></Field>
                </div>
            </div>
            <template v-if="!dialog.id">
                <label class="surface flex cursor-pointer items-start justify-between gap-4 p-3.5">
                    <span><span class="block text-sm font-medium">{{ $t('users.invite') }}</span><span class="muted text-xs">{{ $t('users.inviteHint') }}</span></span>
                    <ToggleSwitch v-model="form.invite" />
                </label>
                <Field v-if="!form.invite" :label="$t('fields.password')" required :error="form.errors.password" :hint="$t('auth.passwordRule')">
                    <Password v-model="form.password" toggle-mask :feedback="false" fluid autocomplete="new-password" :invalid="!!form.errors.password" />
                </Field>
            </template>
            <div class="mt-1 flex justify-end gap-2">
                <Button type="button" :label="$t('common.cancel')" severity="secondary" text @click="dialog.open = false" />
                <Button type="submit" :label="dialog.id ? $t('common.saveChanges') : $t('users.create')" icon="pi pi-check" :loading="form.processing" />
            </div>
        </form>
    </Dialog>
</template>
