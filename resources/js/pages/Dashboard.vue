<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import Chart from 'primevue/chart';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import BirthdayCard from '../components/BirthdayCard.vue';
import EmptyState from '../components/EmptyState.vue';
import PageHeader from '../components/PageHeader.vue';
import StatCard from '../components/StatCard.vue';
import { useTheme } from '../composables/useTheme';
import { fmtDate, intlLocale } from '../lib';

const props = defineProps({
    stats: Object,
    monthly: Object,
    byCity: Array,
    gender: Object,
    recent: Array,
    birthdays: Object, // { date, page, total, items, days, ... } of today; BirthdayCard loads the other days itself
    years: Object,
});
const { t, locale } = useI18n();
const page = usePage();
const { dark } = useTheme();
const nf = computed(() => new Intl.NumberFormat(intlLocale(locale.value)));

const textColor = computed(() => (dark.value ? '#9aa0b4' : '#6b7080'));
const gridColor = computed(() => (dark.value ? '#2a3042' : '#ece9e2'));
const months = computed(() =>
    Array.from({ length: 12 }, (_, i) => new Intl.DateTimeFormat(intlLocale(locale.value), { month: 'short' }).format(new Date(2000, i, 1))),
);

const monthlyData = computed(() => ({
    labels: months.value,
    datasets: [
        { label: String(props.years.previous), data: props.monthly.previous, backgroundColor: dark.value ? '#343a4e' : '#e7e4dd', borderRadius: 6, maxBarThickness: 18 },
        { label: String(props.years.current), data: props.monthly.current, backgroundColor: '#e0850b', borderRadius: 6, maxBarThickness: 18 },
    ],
}));
const axis = computed(() => ({
    ticks: { color: textColor.value, precision: 0, font: { size: 11 } },
    grid: { color: gridColor.value, drawBorder: false },
    border: { display: false },
}));
const monthlyOptions = computed(() => ({
    maintainAspectRatio: false,
    plugins: { legend: { position: 'top', align: 'end', labels: { color: textColor.value, usePointStyle: true, boxWidth: 8, font: { size: 11 } } } },
    scales: { x: { ...axis.value, grid: { display: false } }, y: { ...axis.value, beginAtZero: true } },
}));

const cityData = computed(() => ({
    labels: props.byCity.map((c) => c.name),
    datasets: [{ data: props.byCity.map((c) => c.total), backgroundColor: '#e0850b', borderRadius: 6, maxBarThickness: 16 }],
}));
// "Umat per kota": the number is written at the end of each bar instead of on an x axis. A hidden axis plus some
// right padding/headroom means the longest bar never touches the edge of the card and no tick label gets clipped.
const cityValueLabels = {
    id: 'cityValueLabels',
    afterDatasetsDraw(chart) {
        const { ctx } = chart;
        ctx.save();
        ctx.font = '600 11px "Inter Variable", Inter, ui-sans-serif, system-ui, sans-serif';
        ctx.fillStyle = dark.value ? '#eceef4' : '#1d2230';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        chart.getDatasetMeta(0).data.forEach((bar, i) => ctx.fillText(nf.value.format(chart.data.datasets[0].data[i]), bar.x + 6, bar.y));
        ctx.restore();
    },
};
const cityPlugins = [cityValueLabels];
const shortName = (name) => (name.length > 14 ? `${name.slice(0, 13)}…` : name); // the tooltip still shows the full name
const cityOptions = computed(() => ({
    indexAxis: 'y',
    maintainAspectRatio: false,
    layout: { padding: { right: 30 } },
    plugins: { legend: { display: false } },
    scales: {
        x: { display: false, beginAtZero: true, grace: '8%' },
        y: {
            border: { display: false },
            grid: { display: false },
            ticks: {
                color: textColor.value,
                font: { size: 11 },
                autoSkip: false,
                callback(value) {
                    return shortName(this.getLabelForValue(value));
                },
            },
        },
    },
}));

