<script setup>
defineProps({ label: String, error: String, hint: String, required: Boolean, for: String });
</script>

<template>
    <div class="flex min-w-0 flex-col gap-1.5">
        <label v-if="label" :for="$props.for" class="text-sm font-medium">
            {{ label }}<span v-if="required" class="ml-0.5 text-red-500" aria-hidden="true">*</span>
        </label>
        <slot />
        <small v-if="error" class="text-red-500" role="alert">{{ error }}</small>
        <small v-else-if="hint" class="muted">{{ hint }}</small>
    </div>
</template>
