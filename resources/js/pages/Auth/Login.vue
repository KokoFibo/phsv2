<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import Button from 'primevue/button';
import Checkbox from 'primevue/checkbox';
import InputText from 'primevue/inputtext';
import Message from 'primevue/message';
import Password from 'primevue/password';
import Field from '../../components/Field.vue';

const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head :title="$t('auth.signIn')" />
    <h1 class="text-3xl font-semibold tracking-tight">{{ $t('auth.welcomeBack') }}</h1>
    <p class="muted mt-2 text-sm">{{ $t('auth.signInHint') }}</p>

    <form class="mt-8 flex flex-col gap-5" novalidate @submit.prevent="submit">
        <Message v-if="form.errors.email && !form.errors.password" severity="error" size="small" variant="simple">{{ form.errors.email }}</Message>
        <Field :label="$t('fields.email')" for="email">
            <InputText id="email" v-model="form.email" type="email" autocomplete="username" autofocus fluid :invalid="!!form.errors.email" />
        </Field>
        <Field :label="$t('fields.password')" for="password" :error="form.errors.password">
            <Password v-model="form.password" input-id="password" :feedback="false" toggle-mask fluid autocomplete="current-password" :invalid="!!form.errors.password" />
        </Field>
        <div class="flex items-center justify-between gap-3">
            <label class="flex cursor-pointer items-center gap-2 text-sm">
                <Checkbox v-model="form.remember" binary input-id="remember" />
                {{ $t('auth.remember') }}
            </label>
            <Link href="/forgot-password" class="text-sm font-medium" style="color: var(--p-primary-color)">{{ $t('auth.forgot') }}</Link>
        </div>
        <Button type="submit" :label="$t('auth.signIn')" :loading="form.processing" size="large" fluid />
    </form>
    <p class="muted mt-8 text-center text-xs">{{ $t('auth.noRegister') }}</p>
</template>
