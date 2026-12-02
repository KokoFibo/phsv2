<script setup>
defineProps({ title: String, subtitle: String });
</script>

<template>
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
        <div class="min-w-0">
            <h1 class="page-title">{{ title }}</h1>
            <p v-if="subtitle" class="muted mt-1 text-sm">{{ subtitle }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
    </div>
</template>
