<script setup>
defineProps({ light: Boolean });
</script>

<template>
    <div class="flex items-center gap-3">
        <img src="/images/Logo_PHS_200x200.png" alt="" class="h-9 w-9 rounded-full bg-white/90 object-contain p-0.5" />
        <div class="leading-tight">
            <div class="text-[15px] font-semibold tracking-tight" :class="light ? 'text-white' : ''">Pelita Hati Suci</div>
            <div class="text-xs" :class="light ? 'text-white/60' : 'muted'">{{ $t('brand.tagline') }}</div>
        </div>
    </div>
</template>
