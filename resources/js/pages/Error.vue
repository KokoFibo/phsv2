<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Button from 'primevue/button';
import { computed } from 'vue';

defineOptions({ layout: false });
const props = defineProps({ status: Number });
const key = computed(() => ([403, 404, 419, 429, 500, 503].includes(props.status) ? props.status : 500));
</script>

<template>
    <Head :title="$t(`errors.${key}.title`)" />
    <div class="flex min-h-screen flex-col items-center justify-center gap-3 px-4 text-center">
        <span class="text-7xl font-semibold tracking-tight" style="color: var(--p-primary-color)">{{ status }}</span>
        <h1 class="text-2xl font-semibold">{{ $t(`errors.${key}.title`) }}</h1>
        <p class="muted max-w-md text-sm">{{ $t(`errors.${key}.text`) }}</p>
        <Link href="/dashboard"><Button :label="$t('errors.home')" icon="pi pi-home" class="mt-3" /></Link>
    </div>
</template>
