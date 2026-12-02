<script setup>
import Button from 'primevue/button';
import { computed } from 'vue';
import { useLocale } from '../composables/useLocale';

// One text-only button: shows the language you would switch TO and flips instantly on click.
const { locale, toggle, LOCALES } = useLocale();
const next = computed(() => LOCALES.find((l) => l.code !== locale.value) ?? LOCALES[0]);
</script>

<template>
    <Button
        :label="next.short"
        text
        rounded
        size="small"
        severity="secondary"
        :title="next.label"
        :aria-label="`${$t('common.language')}: ${next.label}`"
        @click="toggle"
    />
</template>
