<script setup>
import Toast from 'primevue/toast';
import BrandMark from '../components/BrandMark.vue';
import LocaleSwitcher from '../components/LocaleSwitcher.vue';
import ThemeToggle from '../components/ThemeToggle.vue';
import { useFlashToast } from '../composables/useFlashToast';

useFlashToast();
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-[1.05fr_1fr]">
        <!-- Brand panel -->
        <aside class="relative hidden overflow-hidden lg:block">
            <img src="/images/wallpaper.jpg" alt="" class="absolute inset-0 h-full w-full object-cover" />
            <div class="absolute inset-0" style="background: linear-gradient(160deg, rgb(22 26 38 / 0.82), rgb(22 26 38 / 0.55) 55%, rgb(120 60 8 / 0.6))" />
            <div class="relative flex h-full flex-col justify-between p-12 text-white">
                <BrandMark light />
                <div class="max-w-md">
                    <h2 class="text-4xl font-semibold leading-tight tracking-tight">{{ $t('brand.heroTitle') }}</h2>
                    <p class="mt-4 text-base leading-relaxed text-white/75">{{ $t('brand.heroText') }}</p>
                </div>
                <p class="text-xs text-white/50">© {{ new Date().getFullYear() }} Pelita Hati Suci</p>
            </div>
        </aside>

        <!-- Form panel -->
        <main class="flex flex-col px-5 py-6 sm:px-10">
            <div class="flex items-center justify-between">
                <div class="lg:invisible"><BrandMark /></div>
                <div class="flex items-center gap-1"><LocaleSwitcher /><ThemeToggle /></div>
            </div>
            <div class="mx-auto flex w-full max-w-sm flex-1 flex-col justify-center py-10">
                <slot />
            </div>
        </main>
        <Toast position="top-center" />
    </div>
</template>