const genderData = computed(() => ({
    labels: [t('gender.male'), t('gender.female')],
    datasets: [{ data: [props.gender.male, props.gender.female], backgroundColor: ['#e0850b', dark.value ? '#6f768c' : '#1d2230'], borderWidth: 0 }],
}));
const genderOptions = computed(() => ({
    maintainAspectRatio: false,
    cutout: '68%',
    plugins: { legend: { position: 'bottom', labels: { color: textColor.value, usePointStyle: true, boxWidth: 8, font: { size: 11 } } } },
}));

const hour = new Date().getHours();
const greeting = computed(() => (hour < 11 ? t('dashboard.morning') : hour < 17 ? t('dashboard.afternoon') : t('dashboard.evening')));
const open = (id) => router.visit(`/members?view=${id}`);
</script>

<template>
    <Head :title="$t('nav.dashboard')" />
    <PageHeader :title="`${greeting}, ${page.props.auth.user.name.split(' ')[0]}`" :subtitle="$t('dashboard.subtitle')">
        <template #actions>
            <Link href="/members/create"><Button icon="pi pi-user-plus" :label="$t('nav.memberAdd')" /></Link>
        </template>
    </PageHeader>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <StatCard :label="$t('dashboard.total')" :value="nf.format(stats.total)" icon="pi-users" />
        <StatCard :label="$t('dashboard.thisMonth')" :value="nf.format(stats.this_month)" icon="pi-calendar" />
        <StatCard :label="$t('dashboard.thisYear', { year: years.current })" :value="nf.format(stats.this_year)" icon="pi-chart-line" :trend="stats.growth" :hint="$t('dashboard.vsYear', { year: years.previous, n: nf.format(stats.last_year) })" />
        <StatCard :label="$t('dashboard.vegetarian')" :value="`${stats.vegetarian_pct}%`" icon="pi-leaf" :hint="$t('dashboard.sd3hPending', { n: nf.format(stats.sd3h_pending) })" />
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <section class="surface min-w-0 p-4 sm:p-5 lg:col-span-2">
            <h2 class="mb-4 font-semibold">{{ $t('dashboard.monthlyTitle') }}</h2>
            <div class="relative h-64 min-w-0"><Chart type="bar" :data="monthlyData" :options="monthlyOptions" class="h-full w-full" /></div>
        </section>
        <section class="surface min-w-0 p-4 sm:p-5">
            <h2 class="mb-4 font-semibold">{{ $t('dashboard.genderTitle') }}</h2>
            <div class="relative h-64 min-w-0"><Chart type="doughnut" :data="genderData" :options="genderOptions" class="h-full w-full" /></div>
        </section>
    </div>

    <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
        <section class="surface min-w-0 p-4 sm:p-5 md:col-span-2 lg:col-span-1">
            <h2 class="mb-4 font-semibold">{{ $t('dashboard.byCity') }}</h2>
            <div v-if="byCity.length" class="relative h-64 min-w-0"><Chart type="bar" :data="cityData" :options="cityOptions" :plugins="cityPlugins" class="h-full w-full" /></div>
            <EmptyState v-else :title="$t('common.noData')" />
        </section>

        <BirthdayCard :initial="birthdays" />

        <section class="surface min-w-0 p-4 sm:p-5">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold">{{ $t('dashboard.recent') }}</h2>
                <Link href="/members" class="text-sm font-medium" style="color: var(--p-primary-color)">{{ $t('common.viewAll') }}</Link>
            </div>
            <ul v-if="recent.length" class="flex flex-col divide-y hairline">
                <li v-for="r in recent" :key="r.id" class="py-2.5">
                    <button type="button" class="flex w-full items-center gap-3 text-left" @click="open(r.id)">
                        <Avatar :label="r.nama_umat.charAt(0)" shape="circle" class="shrink-0 !h-10 !w-10" />
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium">{{ r.nama_umat }} <span v-if="r.mandarin" class="muted">{{ r.mandarin }}</span></span>
                            <span class="muted mt-0.5 block truncate text-xs">{{ r.vihara }} · {{ fmtDate(r.created_at, locale) }}</span>
                        </span>
                    </button>
                </li>
            </ul>
            <EmptyState v-else :title="$t('common.noData')" />
        </section>
    </div>
</template>
