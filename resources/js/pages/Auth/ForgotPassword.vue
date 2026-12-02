<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Field from '../../components/Field.vue';

const form = useForm({ email: '' });
const submit = () => form.post('/forgot-password');
</script>

<template>
    <Head :title="$t('auth.forgotTitle')" />
    <h1 class="text-3xl font-semibold tracking-tight">{{ $t('auth.forgotTitle') }}</h1>
    <p class="muted mt-2 text-sm">{{ $t('auth.forgotHint') }}</p>
    <form class="mt-8 flex flex-col gap-5" novalidate @submit.prevent="submit">
        <Field :label="$t('fields.email')" for="email" :error="form.errors.email">
            <InputText id="email" v-model="form.email" type="email" autocomplete="email" autofocus fluid :invalid="!!form.errors.email" />
        </Field>
        <Button type="submit" :label="$t('auth.sendLink')" icon="pi pi-send" :loading="form.processing" size="large" fluid />
    </form>
    <Link href="/login" class="mt-6 inline-flex items-center justify-center gap-2 text-sm font-medium" style="color: var(--p-primary-color)">
        <i class="pi pi-arrow-left text-xs" /> {{ $t('auth.backToLogin') }}
    </Link>
</template>
