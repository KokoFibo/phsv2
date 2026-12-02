<script setup>
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import DatePicker from 'primevue/datepicker';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import Textarea from 'primevue/textarea';
import { computed, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import CascadePicker from '../../components/CascadePicker.vue';
import Field from '../../components/Field.vue';
import LocationPicker from '../../components/LocationPicker.vue';
import PageHeader from '../../components/PageHeader.vue';
import { api, fromYmd, lunarText, toYmd } from '../../lib';

const props = defineProps({ member: Object, defaults: Object, tree: Array, panditas: Array, statuses: Array });
const { t } = useI18n();
const editing = computed(() => !!props.member);
const m = props.member ?? {};
const today = new Date();

const form = useForm({
    vihara_id: m.vihara_id ?? props.defaults.vihara_id ?? null,
    vihara_asal: m.vihara_asal ?? null,
    pandita_id: m.pandita_id ?? props.defaults.pandita_id ?? null,
    nama_umat: m.nama_umat ?? '',
    nama_alias: m.nama_alias ?? '',
    mandarin: m.mandarin ?? '',
    gender: m.gender ?? null,
    tgl_lahir: fromYmd(m.tgl_lahir),
    alamat: m.alamat ?? '',
    latitude: m.latitude ?? null,
    longitude: m.longitude ?? null,
    telp: m.telp ?? '',
    hp: m.hp ?? '',
    email: m.email ?? '',
    pengajak: m.pengajak ?? '',
    penjamin: m.penjamin ?? '',
    tgl_mohonTao: fromYmd(m.tgl_mohonTao),
    tgl_sd3h: fromYmd(m.tgl_sd3h),
    tgl_vtotal: fromYmd(m.tgl_vtotal),
    status: m.status ?? 'active',
    keterangan: m.keterangan ?? '',
    add_another: false,
});

const genderOptions = computed(() => [{ label: t('gender.male'), value: 'male' }, { label: t('gender.female'), value: 'female' }]);
const statusOptions = computed(() => props.statuses.map((s) => ({ label: t(`status.${s}`), value: s })));
const allViharas = computed(() => props.tree.flatMap((k) => k.groups.flatMap((g) => g.viharas.map((v) => ({ id: v.id, name: `${v.name} — ${k.name}` })))));
const lunar = computed(() => lunarText(toYmd(form.tgl_mohonTao)));

// ---- duplicate warning (same name + birth date) ----
const dupes = ref([]);
async function checkDuplicate() {
    if (!form.nama_umat || !form.tgl_lahir) return (dupes.value = []);
    try {
        const r = await api('POST', '/members/check-duplicate', { nama_umat: form.nama_umat, tgl_lahir: toYmd(form.tgl_lahir), ignore_id: m.id ?? null });
        dupes.value = r.duplicates;
    } catch { dupes.value = []; }
}
watch(() => form.tgl_lahir, checkDuplicate);

function submit(another = false) {
    form.add_another = another;
    form.transform((d) => ({ ...d, tgl_lahir: toYmd(d.tgl_lahir), tgl_mohonTao: toYmd(d.tgl_mohonTao), tgl_sd3h: toYmd(d.tgl_sd3h), tgl_vtotal: toYmd(d.tgl_vtotal) }));
    editing.value ? form.put(`/members/${m.id}`) : form.post('/members');
}
const cancel = () => router.visit('/members');
</script>

<template>
    <Head :title="editing ? $t('member.editTitle') : $t('member.addTitle')" />
    <PageHeader :title="editing ? $t('member.editTitle') : $t('member.addTitle')" :subtitle="editing ? member.nama_umat : $t('member.addSubtitle')">
        <template #actions><Link href="/members"><Button icon="pi pi-arrow-left" :label="$t('common.back')" severity="secondary" text /></Link></template>
    </PageHeader>

    <form class="mx-auto flex max-w-5xl flex-col gap-4" novalidate @submit.prevent="submit(false)">
        <!-- Affiliation -->
        <section class="surface p-4 sm:p-6">
            <h2 class="mb-1 font-semibold">{{ $t('member.affiliation') }}</h2>
            <p class="muted mb-4 text-sm">{{ editing ? $t('member.affiliationEditHint') : $t('member.affiliationHint') }}</p>
            <div class="flex flex-col gap-4">
                <CascadePicker v-model="form.vihara_id" :tree="tree" required-vihara :error="form.errors.vihara_id" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <Field :label="$t('fields.pandita')" required :error="form.errors.pandita_id">
                        <Select v-model="form.pandita_id" :options="panditas" option-label="name" option-value="id" filter :invalid="!!form.errors.pandita_id" :placeholder="$t('common.select')" />
                    </Field>
                    <Field v-if="editing" :label="$t('fields.viharaAsal')" :hint="$t('member.viharaAsalHint')">
                        <Select v-model="form.vihara_asal" :options="allViharas" option-label="name" option-value="id" filter show-clear :placeholder="$t('common.select')" />
                    </Field>
                </div>
            </div>
        </section>

        <!-- Personal -->
        <section class="surface p-4 sm:p-6">
            <h2 class="mb-4 font-semibold">{{ $t('member.personal') }}</h2>
            <Message v-if="dupes.length" severity="warn" class="mb-4" :closable="false">
                <div class="text-sm">
                    <p class="font-medium">{{ $t('member.duplicateTitle') }}</p>
                    <ul class="mt-1 list-disc pl-5">
                        <li v-for="d in dupes" :key="d.id"><Link :href="`/members?view=${d.id}`" class="underline" target="_blank">{{ d.nama_umat }}</Link> — {{ d.vihara }}</li>
                    </ul>
                </div>
            </Message>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Field :label="$t('fields.namaUmat')" required :error="form.errors.nama_umat" class="lg:col-span-1">
                    <InputText v-model="form.nama_umat" autocomplete="off" :invalid="!!form.errors.nama_umat" @blur="checkDuplicate" />
                </Field>
                <Field :label="$t('fields.namaAlias')" :error="form.errors.nama_alias"><InputText v-model="form.nama_alias" /></Field>
                <Field :label="$t('fields.mandarin')" :error="form.errors.mandarin"><InputText v-model="form.mandarin" lang="zh-TW" placeholder="王小明" /></Field>
                <Field :label="$t('fields.gender')" required :error="form.errors.gender">
                    <SelectButton v-model="form.gender" :options="genderOptions" option-label="label" option-value="value" :invalid="!!form.errors.gender" :allow-empty="false" />
                </Field>
                <Field :label="$t('fields.tglLahir')" required :error="form.errors.tgl_lahir">
                    <DatePicker v-model="form.tgl_lahir" :max-date="today" show-icon icon-display="input" show-button-bar manual-input :invalid="!!form.errors.tgl_lahir" :default-date="new Date(1985, 0, 1)" />
                </Field>
                <Field :label="$t('fields.status')" :error="form.errors.status">
                    <Select v-model="form.status" :options="statusOptions" option-label="label" option-value="value" />
                </Field>
                <Field :label="$t('fields.alamat')" required :error="form.errors.alamat" class="sm:col-span-2 lg:col-span-3">
                    <Textarea v-model="form.alamat" rows="2" auto-resize :invalid="!!form.errors.alamat" />
                </Field>
            </div>
        </section>

        <!-- Contact -->
        <section class="surface p-4 sm:p-6">
            <h2 class="mb-4 font-semibold">{{ $t('member.contact') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <Field :label="$t('fields.hp')" :error="form.errors.hp"><InputText v-model="form.hp" type="tel" inputmode="tel" autocomplete="off" /></Field>
                <Field :label="$t('fields.telp')" :error="form.errors.telp"><InputText v-model="form.telp" type="tel" inputmode="tel" /></Field>
                <Field :label="$t('fields.email')" :error="form.errors.email"><InputText v-model="form.email" type="email" inputmode="email" /></Field>
            </div>
        </section>

        <!-- Map location -->
        <section class="surface p-4 sm:p-6">
            <h2 class="mb-1 font-semibold">{{ $t('member.location') }}</h2>
            <p class="muted mb-4 text-sm">{{ $t('member.locationHint') }}</p>
            <LocationPicker v-model:lat="form.latitude" v-model:lng="form.longitude" :query="form.alamat" :error="form.errors.latitude || form.errors.longitude" />
        </section>

        <!-- Spiritual -->
        <section class="surface p-4 sm:p-6">
            <h2 class="mb-4 font-semibold">{{ $t('member.spiritual') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Field :label="$t('fields.pengajak')" required :error="form.errors.pengajak"><InputText v-model="form.pengajak" :invalid="!!form.errors.pengajak" /></Field>
                <Field :label="$t('fields.penjamin')" required :error="form.errors.penjamin"><InputText v-model="form.penjamin" :invalid="!!form.errors.penjamin" /></Field>
                <span class="hidden lg:block" />
                <Field :label="$t('fields.tglMohonTao')" :error="form.errors.tgl_mohonTao" :hint="lunar || $t('member.lunarHint')">
                    <DatePicker v-model="form.tgl_mohonTao" :max-date="today" show-icon icon-display="input" show-button-bar manual-input :invalid="!!form.errors.tgl_mohonTao" />
                </Field>
                <Field :label="$t('fields.tglSd3h')" :error="form.errors.tgl_sd3h">
                    <DatePicker v-model="form.tgl_sd3h" :max-date="today" show-icon icon-display="input" show-button-bar manual-input />
                </Field>
                <Field :label="$t('fields.tglVtotal')" :error="form.errors.tgl_vtotal" :hint="$t('member.vtotalHint')">
                    <DatePicker v-model="form.tgl_vtotal" :max-date="today" show-icon icon-display="input" show-button-bar manual-input />
                </Field>
                <Field :label="$t('fields.keterangan')" :error="form.errors.keterangan" class="sm:col-span-2 lg:col-span-3">
                    <Textarea v-model="form.keterangan" rows="2" auto-resize />
                </Field>
            </div>
        </section>

        <!-- Sticky action bar -->
        <div class="sticky bottom-16 z-10 -mx-3 flex flex-wrap items-center justify-end gap-2 border-t px-3 py-3 backdrop-blur sm:static sm:mx-0 sm:border-0 sm:px-0 md:bottom-0 hairline" style="background: color-mix(in srgb, var(--app-bg), transparent 8%)">
            <Button type="button" :label="$t('common.cancel')" severity="secondary" text @click="cancel" />
            <Button v-if="!editing" type="button" :label="$t('member.saveAnother')" icon="pi pi-plus" severity="secondary" outlined :loading="form.processing" @click="submit(true)" />
            <Button type="submit" :label="editing ? $t('common.saveChanges') : $t('common.save')" icon="pi pi-check" :loading="form.processing" />
        </div>
    </form>
</template>
