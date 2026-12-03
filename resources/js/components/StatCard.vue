<script setup>
defineProps({ label: String, value: [Number, String], icon: String, trend: Number, hint: String });
</script>

<template>
    <div class="surface flex min-w-0 flex-col gap-3 p-4 sm:p-5">
        <div class="flex items-center justify-between">
            <span class="muted text-sm">{{ label }}</span>
            <span class="flex h-9 w-9 items-center justify-center rounded-lg" style="background: var(--p-highlight-background); color: var(--p-primary-color)">
                <i class="pi" :class="icon" />
            </span>
        </div>
        <div class="flex items-end gap-2">
            <span class="text-3xl font-semibold tracking-tight tabular-nums">{{ value }}</span>
            <span
                v-if="trend !== undefined && trend !== null"
                class="mb-1 text-xs font-medium"
                :class="trend >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500'"
            >
                <i class="pi text-[10px]" :class="trend >= 0 ? 'pi-arrow-up' : 'pi-arrow-down'" /> {{ Math.abs(trend) }}%
            </span>
        </div>
        <p v-if="hint" class="muted -mt-1 text-xs">{{ hint }}</p>
    </div>
</template>
