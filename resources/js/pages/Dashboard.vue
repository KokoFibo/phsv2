<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import Avatar from 'primevue/avatar';
import Button from 'primevue/button';
import Chart from 'primevue/chart';
import Tag from 'primevue/tag';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import EmptyState from '../components/EmptyState.vue';
import PageHeader from '../components/PageHeader.vue';
import StatCard from '../components/StatCard.vue';
import { useTheme } from '../composables/useTheme';
import { fmtDate, intlLocale, waLink } from '../lib';

const props = defineProps({
    stats: Object,
    monthly: Object,
    byCity: Array,
    gender: Object,
    recent: Array,
    birthdays: Array,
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
const cityOptions = computed(() => ({
    indexAxis: 'y',
    maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { x: { ...axis.value, beginAtZero: true }, y: { ...axis.value, grid: { display: false } } },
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
const bdayLabel = (b) => (b.in_days === 0 ? t('dashboard.today') : t('dashboard.inDays', { n: b.in_days }));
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

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="surface p-4 sm:p-5 lg:col-span-2">
            <h2 class="mb-4 font-semibold">{{ $t('dashboard.monthlyTitle') }}</h2>
            <div class="h-64"><Chart type="bar" :data="monthlyData" :options="monthlyOptions" class="h-full" /></div>
        </section>
        <section class="surface p-4 sm:p-5">
            <h2 class="mb-4 font-semibold">{{ $t('dashboard.genderTitle') }}</h2>
            <div class="h-64"><Chart type="doughnut" :data="genderData" :options="genderOptions" class="h-full" /></div>
        </section>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <section class="surface p-4 sm:p-5">
            <h2 class="mb-4 font-semibold">{{ $t('dashboard.byCity') }}</h2>
            <div v-if="byCity.length" class="h-64"><Chart type="bar" :data="cityData" :options="cityOptions" class="h-full" /></div>
            <EmptyState v-else :title="$t('common.noData')" />
        </section>

        <section class="surface p-4 sm:p-5">
            <h2 class="mb-3 font-semibold">{{ $t('dashboard.birthdays') }}</h2>
            <ul v-if="birthdays.length" class="flex flex-col divide-y hairline">
                <li v-for="b in birthdays" :key="b.id" class="flex items-center gap-3 py-2.5">
                    <Avatar :label="b.nama_umat.charAt(0)" shape="circle" />
                    <button class="min-w-0 flex-1 text-left" @click="open(b.id)">
                        <div class="truncate text-sm font-medium">{{ b.nama_umat }} <span v-if="b.mandarin" class="muted">{{ b.mandarin }}</span></div>
                        <div class="muted text-xs">{{ fmtDate(b.next_birthday, locale, { day: 'numeric', month: 'short' }) }} · {{ $t('dashboard.turns', { n: b.turns }) }}</div>
                    </button>
                    <Tag :value="bdayLabel(b)" :severity="b.in_days === 0 ? 'warn' : 'secondary'" />
                    <a v-if="waLink(b.hp)" :href="waLink(b.hp, $t('dashboard.waGreeting', { name: b.nama_umat }))" target="_blank" rel="noopener"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 transition hover:bg-emerald-500/25 dark:text-emerald-400"
                        :title="$t('dashboard.sendWa')" :aria-label="`${$t('dashboard.sendWa')}: ${b.nama_umat}`"><i class="pi pi-whatsapp" /></a>
                </li>
            </ul>
            <EmptyState v-else icon="pi-gift" :title="$t('dashboard.noBirthdays')" />
        </section>

        <section class="surface p-4 sm:p-5">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="font-semibold">{{ $t('dashboard.recent') }}</h2>
                <Link href="/members" class="text-sm font-medium" style="color: var(--p-primary-color)">{{ $t('common.viewAll') }}</Link>
            </div>
            <ul v-if="recent.length" class="flex flex-col divide-y hairline">
                <li v-for="r in recent" :key="r.id" class="py-2.5">
                    <button class="w-full text-left" @click="open(r.id)">
                        <div class="truncate text-sm font-medium">{{ r.nama_umat }} <span v-if="r.mandarin" class="muted">{{ r.mandarin }}</span></div>
                        <div class="muted truncate text-xs">{{ r.vihara }} · {{ fmtDate(r.created_at, locale) }}</div>
                    </button>
                </li>
            </ul>
            <EmptyState v-else :title="$t('common.noData')" />
        </section>
    </div>
</template>
