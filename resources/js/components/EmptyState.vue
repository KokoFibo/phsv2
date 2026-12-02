<script setup>
defineProps({ icon: { type: String, default: 'pi-inbox' }, title: String, text: String });
</script>

<template>
    <div class="flex flex-col items-center gap-2 px-6 py-14 text-center">
        <span class="flex h-12 w-12 items-center justify-center rounded-full" style="background: var(--p-highlight-background); color: var(--p-primary-color)">
            <i class="pi text-xl" :class="icon" />
        </span>
        <p class="font-medium">{{ title }}</p>
        <p v-if="text" class="muted max-w-sm text-sm">{{ text }}</p>
        <div class="mt-2"><slot /></div>
    </div>
</template>
