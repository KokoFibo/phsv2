<script setup>
import Button from 'primevue/button';
import { useTheme } from '../composables/useTheme';

const { dark, toggle } = useTheme();
</script>

<template>
    <Button
        :icon="dark ? 'pi pi-sun' : 'pi pi-moon'"
        text
        rounded
        severity="secondary"
        :aria-label="dark ? $t('common.lightMode') : $t('common.darkMode')"
        @click="toggle()"
    />
</template>
