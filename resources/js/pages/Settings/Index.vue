<script setup>
import { Head, useForm, usePage } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Select from 'primevue/select';
import SelectButton from 'primevue/selectbutton';
import Tab from 'primevue/tab';
import TabList from 'primevue/tablist';
import TabPanel from 'primevue/tabpanel';
import TabPanels from 'primevue/tabpanels';
import Tabs from 'primevue/tabs';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import CascadePicker from '../../components/CascadePicker.vue';
import Field from '../../components/Field.vue';
import PageHeader from '../../components/PageHeader.vue';
import { useLocale } from '../../composables/useLocale';
import { useTheme } from '../../composables/useTheme';

const props = defineProps({ tree: Array, panditas: Array });
const { t } = useI18n();
const user = computed(() => usePage().props.auth.user);
const tab = ref('profile');

const profile = useForm({ name: user.value.name, email: user.value.email });
const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const prefs = useForm({ vihara_id: user.value.vihara_id, pandita_id: user.value.pandita_id });

const savePassword = () => password.put('/settings/password', { preserveScroll: true, onSuccess: () => password.reset(), onError: () => password.reset('password', 'password_confirmation') });

const { dark, toggle } = useTheme();
const themeOptions = computed(() => [{ label: t('settings.light'), value: 'light', icon: 'pi pi-sun' }, { label: t('settings.dark'), value: 'dark', icon: 'pi pi-moon' }]);
const theme = computed({ get: () => (dark.value ? 'dark' : 'light'), set: (v) => v !== theme.value && toggle() });
const { locale, set: setLocale, LOCALES } = useLocale();
const langOptions = LOCALES.map((l) => ({ label: l.label, value: l.code }));
const lang = computed({ get: () => locale.value, set: (v) => setLocale(v) });
</script>

<template>
    <Head :title="$t('nav.settings')" />
    <PageHeader :title="$t('nav.settings')" :subtitle="$t('settings.subtitle')" />

    <Tabs v-model:value="tab" class="surface overflow-hidden" scrollable>
        <TabList>
            <Tab value="profile"><i class="pi pi-user mr-2" />{{ $t('settings.profile') }}</Tab>
            <Tab value="prefs"><i class="pi pi-bookmark mr-2" />{{ $t('settings.preferences') }}</Tab>
            <Tab value="appearance"><i class="pi pi-palette mr-2" />{{ $t('settings.appearance') }}</Tab>
            <Tab value="security"><i class="pi pi-lock mr-2" />{{ $t('settings.security') }}</Tab>
        </TabList>
        <TabPanels>
            <TabPanel value="profile">
                <form class="flex max-w-lg flex-col gap-4 py-2" @submit.prevent="profile.patch('/settings/profile', { preserveScroll: true })">
                    <Field :label="$t('fields.name')" required :error="profile.errors.name"><InputText v-model="profile.name" /></Field>
                    <Field :label="$t('fields.email')" required :error="profile.errors.email"><InputText v-model="profile.email" type="email" /></Field>
                    <Field :label="$t('fields.role')"><InputText :model-value="user.role_label" disabled /></Field>
                    <div><Button type="submit" :label="$t('common.saveChanges')" icon="pi pi-check" :loading="profile.processing" :disabled="!profile.isDirty" /></div>
                </form>
            </TabPanel>

            <TabPanel value="prefs">
                <form class="flex max-w-3xl flex-col gap-4 py-2" @submit.prevent="prefs.patch('/settings/preferences', { preserveScroll: true })">
                    <p class="muted text-sm">{{ $t('settings.prefsHint') }}</p>
                    <CascadePicker v-model="prefs.vihara_id" :tree="tree" :error="prefs.errors.vihara_id" />
                    <Field :label="$t('fields.pandita')" class="max-w-sm"><Select v-model="prefs.pandita_id" :options="panditas" option-label="name" option-value="id" filter show-clear :placeholder="$t('common.select')" /></Field>
                    <div><Button type="submit" :label="$t('common.saveChanges')" icon="pi pi-check" :loading="prefs.processing" :disabled="!prefs.isDirty" /></div>
                </form>
            </TabPanel>

            <TabPanel value="appearance">
                <div class="flex max-w-lg flex-col gap-5 py-2">
                    <Field :label="$t('settings.theme')">
                        <SelectButton v-model="theme" :options="themeOptions" option-label="label" option-value="value" :allow-empty="false">
                            <template #option="{ option }"><i :class="option.icon" class="mr-2" />{{ option.label }}</template>
                        </SelectButton>
                    </Field>
                    <Field :label="$t('common.language')"><SelectButton v-model="lang" :options="langOptions" option-label="label" option-value="value" :allow-empty="false" /></Field>
                </div>
            </TabPanel>

            <TabPanel value="security">
                <form class="flex max-w-lg flex-col gap-4 py-2" @submit.prevent="savePassword">
                    <Field :label="$t('fields.currentPassword')" required :error="password.errors.current_password"><Password v-model="password.current_password" :feedback="false" toggle-mask fluid autocomplete="current-password" :invalid="!!password.errors.current_password" /></Field>
                    <Field :label="$t('fields.newPassword')" required :error="password.errors.password" :hint="$t('auth.passwordRule')"><Password v-model="password.password" toggle-mask fluid autocomplete="new-password" :invalid="!!password.errors.password" :prompt-label="$t('auth.passwordPrompt')" :weak-label="$t('auth.weak')" :medium-label="$t('auth.medium')" :strong-label="$t('auth.strong')" /></Field>
                    <Field :label="$t('fields.confirmPassword')" required><Password v-model="password.password_confirmation" :feedback="false" toggle-mask fluid autocomplete="new-password" /></Field>
                    <div><Button type="submit" :label="$t('settings.updatePassword')" icon="pi pi-check" :loading="password.processing" /></div>
                </form>
            </TabPanel>
        </TabPanels>
    </Tabs>
</template>
