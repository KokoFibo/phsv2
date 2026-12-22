<script setup>
import Popover from 'primevue/popover';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { lunarText, toYmd } from '../lib';

const { t } = useI18n();
const now = ref(new Date());
const popover = ref();
let timer;

// The international date and clock use the Indonesian format; the lunar date is always Chinese.
const fDate = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const fTime = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false, timeZoneName: 'short' });
const fullDate = computed(() => fDate.format(now.value));
const time = computed(() => fTime.format(now.value));
const lunar = computed(() => lunarText(toYmd(now.value)));
const fullLabel = computed(() => `${fullDate.value}, ${time.value}, ${lunar.value}`);

function tick() {
    now.value = new Date();
}

onMounted(() => {
    tick();
    timer = setInterval(tick, 1000);
});
onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <div class="date-lunar">
        <div class="date-desktop" :title="fullLabel">
            <p class="date-line">
                <i class="pi pi-calendar date-ico" aria-hidden="true" />
                <time :datetime="toYmd(now)">{{ fullDate }}</time>
                <span class="date-sep" aria-hidden="true">·</span>
                <span class="date-time">{{ time }}</span>
            </p>
            <p class="date-lunar-text" lang="zh-TW">{{ lunar }}</p>
        </div>

        <button
            type="button" class="date-mobile"
            :aria-label="`${$t('common.dateTime')}: ${fullLabel}`" aria-haspopup="dialog"
            @click="popover?.toggle($event)"
        >
            <i class="pi pi-calendar" aria-hidden="true" />
        </button>

        <Popover ref="popover">
            <div class="date-pop">
                <p class="date-pop-title">{{ $t('common.dateTime') }}</p>
                <p class="date-pop-date"><i class="pi pi-calendar" aria-hidden="true" /><span>{{ fullDate }}</span></p>
                <p class="date-pop-time"><i class="pi pi-clock" aria-hidden="true" /><span>{{ time }}</span></p>
                <p class="date-pop-lunar" lang="zh-TW">{{ lunar }}</p>
            </div>
        </Popover>
    </div>
</template>

<style scoped>
.date-lunar { display: flex; align-items: center; }
.date-desktop { display: none; flex-direction: column; align-items: flex-end; min-width: 0; line-height: 1.25; text-align: right; }
.date-line { display: flex; align-items: center; gap: 0.3rem; margin: 0; color: var(--app-ink); font-size: 0.78rem; font-weight: 600; line-height: 1.25; white-space: nowrap; }
.date-ico { color: var(--p-primary-color); font-size: 0.72rem; }
.date-sep { color: var(--app-muted); }
.date-time { font-variant-numeric: tabular-nums; }
.date-lunar-text { margin: 0.05rem 0 0; color: var(--app-muted); font-size: 0.73rem; line-height: 1.35; white-space: nowrap; }
.date-mobile {
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
    width: 32px; height: 32px; padding: 0; border: 1px solid var(--app-line); border-radius: 999px;
    background: var(--app-card); color: var(--app-muted); cursor: pointer;
    transition: color 0.15s, border-color 0.15s;
}
.date-mobile:hover { color: var(--app-ink); border-color: var(--p-primary-color); }
.date-mobile:focus-visible { outline: 2px solid var(--p-primary-color); outline-offset: 2px; }
.date-mobile i { font-size: 0.82rem; }
.date-pop { max-width: 19rem; padding: 0.2rem 0.15rem; }
.date-pop-title { margin: 0 0 0.5rem; color: var(--app-muted); font-size: 0.72rem; font-weight: 600; letter-spacing: 0.03em; text-transform: uppercase; }
.date-pop-date, .date-pop-time { display: flex; align-items: flex-start; gap: 0.45rem; margin: 0.2rem 0; color: var(--app-ink); font-size: 0.88rem; line-height: 1.45; }
.date-pop-date i, .date-pop-time i { margin-top: 0.22rem; color: var(--p-primary-color); font-size: 0.78rem; }
.date-pop-time { font-variant-numeric: tabular-nums; font-weight: 600; }
.date-pop-lunar { margin: 0.65rem 0 0; padding-top: 0.55rem; border-top: 1px solid var(--app-line); color: var(--app-muted); font-size: 0.82rem; line-height: 1.5; overflow-wrap: anywhere; }

@media (min-width: 768px) {
    .date-desktop { display: flex; }
    .date-mobile { display: none; }
}
</style>
