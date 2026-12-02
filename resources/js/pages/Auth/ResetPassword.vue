<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Field from '../../components/Field.vue';

const props = defineProps({ token: String, email: String, invited: Boolean });
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
const submit = () => form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head :title="invited ? $t('auth.setPasswordTitle') : $t('auth.resetTitle')" />
    <h1 class="text-3xl font-semibold tracking-tight">{{ invited ? $t('auth.setPasswordTitle') : $t('auth.resetTitle') }}</h1>
    <p class="muted mt-2 text-sm">{{ invited ? $t('auth.setPasswordHint') : $t('auth.resetHint') }}</p>
    <form class="mt-8 flex flex-col gap-5" novalidate @submit.prevent="submit">
        <Field :label="$t('fields.email')" for="email" :error="form.errors.email">
            <InputText id="email" v-model="form.email" type="email" readonly fluid />
        </Field>
        <Field :label="$t('fields.newPassword')" for="password" :error="form.errors.password" :hint="$t('auth.passwordRule')">
            <Password v-model="form.password" input-id="password" toggle-mask fluid autocomplete="new-password" :invalid="!!form.errors.password" :prompt-label="$t('auth.passwordPrompt')" :weak-label="$t('auth.weak')" :medium-label="$t('auth.medium')" :strong-label="$t('auth.strong')" />
        </Field>
        <Field :label="$t('fields.confirmPassword')" for="password_confirmation">
            <Password v-model="form.password_confirmation" input-id="password_confirmation" :feedback="false" toggle-mask fluid autocomplete="new-password" />
        </Field>
        <Button type="submit" :label="invited ? $t('auth.setPassword') : $t('auth.resetPassword')" :loading="form.processing" size="large" fluid />
    </form>
</template>
